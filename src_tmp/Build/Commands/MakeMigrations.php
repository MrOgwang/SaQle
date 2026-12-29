<?php
namespace SaQle\Build\Commands;

use SaQle\Core\Migration\Tracker\MigrationTracker;
use SaQle\Core\Migration\Models\Migration;
use SaQle\Build\Utils\MigrationUtils;
use SaQle\Core\Support\{
     Db, 
     Cli
};
use SaQle\Console\{
     Command, 
     CommandContext
};
use SaQle\Console\Signature\Signature;
use ReflectionClass;
use Exception;

class MakeMigrations extends Command {

     private string $migrations_folder;
     private string $snapshots_folder;
     private string $schemas_folder;

     public function __construct(){
         $base_path = config('base_path');

         $this->migrations_folder = $base_path."/src/Databases/Migrations";
         $this->snapshots_folder  = $base_path."/src/Databases/Snapshots";
         $this->schemas_folder    = $base_path."/src/Databases/Schemas";
     }

     public function signature(): Signature {
         return Signature::make()
         ->argument(
             name: 'name',
             required: true,
             description: 'The name of the migration to make'
         );
     }

     public function handle(CommandContext $context) : int {

         $migration_name = $context->argument('name');

         $timestamp  = date('YmdHis');

         $connections = config('db.connections');

         $this->make_migrations($timestamp, $migration_name);

         return 0;
     }

     private function make_migrations($timestamp, $migration_name){
         
         $class_name = 'Migration_'.$timestamp.'_'.$migration_name;

         $migration_filename = path_join([$this->migrations_folder, $class_name.".php"]);

         Cli::print("Making {$migration_name} migrations now!\n");
         [$snapshot, $snapshot_records] = $this->get_schema_snapshot($timestamp, $migration_name);

         [$up_models, $down_models, $touched_snapshots] = $this->get_model_operations($snapshot, $snapshot_records);
          
         $template = "<?php\n";
         $template .= "use SaQle\\Core\\Migration\\Base\\BaseMigration;\n\n";
         $template .= "class {$class_name} extends BaseMigration{\n";

         //get migration name
         $template .= "\tpublic function get_migration_name() : string {\n";
         $template .= "\t\treturn '".$migration_name."';\n";
         $template .= "\t}\n\n";

         //get migration timestamp
         $template .= "\tpublic function get_migration_timestamp() : int {\n";
         $template .= "\t\treturn '".$timestamp."';\n";
         $template .= "\t}\n\n";
         
         //Construct the touched_contexts method
         $template .= "\tpublic function snapshots() : array {\n";
         $template .= "\t\treturn [\n";
         $template .= $touched_snapshots;
         $template .= "\t\t];\n";
         $template .= "\t}\n\n";
         
         //Construct the up method.
         $template .= "\tpublic function up() : array {\n";
         $template .= "\t\treturn [\n";
         $template .= $up_models;
         $template .= "\t\t];\n";
         $template .= "\t}\n\n";
         
         //Construct the down method
         $template .= "\tpublic function down() : array {\n";
         $template .= "\t\treturn [\n";
         $template .= $down_models;
         $template .= "\t\t];\n";
         $template .= "\t}\n";
         $template .= "}\n";

         //create migrations folder
         if(!is_dir($this->migrations_folder)){
             saqle_dir()->create($this->migrations_folder);
         }

         if(file_put_contents($migration_filename, $template) !== false){
             Cli::print("Migration file created at: {$migration_filename}\n");
         }
     }

