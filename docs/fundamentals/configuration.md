# Configuration 

Every application is unique and has unique requirements. Configuration ensures our application works correctly in the environment that it is intended for.

## Environmental Configuration

It is important to have different configuration values depending on where your application is running. For instance, the database connection settings your application uses in development may not be the same as the ones used in production.

Environmental configurations are stored in `env` directory in the project root. In this directory, create subdirectories that reflect each environment where your application will run. Inside each subdirectory is a `.env` file that has your project environmental configuration values.

Consider the following structure: 

```text
App/
├── config/
├── env/
│   ├── development/
│   │   └── .env
│   ├── staging/
│   │   └── .env
│   ├── production/
│   │   └── .env
└── src/
    ├── Bootstrap/
    ├── Components/
    ├── Databases/
    └── Modules/
```

The `SaQle\Core\Support\Environment` has `Environment::DEVELOPMENT`, `Environment::TESTING`, `Environment::STAGING`, `Environment::PRODUCTION` and `Environment::TUNNEL` options.

The `.env.example` file in the project root contains sample environmental configuration keys. 

### Loading Environmental Configuration

In the `src\Bootstrap\App.php` file, set the current environment as shown:

```php
<?php

use SaQle\App\App;
use SaQle\Core\Support\Environment;

return 
App::http(dirname(__DIR__, 2))
->environment(Environment::DEVELOPMENT)
...; /*rest of app bootstrapping here*/ 
```

The correct environment file will then be searched for in the `env` directory and loaded into your application. An exception is thrown if this file is not found.

### Reading Environmental Configuration

You access your environmental configuration using the helper method `env` and passing in a string name, and an optional **default value**.

Consider this **env** file.

```env
DB_HOST=localhost
DB_USER_NAME=root
DB_PASSWORD=
DB_NAME=development
```
You get the configuration values like this:

```php
$db_host = env('db_host', 'localhost');
$db_user_name = env('db_user_name', 'root');
$db_password = env('db_password', '');
$db_name = env('db_name', 'development');
```

### Determining The Current Environment

The `SaQle\Core\Support\Environment` comes with methods that can help you determine the current environment. Use the `current()` method chained with any of `is_development()`, `is_staging()`, `is_tunnel()`, `is_testing()` and `is_production()` methods.

```php
use SaQle\Core\Support\Environment;

if(Environment::current()->is_staging()){
	 //the environment is staging
}
```

## File Configuration

These are settings defined in php files. All file configurations are stored in the `config` directory in the project root.  

### Creating Configuration

You can manually add a php file that returns an associative array in the `config` directory. 

Alternatively, you can use the `make:config` command by providing a file name to create a configuration file. Say we want to add **Payment** configurations to our project:

```text
php saqle make:config Payment
```

This creates a `Payment.php` file in the `config/` directory under the project root. Then add the relevant configuration keys and value to it.

Consider a sample `Payment.php` configuration file below:

```php
<?php
return [
     'environment' => env('PAYMENT_ENV', 'sandbox'),
     'merchant' => [
         'merchant_id' => env('PAYMENT_MERCHANT_ID', 'MERCH_123456'),
         'account_name' => 'SaQle Book Store',
         'country_code' => 'KE',
         'default_currency' => 'KES',
         'supported_currencies' => ['KES', 'USD'],
         'merchant_category_code' => '5999',
     ]
     //other payment configurations here
];

```

### Reading Configuration

Use the `config` helper method to get a configuration value. Pass in a config key and a default value. Let's read some values from our `Payment` configuration above.

```php
$country_code = config('payment.merchant.country_code', 'KES');
$environment  = config('payment.environment');
```

Notice that the config key is namespaced by the lowercase name of the file. This is to ensure that configuration keys with similar names do not conflict when defined in different files.

If you don't pass in any arguments to the `config` method, it returns an instance of the entire config object.

```php
$config = config();
```

You can then access individual values using the `get` or `get_or_fail` methods on the config object. The `get` method accepts a default value argument, while the `get_or_fail` method does not, and will throw an `InvalidArgumentException` exception if the provided key is not found.

```php
$config = config();

$country_code = $config->get('payment.merchant.country_code', 'KES');
$environment  = $config->get_or_fail('payment.environment');
```

