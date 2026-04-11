<?php

declare(strict_types=1);

namespace App\Application\Chat;

use App\modules\Auth\Entity\User;
use App\modules\Chat\Entity\ChatMessage;
use Doctrine\ORM\EntityManager;

final class SendDirectMessageUseCase
{
    public function __construct(
        private readonly EntityManager $em
    ) {
    }

    /**
     * @return array{id: int|null, sender_id: int, receiver_id: int, content: string, created_at: int}|null
     */
    public function execute(int $senderId, int $receiverId, string $body): ?array
    {
        $body = trim($body);
        if ($body === '' || $receiverId === $senderId) {
            return null;
        }

        $sender = $this->em->find(User::class, $senderId);
        $recipient = $this->em->find(User::class, $receiverId);
        if ($sender === null || $recipient === null) {
            return null;
        }

        $message = new ChatMessage($sender, $recipient, mb_substr($body, 0, 4000));
        $this->em->persist($message);
        $this->em->flush();

        return [
            'id' => $message->getId(),
            'sender_id' => $sender->getId() ?? $senderId,
            'receiver_id' => $recipient->getId() ?? $receiverId,
            'content' => $message->getBody(),
            'created_at' => $message->getCreatedAt()->getTimestamp(),
        ];
    }
}
