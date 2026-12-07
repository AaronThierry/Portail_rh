<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'ollama' => [
        'url'   => env('OLLAMA_URL', 'http://localhost:11434'),
        'model' => env('OLLAMA_MODEL', 'llama3.2'),
    ],

    'groq' => [
        'api_key' => env('GROQ_API_KEY', ''),
        'model'   => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model'   => env('GEMINI_MODEL', 'gemini-2.0-flash'),
    ],

    'zavu' => [
        'api_key' => env('ZAVU_API_KEY', ''),
    ],

    'whatsapp' => [
        'enabled'              => env('WHATSAPP_ENABLED', false),
        'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '226'),
    ],

    'sms' => [
        'enabled'              => env('SMS_ENABLED', false),
        'provider'             => env('SMS_PROVIDER', 'ikoddi'),
        'default_country_code' => env('SMS_DEFAULT_COUNTRY_CODE', '226'),
    ],

    'ikoddi' => [
        'api_key'         => env('IKODDI_API_KEY', ''),
        'organization_id' => env('IKODDI_ORGANIZATION_ID', ''),
        'sender_id'       => env('IKODDI_SENDER_ID', 'Ikoddi'),
    ],

    'orange_sms' => [
        'client_id'      => env('ORANGE_SMS_CLIENT_ID', ''),
        'client_secret'  => env('ORANGE_SMS_CLIENT_SECRET', ''),
        'sender_address' => env('ORANGE_SMS_SENDER_ADDRESS', ''),
        'sender_name'    => env('ORANGE_SMS_SENDER_NAME', 'PortailRH'),
    ],

    'fcm' => [
        'project_id'  => env('FCM_PROJECT_ID', ''),
        'credentials' => env('FCM_CREDENTIALS_PATH', storage_path('app/firebase-service-account.json')),
    ],

    'web_push' => [
        'public_key'  => env('VAPID_PUBLIC_KEY', ''),
        'private_key' => env('VAPID_PRIVATE_KEY', ''),
        'subject'     => env('VAPID_SUBJECT', 'mailto:contact@portail-rh.com'),
    ],

];
