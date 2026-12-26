<?php

declare(strict_types=1);

namespace SaQle\DevServer;

use SaQle\Console\Cli;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;
use SplFileInfo;
use Throwable;

final class FileWatcher {

     private Cli $cli;

     private ReloadSignal $reload_signal;

     public function __construct(
         private readonly WatchConfig $config
     ){
         $this->cli = new Cli();

         $this->reload_signal = new ReloadSignal($config->project_root.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR .'saqle-dev'.DIRECTORY_SEPARATOR.'reload.version'
         );
     }

     //Start watching and rebuilding indefinitely.
     public function watch(BuildRunner $builder): never {

         $snapshot = $this->scan();

         $pending = false;
         $last_change = 0.0;

         $this->cli->line();
         $this->cli->info("Watching for file changes...");
         $this->cli->line();
         $this->cli->line("Press Ctrl+C to stop.");
         $this->cli->line();

         while(true){

             //detect new, modified and deleted files.
             $current = $this->scan();

             $changes = $this->diff($snapshot, $current);

             $snapshot = $current;

             if($changes !== []){

                 $pending = true;
                 $last_change = microtime(true);

                 foreach ($changes as $change){
                     $this->cli->info("[CHANGE] {$change}");
                 }
             }

             //Check whether an existing build has finished.
             if($builder->is_running()){

                 $result = $builder->poll();
                 
                 if($result !== null){

                     if($result === 0){

                         $this->cli->line("[BUILD] Build completed successfully.");

                         try {
                             $version = $this->reload_signal->publish();

                             $this->cli->info("[RELOAD] Published build version: {$version}");

                         } catch(Throwable $e) {
                             $this->cli->error("[RELOAD] ".$e->getMessage());
                         }
                     }else{
                         $this->cli->error("[ERROR] Build failed (exit code: {$result})");
                     }
                 }
             }

             //Wait until changes have settled before building.
             if($pending && !$builder->is_running() && (microtime(true) - $last_change) >= ($this->config->debounce / 1000)){

                 $pending = false;

                 $this->cli->line();
                 $this->cli->line("[BUILD] Running php saqle build...");
                 $this->cli->line();

                 try{
                     $builder->start();
                 }catch(Throwable $e){
                     $this->cli->error("[ERROR] ".$e->getMessage());
                 }

                 $this->cli->line();
             }

             usleep($this->config->poll_interval * 1000);
         }
     }

     /**
     * Build a snapshot of all eligible files.
     *
     * @return array<string, string>
     */
     private function scan(): array {

         $snapshot = [];

         $root = realpath($this->config->project_root);

         if($root === false){
             return $snapshot;
         }

         foreach($this->config->directories as $directory){

             $base = $directory === '.' ? $root : $root.DIRECTORY_SEPARATOR.$directory;

             $base = realpath($base);

             if($base === false || !$this->is_inside_root($base, $root) || $this->is_ignored_path($base, $root) || !is_dir($base)){
                 continue;
             }

             $iterator = new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS);

             $filter = new RecursiveCallbackFilterIterator(
                 $iterator,
                 function(SplFileInfo $file) use ($root): bool {

                     $path = $file->getPathname();

                     //do not follow symbolic links.
                     if($file->isLink()){
                         return false;
                     }

                     //Exclude configured paths and ignored directories.
                     if($this->is_ignored_path($path, $root)){
                         return false;
                     }

                     if($file->isDir()){
                         return true;
                     }

                     if(!$file->isFile()){
                         return false;
                     }

                     $extension = strtolower($file->getExtension());

                     return in_array($extension, $this->config->extensions, true);
                 }
             );

             $files = new RecursiveIteratorIterator($filter, RecursiveIteratorIterator::LEAVES_ONLY);

             foreach($files as $file){

                 $path = $file->getPathname();

                 $relative = ltrim(str_replace('\\', '/', substr($path, strlen($root))), '/');

                 $snapshot[$relative] = implode(':', [
                     $file->getMTime(),
                     $file->getSize(),
                     $file->getCTime()
                 ]);
             }
         }

         return $snapshot;
     }

     /**
     * Find new, modified and deleted files.
     *
     * @return array<int, string>
     */
     private function diff(array $previous, array $current): array {

         $changes = [];

         foreach($current as $file => $signature){

             if(!isset($previous[$file]) || $previous[$file] !== $signature){
                 $changes[] = $file;
             }
         }

         foreach($previous as $file => $signature){

             if(!isset($current[$file])){
                 $changes[] = $file.' (deleted)';
             }
         }

         return array_values(array_unique($changes));
     }

     private function is_ignored_directory(string $name): bool {
         return in_array(strtolower($name), array_map('strtolower', $this->config->ignored_directories), true);
     }

     /**
     * Check whether a path should be excluded from watching.
     *
     * Supports:
     * - Ignored directory names.
     * - Explicit file paths.
     * - Explicit directory paths and all their descendants.
     */
     private function is_ignored_path(string $path, string $root): bool {

         $relative = ltrim(str_replace('\\', '/', substr($path, strlen($root))), '/');

         $segments = array_filter(explode('/', $relative));

         //Check ignored directory names.
         foreach($segments as $segment){
             if($this->is_ignored_directory($segment)){
                 return true;
             }
         }

         //Check explicitly configured ignored paths.
         foreach($this->config->ignored_paths as $ignored_path){

             $ignored_path = trim(str_replace('\\', '/', $ignored_path), '/');

             if($ignored_path === ''){
                 continue;
             }

             if(PHP_OS_FAMILY === 'Windows'){
                 $relative_path = strtolower($relative);
                 $ignored_path = strtolower($ignored_path);
             }else{
                 $relative_path = $relative;
             }

             if($relative_path === $ignored_path || str_starts_with($relative_path, $ignored_path.'/')){
                 return true;
             }
         }

         return false;
     }

     private function is_inside_root(string $path, string $root): bool {

         $normalize = static function (string $value): string {

             $value = str_replace('\\', '/', $value);

             if(PHP_OS_FAMILY === 'Windows'){
                 $value = strtolower($value);
             }

             return rtrim($value, '/') . '/';
         };

         return str_starts_with($normalize($path), $normalize($root));
     }
}