     private function get_schema_snapshot($timestamp, $migration_name){

         $schema_snapshot = [];
         $snapshot_records = [];

         foreach(config('db.connections') as $connection_name => $connection_config){

             Cli::print("Using connection: {$connection_name}"); 

             foreach($connection_config['databases'] as $db_name => $db_config){

                 $db_schema = $db_config['schema'];

                 $connection_key = $connection_name.".".$db_name;

                 $dbdriver = Db::using($connection_key)->driver();

                 $schema_snapshot[$connection_key] = [];
                 
                 $schema_class = MigrationUtils::get_class_name($db_schema);

                 //Acquire models registered in this schema
                 $models = new $db_schema()->get_permanent_models();

                 //Acquire model fields for models registered with db context.
                 $model_fields = $this->extract_model_fields($models, $dbdriver);

                 //acquire unique fields
                 $unique_constraints = $this->extract_unique_constraints($models);
                 $last_unique_constraints = [];

                 //acquire fk constraints
                 $fk_constraints = $this->extract_fk_constraints($models, $db_schema);
                 $last_fk_constraints = [];

                 $snapshot_class_name = "{$schema_class}_{$timestamp}_{$migration_name}";
                 $snapshot_path = $this->write_schema_snapshot(
                     $snapshot_class_name, 
                     $models, 
                     $unique_constraints, 
                     $fk_constraints, 
                     $dbdriver
                 );
                 $snapshot_records[$connection_key] = [$snapshot_path, $snapshot_class_name];

                 $added_models = $models;
                 $removed_models = [];
                 $maintained_models = [];

                 $added_columns = [];
                 $removed_columns = [];

                 $table_name_changes = [];

                 try{
                     if(MigrationUtils::check_system_database(with_database: true)){

                         Cli::print("System database exists!");

                         //Database exists, get last migration
                         $last_migration = Migration::using(system_connection())->get()
                         ->order(fields: ['migration_timestamp'], direction: 'DESC')
                         ->limit(1)
                         ->first_or_null();

                         if($last_migration){

                             [$last_models, $last_model_fields, $last_unique_constraints, $last_fk_constraints] = $this->get_snapshot(
                                 $last_migration->migration_name, 
                                 $last_migration->migration_timestamp, 
                                 $schema_class
                             );

                             $table_name_changes = $this->table_name_changes($models, $last_models);

                             $flipped_last_models = array_flip($last_models);

                             //Which new models have been added.
                             $added_models = array_diff($models, $last_models);

                             //Which models have been removed
                             $removed_models = array_diff($last_models, $models);

                             //Which models have been maintained.
                             $maintained_models = array_intersect($models, $last_models);
                             
                             $all_model_fields = $model_fields;
                             $all_last_model_fields = $last_model_fields;

                             foreach($maintained_models as $table_name => $model_name){

                                 $prev_table_name = $flipped_last_models[$model_name];

                                 [$added_settings, $removed_settings] = $this->add_remove_column_changes(
                                     $table_name, 
                                     $prev_table_name,
                                     $all_model_fields,
                                     $all_last_model_fields,
                                     $model_name
                                 );

                                 if($added_settings){
                                     $added_columns[] = $added_settings;
                                 }

                                 if($removed_settings){
                                     $removed_columns[] = $removed_settings;
                                 }

                             }

                             $maintained_tables = array_intersect(
                                 array_keys($added_models),
                                 array_keys($removed_models)
                             );

                             foreach($maintained_tables as $t){ 
                                 $am = $added_models[$t];
                                 $rm = $removed_models[$t];

                                 if(is_a($am, $rm, true) || is_a($rm, $am, true)){
                                     unset($added_models[$t]);
                                     unset($removed_models[$t]);

                                     //get column updates instead
                                     [$added_settings, $removed_settings] = $this->add_remove_column_changes(
                                         $t, 
                                         $t,
                                         $all_model_fields,
                                         $all_last_model_fields,
                                         $am
                                     );

                                     if($added_settings){
                                         $added_columns[] = $added_settings;
                                     }

                                     if($removed_settings){
                                         $removed_columns[] = $removed_settings;
                                     }
                                 }
                             }
                         }
                     }
                 }catch(Exception $ignore){
                     
                 }

                 $schema_snapshot[$connection_key]['tables'] = [$added_models, $removed_models, $maintained_models];
                 $schema_snapshot[$connection_key]['columns'] = [$added_columns, $removed_columns];
                 $schema_snapshot[$connection_key]['unique'] = [$unique_constraints, $last_unique_constraints];
                 $schema_snapshot[$connection_key]['fk'] = [$fk_constraints, $last_fk_constraints];
                 $schema_snapshot[$connection_key]['table_names'] = $table_name_changes;
             }

         }

         return [$schema_snapshot, $snapshot_records];
     }

