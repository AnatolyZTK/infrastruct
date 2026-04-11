<?php

declare(strict_types=1);

/**
 * API (совпадает с my-app/src/lib/api-contract.ts):
 *
 * POST /api/auth/login
 *   Body:  { "email": string, "password": string }  (поле "username" вместо email — допускается)
 *   200:   { "token": string, "user": { "id", "email", "displayName" } }
 *   401:   { "error": "Invalid credentials" }
 */
use App\modules\Auth\Controllers\AuthController;

$app->post('/api/auth/login', [AuthController::class, 'login']);
