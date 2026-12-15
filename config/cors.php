<?php

return [

    'paths' => [],

    'allowed_methods' => ['GET', 'POST', 'HEAD', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter([(string) env('APP_URL', 'http://localhost')])),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'X-CSRF-TOKEN', 'X-Livewire', 'Accept'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
