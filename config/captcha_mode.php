<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Captcha Mode Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration allows you to switch between offline and online
    | captcha modes for login and register forms.
    |
    | Supported modes:
    | - 'offline': Uses local captcha (math or image based on mews/captcha)
    | - 'online': Uses Google reCAPTCHA v2
    |
    | You can change this value in your .env file:
    | CAPTCHA_MODE=offline
    | or
    | CAPTCHA_MODE=online
    |
    */

    'mode' => env('CAPTCHA_MODE', 'offline'),

    /*
    |--------------------------------------------------------------------------
    | Enabled On Forms
    |--------------------------------------------------------------------------
    |
    | Specify which forms should have captcha enabled.
    | Available options: 'login', 'register'
    |
    | Example: ['login', 'register'] - enables captcha on both forms
    | Example: ['login'] - enables captcha only on login form
    |
    */

    'enabled_on' => [
        'login',
        'register',
    ],
];
