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
                /*'s3' => [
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
                ],*/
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