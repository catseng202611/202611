<?php
declare(strict_types=1);

if (!session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1])) {
    http_response_code(500);
    exit;
}

function authToken(): string
{
    return $_SESSION['auth_csrf'] ??= bin2hex(random_bytes(32));
}

function requireAuthPost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST', true, 405);
        exit;
    }
    $token = $_POST['auth_csrf'] ?? null;
    if (!is_string($token) || !isset($_SESSION['auth_csrf']) ||
        !hash_equals($_SESSION['auth_csrf'], $token)) {
        http_response_code(403);
        exit;
    }
}

function requireLogin(): void
{
    if (!isset($_SESSION['user_id'])) {
        http_response_code(403);
        exit;
    }
}
