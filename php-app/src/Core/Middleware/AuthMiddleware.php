<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Infrastructure\Security\JwtService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly JwtService $jwt
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request->getMethod() === 'OPTIONS') {
            return $handler->handle($request);
        }

        $header = $request->getHeaderLine('Authorization');
        if (! preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
            return $this->unauthorized();
        }

        $userId = $this->jwt->validateAndGetUserId($m[1]);
        if ($userId === null || $userId < 1) {
            return $this->unauthorized();
        }

        return $handler->handle($request->withAttribute('userId', $userId));
    }

    private function unauthorized(): ResponseInterface
    {
        $response = new Response(401);
        $response->getBody()->write(json_encode(['error' => 'Unauthorized'], JSON_THROW_ON_ERROR));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
