<?php
namespace SaQle\Auth\Providers;

use SaQle\Core\Services\Providers\ServiceProvider;
use SaQle\Auth\Authorization\Guards\{
     Authenticated,
     SuperAdmin
};

class PlatformAuthorizationProvider extends ServiceProvider {
     public function register(): void {

         //register platform auth guards
         $this->app->guards->add('__authenticated__', Authenticated::class);
         $this->app->guards->add('__super_admin__', SuperAdmin::class);

         //register platform middleware
         $this->app->middleware->add('__authentication__', AuthenticationMiddleware::class, false);
         $this->app->middleware->add('__authorization__', AuthorizationMiddleware::class, false);
         $this->app->middleware->add('__guestonly__', GuestOnlyMiddleware::class, false, false);

     }
}
?>
