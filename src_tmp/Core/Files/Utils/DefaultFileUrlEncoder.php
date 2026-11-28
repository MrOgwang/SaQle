<?php

namespace SaQle\Core\Files\Utils;

use SaQle\Core\Files\Storage\Drivers\IStorageDriver;
use SaQle\Core\Support\FileUrlEncoderInterface;

class DefaultFileUrlEncoder implements FileUrlEncoderInterface {
    
     public function encode(array $file_meta) : string {
         return base64_to_url(
             encrypt(
                 json_encode($file_meta), 
                 config('app.media.encrypt.url.key'), 
                 config('app.media.encrypt.url.salt')
             )
         );
     }

     public function decode(string $encoded) : array {

         $decrypted = decrypt($encoded, config('app.media.encrypt.url.key'), config('app.media.encrypt.url.salt'));

         if(!$decrypted){
             throw internal_server_error_exception();
         }

         $meta = json_decode($decrypted, true);

         if(!$meta){
             throw internal_server_error_exception();
         }

         return $meta;
     }
}