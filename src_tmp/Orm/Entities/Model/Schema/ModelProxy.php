<?php
namespace SaQle\Orm\Entities\Model\Schema;

use SaQle\Orm\Entities\Model\Manager\{CreateManager, UpdateManager, DeleteManager, TruncateManager, ReadManager, RunManager};

final class ModelProxy {
     public function __construct(
         protected Model $model_instance
     ){}

     public function create(array $data) : CreateManager {
         
         $this->model_instance->initialize_model_data($data);

         return new CreateManager($this->model_instance);
     }

     public function update(array $data): UpdateManager {

         $this->model_instance->initialize_model_data($data, true);

         return new UpdateManager($this->model_instance);
     }

     public function update_many(array $data): UpdateManager {

         $this->model_instance->initialize_model_data($data, true);

         return new UpdateManager($this->model_instance, true);
     }

     public function get($tablealiase = null, $tableref = null): ReadManager {
         return new ReadManager($this->model_instance, $tablealiase, $tableref);
     }

     public function delete(bool $permanently = false): DeleteManager {
         return new DeleteManager($this->model_instance, $permanently);
     }

     public function empty(){
         return new TruncateManager($this->model_instance);
     }

     public function run(string $sql, string $operation, ?array $data = null, bool $multiple = true){
         return new RunManager($this->model_instance, $sql, $operation, $data, $multiple);
     }
}
