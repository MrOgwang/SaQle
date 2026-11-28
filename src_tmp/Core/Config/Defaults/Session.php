<?php

use SaQle\Session\SessionHandler;

return [

    /*
    *-------------------------------------------
    * SESSION HANDLER
    *--------------------------------------------
    * Defines the mechanism used to store and retrieve session data.
    * By default, PHP uses file-based session storage.
    */
    'handler' => SessionHandler::class,

    /*
    *---------------------------------------------------
    * SESSION LIFETIME
    *---------------------------------------------------
    * Maximum lifetime of server-side session data in seconds.
    * Defaults to 1440 seconds (24 minutes).
    */
    'lifetime' => 1440,

    /*
    *--------------------------------------------------
    * SESSION COOKIE
    *--------------------------------------------------
    */
    'cookie' => [
        'name' => 'SAQLE_SESSION',
        'domain' => null,
        'path' => '/',
        'secure' => null,
        'httponly' => true,
        'samesite' => 'Lax',
        /*
         * Cookie lifetime in seconds.
         * 0 means the cookie expires when the browser closes.
         */
        'lifetime' => 0,
    ],

    /*
    *--------------------------------------------------------------------------
    * SESSION GARBAGE COLLECTION
    *--------------------------------------------------------------------------
    *
    * Controls how frequently expired session data is cleaned up.
    *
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