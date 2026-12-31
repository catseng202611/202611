<?php
require_once __DIR__ . '/../modules/auth.php';
requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST', true, 405);
    exit;
}
http_response_code(501);
