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
         'login'  => null,
         'logout' => null,
         'home'   => null,
         'guest'  => null
     ],

 	 /**
 	  * ------------------------------------------------------------
 	  * PASSWORDS HASHING
 	  * -----------------------------------------------------------
 	  * */
 	 'passwords' => [
 	 	 'default' => [
 	 	 	 'algorithm' => PASSWORD_ARGON2ID,
		     'options' => [
		         'memory_cost' => 65536,
		         'time_cost' => 4,
		         'threads' => 2,
		     ],
 	 	 ]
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
 ]
?>