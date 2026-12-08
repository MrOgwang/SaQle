<?php
namespace SaQle\Auth\Providers;

use SaQle\Core\Services\Providers\ServiceProvider;
use SaQle\Auth\Authorization\Guards\{
     Authenticated,
     SuperAdmin
};
use SaQle\Auth\Middleware\{
     AuthenticationMiddleware,
     AuthorizationMiddleware,
     GuestOnlyMiddleware
};

class PlatformAuthorizationProvider extends ServiceProvider {
     public function register(): void {

         //register platform auth guards
         $this->app->guards->add('__authenticated__', Authenticated::class);
         $this->app->guards->add('__super_admin__', SuperAdmin::class);

         //register platform middleware
         $this->app->middleware->http('__authentication__', AuthenticationMiddleware::class)->local();
         $this->app->middleware->http('__authorization__', AuthorizationMiddleware::class)->local();
         $this->app->middleware->http('__guestonly__', GuestOnlyMiddleware::class, false)->web()->local();

     } 
}
?>
