<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class JwtService
{
    public function __construct(
        private readonly string $secret,
        private readonly int $ttlSeconds = 86400
    ) {
    }

    public function issueToken(int $userId): string
    {
        $now = time();

        return JWT::encode([
            'sub' => $userId,
            'iat' => $now,
            'exp' => $now + $this->ttlSeconds,
        ], $this->secret, 'HS256');
    }

    public function validateAndGetUserId(string $token): ?int
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, 'HS256'));
            $sub = $decoded->sub ?? null;

            return is_numeric($sub) ? (int) $sub : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
