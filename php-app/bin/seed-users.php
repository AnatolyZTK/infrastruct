#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Создаёт демо-пользователей.
 * Пароль для всех: demo
 *
 * Запуск: php bin/seed-users.php
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Doctrine\EntityManagerFactory;
use App\modules\Auth\Entity\User;

$config = require __DIR__ . '/../src/config/settings.php';
$em = EntityManagerFactory::create($config);

$demo = [
    ['alice@chat.local', 'Алиса'],
    ['bob@chat.local', 'Боб'],
    ['carol@chat.local', 'Кэрол'],
];

$hash = password_hash('demo', PASSWORD_DEFAULT);

foreach ($demo as [$email, $name]) {
    $existing = $em->getRepository(User::class)->findOneBy(['email' => $email]);
    if ($existing !== null) {
        echo "Skip existing: {$email}\n";
        continue;
    }
    $em->persist(new User($email, $name, $hash));
    echo "Created: {$email}\n";
}

$em->flush();
echo "Done.\n";
