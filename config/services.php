<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    // Microservicio de IA de SATDE (Python: modelo, SHAP y DiCE)
    'satde_ia' => [
        'url' => env('SATDE_IA_URL', 'http://127.0.0.1:5001'),
        'clave' => env('SATDE_IA_CLAVE'),
        'timeout' => env('SATDE_IA_TIMEOUT', 300),
    ],

    // Modelo de lenguaje local para los planes de intervención
    'ollama' => [
        'url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),
        'modelo' => env('OLLAMA_MODELO', 'qwen2.5:3b'),
        'timeout' => env('OLLAMA_TIMEOUT', 180),
    ],

];
