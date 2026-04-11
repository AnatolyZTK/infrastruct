<?php

declare(strict_types=1);

/**
 * API (совпадает с my-app/src/lib/api-contract.ts).
 * Все маршруты ниже: заголовок Authorization: Bearer <JWT>.
 *
 * GET /api/contacts
 *   200: { "contacts": [ { "id", "username", "onlineStatus" } ] }
 *
 * GET /api/messages?peerId=<int>&since=<unix>
 *   (алиас query: userId вместо peerId)
 *   200: { "messages": [ { "id", "sender_id", "receiver_id", "content", "created_at" } ] }
 *
 * POST /api/messages
 *   Body:  { "receiver_id": int, "content": string }
 *   201:   { "id", "sender_id", "receiver_id", "content", "created_at" }
 */
use App\Core\Middleware\AuthMiddleware;
use App\modules\Chat\Controllers\ChatController;

$app->group('/api', function ($group) {
    $group->get('/contacts', [ChatController::class, 'contacts']);
    $group->get('/messages', [ChatController::class, 'listMessages']);
    $group->post('/messages', [ChatController::class, 'send']);
})->add(AuthMiddleware::class);
