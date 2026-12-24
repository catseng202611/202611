<?php
$message = '';
$preview = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/../safe.php';
    // require __DIR__ . '/../sqli.php';
}
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>會員登入教學</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">
<main class="container mt-5" style="max-width: 460px;">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 mb-4">會員登入教學</h1>
            <form method="post">
                <div class="mb-3">
                    <label for="userid" class="form-label">帳號</label>
                    <input id="userid" name="userid" type="text"
                           class="form-control" autocomplete="username" required>
                </div>
                <div class="mb-3">
                    <label for="userpwd" class="form-label">密碼</label>
                    <input id="userpwd" name="userpwd" type="password"
                           class="form-control" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">登入</button>
            </form>
            <?php if ($message !== ''): ?>
                <div class="alert alert-info mt-3" role="status">
                    <?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <?php if ($preview !== ''): ?>
                <pre class="border bg-body-tertiary p-3 mt-3 text-wrap"><?= htmlspecialchars($preview, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre>
            <?php endif; ?>
        </div>
    </div>
</main>
</body>
</html>
