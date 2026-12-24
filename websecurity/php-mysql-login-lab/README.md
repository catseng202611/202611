# PHP + MySQL 漸進式登入與資安教材

## 教材設計：同一套程式，四個階段

只修改註解，不複製專案。第一、二階段練習資料庫連線；第三、四階段共用 Bootstrap 5 登入畫面，切換驗證邏輯。

| 階段 | db.php 設定 | public/login.php 驗證 | 操作頁面 |
|---|---|---|---|
| 1 | 硬編碼 | 不使用 | /test.php |
| 2 | 環境變數 | 不使用 | /test.php |
| 3 | 環境變數 | sqli.php（僅文字觀察） | /login.php |
| 4 | 環境變數 | safe.php（PDO） | /login.php |

### 專案結構

```text
php-mysql-login-lab/
├── README.md
├── .gitignore
├── db.php                 # 共用 PDO 連線；切換情境 A/B
├── db_env.php             # 取得環境變數
├── sqli.php               # SQL 字串預覽（不執行）
├── safe.php               # PDO 參數化帳密驗證
├── public/
│   ├── test.php           # PDO / PDO MySQL / DB 連線檢查
│   └── login.php          # 共用 HTML；切換 require
├── config/
│   └── login.env.example  # 只有範本，真實機密放外面
└── sql/
    ├── 01-init.sql
    └── 02-change-password.sql
```

從專案根目錄啟動 `php -S localhost:8000 -t public`。只有 public 是網站根目錄，設定、SQL 檔與驗證邏輯都放在外層。

## 0. 確認 PHP 與 PDO

### 0.1 Kali / Debian / Ubuntu 安裝

```bash
sudo apt update
sudo apt install php-cli php-mysql
```

php-cli 提供命令列 PHP；php-mysql 提供 MySQL 相關擴充，包含 pdo_mysql。已安裝 PHP 的學員可先確認驅動再決定是否安裝；套件需與目前執行的 PHP 版本一致。

### 0.2 確認擴充套件

```bash
php -v
php --ini
php -m | grep -Ei '^(PDO|pdo_mysql)$'
```

預期看到：

```text
PDO
pdo_mysql
```

進一步確認 PDO 可使用哪些驅動：

```bash
php -r 'print_r(PDO::getAvailableDrivers());'
```

預期陣列包含 `mysql`。若出現 Class "PDO" not found，代表 PDO 尚未啟用；若沒有 mysql，代表缺少 pdo_mysql。

| 情況 | 處理方式 |
|---|---|
| php: command not found | 安裝 php-cli |
| Class "PDO" not found | 安裝或啟用與 CLI 版本相符的 PDO 擴充 |
| could not find driver | 安裝或啟用 pdo_mysql |
| Access denied | 確認資料庫帳密與連線權限 |
| Unknown database | 確認 school_lab 存在 |
| Connection refused / 找不到 socket | 確認 MySQL/MariaDB 服務及連線主機 |

使用 `php --ini` 確認 CLI 實際載入的 php.ini；修改擴充套件後，應停止並重新啟動 php -S。

## 1. 初始化教學資料庫

沿用現有獨立的 school_lab（MySQL 或 MariaDB），由有建表權限的教學帳號執行一次 `sql/01-init.sql`。若已有 appusers，先確認欄位，不要覆蓋。

```sql
-- 僅供獨立教學資料庫；執行前確認資料庫名稱與是否已有同名資料表。
USE school_lab;

CREATE TABLE appusers (
    userid VARCHAR(50) PRIMARY KEY,
    userpwd VARCHAR(255) NOT NULL,
    username VARCHAR(100) NOT NULL,
    isactive TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4;

INSERT INTO appusers (userid, userpwd, username)
VALUES
    ('lab_admin', SHA2('LabOnly!2026', 256), '教學管理者'),
    ('lab_student', SHA2('LabOnly!2026', 256), '教學學生');

SELECT userid, username, isactive FROM appusers;
```

```bash
mysql -u YOUR_DB_ADMIN -p school_lab < sql/01-init.sql
```

| 帳號 | 初始測試密碼 |
|---|---|
| lab_admin | LabOnly!2026 |
| lab_student | LabOnly!2026 |

使用 `sql/02-change-password.sql` 可修改 lab_student 的密碼：

```sql
-- 由具有 UPDATE 權限的資料庫管理帳號執行。
USE school_lab;

UPDATE appusers
SET userpwd = SHA2('LabNext!2026', 256)
WHERE userid = 'lab_student';

-- 不輸出密碼或雜湊值。
SELECT userid, username, isactive
FROM appusers
WHERE userid = 'lab_student';
```

密碼使用 SHA-256 雜湊僅供 SQL 基礎教學，並非可逆加密。正式系統應使用 password_hash()（例如 Argon2id）及 password_verify()。

