<?php

return [

    /*
    |--------------------------------------------------------------------------
    | External system URLs (hosted separately)
    |--------------------------------------------------------------------------
    |
    | API tokens must come from the environment. Do not commit real tokens.
    | Rotate any token that was previously checked into source control.
    |
    */

    'hr_url' => env('PORTAL_HR_URL', 'http://172.12.26.144:8090'),

    'hr_api_url' => env('PORTAL_HR_API_URL') ?: env('PORTAL_HR_URL', 'http://172.12.26.144:8090'),

    'hr_api_token' => env('PORTAL_HR_API_TOKEN'),

    'finance_url' => env('PORTAL_FINANCE_URL', 'http://172.12.26.144:8890'),

    'finance_api_url' => env('PORTAL_FINANCE_API_URL') ?: env('PORTAL_FINANCE_URL', 'http://172.12.26.144:8890'),

    'finance_api_token' => env('PORTAL_FINANCE_API_TOKEN'),

    'assets_url' => env('PORTAL_ASSETS_URL', 'http://172.12.26.144:8020'),

    'assets_api_url' => env('PORTAL_ASSETS_API_URL') ?: env('PORTAL_ASSETS_URL', 'http://172.12.26.144:8020'),

    'assets_api_token' => env('PORTAL_ASSETS_API_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Inquiry system entry (this Laravel app)
    |--------------------------------------------------------------------------
    */

    'inquiry_route' => env('PORTAL_INQUIRY_ROUTE', 'login.form'),

];
