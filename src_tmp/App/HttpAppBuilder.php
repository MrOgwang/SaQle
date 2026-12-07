<?php

namespace SaQle\App;

use Closure;
use SaQle\Middleware\Config\AbstractMiddlewareConfig;

final class HttpAppBuilder extends AppBuilder {

     public function cors(Closure $callback): self {

         $builder = new CorsBuilder();

         $callback($builder);

         $this->setup->cors = $builder->to_array();

         return $this;
     }

}