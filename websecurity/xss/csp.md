## XSS CSP Nonce 防護

![alt text](image.png)

``` php
$nonce = base64_encode(random_bytes(32));

header("Content-Security-Policy: script-src 'nonce-$nonce'");

//.....//

<script nonce="<?= $nonce ?>">
    console.log("合法 JavaScript");
</script>
```

2. CSP 預設

![alt text](image-1.png)

``` php

<?php
$security = require __DIR__ . '/../config/security.php';
$cspNonce = base64_encode(random_bytes(16));

if (($security['csp'] ?? false) === true) {
    $policy = "default-src 'self'; "
        . "script-src 'self' https://code.jquery.com https://cdn.jsdelivr.net 'nonce-{$cspNonce}'; "
        . "script-src-attr 'none'; "
        . "style-src 'self' https://cdn.jsdelivr.net https://fonts.googleapis.com https://cdnjs.cloudflare.com; "
        . "img-src 'self' data:; "
        . "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; "
        . "connect-src 'self'; "
        . "object-src 'none'; "
        . "base-uri 'none'; "
        . "frame-ancestors 'none'; "
        . "form-action 'self'";

    header('Content-Security-Policy: ' . $policy);
    // 含 Nonce 的 HTML 不應由共用快取重複使用。
    header('Cache-Control: no-store');
}

```

