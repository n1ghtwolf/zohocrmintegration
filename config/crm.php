<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default CRM Provider
    |--------------------------------------------------------------------------
    |
    | This option controls the default CRM provider that will be used when
    | creating deals and accounts. You may set this to any of the providers
    | defined in the "providers" array below.
    |
    */

    'default' => env('CRM_PROVIDER', 'zoho'),

    /*
    |--------------------------------------------------------------------------
    | CRM Providers
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many CRM providers as you wish. Each provider
    | has its own set of credentials and API endpoints.
    |
    */

    'providers' => [

        'zoho' => [
            'client_id' => env('ZOHO_CLIENT_ID'),
            'client_secret' => env('ZOHO_CLIENT_SECRET'),
            'redirect_uri' => env('ZOHO_REDIRECT_URI'),
            'api_domain' => env('ZOHO_API_DOMAIN', 'https://www.zohoapis.com'),
            'accounts_url' => env('ZOHO_ACCOUNTS_URL', 'https://accounts.zoho.com'),
            'scopes' => 'ZohoCRM.modules.ALL',
        ],

    ],

];
