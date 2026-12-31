<?php
require_once __DIR__ . '/../modules/auth.php';
requireAuthPost();
requireLogin();

$_SESSION = [];
$params = session_get_cookie_params();
$expired = setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain']);
if (!session_destroy() || !$expired) {
    http_response_code(500);
    exit;
}
header('Location: index.php', true, 303);
exit;
