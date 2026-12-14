<?php

namespace SaQle\Core\Migration\Operations;

use SaQle\Core\Migration\Interfaces\MigrationOperation;
use SaQle\Console\Cli;

class AddUnique implements MigrationOperation {

     public function __construct(private Cli $cli){

     }

     public function execute(array $operation, mixed $dbdriver, mixed $snapshot) : mixed {

         $table      = $operation['params']['table'];
         $constraint = $operation['params']['name'];
         $columns    = $operation['params']['columns'];

         $this->cli->info("Attempting to add unique constraint on table: {$table}!\n");

         $dbdriver->add_unique_constraint($table, $constraint, $columns);

         return true;
     }
    
}