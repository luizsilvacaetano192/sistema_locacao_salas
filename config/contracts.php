<?php

declare(strict_types=1);

return [
    'libreoffice_binary' => env('CONTRACT_LIBREOFFICE_BINARY', 'libreoffice'),
    'template_disk' => env('CONTRACT_TEMPLATE_DISK', 'local'),
    'document_disk' => env('CONTRACT_DOCUMENT_DISK', 'local'),
    'allowed_template_extensions' => ['docx'],
    'allowed_signed_extensions' => ['pdf'],
    'placeholders' => [
        'CLIENT_NAME', 'CLIENT_CPF', 'CLIENT_EMAIL', 'CLIENT_PHONE', 'CLIENT_ADDRESS', 'CLINIC_NAME',
        'ROOM_NAME', 'BOOKING_START', 'BOOKING_END', 'BOOKING_DATES', 'TOTAL_AMOUNT', 'CONTRACT_NUMBER', 'CURRENT_DATE',
    ],
];
