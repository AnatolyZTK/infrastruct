<?php

declare(strict_types=1);

namespace App\Application\Chat;

use App\modules\Auth\Entity\User;
use App\modules\Chat\Entity\ChatMessage;
use DateTimeImmutable;
use Doctrine\ORM\EntityManager;

final class ListThreadMessagesUseCase
{
    public function __construct(
        private readonly EntityManager $em
    ) {
    }

    /**
     * @return list<array{id: int|null, sender_id: int, receiver_id: int, content: string, created_at: int}>
     * @throws \DateMalformedStringException
     */
    public function execute(int $currentUserId, int $peerId, int $sinceUnix): array
    {
        if ($peerId === $currentUserId) {
            return [];
        }

        $me = $this->em->find(User::class, $currentUserId);
        $peer = $this->em->find(User::class, $peerId);
        if ($me === null || $peer === null) {
            return [];
        }

        $since = $sinceUnix > 0
            ? new DateTimeImmutable('@' . $sinceUnix)
            : new DateTimeImmutable('@0');

        $qb = $this->em->createQueryBuilder()
            ->select('m')
            ->from(ChatMessage::class, 'm')
            ->where('m.createdAt > :since')
            ->andWhere('(m.sender = :me AND m.recipient = :peer) OR (m.sender = :peer AND m.recipient = :me)')
            ->setParameter('since', $since)
            ->setParameter('me', $me)
            ->setParameter('peer', $peer)
            ->orderBy('m.createdAt', 'ASC');

        /** @var list<ChatMessage> $rows */
        $rows = $qb->getQuery()->getResult();

        $out = [];
        foreach ($rows as $m) {
            $sid = $m->getSender()->getId();
            $rid = $m->getRecipient()->getId();
            if ($sid === null || $rid === null) {
                continue;
            }
            $out[] = [
                'id' => $m->getId(),
                'sender_id' => $sid,
                'receiver_id' => $rid,
                'content' => $m->getBody(),
                'created_at' => $m->getCreatedAt()->getTimestamp(),
            ];
        }

        return $out;
    }
}
