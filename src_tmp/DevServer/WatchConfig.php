<?php

declare(strict_types=1);

namespace SaQle\DevServer;

use InvalidArgumentException;

final class WatchConfig {
     public function __construct(
         public readonly string $project_root,
         public readonly array $directories = ['.'],
         public readonly array $extensions = [
             'php',
             'html',
             'htm',
             'css',
             'scss',
             'js',
             'mjs',
             'ts',
             'json',
             'svg'
         ],
         public readonly array $ignored_directories = [
             'storage',
             'Logs',
             'logs',
             'vendor',
             'Public'
         ],
         public readonly array $ignored_paths = [
             'Src/Components/Published'
         ],
         public readonly int $poll_interval = 250,
         public readonly int $debounce = 400
     ){
         if(!is_dir($project_root)){
             throw new InvalidArgumentException("Invalid project directory: {$project_root}");
         }

         if($poll_interval < 50){
             throw new InvalidArgumentException('Polling interval cannot be less than 50ms.');
         }

         if($debounce < 0){
             throw new InvalidArgumentException('Debounce cannot be negative.');
         }
     }
}
