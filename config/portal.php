<?php

return [

    /*
    |--------------------------------------------------------------------------
    | External system URLs (hosted separately)
    |--------------------------------------------------------------------------
    */

    'hr_url' => env('PORTAL_HR_URL', 'http://172.12.26.144:8090'),

    'hr_api_url' => env('PORTAL_HR_API_URL', env('PORTAL_HR_URL', 'http://172.12.26.144:8090')),

    'hr_api_token' => env('PORTAL_HR_API_TOKEN', 'c4f8a1e67b2d90c35a7e14f8b6d03c9e2a5f7b81d4c6e08a3f2b5d7c9e1a4f60'),

    'finance_url' => env('PORTAL_FINANCE_URL', 'http://172.12.26.144:8890'),

    'finance_api_url' => env('PORTAL_FINANCE_API_URL', env('PORTAL_FINANCE_URL', 'http://172.12.26.144:8890')),

    'finance_api_token' => env('PORTAL_FINANCE_API_TOKEN', 'e8b1c4a79d2f60c35a7e14b8d6f03c9e2a5f7b81c4d6e08a3f2b5d7c9e1a4b71'),

    'assets_url' => env('PORTAL_ASSETS_URL', 'http://172.12.26.144:8020'),

    'assets_api_url' => env('PORTAL_ASSETS_API_URL', env('PORTAL_ASSETS_URL', 'http://172.12.26.144:8020')),

    'assets_api_token' => env('PORTAL_ASSETS_API_TOKEN', 'f9c2d5b80e3a71d46b8f25c9e7a14d0f3b6a8c92d5e7f19b4a3c6e8d0f2b5c82'),

    /*
    |--------------------------------------------------------------------------
    | Inquiry system entry (this Laravel app)
    |--------------------------------------------------------------------------
    */

    'inquiry_route' => env('PORTAL_INQUIRY_ROUTE', 'login.form'),

];
