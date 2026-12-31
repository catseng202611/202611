# CSRF Token 使用 PHP

1. Synchronizer Token

![alt text](image.png)

伺服器將隨機產生的 token 儲存在 session，並要求每次修改資料的請求一併送出該 token。

```php
<?php
session_start();

// 顯示表單前產生 token，並保存於目前使用者的 session。
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }

    // 通過驗證後才執行狀態變更，例如更新使用者資料。
    echo 'Request accepted';
}
?>

<form method="post">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit">更新資料</button>
</form>
```

2. Signed Double Submit Cookie （不建議 Double Submit Cookie）

![alt text](image-1.png)

![alt text](image-3.png)

Cookie 與表單欄位都帶有相同的隨機值，但簽章額外綁定目前的 session ID，避免攻擊者只修改 cookie 就能偽造 token。

```php
<?php
session_start();

$csrfSecret = getenv('CSRF_HMAC_KEY') ?: '';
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
```

3. HMAC
![alt text](image-2.png)

```
Key ─────────┐
SID ─────────┼── HMAC-SHA256 ──→ ABC
Random (123) ┘

Token = ABC.123
```

```
Token = ABC.123

Signature = ABC
Random    = 123

HMAC(Key, SID + 123) → ABC
```

PHP 實作如下。正式環境的 key 應放在環境變數或秘密管理服務中，不要直接寫在原始碼內。

```php
<?php
session_start();

$key = $_ENV['CSRF_HMAC_KEY'] ?? '';
if ($key === '') {
    throw new RuntimeException('CSRF_HMAC_KEY is not configured');
}

function createCsrfToken(string $sessionId, string $key): string
{
    $random = bin2hex(random_bytes(16));
    $signature = hash_hmac('sha256', $sessionId . $random, $key);

    return $signature . '.' . $random;
}

function verifyCsrfToken(string $token, string $sessionId, string $key): bool
{
    [$signature, $random] = array_pad(explode('.', $token, 2), 2, '');
    if ($signature === '' || $random === '') {
        return false;
    }

    $expected = hash_hmac('sha256', $sessionId . $random, $key);
    return hash_equals($expected, $signature);
}

$csrfToken = createCsrfToken(session_id(), $key);

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !verifyCsrfToken($_POST['csrf_token'] ?? '', session_id(), $key)) {
    http_response_code(403);
    exit('Invalid CSRF token');
}
?>

<form method="post">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit">更新資料</button>
</form>
```

4. 同源驗證

## 優先順序

- Origin 存在 精確比對白名單
- Origin 不存在	取得 Referer 的 Origin 再比對
- 兩者皆不存在 拒絕請求（403）
- Origin 為 null 拒絕請求（403）

``` php
$allowedOrigins = [
    'https://teacher.tku.edu.tw',
    'https://teacherapi.tku.edu.tw'
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if ($origin === '') {
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $url = parse_url($referer);

    if (isset($url['scheme'], $url['host'])) {
        $origin = $url['scheme'] . '://' . $url['host'];

        if (isset($url['port'])) {
            $origin .= ':' . $url['port'];
        }
    }
}

if (!in_array($origin, $allowedOrigins, true)) {
    http_response_code(403);
    exit('Forbidden');
}
```