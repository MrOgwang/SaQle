<?php

namespace SaQle\App;

use Closure;

final class ConsoleAppBuilder extends AppBuilder {

     public function commands(Closure $callback): self {

         $builder = new CommandsBuilder();

         $callback($builder);

         $this->setup->commands = $builder->get();

         return $this;
     }
     
}