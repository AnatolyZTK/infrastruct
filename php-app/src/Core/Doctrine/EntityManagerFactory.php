<?php

declare(strict_types=1);

namespace App\Core\Doctrine;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

final class EntityManagerFactory
{
    public static function create(array $config): EntityManager
    {
        $doc = $config['doctrine'];
        $isDev = (bool) $doc['dev_mode'];
        $cache = $isDev
            ? new ArrayAdapter()
            : new FilesystemAdapter(directory: $doc['cache_dir']);

        $ormConfig = ORMSetup::createAttributeMetadataConfiguration(
            $doc['metadata_dirs'],
            $isDev,
            $doc['proxy_dir'] ?? null,
            $cache
        );

        $connection = DriverManager::getConnection($doc['connection']);

        return new EntityManager($connection, $ormConfig);
    }
}
