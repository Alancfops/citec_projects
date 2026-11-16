<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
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

    // "Entrar com a conta CESMAC" (SSO da instituição, OAuth2 com código de autorização, cliente público).
    // Sem client_id o botão some e a rota manda de volta para o login por email e senha.
    'sso_cesmac' => [
        'base_url' => env('SSO_CESMAC_BASE_URL', 'https://sso.cesmac.edu.br'),
        'client_id' => env('SSO_CESMAC_CLIENT_ID'),
        'redirect_uri' => env('SSO_CESMAC_REDIRECT_URI'),
        // O "iss" dos tokens (o issuer de /.well-known/openid-configuration), conferido no login.
        'issuer' => env('SSO_CESMAC_ISSUER', 'https://sso.citeccesmac.com.br'),
    ],

];
