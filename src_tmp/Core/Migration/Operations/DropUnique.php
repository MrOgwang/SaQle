<?php

namespace SaQle\Core\Migration\Operations;

use SaQle\Core\Migration\Interfaces\MigrationOperation;
use SaQle\Console\Cli;

class DropUnique implements MigrationOperation {

     public function __construct(private Cli $cli){

     }

     public function execute(array $operation, mixed $dbdriver, mixed $snapshot) : mixed {

         $table      = $operation['params']['table'];
         $constraint = $operation['params']['name'];

         $this->cli->info("Attempting to drop unique constraint from table: {$table}!\n");

         $dbdriver->drop_unique_constraint($table, $constraint);

         return true;
     }
    
}