# Middleware

Middleware allows you to inspect the requests coming into your application, filter, modify and sometimes reject them before they can be processed by your application's core. For instance, you may have a middleware that checks whether the user trying to access a resource or a page is authenticated, and if not, redirect them to the sign in page.

Every HTTP request travels through your application before a response is sent back to the client. SaQle allows you to intercept this journey in two directions: **inbound** and **outbound**.

<div style='display:flex'>
	 <img src="/images/middlewarelife.svg" alt="Middleware Lifecycle" width="300"/>
     <img src="/images/commandlife.svg" alt="Middleware Lifecycle" width="300"/>
</div>

While SaQle comes with some predefined middleware that a developer can use immediately, most applications end up needing custom middleware. 

::: tip
Middleware can be applied to both your http requests and console commands. All SaQle middleware are designed the same way, and what tells the framework to execute for either console or http requests is how you register these middleware. We will discuss middleware registration in shortly.
:::

## Defining Middleware

All developer defined middleware are located in the `Middleware` folder of your **Module**. Consider the following structure:

```text
App/
├── Config/
├── Public/
└── Src/
    ├── Bootstrap/
    ├── Databases/
    └── Modules/
        ├── Auth/
        │   ├── Components/
        │   ├── Middleware/
        │   ├── Validators/
        │   ├── Guards/
        │   └── Contracts/
        │
        ├── Billing/
        └── Inventory/
```

Lets create a simple middleware that redirects non secure requests to the secure equivalents. Use `make:middleware` command to create a new middleware class in the `Auth` module.

```text
php saqle make:middleware RequireHttpsMiddleware Auth
```

A `RequireHttpsMiddleware.php` class will be created inside the `Middleware` folder of the `Auth` module. The complete middleware implementation is as shown below.

```php
<?php
namespace App\Modules\Auth\Middleware;

use SaQle\Middleware\Interfaces\{
     InboundMiddlewareInterface,
     Pipeable
};
use SaQle\Http\Message\Message;

final class RequireHttpsMiddleware implements InboundMiddlewareInterface {

     private function is_secure() : bool {
         /**
          * Do a more robust check for production code, for instance
          * to accomodate reverse proxies and load balancers
          * */
         return(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
         (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] === '443');
     }

     public function inbound(Pipeable $request, ...$args) : Message {

         if($this->is_secure()){
             return Message::ok();
         }

         //Redirect HTTP requests to HTTPS.
         $https_url = 'https://'.$request->host().$request->uri();

         return Message::redirect($https_url);
     }
}
```

## Inbound Middleware

Inbound middleware executes as a request enters your application, before it reaches the intended target component.

It is commonly used to inspect requests, validate incoming data, authenticate users, enforce access restrictions, and prepare request-specific information.

Examples:
- Checking whether a request uses HTTPS.
- Authenticating the current user.
- Checking whether the application is in maintenance mode.
- Resolving the current tenant.

To make middleware execute during the **inbound** phase, the middleware must implement the `SaQle\Middleware\Interfaces\InboundMiddlewareInterface` interface and the `inbound` method.

```php
use SaQle\Middleware\Interfaces\InboundMiddlewareInterface;
use use SaQle\Middleware\Interfaces\Pipeable;
use SaQle\Http\Message\Message;

class SomeCustomMiddleware implements InboundMiddlewareInterface {
	 public function inbound(Pipeable $request, ...$args) : Message {
	 	 //process request
	 }
}
```

The `inbound` method takes in `Pipeable $request`, optional `$args` and returns a `Message` object.

## Outbound middleware

Outbound middleware executes as a response leaves your application, after the target component has handled the request.

It is commonly used to inspect, modify, or enrich the outgoing response before it reaches the client.

Examples:
- Adding security headers.
- Adding CORS headers.
- Recording response information in logs.
- Adding response metadata.
- Compressing response content.

To make middleware execute during the **outbound** phase, the middleware must implement the `SaQle\Middleware\Interfaces\OutboundMiddlewareInterface` interface and the `outbound` method.

```php
use SaQle\Middleware\Interfaces\InboundMiddlewareInterface;
use SaQle\Middleware\Interfaces\OutboundMiddlewareInterface;
use use SaQle\Middleware\Interfaces\Pipeable;
use SaQle\Http\Message\Message;

class SomeCustomMiddleware implements InboundMiddlewareInterface, OutboundMiddlewareInterface {
	 public function inbound(Pipeable $request, ...$args) : Message {
	 	 //executes in inbound phase
	 }

	 public function outbound(Pipeable $request, ?Pipeable $response = null, ...$args) : Message {
	 	 //executes in outbound phase
	 }
}
```

The `outbound` method takes in `Pipeable $request`, an optional `Pipeable $response`, optional `$args` and returns a `Message` object.

