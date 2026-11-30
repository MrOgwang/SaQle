<?php

namespace SaQle\Session\Providers;

use SaQle\Core\Config\Config;
use SaQle\Core\Services\Providers\ServiceProvider;

final class SessionProvider extends ServiceProvider {
     public function register(): void {
         
         $handler = config('session.handlers.default');

         if($handler !== "file"){
             $handler_class = config('session.handlers.enabled')[$handler] ?? null;
             ini_set('session.save_handler', 'user');
             session_set_save_handler(new $handler_class(), true);
         }
         
         //Session lifetime
         ini_set('session.gc_maxlifetime', config('session.lifetime'));

         //Garbage collection
         ini_set('session.gc_probability', config('session.gc.probability'));
         ini_set('session.gc_divisor', config('session.gc.divisor'));

         //Cookie configuration
         ini_set('session.name', config('session.cookie.name'));
         ini_set('session.cookie_domain', config('session.cookie.domain'));
         ini_set('session.cookie_path', config('session.cookie.path'));
         ini_set('session.cookie_lifetime', config('session.cookie.lifetime'));
         ini_set('session.cookie_secure', config('session.cookie.secure'));
         ini_set('session.cookie_httponly', config('session.cookie.httponly'));
         ini_set('session.cookie_samesite', config('session.cookie.samesite'));

         //Session security
         ini_set('session.use_strict_mode', config('session.strict_mode'));
     }
}