### Setting Configuration

Use the `set` method of the **config** object to set the value of a configuration key or add a new key to the configuration object. It takes the name of the confuguration and the value to assign to it.

```php 
$config = config();

//change environment from sandbox to production
$config->set('payment.environment', 'production'); 

//create an entirely new configuration in the payment namespace.
$config->set('payment.newkey', 'somevalue'); 
```

### Check If Configuration Exists

To confirm whether a configuration exists, use the `has` method of the **config** object by passing it the key name. This returns a bool `false` or `true` depending on the configuration exists or not.

```php
if(config()->has('payment.merchant.merchant_id')){
     //do something
}
```

### Get All Configurations

The `all` method of the **config** object returns an associative array of all the currently existing configuration keys and their values.

```php
$configurations = config()->all();
```

Use the `namespace` method by providing a string namespace to get all the configurations defined in a particular file. For example, to get all payment configurations:

```php
$payment_configurations = config()->namespace('payment');
```

### Merge Configurations

Use the `merge` method of the **config** object to merge an array of configurations with the currently existing ones. 

```php
$runtime_configuarions = [
     'runtime.favorites.movie' => 'First Blood',
     'runtime.favorites.actor' => 'Sylvester Stallone'
];
config()->merge($runtime_configuarions);
```

::: tip
The **$runtime_configurations** above can as well be presented as follows:
```php
$runtime_configurations = [
    'runtime' => [
        'favorites' => [
            'movie' => 'First Blood',
            'actor' => 'Sylvester Stallone'
        ]
    ]
]
```
:::

::: tip
The **config** methods `merge` and `set` are used not only to add new configuration items during runtime, but also to override the values of previosly defined ones.
:::

### Temporary Overrides

Sometimes during runtime you want to override some configuration values temporarily for specific processes of your application, and thereafter revert to the original values.

The `push` and `pop` methods allow you to do just this.

Consider our `payment` configurations loaded from the file `Payment.php`.

```php
<?php
return [
     'environment' => env('PAYMENT_ENV', 'sandbox'),
     'merchant' => [
         'id' => env('PAYMENT_MERCHANT_ID', 'MERCH_123456'),
         'account_name' => 'SaQle Book Store',
         'country_code' => 'KE',
         'default_currency' => 'KES',
         'supported_currencies' => ['KES', 'USD', 'GB'],
         'category_code' => '5999',
     ]
     //other payment configurations here
];

```

Say I want to temporarily change the account details for specific part of my application and go back to the original account name.

```php

config()->push([
      'payment.merchant.account_name' => 'SaQle Overseas Store',
      'payment.merchant.counry_code' => 'GB',
      'payment.merchant.default_currency' => 'GBP',
      'payment.merchant.category_code' => '42300'
]);

//Do something here with updated account details.
$account_name = config('payment.merchant.account_name'); //SaQle Overseas Store

//revert to original account details
config()->pop();

$account_name = config('payment.merchant.account_name'); //SaQle Book Store
```

### Standard Configurations

SaQle comes with some configuration files already created for you. You can always add your own as per your application's reuirements.

```text
App/
├── config/
│   ├── App.php
│   ├── Auth.php
│   ├── Db.php
│   ├── Dir.php
│   ├── Error.php
│   ├── Mail.php
│   ├── Model.php
│   ├── Queue.php
│   ├── Session.php
│   └── Tenancy.php
├── env/
└── src/
```

#### Application

General application settings contained in `App.php` file.