## 階段一：不使用 .env

### 1. db.php（共用資料庫連線）

初始檔案使用情境 A。只需將 dbuser 與 replace_with_lab_db_password 改為本機教學資料庫帳密。

```php
<?php
// 情境 A：不使用環境變數（第 1 階段）
$dbhost = 'localhost';
$dbname = 'school_lab';
$dbuser = 'dbuser';
$dbpwd  = 'replace_with_lab_db_password';

// 情境 B：使用環境變數（第 2～4 階段）
// require_once __DIR__ . '/db_env.php';

if (!class_exists('PDO') ||
    !in_array('mysql', PDO::getAvailableDrivers(), true)) {
    throw new RuntimeException('缺少 PDO MySQL 驅動');
}

$pdo = new PDO(
    "mysql:host=$dbhost;dbname=$dbname;charset=utf8mb4",
    $dbuser,
    $dbpwd,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false
    ]
);
```

### 2. public/test.php

這個頁面在所有階段都不需要修改。先驗證 PDO 與 pdo_mysql，再測試資料庫連線。

```php
<?php
header('Content-Type: text/plain; charset=UTF-8');

if (!class_exists('PDO')) {
    echo "PDO：未安裝或未啟用\n";
    exit;
}

echo "PDO：已啟用\n";

if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
    echo "PDO MySQL：未安裝或未啟用\n";
    exit;
}

echo "PDO MySQL：已啟用\n";

try {
    require __DIR__ . '/../db.php';
    $pdo->query('SELECT 1');
    echo "資料庫連線：成功\n";
} catch (RuntimeException $e) {
    echo "資料庫連線：失敗，請檢查環境變數、連線帳密或資料庫服務。\n";
}
```

### 3. 啟動與驗證

```bash
php -S localhost:8000 -t public
```

瀏覽 http://localhost:8000/test.php，預期：

```text
PDO：已啟用
PDO MySQL：已啟用
資料庫連線：成功
```

問題：若把真實資料庫帳密放在程式碼中，可能隨 Git、備份或 AI 工具外洩。下一階段將設定移出專案。

## 階段二：使用外部 .env 與環境變數

### 1. 在專案外建立設定

使用 Bash，從專案根目錄執行。若已有同名設定，保留原檔並檢查其內容。

```bash
mkdir -p ~/.secrets
chmod 700 ~/.secrets
cp -n config/login.env.example ~/.secrets/login.env
chmod 600 ~/.secrets/login.env
nano ~/.secrets/login.env
```

login.env 範本：

```bash
# Shell 語法；複製到專案外的 ~/.secrets/login.env 並自行修改。
DB_HOST=localhost
DB_NAME=school_lab
DB_USER=dbuser
DB_PASSWORD='replace_with_lab_db_password'
```

只填入本機教學帳密。source 會執行 Shell 語法，請勿載入不可信的設定檔。

| 權限 | 擁有者 | 群組 | 其他使用者 |
|---|---|---|---|
| chmod 700 目錄 | rwx | --- | --- |
| chmod 600 檔案 | rw- | --- | --- |

若使用 php -S，PHP 繼承目前 Shell 的環境變數，不必直接讀取 .env。若另以 www-data 帳號直接讀取檔案，才需要額外規劃目錄穿越及群組讀取權限（例如 750/640 並設定適當群組）。相同 OS 帳號執行的 AI 工具仍可能存取機密；應另用帳號或 Sandbox 隔離，且不要讓 AI 程序繼承機密環境變數。

### 2. db_env.php（已提供，不需修改）

```php
<?php
$dbhost = getenv('DB_HOST');
$dbname = getenv('DB_NAME');
$dbuser = getenv('DB_USER');
$dbpwd  = getenv('DB_PASSWORD');

if ($dbhost === false || $dbname === false ||
    $dbuser === false || $dbpwd === false ||
    $dbhost === '' || $dbname === '' ||
    $dbuser === '' || $dbpwd === '') {
    throw new RuntimeException('缺少資料庫環境變數');
}
```

### 3. 只修改 db.php：切換註解

將情境 A 的四行設定註解，取消情境 B 的 require_once 註解。保留 PDO 連線與驅動檢查不變。

```php
// $dbhost = 'localhost';
// $dbname = 'school_lab';
// $dbuser = 'dbuser';
// $dbpwd  = 'replace_with_lab_db_password';

require_once __DIR__ . '/db_env.php';
```

如曾填入真實帳密，請先將其替換回範本值，即使是註解也不得留下機密。

### 4. 重新啟動 PHP

停止上一階段 Web Server（Ctrl+C）。從同一專案根目錄執行：

```bash
(
  set -a
  source ~/.secrets/login.env
  set +a
  php -S localhost:8000 -t public
)
```

