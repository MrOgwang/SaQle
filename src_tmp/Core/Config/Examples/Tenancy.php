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