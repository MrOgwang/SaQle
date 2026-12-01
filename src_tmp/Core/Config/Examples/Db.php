<?php

use SaQle\Orm\Database\SystemSchema;

return [
     /**
      * -----------------------------------------------
      * DB CONNECTIONS
      * -----------------------------------------------
      * */
     'connections' => [
         /*'default' => [ 
             'driver'    => env('DB_CONNECTION'), 
             'port'      => env('DB_PORT'), 
             'username'  => env('DB_USERNAME'), 
             'password'  => env('DB_PASSWORD'),
             'host'      => env('DB_HOST'),
             'databases' => [ 
                 'default' => [
                     'name' => env('DB_DATABASE'),
                     'schema' => ''
                 ],

                 'system' => [ 
                     'name' => env('DB_DATABASE').'_system',
                     'schema' => SystemSchema::class
                 ]
             ] 
         ],*/
     ],

     /**
      * -----------------------------------------
      * DATABASE TABLE SETTINGS
      * ----------------------------------------
      * */
     'table' => [
         /**
          * Default primary key type for your database tables.
          * Options [UUID, AUTO]
         **/
         'pk_type' => 'UUID',

         /**
          * Automatically adds an author, modifier and remover
          * fields to your models, hence tables,
          * without explicitly defining them.
          * */
         'with_user_audit' => true,

         /**
          * If with_user_adit is true, this is the name
          * of your author column.
          * */
         'author_column' => 'author_id',

         /**
          * If with_user_adit is true, this is the name
          * of your modifier column.
          * */
         'modifier_column' => 'modifier_id',

         /**
          * If with_user_adit is true, this is the name
          * of your remover column.
          * */
         'remover_column' => 'remover_id',

          /**
           * Automatically adds a created_at, modified_at and
           * removed_at fields to your models, hence your tables,
           * without explicitly defining them
           * */
         'with_timestamps' => true,

         /**
          * If with_timestamps is true, this is the name
          * of your created_at column.
          * */
         'created_at_column' => 'created_at',

         /**
          * If with_timestamps is true, this is the name
          * of your modified_at column.
          * */
         'modified_at_column' => 'modified_at',

         /**
          * If with_timestamps is true, this is the name
          * of your removed_at column.
          * */
         'removed_at_column' => 'removed_at',

         /**
          * Turns on soft deletes on your tables and 
          * automatically adds an is_removed field to your
          * models, hence tables without explicitly defining it.
          * */
         'with_soft_delete' => true,

         /**
          * If with_soft_delete is true, this is the name
          * of the column that tracks deleted rows.
          * */
         'is_removed_column' => 'is_removed',

         /**
          * What happens when duplicates are encountered 
          * during insert or update operations.
          * 
          * ABORT_WITH_ERROR
          * Abort the insert or update operation and throw an exception
          * 
          * INSERT_MINUS_DUPLICATE
          * Insert or update only the data that is not duplicating
          * 
          * UPDATE_ON_DUPLICATE
          * Update the record that is already existing 
          * with incoming values and return the updated version.
          * 
          * RETURN_EXISTING - 
          * Return existing record(s) as is,
          * Alongside newly added ones if multiple records are being inserted
          * 
          * Defaults to ABORT_WITH_ERROR
          * 
          * */ 
         'action_on_duplicate' => 'ABORT_WITH_ERROR'

     ]
]
?>