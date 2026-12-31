<?php
require_once __DIR__ . '/../modules/auth.php';
if (isset($_SESSION['user_id'])) {
    header('Location: board.php', true, 303);
    exit;
}
?>
<!doctype html>
<html lang="zh-Hant">
<head><meta charset="utf-8"><title>登入</title></head>
<body>
<form method="post" action="login.php">
    <input type="hidden" name="auth_csrf" value="<?= htmlspecialchars(authToken(), ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit">以 student 身分登入</button>
</form>
</body>
</html>
