<?php
// File: config.php
// Update DB credentials and base URL.

declare(strict_types=1);

return (object) [
    'db' => (object) [
        'dsn' => 'mysql:host=127.0.0.1;dbname=seo_saas;charset=utf8mb4',
        'user' => 'root',
        'pass' => '',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ],
    ],
    'base_url' => 'http://localhost/jguruseoapp/public', // change to your domain
    'site_name' => 'MiniSurfer',
];