```php
<?php
return [
     /**
      * ------------------------------
      * APPLICATION NAME
      * ------------------------------
      * */
     'name' => env('APP_NAME'),

     /**
      * --------------------------------------------
      * SECRET CRYPTOGRAPHIC KEY
      * --------------------------------------------
      * Application's secret cryptographic key
      * This is used to sign component asset urls
      * */
     'key' => env('APP_KEY'),

     /**
      * ----------------------------------------------------
      * DOMAIN SETTINGS
      * ----------------------------------------------------
      * */
     'domain' => [
         /**
          * The canonical/root domain of the application.
          * Used for URL generation and redirects
          * */
         'root' => env('APP_ROOT_DOMAIN'),

         /**
          * Domains that represent the central application
          * */
         'hosts' => [],

         /**
          * Hostnames that should never be interpreted
          * as tenants
          * */
         'reserved_subdomains' => ['www']
     ],

 	 /**
      * --------------------------------------------------
      * MODULES
      * -------------------------------------------------
      * List of all the module classes installed in the project
      * */
 	 'modules' => [],

     /**
      * ------------------------------------------------
      * MEDIA SETTINGS
      * ------------------------------------------------
      * */
     'media' => [
         //media encryption keys and salts
         'encrypt' => [
             'url' => [
                  'key' => env('MEDIA_URL_ENCRYPT_KEY'),
                  'salt' => env('MEDIA_URL_ENCRYPT_SALT')
             ]
         ],

         //media storage drivers
         'storage' => [
            'default' => env('MEDIA_STORAGE_DRIVER'),
            'all'     => [
                'local' => [
                    'root'       => 'media',
                    'base_url'   => env('MEDIA_LOCAL_BASE_URL'),
                    'visibility' => 'private',
                ],
                's3' => [
                    'root'       => 'media', 
                    'base_url'   => env('MEDIA_S3_BASE_URL'),
                    'visibility' => 'private',
                    'key'        => env('AWS_ACCESS_KEY_ID'),
                    'secret'     => env('AWS_SECRET_ACCESS_KEY'),
                    'region'     => env('AWS_DEFAULT_REGION'),
                    'bucket'     => env('AWS_BUCKET'),
                    'endpoint'   => env('AWS_ENDPOINT')
                ],
                'sftp' => [
                    'root'       => '/uploads/media',
                    'base_url'   => env('MEDIA_SFTP_BASE_URL'),
                    'visibility' => 'private',
                    'host'       => env('SFTP_HOST'),
                    'username'   => env('SFTP_USERNAME'),
                    'password'   => env('SFTP_PASSWORD'),
                    'port'       => env('SFTP_PORT')
                ],
            ]
         ],

         //media location blueprints
         'blueprints' => [
             'users.avatars' => '/users/avatars/{{ user_id }}/'
         ]
     ],

     /**
      * -----------------------------------------------
      * ROUTE SETTINGS
      * -----------------------------------------------
      * */
     'routes' => [
         'api' => [
             'prefix' => '/api',
             'versions' => ['v1', 'v2']
         ]
     ],

     /**
      * ------------------------------------------
      * COMPONENT SETTINGS
      * ------------------------------------------
      * */
     'component' => [
         'template_ext' => 'html'
     ],

     /**
      * --------------------------------------------
      * PUBLIC ASSETS
      * --------------------------------------------
      * Configure the base URL and directories used to serve public assets.
      * Leave base_url empty to use the application's default URL.
      * */
    'assets' => [
        'base_url' => '',
        'directories' => [
            /*'css'    => 'assets/css',
            'js'     => 'assets/js',
            'images' => 'assets/images',*/
        ],
    ],

     /**
      * -------------------------------------------
      * SYSTEM SETTINGS
      * ------------------------------------------
      * */
     'system' => [
         'date_format' => 'd/m/Y',
         'time_format' => 'g:i A'
     ],

     /**
      * ----------------------------------------------
      * APPLICATION TIMEZONE
      * ---------------------------------------------
      * */
 	 'timezone' => env('APP_TIMEZONE'),

     /**
      * ---------------------------------------------
      * EMAIL SETTINGS
      * ---------------------------------------------
      * */
     'mail' => [
         'driver' => env('MAIL_MAILER'), //smtp, sendmail, mailgun
         'username' => env('MAIL_USERNAME'),
         'password' => env('MAIL_PASSWORD'),
         'host' => env('MAIL_HOST'),
         'port' => env('MAIL_PORT'),
         'sender_name' => env('MAIL_FROM_NAME'),
         'sender_address' => env('MAIL_FROM_ADDRESS'),
         'encryption' => env('MAIL_ENCRYPTION')
     ],

     /**
      * ----------------------------------------------------
      * QUEUE SETTINGS
      * ----------------------------------------------------
      * */
     'queue' => [
         'driver' => env('QUEUE_CONNECTION'),

         'default' => 'default',

         //map features to queue names
         'routing' => [
             'mail' => 'emails',
             'notifications' => 'notifications',
             'reports' => 'reports',
             'uploads' => 'uploads',
             'webhooks' => 'webhooks'
         ],

         //worker settings per queue
         'queues' => [
             'emails' => [
                 'priority' => 10,
                 'timeout' => 60,
                 'tries' => 3
             ],
             'notifications' => [
                 'priority' => 20,
                 'timeout' => 30,
                 'tries' => 5
             ],
             'reports' => [
                 'priority' => 1,
                 'timeout' => 300,
                 'tries' => 1
             ] 
         ]
     ],

     /**
      * -----------------------------------------------
      * ERROR SETTINGS
      * -----------------------------------------------
      * */
     'errors' => [
         /**
          * Controls which PHP errors are reported 
          * by the application
          * */
         'reporting' => E_ALL,

         /**
          * Whether errors and exceptions
          * should be displayed to users
          * */
         'display' => false,

         /**
          * Whether detailed diagnostic information
          * be exposed
          * */
         'debug' => env('APP_DEBUG'),

         /**
          * Whether errors should be logged and
          * where
          * */
         'logging' => [
             'enabled' => true,
             'default' => 'file',
             'channels' => [
                 'file' => [
                     'path' => env('LOG_PATH')
                 ]
             ]
         ]
     ],

     'default_admin' => [
         'enabled' => true,

         'module' => null,
         
         'authorization' => [
             /**
             * Global authorization guards.
             * Applied to all protected default admin resources.
             */
             'global' => '',

             //Resource-specific authorization guards.
             'resources' => [
                 //User::class => 'users.manage',
             ],

             //Optional action-specific authorization
             'actions' => [
                 //User::class => [
                 //     'view'   => 'users.view',
                 //     'create' => 'users.create',
                 //     'update' => 'users.update',
                 //     'delete' => 'users.delete',
                 // ],
             ]
         ],

         'middleware' => [
             //Middleware applied to all admin routes.
             'global' => [

             ],

             //Middleware applied to individual resources.
             'resources' => [
                 //User::class => [],
             ]
         ],

         'routes' => [
             //URL prefix for the default admin panel
             'prefix' => '_admin',

             //Prefix for generated route names
             'name_prefix' => 'admin'
         ]
     ]
];
?>
```

