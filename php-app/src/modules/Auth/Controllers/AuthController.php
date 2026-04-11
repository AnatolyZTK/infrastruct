<?php

declare(strict_types=1);

namespace App\modules\Auth\Controllers;

use App\Application\Auth\LoginUserUseCase;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class AuthController
{
    public function __construct(
        private readonly LoginUserUseCase $loginUser
    ) {
    }

    public function login(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        if (! is_array($data)) {
            $response->getBody()->write(json_encode(['error' => 'JSON body required'], JSON_THROW_ON_ERROR));

            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $email = trim((string) ($data['email'] ?? $data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $result = $this->loginUser->execute($email, $password);
        if ($result === null) {
            $response->getBody()->write(json_encode(['error' => 'Invalid credentials'], JSON_THROW_ON_ERROR));

            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        $response->getBody()->write(json_encode([
            'token' => $result->token,
            'user' => [
                'id' => $result->userId,
                'email' => $result->email,
                'displayName' => $result->displayName,
            ],
        ], JSON_THROW_ON_ERROR));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
