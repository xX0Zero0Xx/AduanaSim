<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Gemini API Key
    |--------------------------------------------------------------------------
    |
    | The OpenAI-compatible SDK client authenticates to Gemini using this key.
    */

    'api_key' => env('GEMINI_API_KEY'),
    'base_uri' => rtrim(
        (string) (env('GEMINI_BASE_URL') ?: 'https://generativelanguage.googleapis.com/v1beta/openai/'),
        '/',
    ),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout
    |--------------------------------------------------------------------------
    |
    | The timeout may be used to specify the maximum number of seconds to wait
    | for a response. By default, the client will time out after 30 seconds.
    */

    'request_timeout' => env('GEMINI_REQUEST_TIMEOUT', 30),
];
