<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Infrastructure\Security\JwtService;
use App\modules\Auth\Entity\User;
use Doctrine\ORM\EntityManager;

final class LoginUserUseCase
{
    public function __construct(
        private readonly EntityManager $em,
        private readonly JwtService $jwt
    ) {
    }

    public function execute(string $email, string $password): ?LoginResult
    {
        $email = mb_strtolower(trim($email));
        if ($email === '' || $password === '') {
            return null;
        }

        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        if (! $user instanceof User) {
            return null;
        }

        if (! password_verify($password, $user->getPasswordHash())) {
            return null;
        }

        $id = $user->getId();

        if ($id === null) {
            return null;
        }

        $token = $this->jwt->issueToken($id);

        return new LoginResult($id, $user->getEmail(), $user->getDisplayName(), $token);
    }
}