## Registering Middleware

There are three ways you can register your middleware:

### 1. Configuration Class

SaQle comes with a central middleware configuration file `MiddlewareConfig.php` in `Src\Bootstrap\Middleware` directory.

```php
<?php

namespace App\Bootstrap\Middleware;

use SaQle\Middleware\Config\AbstractMiddlewareConfig;
use SaQle\Http\Request\Middleware\CsrfMiddleware;
use SaQle\Auth\Middleware\AuthenticationMiddleware;

final class MiddlewareConfig extends AbstractMiddlewareConfig {

     public function global() : array {
         return [
         	 $this->http('csrf', CsrfMiddleware::class)->web()
         ];
     }

     public function local() : array {
         return [
         	 $this->http('authentication', AuthenticationMiddleware::class)
         ];
     }

     public function groups(): array {
         return [];
     }

     public function route_args() : array {
         return [];
     }
}

```

We will discuss middleware configuration further in the upcoming sections.

### 2. Service Providers

You can also register both your console and http middleware in a service provider.

```php
<?php
namespace App\Modules\Auth\Providers;

use SaQle\Core\Services\Providers\ServiceProvider;
use SaQle\Auth\Middleware\AuthenticationMiddleware;
use App\Modules\Auth\Middleware\SomeConsoleMiddleware;

class AuthorizationProvider extends ServiceProvider {
     public function register(): void {

         $this->app->middleware->http(
         	 'authentication', 
         	 AuthenticationMiddleware::class
         )->local();

         $this->app->middleware->console(
         	 'somemiddleware', 
         	 SomeConsoleMiddleware::class
         )->global();

     } 
}
?>
```

### 3. Module Definition

Modules can register their own middleware with the module definition class. Consider the `Auth` module definition file below:

```php
<?php

namespace App\Modules\Auth;

use SaQle\App\App;
use SaQle\Core\Modules\Module;
use SaQle\Auth\Middleware\AuthenticationMiddleware;
use App\Modules\Auth\Middleware\SomeConsoleMiddleware;

class Auth extends Module {  

	 public function register(App $app): void {

	 	 $app->middleware->http(
         	 'authentication', 
         	 AuthenticationMiddleware::class
         )->local();

         $app->middleware->console(
         	 'somemiddleware', 
         	 SomeConsoleMiddleware::class
         )->global();
     } 

}
```

## Global Middleware

These are middleware that run for all requests coming into your application or all the console commands registered for your application.

### In MiddlewareConfig

To specify that a middleware must run for all
requests or commands, register it with the `global` method of the configuration class.

```php
public function global() : array {
     return [
     	 $this->http('csrf', CsrfMiddleware::class)->web()
     ];
} 
```

To register global middleware that runs for all console commands:

```php
public function global() : array {
     return [
     	 $this->http('csrf', CsrfMiddleware::class)->web(),
     	 $this->console('somemiddleware', SomeConsoleMiddleware::class)
     ];
} 
```

### In Providers And Module Definitions

Call the `global` method of the **middleware definition** object to register a global middleware in a service provider or a module definition class.

```php
$app->middleware->http(
 	 'authentication', 
 	 AuthenticationMiddleware::class
)->global();

$app->middleware->console(
 	 'somemiddleware', 
 	 SomeConsoleMiddleware::class
)->global();
```

## Local Middleware

These are middleware that only run for specific requests coming into your application or specific commands registered with your application.

### In MiddlewareConfig

To specify that middleware will run just for select requests, register it with the `local` method of the configuration class.

```php
public function local() : array {
     return [
     	 $this->http('authentication', AuthenticationMiddleware::class)
     ];
} 
```

To register local middleware that runs for only specific console commands:

```php
public function local() : array {
     return [
     	 $this->console('somemiddleware', SomeConsoleMiddleware::class)
     ];
} 
```

### In Providers And Module Definitions

Call the `local` method of the **middleware definition** object to register a local middleware in a service provider or a module definition class.

```php
$app->middleware->http(
 	 'authentication', 
 	 AuthenticationMiddleware::class
)->local();

$app->middleware->console(
 	 'somemiddleware', 
 	 SomeConsoleMiddleware::class
)->local();
```

### Assigning To Routes

After registering local http middleware, you must explicitly assign it to a route. In your routes file:

```php
use SaQle\Routing\Router;

Router::get('/products', 'app.inventory.products')
->middleware(['authentication']);
```

### Assigning To Commands

After registering local console middleware, you must explicitly assign it to a command. In your service provider:

```php

$somecommand = new CommandDefinition(
     name: 'some.command',
     class: SomeConsoleCommand::class,
     middleware: ['somemiddleware']  
);

$this->app->commands->add($somecommand);
```



### Service Providers

### Modules