     private function get_model_operations($snapshot, $snapshot_records){

         $up = "";
         $down = "";
         foreach($snapshot as $sk => $sv){

             $name_changes = $sv['table_names'];

             $added_models = $sv['tables'][0];
             $removed_models = $sv['tables'][1];
             $maintained_models = $sv['tables'][2];

             $added_columns = $sv['columns'][0] ?? [];
             $removed_columns = $sv['columns'][1] ?? [];

             $unique_constraints = $sv['unique'][0];
             $last_unique_constraints = $sv['unique'][1];

             $foreign_keys = $sv['fk'][0];
             $last_foreign_keys = $sv['fk'][1];

             $up .= "\t\t\t'".$sk."' => [\n";
             $down .= "\t\t\t'".$sk."' => [\n";

             foreach($name_changes as $m => $names){
                 $up .= "\t\t\t\t['action' => 'rename_table', 'params' => ['old' => '".$names['from']."', 'new' => '".$names['to']."', 'model' => '".$m."']],\n";
                 $down .= "\t\t\t\t['action' => 'rename_table', 'params' => ['old' => '".$names['to']."', 'new' => '".$names['from']."', 'model' => '".$m."']],\n";
             }

             foreach($added_models as $an => $am){
                 $up .= "\t\t\t\t['action' => 'create_table', 'params' => ['name' => '".$an."', 'model' => '".$am."']],\n";
                 $down .= "\t\t\t\t['action' => 'drop_table', 'params' => ['name' => '".$an."', 'model' => '".$am."']],\n";
             }
             
             foreach($added_models as $an => $am){

                 $unique = $unique_constraints[$an] ?? [];

                 foreach($unique as $unique_key => $unique_columns){
                     $columns = var_export($unique_columns, true);

                     $up .= "\t\t\t\t['action' => 'add_unique', 'params' => ['table' => '".$an."', 'name' => '".$unique_key."', 'columns' => ".$columns."]],\n";
                     $down .= "\t\t\t\t['action' => 'drop_unique', 'params' => ['table' => '".$an."', 'name' => '".$unique_key."', 'columns' => ".$columns."]],\n";
                 }
             }

             foreach($added_models as $an => $am){

                 $fks = $foreign_keys[$an] ?? [];

                 foreach($fks as $fk_column => $fk_props){
                     $props = var_export($fk_props, true);

                     $up .= "\t\t\t\t['action' => 'add_fk', 'params' => ['table' => '".$an."', 'column' => '".$fk_column."', 'props' => ".$props."]],\n";
                     $down .= "\t\t\t\t['action' => 'drop_fk', 'params' => ['table' => '".$an."', 'column' => '".$fk_column."', 'props' => ".$props."]],\n";
                 }
             }

             foreach($added_columns as $ac => $acv){
                 $columns_def = "";
                 foreach($acv['columns'] as $acdef_key => $acdef_val){
                    $columns_def .= "\t\t\t\t\t\t'".$acdef_key."' => ".var_export($acdef_val, true).",\n";
                 }
                 $up .= "\t\t\t\t['action' => 'add_columns', 'params' => ['name' => '".$acv['name']."', 'model' => '".$acv['model']."', 'columns' => [\n".$columns_def."\t\t\t\t]]],\n";
                 $down .= "\t\t\t\t['action' => 'drop_columns', 'params' => ['name' => '".$acv['name']."', 'model' => '".$acv['model']."', 'columns' => [\n".$columns_def."\t\t\t\t]]],\n";
             }

             foreach($removed_models as $rn => $rm){
                 $up .= "\t\t\t\t['action' => 'drop_table', 'params' => ['name' => '".$rn."', 'model' => '".$rm."']],\n";
                 $down .= "\t\t\t\t['action' => 'create_table', 'params' => ['name' => '".$rn."', 'model' => '".$rm."']],\n";
             }

             foreach($removed_columns as $rc => $rcv){
                 $columns_def = "";
                 foreach($rcv['columns'] as $rcdef_key => $rcdef_val){
                    $columns_def .= "\t\t\t\t\t\t'".$rcdef_key."' => ".var_export($rcdef_val, true).",\n";
                 }
                 $up .= "\t\t\t\t['action' => 'drop_columns', 'params' => ['name' => '".$rcv['name']."', 'model' => '".$rcv['model']."', 'columns' => [\n".$columns_def."\t\t\t\t]]],\n";
                 $down .= "\t\t\t\t['action' => 'add_columns', 'params' => ['name' => '".$rcv['name']."', 'model' => '".$rcv['model']."', 'columns' => [\n".$columns_def."\t\t\t\t]]],\n";
             }

             foreach($maintained_models as $an => $am){

                 $table_unique_constraints = $unique_constraints[$an] ?? [];
                 $table_last_unique_constraints = $last_unique_constraints[$an] ?? [];

                 [$added_unique, $removed_unique] = $this->compare_unique_constraints(
                     $table_last_unique_constraints, 
                     $table_unique_constraints
                 );

                 foreach($removed_unique as $unique_key => $unique_columns){
                     $columns = var_export($unique_columns, true);

                     $up .= "\t\t\t\t['action' => 'drop_unique', 'params' => ['table' => '".$an."', 'name' => '".$unique_key."', 'columns' => ".$columns."]],\n";
                     $down .= "\t\t\t\t['action' => 'add_unique', 'params' => ['table' => '".$an."', 'name' => '".$unique_key."', 'columns' => ".$columns."]],\n";
                 }

                 foreach($added_unique as $unique_key => $unique_columns){
                     $columns = var_export($unique_columns, true);

                     $up .= "\t\t\t\t['action' => 'add_unique', 'params' => ['table' => '".$an."', 'name' => '".$unique_key."', 'columns' => ".$columns."]],\n";
                     $down .= "\t\t\t\t['action' => 'drop_unique', 'params' => ['table' => '".$an."', 'name' => '".$unique_key."', 'columns' => ".$columns."]],\n";
                 }
             }

             foreach($maintained_models as $an => $am){

                 $table_foreign_keys = $foreign_keys[$an] ?? [];
                 $table_last_foreign_keys = $last_foreign_keys[$an] ?? [];

                 [$added_foreign, $removed_foreign] = $this->compare_foreign_constraints(
                     $table_last_foreign_keys, 
                     $table_foreign_keys
                 );

                 foreach($removed_foreign as $column => $props){

                     $props = var_export($props, true);

                     $up .= "\t\t\t\t['action' => 'drop_fk', 'params' => ['table' => '".$an."', 'column' => '".$column."', 'props' => ".$props."]],\n";
                     $down .= "\t\t\t\t['action' => 'add_fk', 'params' => ['table' => '".$an."', 'column' => '".$column."', 'props' => ".$props."]],\n";
                 }

                 foreach($added_foreign as $column => $props){
                     $props = var_export($props, true);

                     $up .= "\t\t\t\t['action' => 'add_fk', 'params' => ['table' => '".$an."', 'column' => '".$column."', 'props' => ".$props."]],\n";
                     $down .= "\t\t\t\t['action' => 'drop_fk', 'params' => ['table' => '".$an."', 'column' => '".$column."', 'props' => ".$props."]],\n";
                 }
             }

             $up .= "\t\t\t],\n";
             $down .= "\t\t\t],\n";
         }

         $touched = "";
         foreach($snapshot_records as $sn => $s_attrs){
             $touched .= "\t\t\t'".$sn."' => [\n";
             $touched .= "\t\t\t\t'path' => '".$s_attrs[0]."',\n";
             $touched .= "\t\t\t\t'name' => '".$s_attrs[1]."',\n";
             $touched .= "\t\t\t],\n";
         }

         return [$up, $down, $touched];
     }

