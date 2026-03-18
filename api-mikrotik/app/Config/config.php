<?php

return [
    'app' => [
        'name' => 'MikroTik Proxy API',
        'env' => 'development',
        'debug' => false,
        'url' => 'http://localhost/apizip/api-mikrotik',
        'timezone' => 'Asia/Ho_Chi_Minh',
    ],

    'api' => [
        'key' => 'test-api-key-123',
        'timeout' => 30,
    ],

    'mikrotik' => [
        'host' => '192.168.10.111',
        'port' => 8728,
        'username' => 'admin',
        'password' => '',
        'debug' => false,
        'mock_mode' => true,  // Bật mock mode để test không cần MikroTik thật
    ],

    'proxy' => [
        'default_port' => 8080,
        'interface_prefix' => 'wan1-pppoe-out',
        'username_prefix' => 'proxy_',
        'password_length' => 8,
    ],

    'database' => [
        'host' => 'localhost',
        'port' => 3306,
        'database' => 'proxy_manager',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
];
