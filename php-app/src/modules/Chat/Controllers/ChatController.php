<?php

declare(strict_types=1);

namespace App\modules\Chat\Controllers;

use App\Application\Chat\ListContactsUseCase;
use App\Application\Chat\ListThreadMessagesUseCase;
use App\Application\Chat\SendDirectMessageUseCase;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class ChatController
{
    public function __construct(
        private readonly ListContactsUseCase $listContacts,
        private readonly ListThreadMessagesUseCase $listThreadMessages,
        private readonly SendDirectMessageUseCase $sendDirectMessage
    ) {
    }

    public function contacts(Request $request, Response $response): Response
    {
        $userId = (int) $request->getAttribute('userId');
        $contacts = $this->listContacts->execute($userId);
        $response->getBody()->write(json_encode(['contacts' => $contacts], JSON_THROW_ON_ERROR));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function listMessages(Request $request, Response $response): Response
    {
        $userId = (int) $request->getAttribute('userId');
        $q = $request->getQueryParams();
        $peerId = (int) ($q['peerId'] ?? $q['userId'] ?? 0);
        $since = (int) ($q['since'] ?? 0);

        if ($peerId < 1) {
            $response->getBody()->write(json_encode(['error' => 'peerId required'], JSON_THROW_ON_ERROR));

            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $messages = $this->listThreadMessages->execute($userId, $peerId, $since);
        $response->getBody()->write(json_encode(['messages' => $messages], JSON_THROW_ON_ERROR));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function send(Request $request, Response $response): Response
    {
        $userId = (int) $request->getAttribute('userId');
        $data = $request->getParsedBody();
        if (! is_array($data)) {
            $response->getBody()->write(json_encode(['error' => 'JSON body required'], JSON_THROW_ON_ERROR));

            return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
        }

        $receiverId = (int) ($data['receiver_id'] ?? 0);
        $content = trim((string) ($data['content'] ?? ''));

        $created = $this->sendDirectMessage->execute($userId, $receiverId, $content);
        if ($created === null) {
            $response->getBody()->write(json_encode(['error' => 'Cannot send message'], JSON_THROW_ON_ERROR));

            return $response->withHeader('Content-Type', 'application/json')->withStatus(422);
        }

        $response->getBody()->write(json_encode($created, JSON_THROW_ON_ERROR));

        return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
    }
}