#### Authentication

Authentication and authorization settings contained in `Auth.php` file.

```php
<?php
use SaQle\Auth\Models\BaseUser;
use SaQle\Auth\Services\AuthenticationService;
use SaQle\Auth\Identity\User\Providers\DefaultUserProvider;
return [
    /*
    *------------------------------------------------
    * DEFAULT AUTHENTICATION STRATEGY
    *------------------------------------------------
    */
    'defaults' => [
        'strategy' => 'password',
    ],

    /*
    *-----------------------------------------
    * AUTHENTICATION STRATEGIES
    *-----------------------------------------
    */
    'strategies' => [
        'enabled' => [
            'password',
            'google',
            'link',
        ],
    ],

    /*
    *-------------------------------------------------
    * USER CONFIGURATION
    *-------------------------------------------------
    */
    'users' => [
        'model' => BaseUser::class,
        'provider' => DefaultUserProvider::class,
        'backend' => AuthenticationService::class,
    ],

    /*
    *-----------------------------------------------
    * AUTHENTICATION ROUTES
    *----------------------------------------------
    */
    'routes' => [
        'login' => null,
        'logout' => null,
        'home'   => null,
        'guest'  => null
    ],

    /*
    *---------------------------------------------
    * PASSWORD HASHING
    *---------------------------------------------
    */
    'passwords' => [
        'default' => [
            'algorithm' => PASSWORD_ARGON2ID,
            'options' => [
                'memory_cost' => 65536,
                'time_cost' => 4,
                'threads' => 2,
            ],
        ],
    ],

    /*
    *------------------------------------------------
    * PASSWORD RESET
    *-----------------------------------------------
    */
    'password_reset' => [
        'enabled' => true,
        'token_expiry' => 3600, //seconds
        'throttle' => 3600, //seconds
    ],

    /*
    *--------------------------------------------
    * ACCOUNT VERIFICATION
    *--------------------------------------------
    */
    'verification' => [
        'enabled' => false,
        'expiry' => 3600, //seconds
    ],

    /*
    *--------------------------------------------
    * REMEMBER ME
    *--------------------------------------------
    */
    'remember_me' => [
        'enabled' => true,
        'lifetime' => 2592000, //seconds
    ],

    /*
    *--------------------------------------------
    * TOKEN CONFIGURATION
    *-------------------------------------------
    */
    'tokens' => [
        'jwt' => [
            'secret' => env('JWT_SECRET'),
            'issuer' => env('JWT_ISSUER'),
            'audience' => env('JWT_AUDIENCE'),
            'algorithm' => 'HS256',
            'ttl' => env('JWT_TTL'), //seconds
            'leeway' => 0,
        ],
    ],

    /*
    *--------------------------------------------
    * AUTHENTICATION SECURITY
    *-------------------------------------------
    */
    'security' => [
        'login' => [
            'max_attempts' => 5,
            'lockout_duration' => 900, //seconds
        ],
    ]
];
?>
```

