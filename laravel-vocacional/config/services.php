<?php

return [

    'vocational_ml' => [
        'url' => env('VOCATIONAL_ML_URL', 'http://127.0.0.1:8001'),
        'token' => env('VOCATIONAL_ML_TOKEN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Servicios de terceros
    |--------------------------------------------------------------------------
    |
    | Este archivo guarda las credenciales de servicios de terceros, como
    | Resend, Postmark y AWS. Es la ubicación convencional donde los paquetes
    | pueden encontrar las credenciales de los distintos servicios.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