     private function compare_unique_constraints(array $previous, array $current) : array {

         $added = [];
         $removed = [];

         //find new or modified constraints.
         foreach($current as $name => $columns){

             if(!isset($previous[$name])){
                 $added[$name] = $columns;
                 continue;
             }

             //compare columns without depending on their order.
             $old_columns = $previous[$name];

             sort($old_columns);
             sort($columns);

             if($old_columns !== $columns) {
                 $removed[$name] = $previous[$name];
                 $added[$name] = $current[$name];
             }
         }

         //find constraints that no longer exist.
         foreach($previous as $name => $columns) {
             if(!isset($current[$name])) {
                 $removed[$name] = $columns;
             }
         }

         return [$added, $removed];
     }

     private function compare_foreign_constraints(array $previous, array $current): array {

         $added = [];
         $removed = [];

         //find new or modified foreign keys.
         foreach($current as $column => $props){

             if(!isset($previous[$column])){
                 $added[$column] = $props;
                 continue;
             }

             $old_props = $previous[$column];

             //compare all foreign key properties.
             $old_props = array_map('strval', $old_props);
             $props = array_map('strval', $props);

             if($old_props !== $props){
                 $removed[$column] = $previous[$column];
                 $added[$column] = $current[$column];
             }
         }

         //find removed foreign keys.
         foreach($previous as $column => $props){
             if(!isset($current[$column])){
                 $removed[$column] = $props;
             }
         }

         return [$added, $removed];
     }

