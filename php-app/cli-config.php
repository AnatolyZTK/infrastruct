<?php

declare(strict_types=1);

/**
 * Точка входа для vendor/bin/doctrine-migrations (ищется в корне проекта).
 */

require __DIR__ . '/vendor/autoload.php';

use App\Core\Doctrine\EntityManagerFactory;
use Doctrine\Migrations\Configuration\EntityManager\ExistingEntityManager;
use Doctrine\Migrations\Configuration\Migration\PhpFile;
use Doctrine\Migrations\DependencyFactory;

$config = require __DIR__ . '/src/config/settings.php';
$entityManager = EntityManagerFactory::create($config);

return DependencyFactory::fromEntityManager(
    new PhpFile(__DIR__ . '/migrations.php'),
    new ExistingEntityManager($entityManager)
);
