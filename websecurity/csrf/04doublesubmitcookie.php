<?php
session_start();

$csrfSecret = "1234";// getenv('CSRF_HMAC_KEY') ?: '';
if ($csrfSecret === '') {
    throw new RuntimeException('CSRF_HMAC_KEY is not configured');
}

if (empty($_COOKIE['csrf_token'])) {
    $random = bin2hex(random_bytes(16));
    $signature = hash_hmac('sha256', session_id() . $random, $csrfSecret);
    $csrfToken = $signature . '.' . $random;

    setcookie('csrf_token', $csrfToken, [
        'secure' => true,
        'httponly' => false, // 若由 JavaScript 讀取 cookie，必須為 false。
        'samesite' => 'Lax',
        'path' => '/',
    ]);
} else {
    $csrfToken = $_COOKIE['csrf_token'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    [$signature, $random] = array_pad(explode('.', $submittedToken, 2), 2, '');
    $expectedSignature = hash_hmac('sha256', session_id() . $random, $csrfSecret);

    if ($random === '' || !hash_equals($expectedSignature, $signature)
        || !hash_equals($submittedToken, $_COOKIE['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }

    echo 'Request accepted';
}
?>

<form method="post">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit">更新資料</button>
</form>