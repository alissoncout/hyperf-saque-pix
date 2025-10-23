<?php

declare(strict_types=1);

use function Hyperf\Support\env;

return [
    'default' => [
        'host' => env('MAIL_HOST', 'mailhog'),
        'port' => (int) env('MAIL_PORT', 1025),
        'mail_from' => [
            'address' => env('MAIL_FROM_ADDRESS', 'noreply@bank.com'),
            'name' => env('MAIL_FROM_NAME', 'Bank Test'),
        ],
    ],
];