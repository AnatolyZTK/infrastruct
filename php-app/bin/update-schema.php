#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Применяет изменения схемы Doctrine к БД (удобно в dev).
 * Запуск: php bin/update-schema.php
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Doctrine\EntityManagerFactory;
use Doctrine\ORM\Tools\SchemaTool;

$config = require __DIR__ . '/../src/config/settings.php';
$em = EntityManagerFactory::create($config);
$conn = $em->getConnection();

// Старые строки (sender-текст) ломают добавление FK sender_id/recipient_id
try {
    $conn->executeStatement('DELETE FROM chat_messages');
} catch (\Throwable) {
}

$tool = new SchemaTool($em);
$classes = $em->getMetadataFactory()->getAllMetadata();
$tool->updateSchema($classes);

// Пользователи без пароля (до миграции) несовместимы с логином
try {
    $conn->executeStatement("DELETE FROM users WHERE password_hash IS NULL OR password_hash = ''");
} catch (\Throwable) {
}

echo "Doctrine schema is up to date.\n";
