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