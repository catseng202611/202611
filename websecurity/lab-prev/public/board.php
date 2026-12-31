<?php
require_once __DIR__ . '/../modules/auth.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php', true, 303);
    exit;
}
?>
<!doctype html>
<html lang="zh-Hant">
<head><meta charset="utf-8"><title>留言板</title></head>
<body>
<form method="post" action="logout.php">
    <input type="hidden" name="auth_csrf" value="<?= htmlspecialchars(authToken(), ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit">登出</button>
</form>
</body>
</html>
