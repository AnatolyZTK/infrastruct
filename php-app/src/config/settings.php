<?php

declare(strict_types=1);

$srcRoot = dirname(__DIR__);
$projectRoot = dirname($srcRoot);

$entityDirs = array_values(array_filter(
    glob($srcRoot . '/modules/*/Entity') ?: [],
    'is_dir'
));

return [
    'displayErrorDetails' => true,
    'logErrors' => true,
    'logErrorDetails' => true,

    'jwt' => [
        'secret' => getenv('JWT_SECRET') ?: 'your-256-bit-secret-key-here-32chars',
        'expiry' => (int) (getenv('JWT_TTL') ?: 604800),
    ],

    'modules' => [
        'Auth',
        'Chat',
    ],

    'paths' => [
        'modules_dir' => $srcRoot . '/modules/',
    ],

    'doctrine' => [
        'dev_mode' => (getenv('APP_ENV') ?: 'dev') !== 'production',
        'cache_dir' => $projectRoot . '/var/doctrine',
        'proxy_dir' => null,
        'metadata_dirs' => $entityDirs,
        'connection' => [
            'driver' => 'pdo_mysql',
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('DB_PORT') ?: 3306),
            'dbname' => getenv('DB_NAME') ?: 'app',
            'user' => getenv('DB_USER') ?: 'app',
            'password' => getenv('DB_PASSWORD') ?: 'app',
            'charset' => 'utf8mb4',
        ],
    ],
];