     private function extract_model_fields($models, $dbdriver){
         
         $model_fields = [];

         foreach($models as $n => $m){

             $model_fields[$n] = []; //all the fields defined on the model.

             $mfields = $m::get_fields();

             foreach($mfields as $mfn => $mfv){
                 $mfvdef = $mfv->get_definition();

                 if($mfvdef){
                     $db_col_name = $mfv->get_column();
                     $model_fields[$n][$db_col_name] = ['field' => $mfv::class, 'params' => [], 'def' => $mfvdef];
                 }
             }
         }

         return $model_fields;
     }

     private function extract_unique_constraints($models){

         $unique_constraints = [];

         foreach($models as $n => $m){
             $mi = $m::make();
             $unique_constraints[$n] = $mi::get_unique_constraints();
         }

         return $unique_constraints;
     }

     private function extract_fk_constraints($models, $schema_class){

         $schema_instance = new $schema_class();

         $fk_constraints = [];

         foreach($models as $n => $m){
             $mi = $m::make();
             $constraints = $mi::get_fk_constraints();
             $updated_constraints = [];
             foreach($constraints as $col_name => $cons_items){

                 $ref_model = $cons_items['ref_model'];

                 $updated_constraints[$col_name] = [
                     'ref_table'       => $ref_model::make()->get_table_name(),
                     'ref_col'         => $cons_items['ref_col'],
                     'delete_action'   => $cons_items['delete_action'],
                     'update_action'   => $cons_items['update_action'],
                     'local_field'     => $cons_items['local_field'],
                     'constraint_name' => "fk_{$n}_{$cons_items['local_field']}",
                     'db_enforcement'  => $schema_instance->is_sibling($m, $ref_model) ? 1 : 0
                 ];
             }

             $fk_constraints[$n] = $updated_constraints;
         }

         return $fk_constraints;
     }