#### Database

Database settings contained in `Db.php` file.

```php
<?php
use SaQle\Orm\Database\SystemSchema;
return [
     /**
      * -----------------------------------------------
      * DB CONNECTIONS
      * -----------------------------------------------
      * */
     'connections' => [
         /*'default' => [ 
             'driver'    => env('DB_CONNECTION'), 
             'port'      => env('DB_PORT'), 
             'username'  => env('DB_USERNAME'), 
             'password'  => env('DB_PASSWORD'),
             'host'      => env('DB_HOST'),
             'databases' => [ 
                 'default' => [
                     'name' => env('DB_DATABASE'),
                     'schema' => ''
                 ],

                 'system' => [ 
                     'name' => env('DB_DATABASE').'_system',
                     'schema' => SystemSchema::class
                 ]
             ] 
         ],*/
     ],

     /**
      * -----------------------------------------
      * DATABASE TABLE SETTINGS
      * ----------------------------------------
      * */
     'table' => [
         /**
          * Default primary key type for your database tables.
          * Options [UUID, AUTO]
         **/
         'pk_type' => 'UUID',

         /**
          * Automatically adds an author, modifier and remover
          * fields to your models, hence tables,
          * without explicitly defining them.
          * */
         'with_user_audit' => true,

         /**
          * If with_user_adit is true, this is the name
          * of your author column.
          * */
         'author_column' => 'author_id',

         /**
          * If with_user_adit is true, this is the name
          * of your modifier column.
          * */
         'modifier_column' => 'modifier_id',

         /**
          * If with_user_adit is true, this is the name
          * of your remover column.
          * */
         'remover_column' => 'remover_id',

          /**
           * Automatically adds a created_at, modified_at and
           * removed_at fields to your models, hence your tables,
           * without explicitly defining them
           * */
         'with_timestamps' => true,

         /**
          * If with_timestamps is true, this is the name
          * of your created_at column.
          * */
         'created_at_column' => 'created_at',

         /**
          * If with_timestamps is true, this is the name
          * of your modified_at column.
          * */
         'modified_at_column' => 'modified_at',

         /**
          * If with_timestamps is true, this is the name
          * of your removed_at column.
          * */
         'removed_at_column' => 'removed_at',

         /**
          * Turns on soft deletes on your tables and 
          * automatically adds an is_removed field to your
          * models, hence tables without explicitly defining it.
          * */
         'with_soft_delete' => true,

         /**
          * If with_soft_delete is true, this is the name
          * of the column that tracks deleted rows.
          * */
         'is_removed_column' => 'is_removed',

         /**
          * What happens when duplicates are encountered 
          * during insert or update operations.
          * 
          * ABORT_WITH_ERROR
          * Abort the insert or update operation and throw an exception
          * 
          * INSERT_MINUS_DUPLICATE
          * Insert or update only the data that is not duplicating
          * 
          * UPDATE_ON_DUPLICATE
          * Update the record that is already existing 
          * with incoming values and return the updated version.
          * 
          * RETURN_EXISTING - 
          * Return existing record(s) as is,
          * Alongside newly added ones if multiple records are being inserted
          * 
          * Defaults to ABORT_WITH_ERROR
          * 
          * */ 
         'action_on_duplicate' => 'ABORT_WITH_ERROR'

     ]
];
?>
```

