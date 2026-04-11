<?php

declare(strict_types=1);

namespace App\Application\Chat;

use App\modules\Auth\Entity\User;
use Doctrine\ORM\EntityManager;

final class ListContactsUseCase
{
    public function __construct(
        private readonly EntityManager $em
    ) {
    }

    /**
     * @return list<array{id: int, username: string, onlineStatus: string}>
     */
    public function execute(int $currentUserId): array
    {
        $qb = $this->em->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->where('u.id != :id')
            ->setParameter('id', $currentUserId)
            ->orderBy('u.displayName', 'ASC');

        /** @var list<User> $users */
        $users = $qb->getQuery()->getResult();

        $out = [];
        foreach ($users as $user) {
            $id = $user->getId();
            if ($id === null) {
                continue;
            }
            $out[] = [
                'id' => $id,
                'username' => $user->getDisplayName(),
                'onlineStatus' => 'offline',
            ];
        }

        return $out;
    }
}
