<?php

declare(strict_types=1);

namespace SaQle\Build\Commands;

use InvalidArgumentException;
use SaQle\Console\{Command, CommandContext};
use SaQle\Console\Signature\Signature;
use SaQle\DevServer\DevServer;

class Dev extends Command {

     public function signature(): Signature {
         return Signature::make()
         ->option(
             name: 'host',
             default: 'localhost',
             shortcut: 'H',
             description: 'Public hostname used to access the development server.'
         )
         ->option(
             name: 'port',
             default: 8000,
             shortcut: 'P',
             description: 'Port on which the development server will listen.'
         );
     }

     public function handle(CommandContext $context): int {

         $host = trim((string)$context->option('host', 'localhost'));

         $port = filter_var(
             $context->option('port', 8000),
             FILTER_VALIDATE_INT,
             [
                 'options' => [
                    'min_range' => 1,
                    'max_range' => 65535
                 ]
             ]
         );

         if($host === ''){
             throw new InvalidArgumentException('The development server hostname cannot be empty.');
         }

         if($port === false){
             throw new InvalidArgumentException('The development server port must be between 1 and 65535.');
         }

         $server = new DevServer(getcwd(), '127.0.0.1', $port, $host);

         return $server->run();
     }
}