     private function write_schema_snapshot($snapshot_class_name, $models, $unique_constraints, $fks_constraints, $dbdriver){
         
         Cli::print($this->snapshots_folder);

         $file_name = path_join([$this->snapshots_folder, $snapshot_class_name.".php"]);

         $models_template = "";
         $fields_template = "";

         foreach($models as $n => $m){
             $models_template .= "\t\t\t'".$n."' => '".$m."',\n";
             $mfields = $m::get_fields();
             $fields_template.= "\t\t\t'".$n."' => [\n";
             foreach($mfields as $mfn => $mfv){
                 $def = var_export($mfv->get_definition(), true);
                 
                 $db_col_name = $mfv->get_column();

                 $fields_template .= "\t\t\t\t'".$db_col_name."' => [\n";
                 $fields_template .= "\t\t\t\t\t'field' => '".$mfv::class."',\n";
                 $fields_template .= "\t\t\t\t\t'def' => ".$def.",\n";
                 $fields_template .= "\t\t\t\t\t'params' => [\n"; 

                 $params = [];
                 foreach($params as $pk => $pv){
                     if(is_array($pv)){
                        $pvv = array_map(function($_pv){
                            return "'".$_pv."'";
                        }, $pv);
                        $pvv = "[".implode(", ", $pvv)."]";
                     }else{
                        $pvv = "'".(string)$pv."'";
                     }
                     $fields_template .= "\t\t\t\t\t\t'".(string)$pk."' => ".(string)$pvv.",\n";
                 }
                 $fields_template .= "\t\t\t\t\t],\n";
                 $fields_template .= "\t\t\t\t],\n";
             }
             $fields_template.= "\t\t\t],\n";
         }

         $uniques_template = "";
         foreach($unique_constraints as $n => $constraints){
             $uniques_template .= "\t\t\t'".$n."' => [\n";
             foreach($constraints as $constraint_name => $constraint_fields){
                 $uniques_template .= "\t\t\t\t'".$constraint_name."' => [\n";
                 foreach($constraint_fields as $uf){
                     $uniques_template .= "\t\t\t\t\t'".$uf."',\n"; 
                 }
                 $uniques_template .= "\t\t\t\t],\n";
             }
             $uniques_template .= "\t\t\t],\n";
         }

         $fks_template = "";
         foreach($fks_constraints as $n => $fk_constraints){
             $fks_template .= "\t\t\t'".$n."' => [\n";
             foreach($fk_constraints as $col_name => $con_items){
                 $fks_template .= "\t\t\t\t'".$col_name."' => [\n";
                 foreach($con_items as $item => $item_value){
                     $fks_template .= "\t\t\t\t\t'".$item."' => '".$item_value."',\n"; 
                 }
                 $fks_template .= "\t\t\t\t],\n";
             }
             $fks_template .= "\t\t\t],\n";
         }

         $template = "<?php\n";
         $template .= "/**\n";
         $template .= "* This is an auto generated file.\n"; 
         $template .= "*\n";
         $template .= "* The code here is designed to work as is, and must not be modified unless you know what you are doing.\n";
         $template .= "*\n";
         $template .= "* If you find ways that the code can be improved to enhance speed, efficiency or memory, be kind enough\n";
         $template .= "* to share with the author at wycliffomondiotieno@gmail.com or +254741142038. The author will not mind a cup\n";
         $template .= "* of coffee either.\n";
         $template .= "*\n";
         $template .= "* Commands to generate file:\n";
         $template .= "* 1. php manage.php make:migrations\n";
         $template .= "* On your terminal, cd into project root and run the above commands\n";
         $template .= "* \n";
         $template .= "* A database snapshot keeps a record of the database, tables and columns structures as at the time makemigrations is run.\n";
         $template .= "* */\n\n";
         $template .= "use SaQle\\Core\Migration\\Base\\DbSnapshot;\n\n";
         $template .= "class {$snapshot_class_name} extends DbSnapshot{\n";
         
         //get the models.
         $template .= "\tpublic function get_models(){\n";
         $template .= "\t\treturn [\n";
         $template .= $models_template;
         $template .= "\t\t];\n";
         $template .= "\t}\n\n";
         
         //Get the model fields.
         $template .= "\tpublic function get_model_fields(){\n";
         $template .= "\t\treturn [\n";
         $template .= $fields_template;
         $template .= "\t\t];\n";
         $template .= "\t}\n\n";

         //get unique fields.
         $template .= "\tpublic function get_unique_constraints(){\n";
         $template .= "\t\treturn [\n";
         $template .= $uniques_template;
         $template .= "\t\t];\n";
         $template .= "\t}\n\n";

          //get fk fields.
         $template .= "\tpublic function get_fk_constraints(){\n";
         $template .= "\t\treturn [\n";
         $template .= $fks_template;
         $template .= "\t\t];\n";
         $template .= "\t}\n\n";

         $template .= "}\n";

         //create snapshot folder
         if(!is_dir($this->snapshots_folder)){
             saqle_dir()->create($this->snapshots_folder);
         }

         file_put_contents($file_name, $template);

         return $file_name;
     } 

