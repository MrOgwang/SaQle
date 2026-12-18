<?php
/**
 * This file is part of SaQle framework.
 * 
 * (c) 2018 SaQle
 * 
 * For the full copyright and license information, please view the LICENSE file
 * that was ditributed with the source code
 * */

/**
 * The default authentication provider is provided so that 
 * a project can have authentication enabled as soon as the framework
 * is installed
 * 
 * @pacakge SaQle
 * @author  Wycliffe Omondi Otieno <wycliffomondiotieno@gmail.com>
 * */
namespace SaQle\Core\Services\Providers;

use SaQle\Auth\Interfaces\{
     StrategyRegistryInterface,
     HashServiceInterface
};
use SaQle\Auth\Identity\Tenant\Interfaces\TenantProviderInterface;
use SaQle\Auth\Identity\User\Interfaces\UserProviderInterface;
use SaQle\Auth\Strategies\{
     PasswordLoginStrategy,
     MagicLinkLoginStrategy,
     GoogleLoginStrategy
};
use SaQle\Core\Services\Providers\ServiceProvider;
use SaQle\Auth\Identity\User\Providers\PlatformUserProvider;
use SaQle\Auth\Services\PasswordHashService;
use SaQle\Auth\Otp\{
     OtpManager,
     OtpConfig,
     OtpGenerator,
     OtpHasher,
     OtpRepository,
     OtpRateLimiter
};
use SaQle\Auth\Otp\Interfaces\{
     OtpRateLimiterInterface,
     OtpRepositoryInterface
};

class AuthenticationProvider extends ServiceProvider {
     public function register(): void {

         //register password hashing
         $this->app->container->singleton(HashServiceInterface::class, function(){
             return new PasswordHashService();
         });

         $this->app->container->singleton(UserProviderInterface::class, function($c){
              return $c->resolve(config('auth.users.provider'));
         });

         $this->app->container->singleton(OtpRepositoryInterface::class, function($c){
              return new OtpRepository();
         });

         $this->app->container->singleton(OtpRateLimiterInterface::class, function($c){
              return new OtpRateLimiter();
         });

         $this->app->container->singleton(OtpConfig::class, function($c){
             return new OtpConfig(
                 enabled: config('auth.otp.enabled') ?? false,
                 length:  config('auth.otp.length') ?? 6,
                 expires_in: config('auth.otp.expires_in') ?? 300,
                 max_attempts: config('auth.otp.max_attempts') ?? 5,
                 resend_cooldown: config('auth.otp.resend_cooldown') ?? 60,
                 max_resends: config('auth.otp.max_resends') ?? 3,
                 hash_key: config('auth.otp.hash_key') ?? ''
             );
         });

         $this->app->container->singleton(OtpManager::class, function($c){
             return new OtpManager(
                 $c->resolve(OtpConfig::class),
                 $c->resolve(OtpGenerator::class),
                 $c->resolve(OtpHasher::class),
                 $c->resolve(OtpRepositoryInterface::class),
                 $c->resolve(OtpRateLimiterInterface::class)
             );
         });

         //register tenant provider
         $this->app->container->singleton(TenantProviderInterface::class, function(){
             $provider = config('tenancy.tenant.provider');
             return new $provider();
         });

         //register log in strategies
         $registry = $this->app->container->resolve(StrategyRegistryInterface::class);

         $strategies = config('auth.strategies.enabled', ['password']);

         foreach($strategies as $s){

             $strategy_class = match($s){
                 'password' => PasswordLoginStrategy::class,
                 'google'   => GoogleLoginStrategy::class,
                 'link'     => MagicLinkLoginStrategy::class
             };

             $registry->add($s, $this->app->container->resolve($strategy_class));
         }
     }
}