| 指令 | 作用 |
|---|---|
| set -a | 自動匯出後續變數 |
| source | 在目前 Shell 中載入設定 |
| set +a | 關閉自動匯出，已匯出的變數不受影響 |
| php -S | 啟動 PHP，繼承目前 Shell 的環境變數 |
| getenv() | 在 PHP 讀取環境變數 |

括號建立子 Shell，停止伺服器後，此次匯出的變數不留在原 Shell。

```text
外部 login.env → Shell 環境變數 → PHP 子程序
                                   ↓ getenv()
                                 db_env.php
                                   ↓
                                 db.php → PDO → MySQL
```

瀏覽 http://localhost:8000/test.php，預期與階段一相同。PHP 本身不會自動載入 .env。Docker、Azure App Service 等環境也可提供環境變數，而不必改變 db_env.php。

## 階段三：login.php + sqli.php

### 1. public/login.php（共用 Bootstrap 5 CDN 登入畫面）

完整程式碼已包含在範例中；初始預設使用 safe.php。

```php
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
```

### 2. 只修改 public/login.php：切換 require

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // require __DIR__ . '/../safe.php';
    require __DIR__ . '/../sqli.php';
}
```

只保留一個 require 生效。

### 3. sqli.php（已提供，不需修改）

僅呈現字串拼接的 SQL 語句，遮蔽密碼，不連線、不執行查詢。

```php
<?php
// 只建立文字預覽，不連線、不執行 SQL，也不回顯密碼。
$userid = $_POST['userid'] ?? '';

if (!is_string($userid)) {
    $message = '輸入格式錯誤';
} else {
    $preview = "SELECT userid, username FROM appusers
WHERE userid = '$userid'
  AND userpwd = SHA2('[密碼已隱藏]', 256)
  AND isactive = 1";

    $message = 'SQL 語句觀察模式：僅呈現文字，未執行資料庫查詢。';
}
```

### 4. 操作與觀察

沿用階段二啟動的伺服器。開啟 http://localhost:8000/login.php，輸入測試帳號及密碼，觀察 SQL 預覽。也可以用一般含撇號的姓名 O'Neil 觀察字串界線。

預期只展示文字，沒有驗證結果或登入狀態。

問題：為什麼不能將使用者輸入直接當成 SQL 指令的一部分？為什麼密碼雜湊與防止 SQL Injection 是不同的問題？

## 階段四：login.php + safe.php（PDO）

### 1. 只修改 public/login.php：切換 require

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/../safe.php';
    // require __DIR__ . '/../sqli.php';
}
```

### 2. safe.php（已提供，不需修改）

```php
<?php
$userid = $_POST['userid'] ?? '';
$userpwd = $_POST['userpwd'] ?? '';

if (!is_string($userid) || !is_string($userpwd) ||
    $userid === '' || $userpwd === '') {
    $message = '帳號或密碼錯誤';
    return;
}

try {
    require __DIR__ . '/db.php';

    $sql = "SELECT userid, username
            FROM appusers
            WHERE userid = :userid
              AND userpwd = SHA2(:userpwd, 256)
              AND isactive = 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'userid' => $userid,
        'userpwd' => $userpwd
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $message = '帳密驗證成功：' . $user['username'];
    } else {
        $message = '帳號或密碼錯誤';
    }
} catch (PDOException | RuntimeException $e) {
    $message = '系統暫時無法驗證帳密，請檢查資料庫設定。';
}
```

### 3. 驗證帳密

繼續使用同一個 PHP Web Server，開啟 http://localhost:8000/login.php。

| 測試 | 預期結果 |
|---|---|
| lab_student + 初始測試密碼 | 帳密驗證成功 |
| lab_student + 錯誤密碼 | 帳號或密碼錯誤 |
| O'Neil（不存在的帳號） | 帳號或密碼錯誤，作為一般資料處理 |
| 使用 02-change-password.sql 後 | 舊密碼失敗，新密碼 LabNext!2026 成功 |

### 4. 觀念比較

| 比較 | sqli.php | safe.php |
|---|---|---|
| SQL 文字 | 直接拼接的示意 | 固定 SQL 與參數 |
| 執行查詢 | 否 | 是 |
| 環境變數 | 不需要連線 | 沿用 db.php 設定 |
| 指令與資料分離 | 否（僅文字觀察） | 是 |

prepare() 準備固定 SQL 指令；execute() 傳入各個參數值；fetch() 取得結果。

## 課程結束

- 只需一份專案、同一個資料庫；切換 db.php 和 public/login.php 的註解即可。
- 使用本機獨立教材資料庫及最小權限帳號；不使用正式帳密。
- PHP 內建 Web Server 僅供本機開發，不用於正式部署。
- 此範例僅驗證帳密，未建立 Session、未加入 CSRF Token、登入限速等正式環境防護，保留給後續教學。
