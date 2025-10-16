<?php

return [
    /*
    |--------------------------------------------------------------------------
    | EventSauce Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for EventSauce event sourcing library
    |
    */

    'message_repository' => [
        'table' => 'domain_messages',
        'connection' => env('DB_CONNECTION', 'sqlite'),
    ],

    'message_outbox' => [
        'table' => 'message_outbox',
        'connection' => env('DB_CONNECTION', 'sqlite'),
    ],

    'aggregate_root_repository' => [
        'connection' => env('DB_CONNECTION', 'sqlite'),
    ],
];

