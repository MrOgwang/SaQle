<?php
namespace SaQle\Core\Services\Providers;

use SaQle\Orm\Connection\{
     Connection,
     ConnectionConfig
};
use SaQle\Http\Request\Request;
use SaQle\Log\FileLogger;
use SaQle\Core\Registries\{
     EventRegistry,
     LoginStrategyRegistry
};
use SaQle\Core\Events\EventBus;
use SaQle\Routing\Canonical\CanonicalUrlPolicy;
use SaQle\Routing\Canonical\TrailingSlashPolicy;
use SaQle\Auth\Interfaces\StrategyRegistryInterface;
use SaQle\Auth\Identity\User\Interfaces\UserIDResolverInterface;
use SaQle\Auth\Identity\User\Factories\UserIDResolverFactory;
use SaQle\Core\Components\Renderer;

class FrameworkDIProvider extends ServiceProvider {
     public function register(): void {

         $this->app->container->singleton(UserIDResolverInterface::class, function($c){
             return UserIDResolverFactory::make();
         });

         $this->app->container->singleton(Request::class, function($c){
             return Request::init();
         });

         $this->app->container->singleton('request', function($c){
             return Request::init();
         });

         $this->app->container->singleton('__renderer', function($c){
             return new Renderer($c->resolve('request'));
         });

         $this->app->container->bind(ConnectionConfig::class, function($c, ...$connection_params){
             return new ConnectionConfig(...$connection_params);
         });

         $this->app->container->bind(Connection::class, function($c, ...$connection_params){
             return Connection::make($c->resolve(ConnectionConfig::class, $connection_params));
         });

         $this->app->container->bind(FileLogger::class, function($c, $path, $mode){
             return new FileLogger(file_path: $path, file_mode: $mode);
         });

         $this->app->container->bind(EventRegistry::class, fn () => $this->app->events);

         $this->app->container->bind(EventBus::class, fn () =>
             new EventBus($this->app->container->resolve(EventRegistry::class))
         );

         $this->app->container->bind(CanonicalUrlPolicy::class, function(){
             return new TrailingSlashPolicy();
         });

         $this->app->container->singleton(
             StrategyRegistryInterface::class,
             LoginStrategyRegistry::class
         );

     }
}

