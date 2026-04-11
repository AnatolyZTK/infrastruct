<?php

declare(strict_types=1);

namespace App\Application\Auth;

final class LoginResult
{
    public function __construct(
        public readonly int $userId,
        public readonly string $email,
        public readonly string $displayName,
        public readonly string $token
    ) {
    }
}