     private function get_snapshot($migration_name, $timestamp, $schema_class){

         $class_name = "{$schema_class}_{$timestamp}_{$migration_name}";
         
         $file_name = path_join([$this->snapshots_folder, $class_name.".php"]);
         
         require_once $file_name;

         $instance = new $class_name();
         $raw_models = $instance->get_models();
         $raw_fields = $instance->get_model_fields();
         $unique_constraints = $instance->get_unique_constraints();
         $fk_constraints = $instance->get_fk_constraints();

         $clean_models = [];
         $clean_fields = [];

         foreach($raw_models as $n => $m){

             $clean_models[$n] = $m;

             if(isset($raw_fields[$n]) && is_array($raw_fields[$n])){
                 $clean_fields[$n] = array_filter($raw_fields[$n], function($value, $key){
                     return $value['def'] !== '';
                 }, ARRAY_FILTER_USE_BOTH);
             }
         }

         return [$clean_models, $clean_fields, $unique_constraints, $fk_constraints];
     }

     private function table_name_changes($current, $previous) : array {
        
         //model => table
         $current_by_model = array_flip($current);
         $previous_by_model = array_flip($previous);

         $renamed = [];

         foreach($current_by_model as $model => $current_table){

             //only models that existed previously
             if(!isset($previous_by_model[$model])) {
                 continue;
             }

             $previous_table = $previous_by_model[$model];

             if($previous_table !== $current_table){
                 $renamed[$model] = [
                     'from' => $previous_table,
                     'to'   => $current_table,
                 ];
             }
         }

         return $renamed;
     }

     private function add_remove_column_changes(
         $table_name, 
         $prev_table_name,
         $all_model_fields,
         $all_last_model_fields,
         $model_name
     ){

         $current_column_keys  = array_keys($all_model_fields[$table_name]);
         $previous_column_keys = array_keys($all_last_model_fields[$prev_table_name]);

         $added_column_keys = array_diff($current_column_keys, $previous_column_keys);
         $removed_column_keys = array_diff($previous_column_keys, $current_column_keys);

         $added_settings = null;
         $removed_settings = null;

         if($added_column_keys){
             $added_settings = ['name' => $table_name, 'model' => $model_name, 'columns' => []];
             foreach($added_column_keys as $ack){
                 $added_settings['columns'][$ack] = $all_model_fields[$table_name][$ack]['def'];
             }
         }
         if($removed_column_keys){
             $removed_settings = ['name' => $table_name, 'model' => $model_name, 'columns' => []];
             foreach($removed_column_keys as $rck){
                 $removed_settings['columns'][$rck] = $all_last_model_fields[$prev_table_name][$rck]['def'];
             }
         }

         return [$added_settings, $removed_settings];
     }
    
}
