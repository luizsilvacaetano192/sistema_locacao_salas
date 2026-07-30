<?php

declare(strict_types=1);

return [
    'infinitepay' => [
        'base_url' => env('INFINITEPAY_BASE_URL', 'https://api.checkout.infinitepay.io'),
        'handle' => env('INFINITEPAY_HANDLE'),
        'webhook_secret' => env('INFINITEPAY_WEBHOOK_SECRET'),
    ],
    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v26.0'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'admin_phone' => env('WHATSAPP_ADMIN_PHONE'),
        'templates' => [
            'booking_created' => env('WHATSAPP_TEMPLATE_BOOKING_CREATED', 'booking_created_pt_br'),
            'booking_reminder' => env('WHATSAPP_TEMPLATE_BOOKING_REMINDER', 'booking_reminder_pt_br'),
            'booking_started' => env('WHATSAPP_TEMPLATE_BOOKING_STARTED', 'booking_started_pt_br'),
            'booking_finished' => env('WHATSAPP_TEMPLATE_BOOKING_FINISHED', 'booking_finished_pt_br'),
            'booking_cancelled' => env('WHATSAPP_TEMPLATE_BOOKING_CANCELLED', 'booking_cancelled_pt_br'),
            'admin_new_booking' => env('WHATSAPP_TEMPLATE_ADMIN_NEW_BOOKING', 'admin_new_booking_pt_br'),
            'contract_ready' => env('WHATSAPP_TEMPLATE_CONTRACT_READY', 'contract_ready_pt_br'),
        ],
    ],
    'govbr' => [
        'mode' => env('GOVBR_SIGNATURE_MODE', 'portal'),
        'portal_url' => env('GOVBR_SIGNATURE_PORTAL_URL', 'https://assinador.iti.br/assinatura/index.xhtml'),
        'api_enabled' => (bool) env('GOVBR_API_ENABLED', false),
        'api_base_url' => env('GOVBR_API_BASE_URL'),
        'client_id' => env('GOVBR_CLIENT_ID'),
        'client_secret' => env('GOVBR_CLIENT_SECRET'),
    ],
];
