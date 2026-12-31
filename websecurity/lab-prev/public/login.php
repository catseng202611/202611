<?php
require_once __DIR__ . '/../modules/auth.php';
requireAuthPost();
require_once __DIR__ . '/../config/db.php';

try {
    $db = openGuestbookDatabase();
    $statement = $db->prepare('SELECT id FROM users WHERE username = :username');
    $statement->bindValue(':username', 'student', SQLITE3_TEXT);
    $student = $statement->execute()->fetchArray(SQLITE3_ASSOC);
    if (!$student || !session_regenerate_id(true)) {
        http_response_code(500);
        exit;
    }
    $_SESSION = ['user_id' => $student['id']];
    authToken();
    header('Location: board.php', true, 303);
} catch (Throwable $error) {
    http_response_code(500);
}
exit;
