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

    'assets_url' => env('PORTAL_ASSETS_URL', 'http://172.12.26.144:8020'),

    /*
    |--------------------------------------------------------------------------
    | Inquiry system entry (this Laravel app)
    |--------------------------------------------------------------------------
    */

    'inquiry_route' => env('PORTAL_INQUIRY_ROUTE', 'login.form'),

];
