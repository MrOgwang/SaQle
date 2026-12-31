<?php
declare(strict_types = 1);

namespace SaQle\Orm\Entities\Model\Manager;

use SaQle\Core\Exceptions\Model\InsertOperationFailedException;
use SaQle\Orm\Entities\Model\Manager\Utils\{
	 EventUtils, 
	 ImageUtils,
	 SaveUtils
};
use SaQle\Core\Events\ModelEventPhase;
use SaQle\Orm\Entities\Model\Schema\Model;
use SaQle\Orm\Entities\Model\Collection\ModelCollection;
use SaQle\Orm\Entities\Model\Interfaces\IModel;
use SaQle\Core\Files\Commits\FileCommitCoordinator;
use InvalidArgumentException;
use Exception;
use PDO;

class CreateManager extends QueryManager {
	 use ImageUtils, EventUtils, SaveUtils;

	 public function __construct(IModel $model){
	 	 parent::__construct($model);

	 	 if($this->model instanceof ModelCollection){
	 	 	 $this->dbdriver->set_multiple_insert_query($this);
	 	 }else{
	 	 	 $this->dbdriver->set_insert_query($this);
	 	 }
	 }

     private function is_multiple_inserts(){
     	 return $this->model instanceof ModelCollection;
     }

	 public function get_duplicate_action(){
	 	 return $this->model instanceof ModelCollection ? 
	 	 $this->model[0]->table->get_action_on_duplicate() :
	 	 $this->model->table->get_action_on_duplicate();
	 }

	 public function get_primary_key_type(){
	 	 return $this->model instanceof ModelCollection ? $this->model[0]->table->get_pk_type() : $this->model->table->get_pk_type();
	 }

	 public function get_update_columns(){
	 	 return $this->model->get_update_columns();
	 }

	 public function get_primary_key_values(){
	 	 return $this->model instanceof ModelCollection ? 
	 	 $this->model->pluck_unique($this->model[0]->table->get_pk_name()) :
	 	 [$this->model->get_data()[$this->model->table->get_pk_name()]];
	 }

	 public function get_collection_class(){
	 	 return $this->model instanceof ModelCollection ? $this->model::class : $this->model::class::collection_class();
	 }
	 
	 public function now(){

	 	 $file_commiter = new FileCommitCoordinator();

	 	 try{
	 	 	 $multiple = $this->is_multiple_inserts();

	 	 	 //connect to the database
	 	 	 $this->dbdriver->connect_with_database();

	 	 	 //get query info
	 	 	 $query_info = $this->get_query_info();
	 	 	 
	 	 	 //send a pre insert signal to observers
		 	 $named_args = $this->get_named_args('insert', $query_info, null, null, $this->get_data(), $this->get_files());
		 	 $this->dispatch_event($this->model::class, ModelEventPhase::CREATING, $named_args, resolve('request')->user);

		 	 //execute
             [$statement, $response] = array_values($this->dbdriver->execute($query_info['sql'], $query_info['data']));
             $error_code = $statement->errorCode();

             if($response === false || $error_code !== "00000"){
			 	 throw new InsertOperationFailedException([
			 	 	 'table' => $this->model->table->get_table_name(), 
			 	 	 'statement_error_code' => $error_code
			 	 ]);
			 }

			 $rows = $this->get_created_rows($statement);

		 	 if(!$rows){
		 	 	 throw new InsertOperationFailedException([
			 	 	 'table' => $this->model->table->get_table_name(), 
			 	 	 'statement_error_code' => $error_code
			 	 ]);
		 	 }

		 	 $result = $this->is_multiple_inserts() ? $rows : $rows[0];

             /**
              * Save files if any:
              * 
              * WARNING: Don't allow file uploads for multiple inserts at the moment until
              * this is clearly looked at.
              * */
		 	 if(!$multiple){
		 	 	 $file_commiter->commit($this->model, $this->get_files(), $result);
		 	     $saved_files = $file_commiter->get_comitted_files();

		 	     //update created row
		 	     $result = $this->update_files($result, $saved_files);
		 	 }

             //send a post insert signal to observers
             $this->dispatch_event($this->model::class, ModelEventPhase::CREATED, $named_args, resolve('request')->user, $result);

     	     return $result;

     	 }catch(Exception $ex){
     	 	 throw $ex;
     	 }
	 }

	 private function get_created_rows($statement){
	 	 //after successful execute
		 if($this->dbdriver->supports_returning()){
		     
		     $type = $this->get_model_class();

		     return $type::hydrate_collection($statement->fetchAll(PDO::FETCH_OBJ));
		     
		 }

		 if($this->get_primary_key_type() === 'UUID'){
		 	 $pk_values = $this->get_primary_key_values();
		 }else{
		 	 $first_id = (int)$this->dbdriver->get_connection()->lastInsertId();
		     $pk_values = range($first_id, $first_id + $row_count - 1);
		 }

		 $model_class = $this->get_model_class();
		 return $model_class::get()->where($this->get_primary_key_column()."__in", $pk_values)->all();
	 }
}

