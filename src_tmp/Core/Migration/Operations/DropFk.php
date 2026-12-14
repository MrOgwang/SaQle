<?php

namespace SaQle\Core\Migration\Operations;

use SaQle\Core\Migration\Interfaces\MigrationOperation;
use SaQle\Console\Cli;

class DropFk implements MigrationOperation {

     public function __construct(private Cli $cli){

     }

     public function execute(array $operation, mixed $dbdriver, mixed $snapshot) : mixed {

         $table      = $operation['params']['table'];
         $column     = $operation['params']['column'];
         $attributes = $operation['params']['props'];

         $this->cli->info("Attempting to drop foreign key constraint from table: {$table}!\n");

         $dbdriver->drop_foreign_constraint($table, $column, $attributes);

         return true;
     }
    
}