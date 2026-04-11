<?php

declare(strict_types=1);

use App\Core\Doctrine\EntityManagerFactory;
use App\Core\Middleware\CorsMiddleware;
use App\Infrastructure\Security\JwtService;
use DI\ContainerBuilder;
use Doctrine\ORM\EntityManager;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../src/config/settings.php';

$containerBuilder = new ContainerBuilder();
$containerBuilder->useAutowiring(true);
$containerBuilder->addDefinitions([
    'config' => $config,
    EntityManager::class => static fn () => EntityManagerFactory::create($config),
    JwtService::class => static fn () => new JwtService(
        (string) ($config['jwt']['secret'] ?? ''),
        (int) ($config['jwt']['expiry'] ?? 86400)
    ),
]);
$container = $containerBuilder->build();

AppFactory::setContainer($container);
$app = AppFactory::create();

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->add(new CorsMiddleware());

$errorMiddleware = $app->addErrorMiddleware(
    $config['displayErrorDetails'] ?? false,
    $config['logErrors'] ?? true,
    $config['logErrorDetails'] ?? true
);

$errorHandler = $errorMiddleware->getDefaultErrorHandler();
$errorHandler->forceContentType('application/json');

$modulesDir = __DIR__ . '/../src/modules/';

if (is_dir($modulesDir)) {
    $moduleFolders = scandir($modulesDir) ?: [];

    foreach ($moduleFolders as $module) {
        if ($module === '.' || $module === '..') {
            continue;
        }

        $routesFile = $modulesDir . $module . '/routes.php';
        if (is_file($routesFile)) {
            (static function () use ($routesFile, $app): void {
                require $routesFile;
            })();
        }
    }
}

$app->options('/{routes:.+}', function ($request, $response) {
    return $response;
});

$app->run();
