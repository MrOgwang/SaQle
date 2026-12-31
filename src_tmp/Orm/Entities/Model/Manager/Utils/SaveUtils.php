<?php

namespace SaQle\Orm\Entities\Model\Manager\Utils;

use SaQle\Orm\Entities\Model\Collection\ModelCollection;

trait SaveUtils {

	 protected function swap_properties_with_columns(array $data){
	 	 
	 	 $clean_fields = $this->model instanceof ModelCollection ? 
	 	 $this->model[0]->table->get_clean_fields() :
	 	 $this->model->table->get_clean_fields();

     	 $swapped = [];

     	 foreach($clean_fields as $pk => $pv){
     	 	 $ck = $clean_fields[$pk]->get_column();
     	 	 if(array_key_exists($ck, $data) || array_key_exists($pk, $data)){
     	 	 	 $swapped[$ck] = $data[$ck] ?? ($data[$pk] ?? null);
     	 	 }
     	 }

     	 return $swapped;
     }

	 protected function extract_data(string $type = 'data'){
     	 
     	 $origianl_data = $type === 'data' ? $this->model->get_insert_data() : $this->model->get_file_references();
	 	 
	 	 if(is_assoc($origianl_data)){
             return $this->swap_properties_with_columns($origianl_data);
         }

         $data = [];

         foreach($origianl_data as $d){
         	 $data[] = $this->swap_properties_with_columns($d);
         }

	 	 return $data;
     }

	 public function get_data(){
	 	 return $this->extract_data('data');
	 }

	 public function get_files(){
	 	 return $this->extract_data('files');
	 }

	 public function get_upload_session(){
	 	 return $this->model->get_upload_session();
	 }

	 protected function update_files($row, $saved_files){

	     if(empty($saved_files)) return $row;

	     $model = $this->get_model_class();
	     $pk = $this->get_primary_key_column();
	     $id = $row->$pk;

	     $set = implode(', ', array_map(
	         fn($column) => "$column = ?",
	         array_keys($saved_files)
	     ));

	     $model::run("UPDATE {$this->table_name()} SET {$set} WHERE {$pk} = ?", 'update', [...array_values($saved_files), $id])->now();

	     return $model::get()->where($pk, $id)->first_or_null();
	 }
}