<?php

declare(strict_types=1);

namespace SaQle\DevServer;

use RuntimeException;

final class ReloadSignal {

     public function __construct(
        private readonly string $file
     ){
         $directory = dirname($this->file);

         if(!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)){
             throw new RuntimeException("Unable to create reload signal directory: {$directory}");
         }

         if(!is_file($this->file)){
             $handle = fopen($this->file, 'c');

             if($handle === false){
                 throw new RuntimeException("Unable to create reload signal file: {$this->file}");
             }

             fclose($handle);
         }
     }

     //Publish a successful build by incrementing the version.
     public function publish(): int {

         $handle = fopen($this->file, 'c+');

         if($handle === false){
             throw new RuntimeException("Unable to open reload signal file: {$this->file}");
         }

         try{
             if(!flock($handle, LOCK_EX)){
                 throw new RuntimeException('Unable to lock reload signal file.');
             }

             rewind($handle);

             $version = (int) stream_get_contents($handle);
             $version++;

             rewind($handle);

             if(!ftruncate($handle, 0) || fwrite($handle, (string) $version) === false){
                 throw new RuntimeException('Unable to update reload signal.');
             }

             fflush($handle);

             flock($handle, LOCK_UN);

             return $version;

         }finally{
             fclose($handle);
         }
     }

     //Get the current build version.
     public function current(): int {

         $handle = fopen($this->file, 'c+');

         if($handle === false){
             throw new RuntimeException("Unable to read reload signal file: {$this->file}");
         }

         try{
             if(!flock($handle, LOCK_SH)){
                 throw new RuntimeException('Unable to lock reload signal file.');
             }

             rewind($handle);

             $version = (int) stream_get_contents($handle);

             flock($handle, LOCK_UN);

             return $version;

         }finally{
             fclose($handle);
         }
     }
}