#### Session

Session settings contained in `Session.php` file.

```php
<?php
use SaQle\Session\Handlers\DbSessionHandler;
return [
    /*
    *-------------------------------------------
    * SESSION HANDLERS
    *--------------------------------------------
    * Defines the mechanism used to store and retrieve session data.
    * By default, PHP uses file-based session storage.
    */
    'handlers' => [
         'default' => env('SESSION_DRIVER'),
         'enabled' => [
             'file' => '',
             'db' => DbSessionHandler::class
         ]
    ],

    /*
    *---------------------------------------------------
    * SESSION LIFETIME
    *---------------------------------------------------
    * Maximum lifetime of server-side session data in seconds.
    * Defaults to 1440 seconds (24 minutes).
    */
    'lifetime' => env('SESSION_LIFETIME'),

    /*
    *--------------------------------------------------
    * SESSION COOKIE
    *--------------------------------------------------
    */
    'cookie' => [
        'name' => 'SAQLE_SESSION',
        'domain' => env('SESSION_DOMAIN'),
        'path' => '/',
        'secure' => env('SESSION_SECURE_COOKIE'),
        'httponly' => true,
        'samesite' => 'Lax',
        /*
         * Cookie lifetime in seconds.
         * 0 means the cookie expires when the browser closes.
         */
        'lifetime' => env('SESSION_COOKIE_LIFETIME'),
    ],

    /*
    *--------------------------------------------------------------------------
    * SESSION GARBAGE COLLECTION
    *--------------------------------------------------------------------------
    * Controls how frequently expired session data is cleaned up.
    */
    'gc' => [
        'probability' => 1,
        'divisor' => 100,
    ],

    /*
    *--------------------------------------------------------------------------
    * SESSION SECURITY
    *--------------------------------------------------------------------------
    */
    'strict_mode' => true,
];
?>
```

#### Tenancy

Multitenancy settings contained in `Tenancy.php` file.

```php
<?php
use SaQle\Auth\Models\BaseTenant;
use SaQle\Auth\Identity\Tenant\Providers\DefaultTenantProvider;
return [
     /**
      * -----------------------------------------------------
      * MULTITENANCY
      * ----------------------------------------------------
      * Enable or disable multitenancy for the
      * application
      * */
     'enabled' => env('TENANCY_ENABLED'),

     /**
      * ------------------------------------------------
      * TENANT IDENTIFICATION
      * ------------------------------------------------
      * Resolvers are executed in ascending priority order. 
      * The first resolver that returns a non-null value wins.
      * */
     'resolvers' => [

         /**
          * Get tenant id from the logged in user object
          * */
         [
             'resolver' => 'user',
             'enabled'  => true,
             'key'      => 'tenant_id',
             'priority' => 1
         ],

         /**
          * Get tenant id from request header
          * */
         [
             'resolver' => 'header',
             'enabled'  => false,
             'key'      => 'X-Tenant',
             'priority' => 2
         ],

         /**
          * Get tenant id from url subdomain
          * 
          * Example: tenant.yoursite.com
          * */
         [
             'resolver' => 'subdomain',
             'enabled'  => false,
             'key'      => '',
             'priority' => 4
         ],

         /**
          * Get tenant id from url path
          * 
          * Example: yoursite.com/:tenant/...
          * */
         [
             'resolver' => 'path',
             'enabled'  => false,
             'key'      => 'tenant',
             'priority' => 3
         ],

         /**
          * Get tenant id from session
          * 
          * */
         [
             'resolver' => 'session',
             'enabled'  => true,
             'key'      => 'tenant_id',
             'priority' => 5
         ]
     ],

     /**
      * ------------------------------------------------
      * TENANT SETTINGS
      * ------------------------------------------------
      * */
     'tenant' => [
         'model' => BaseTenant::class,
         'provider' => DefaultTenantProvider::class
     ],

     /**
      * ---------------------------------------------
      * TENANT CACHING
      * ----------------------------------------------
      * Cache resolved tenant id to avoid unnecessary
      * tenant resolution on subsequent requests.
      * */
     'cache' => [
         'enabled' => true,
         'store' => 'session',
     ],
];
?>
```