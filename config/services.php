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

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'qontak' => [
        'token' => env('QONTAK_TOKEN'),
        'base_url' => env('QONTAK_BASE_URL'),
    ],
    'ultramsg' => [
        'base_url' => env('ULTRAMSG_BASE_URL', 'https://api.ultramsg.com'),
        'instance_id' => env('ULTRAMSG_INSTANCE_ID'),
        'token' => env('ULTRAMSG_TOKEN'),
    ],

    // Service untuk kirim email como
    'como' => [
        'base_url' => env('COMO_BASE_URL'),
        'send_email_path' => env('COMO_SEND_EMAIL_PATH', '/api/v1/send/email_2'),
        'api_key' => env('COMO_API_KEY'),
        'from_email' => env('COMO_FROM_EMAIL', 'no-reply@ciputra-ins.co.id'),
        'template_name' => env('COMO_TEMPLATE_NAME', 'questionnaire_template'),
        'template_ver' => env('COMO_TEMPLATE_VER', 1),
        'subject_default' => env('COMO_SUBJECT_DEFAULT', 'Pengisian Questionnaire'),
        'company_name' => env('COMO_COMPANY_NAME', 'Asuransi Ciputra Indonesia'),

        // mapping: these keys will be used to fill p0..p5 in order (exactly 6 items).
        'body_params_order' => [
            'companyName',      // p0
            'subject',          // p1
            'questionnaireUrl', // p2
            'createdDate',      // p3
            'expiredDate',      // p4   <- this is the one template uses {{p4}}
            'companyName',      // p5
        ],
    ],

    'callback' => [
        'secret' => env('CALLBACK_SECRET')
    ],

    'broker_api' => [
        'create_questionnaire_url' => env('BROKER_API_CREATE_QUESTIONNAIRE_URL', ''),
    ],
    'frontend' => [
        'url' => env('FRONTEND_URL', ''), // buat normalisasi URL relatif
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
        'endpoint' => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta/models'),
    ],


];
