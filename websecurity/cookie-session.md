# F12 觀察 Cookie 與 Session

## 道德規範與使用聲明

本教材僅供資訊安全教學、防禦研究及合法授權的實作練習。

- 僅限於自行建立或取得明確授權的測試環境進行實驗。
- 不得擅自對第三方網站、系統或使用者帳號進行測試。
- 不得未經授權取得、修改、使用或散布他人的資料及登入憑證。
- 發現安全漏洞時，應遵循負責任的漏洞揭露原則。
- 學習攻擊原理的目的，在於理解風險、改善系統設計及提升防禦能力。

**具備技術能力，不代表具備操作權限。**

**知其險，方能防其害；懂得如何攻擊，更應懂得何時不該出手。**

## 1. 教學目標

- 理解 HTTP 無狀態（Stateless）。
- 觀察 Cookie 的建立、傳送、修改及刪除。
- 理解 Cookie、Session ID 與 Session 的關係。
- 認識 Cookie 安全屬性，銜接 XSS、CSRF 教學。

## 2. 建立測試環境

建立 `index.php`，在其所在目錄執行：

```bash
php -S localhost:8000
```

開啟 http://localhost:8000，按 F12。

| 位置 | 用途 |
|---|---|
| Application → Storage → Cookies | 瀏覽器儲存的 Cookie |
| Network → Request Headers | 瀏覽器送出的 Cookie |
| Network → Response Headers | Server 設定的 Cookie |
| Console | JavaScript 操作 Cookie |

## 3. Cookie 基礎實驗

### 3.1 尚未建立 Cookie

```php
<?php
print_r($_COOKIE);
```

清除本機測試網站的 Cookie，重新整理，應顯示 `Array ( )`。

### 3.2 建立 Cookie

```php
<?php
setcookie("username", "student");
print_r($_COOKIE);
```

觀察 Network → Response Headers：

```http
Set-Cookie: username=student
```

本次 `$_COOKIE` 尚未取得新設定的值。

### 3.3 讀取 Cookie

再次重新整理，觀察 Request Headers：

```http
Cookie: username=student
```

PHP 顯示 `Array ( [username] => student )`。

```mermaid
sequenceDiagram
    participant B as Browser
    participant S as PHP Server
    B->>S: Request（無 Cookie）
    S-->>B: Set-Cookie: username=student
    Note over B: 儲存 Cookie
    B->>S: Cookie: username=student
    Note over S: $_COOKIE 讀取資料
```

### 3.4 修改與刪除 Cookie

改回僅讀取的程式：

```php
<?php
print_r($_COOKIE);
```

透過 F12 修改本機測試 Cookie，再重新整理；接著刪除 Cookie 並觀察結果。

**Cookie 儲存在 Client，Server 不應直接信任其內容。**

## 4. Session 基礎實驗

### 4.1 建立 Session ID

```php
<?php
session_start();
echo session_id();
```

清除 Cookie，重新整理，觀察 Response Headers 與 Application → Cookies。

即使尚未寫入 `$_SESSION`，Session ID 就已存在。

### 4.2 寫入 Session

```php
<?php
session_start();
$_SESSION["username"] = "student";
$_SESSION["role"] = "member";
print_r($_SESSION);
```

F12 只能看到 Session Cookie，無法直接看到 Server 端的 username 或 role。

### 4.3 Cookie 與 Session 的關係

```mermaid
flowchart TD
    A[Browser Cookie: PHPSESSID=abc123] --> B[HTTP Request 攜帶 Session ID]
    B --> C[Server Session Storage]
    C --> D[abc123: username=student, role=member]
```

| 項目 | 角色 |
|---|---|
| PHPSESSID | Cookie 的 Key（預設名稱） |
| abc123 | 示意 Cookie Value，也是 Session ID |
| Session ID | Server 查找 Session 資料的 Key |
| $_SESSION | Server 端 Session 資料 |

### 4.4 讀取 Session

```php
<?php
session_start();
echo session_id();
print_r($_SESSION);
```

重新整理，確認仍可取得先前資料。

### 4.5 觀察 Server 端 Session Storage

```php
<?php
session_start();
echo session_save_path();
echo "<br>";
echo ini_get("session.save_handler");
```

PHP 預設使用 `files`，檔名通常為 `sess_` 加上 Session ID。實際路徑依環境設定而定，也可使用 Redis 或資料庫等儲存方式。

### 4.6 刪除瀏覽器 Session ID

維持 4.4 程式，透過 F12 刪除本機測試網站的 PHPSESSID，再重新整理。

| 項目 | 結果 |
|---|---|
| Session ID | 產生新 ID |
| $_SESSION | 空陣列 |
| 原本 Server Session | 不一定被刪除 |

**刪除 Cookie 不等於銷毀 Server Session。**

## 5. Cookie 與 Session 比較

| 項目 | Cookie | Session |
|---|---|---|
| 儲存位置 | Client | Server（PHP 預設模式） |
| F12 查看資料 | 可以 | 不可直接查看 |
| 使用者直接修改資料 | 可以 | 不可以 |
| HTTP 傳輸 | Cookie 內容 | 通常僅 Session ID |
| Server 儲存成本 | 通常不需要 | 需要 |
| 用途 | 語言、介面偏好 | 登入狀態、權限 |

## 6. 延伸教學：Cookie 安全屬性

PHP 7.3 以上，本機 HTTP 教學範例：

```php
<?php
setcookie("demo", "student", [
    "expires" => time() + 3600,
    "path" => "/",
    "secure" => false,
    "httponly" => true,
    "samesite" => "Lax"
]);
```

正式 HTTPS 環境應將 secure 設為 true。

| 屬性 | 功能 |
|---|---|
| Name / Value | Cookie 名稱與內容 |
| Domain | 適用網域 |
| Path | 適用 URL 路徑 |
| Expires / Max-Age | 有效期限 |
| HttpOnly | 禁止 JavaScript 直接讀取 |
| Secure | 限制透過安全連線傳送（localhost 有例外） |
| SameSite | 限制跨站請求攜帶 Cookie |

### 6.1 HttpOnly

F12 → Console：

```javascript
document.cookie
```

比較本機 demo Cookie 的 HttpOnly 為 true 與 false 的差異。HttpOnly 不阻止 JavaScript 發出帶有 Cookie 的請求。

### 6.2 SameSite

| 設定 | 同站 | 跨站頂層 GET 導覽 | 一般跨站 POST |
|---|---|---|---|
| Strict | 是 | 否 | 否 |
| Lax | 是 | 是 | 否 |
| None | 是 | 是 | 是 |

SameSite=None 必須搭配 Secure；實際傳送仍受其他 Cookie 條件及瀏覽器政策限制。此表以明確設定 SameSite 為前提。


#### Same Site 與 Same Origin

- Site：協定 + 可註冊網域；若使用 IP，則以 IP 等主機識別判斷。
- Origin：協定 + Host + Port。

| 比較網址（以 https://a.example.com 為基準） | Same Site | Same Origin |
|---|---|---|
| https://a.example.com/api | 是 | 是 |
| https://a.example.com:8443 | 是 | 否 |
| https://b.example.com | 是 | 否 |
| https://example.net | 否 | 否 |

明確設定 Lax 時，跨站圖片載入及一般跨站 POST 通常不帶該 Cookie，跨站頂層 GET 導覽則允許攜帶。未明確設定 SameSite 時，部分瀏覽器另有短暫的 POST 寬限例外。

**同站不代表同源，更不代表同等可信。** 這也是現代瀏覽器已有 SameSite 防護，Server 仍需 CSRF Token 的原因之一。

#### Secure（概念補充）

一般 HTTP 網站可以設定普通 Cookie，但瀏覽器通常不接受由 HTTP 設定的 Secure Cookie；localhost 有特殊例外。Secure 不是加密或簽章指令，而是限制 Cookie 透過安全連線傳送。

### 6.3 Session 安全設定

正式 HTTPS 環境的基礎設定（非完整身分驗證方案）：

```php
<?php
ini_set("session.use_strict_mode", "1");
ini_set("session.use_only_cookies", "1");
session_set_cookie_params([
    "httponly" => true,
    "secure" => true,
    "samesite" => "Lax"
]);
session_start();
```

## 7. 延伸教學：Session 生命週期

| PHP 指令 | 功能 |
|---|---|
| session_start() | 建立或恢復 Session |
| session_id() | 取得 Session ID |
| session_name() | 取得 Session 名稱 |
| $_SESSION | 讀寫 Session 資料 |
| session_regenerate_id(true) | 更新 Session ID 並刪除舊 Session 資料 |
| session_unset() | 清除 Session 變數 |
| session_destroy() | 銷毀 Server 端 Session 資料 |
| session_write_close() | 儲存資料並結束本次 Session 寫入 |

session_destroy() 不會自動刪除瀏覽器 Cookie，也不會自動清空當前程式中的 $_SESSION。


### 7.1 Session ID 換發（簡短範例）

```php
<?php
session_start();

if (!session_regenerate_id(true)) {
    http_response_code(503);
    exit;
}

$_SESSION["username"] = "student";
```

正式系統應在登入驗證成功後、寫入登入身分之前換發 Session ID。範例僅模擬換發，不是完整登入程式。

- true：產生新 Session ID，保留目前 Session 變數，刪除舊 Session 資料。
- false：產生新 Session ID，但保留舊資料，須另行管理舊 ID 的失效。

在本機測試環境比較換發前後的 PHPSESSID（F12）；不需要展示或分享實際身分憑證。初學者理解換發用途即可，並行請求及寬限期留待進階課程。

### 7.2 Session ID 外洩風險與道德規範

使用正常與無痕視窗比較各自的 Session ID 與狀態。有效的 Session ID 若外洩，可能被冒用；HttpOnly、Secure、SameSite 無法保證已外洩的有效 ID 不被使用。

**道德與安全考量：** 本教材僅允許在自己建立且獲授權的隔離環境，使用虛構資料與測試帳號。涉及複製、替換或重放有效登入憑證以冒用工作階段的具體操作步驟，不便提供。以正常／無痕視窗的獨立 Session 觀察及換發實驗理解風險。

## 8. 課堂實作檢核表

- [ ] 清除本機測試 Cookie，觀察第一次 Request。
- [ ] 找出 Response Headers 的 Set-Cookie。
- [ ] 重新整理，確認 Request Headers 的 Cookie。
- [ ] 修改一般測試 Cookie，觀察 PHP 結果。
- [ ] 執行 session_start()，觀察 PHPSESSID。
- [ ] 寫入 Session，確認 F12 無法直接查看 Server 資料。
- [ ] 刪除 PHPSESSID，觀察新 Session ID 與資料。
- [ ] 比較 HttpOnly 開關時 document.cookie 的結果。
- [ ] 比較一般視窗與無痕視窗的 Session ID。
- [ ] 在本機測試更新 Session ID，觀察資料是否保留。

- [ ] 切換三種 CSRF Token 模式，確認正常提交及無效防偽憑證的預期結果。

## 9. 銜接網站安全教學

- XSS：不受信任的 JavaScript 執行；使用適當輸出編碼與 CSP 等防護。
- CSRF：瀏覽器自動攜帶 Cookie；使用 CSRF Token、SameSite 等防護。
- Session Hijacking：Session ID 遭竊用；保護傳輸與憑證。
- Session Fixation：登入時應妥善更新 Session ID。

**Cookie 是資料載體，Session ID 是狀態索引，Session 是 Server 保存的狀態。**

## 10. CSRF Token：三種防禦方式

### 10.1 課程核心

- SessionID：確認目前登入工作階段。
- SameSite：瀏覽器限制跨站請求攜帶 Cookie。
- CSRF Token：Server 驗證請求是否持有有效防偽憑證。

傳統 GET 型 CSRF 可以用圖片轉帳的**概念示意**說明；現代瀏覽器預設 Lax 已降低風險，但仍需考慮同站不同源。GET 不應異動資料，POST、AJAX 本身不是安全驗證。

使用 Cookie 驗證的狀態變更操作應在執行前驗證 CSRF Token，包含 POST、PUT、PATCH、DELETE。GET、HEAD、OPTIONS 應維持唯讀語意。登入表單也需考量 Login CSRF。

### 10.2 三種方式比較

| 項目 | Synchronizer Token | Double Submit Cookie | Signed Double Submit Cookie |
|---|---|---|---|
| Server Session 存放 CSRF Token | 是 | 否 | 否 |
| CSRF Cookie | 不需要 | 需要 | 需要 |
| Form Body 或自訂 Header | 需要 | 需要 | 需要 |
| 比對方式 | Session 與 Form | Cookie 與 Form | Cookie 與 Form + HMAC |
| 綁定目前登入 Session | 是 | 否 | 是 |
| 抵抗 Cookie 注入 | 較可靠 | 有限制 | 正確實作時較可靠 |
| 建議用途 | 傳統 Session 系統 | 教學比較 | 不另存 CSRF Token 的架構 |

一般 Double Submit Cookie 僅核對一致性，不建議作為正式系統首選。三者均無法可靠防禦 XSS，也不能取代登入及權限驗證。

### 10.3 Synchronizer Token（Server 有留底）

Server 產生安全亂數 Token，儲存於 Session，將相同 Token 放入表單。POST 時比對伺服器留底與表單值。

```mermaid
flowchart LR
    A[Server Session: Token A] --> C[Server 驗證]
    B[Form: Token A] --> C
    C --> D{一致且有效？}
    D -->|是| E[允許後續操作]
    D -->|否| F[HTTP 403]
```

### 10.4 Double Submit Cookie（兩份資料互相比對）

Server 產生安全亂數 Token，放入 CSRF Cookie 與表單。POST 時比對 Cookie 與表單值，不另存 Session Token。

```mermaid
flowchart LR
    A[Cookie: Token A] --> C[Server 驗證]
    B[Form: Token A] --> C
    C --> D{一致且有效？}
    D -->|是| E[允許後續操作]
    D -->|否| F[HTTP 403]
```

兩份資料相同，並不等於資料具有可靠的來源證明。因此單純 Double Submit 僅作為教學比較。

### 10.5 Signed Double Submit Cookie（比對、簽章及 Session 綁定）

使用 HMAC-SHA256 驗證 Token，並將 Token 綁定目前的 SessionID。

```php
$token = bin2hex(random_bytes(32));
$message = strlen(session_id()) . ":" . session_id()
         . ":" . strlen($token) . ":" . $token;

$signature = hash_hmac("sha256", $message, $secretKey);
$csrfToken = $signature . "." . $token;
```

| 資料 | 功能 |
|---|---|
| Token | 32 Bytes 安全亂數，轉為 64 個十六進位字元 |
| SessionID | 綁定目前的工作階段 |
| SecretKey | 只保存於 Server 的秘密金鑰 |
| Signature | HMAC-SHA256 的驗證碼（64 個十六進位字元） |

HMAC 不是加密，而是重新計算以驗證完整性和真實性。長度前綴用於清楚編碼各項資料。原始 SessionID 和 SecretKey 不放入 CSRF Token。

```mermaid
flowchart TD
    A[Cookie: Signature + Token] --> C[比對 Cookie 與 Form]
    B[Form: Signature + Token] --> C
    C --> D[使用 Server Key 與目前 SessionID 重算 HMAC]
    D --> E{驗證成功？}
    E -->|是| F[允許後續操作]
    E -->|否| G[HTTP 403]
```

SecretKey 應為至少 32 Bytes 安全亂數，存於環境變數、Application Settings 或 Key Vault，不提交至 Git。多實體需要共用金鑰，並取得一致的工作階段識別值。SessionID 換發後應重新取得對應的新 CSRF Token。

### 10.6 PHP 共用實驗：三種方式切換

建立 `csrf-demo.php`。同一份程式只切換 `$mode`，比較三種防禦方式。此範例僅儲存測試文字，不是真正的登入或轉帳系統，不需資料庫。正式系統仍須驗證登入、授權及輸入資料。

Signed 模式先安全地準備環境變數（在本機 shell 執行，勿將金鑰分享或寫入 Git）：

```bash
export CSRF_SECRET_KEY="$(php -r 'echo bin2hex(random_bytes(32));')"
php -S localhost:8000
```

若已啟動 PHP Server，先停止後再由同一個 shell 啟動，讓 PHP 取得環境變數。其他兩種模式不需要此金鑰。

```php
<?php
session_start();

// 一次啟用一種模式
$mode = "synchronizer";
// $mode = "double";
// $mode = "signed";

$cookieName = "csrf_demo_" . $mode;
$secretKey = getenv("CSRF_SECRET_KEY");

// 本機 HTTP 教學使用 false；正式 HTTPS 必須為 true
$secure = false;

function signToken($token, $secretKey) {
    $sid = session_id();
    $message = strlen($sid) . ":" . $sid
             . ":" . strlen($token) . ":" . $token;
    return hash_hmac("sha256", $message, $secretKey);
}

function validSignedToken($value, $secretKey) {
    if (!is_string($value) ||
        !preg_match('/^[a-f0-9]{64}\.[a-f0-9]{64}$/D', $value)) {
        return false;
    }

    $parts = explode(".", $value, 2);
    return hash_equals(signToken($parts[1], $secretKey), $parts[0]);
}

if ($mode === "signed" &&
    (!is_string($secretKey) || strlen($secretKey) < 32)) {
    http_response_code(503);
    exit("請設定 CSRF_SECRET_KEY");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $formToken = $_POST["csrf_token"] ?? "";
    $valid = false;

    if (is_string($formToken) && $formToken !== "") {
        if ($mode === "synchronizer") {
            $expected = $_SESSION["csrf_token"] ?? "";
            $valid = $expected !== "" &&
                     hash_equals($expected, $formToken);
        } else {
            $expected = $_COOKIE[$cookieName] ?? "";
            $valid = is_string($expected) && $expected !== "" &&
                     hash_equals($expected, $formToken);

            if ($mode === "signed") {
                $valid = $valid && validSignedToken($formToken, $secretKey);
            } else {
                $valid = $valid &&
                         preg_match('/^[a-f0-9]{64}$/D', $formToken) === 1;
            }
        }
    }

    if (!$valid) {
        http_response_code(403);
        exit("CSRF Token 驗證失敗");
    }

    // 正式系統在此之前還須完成登入、權限與資料驗證
    $_SESSION["demo_saved"] = "已儲存測試資料";
    header("Location: csrf-demo.php", true, 303);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    exit;
}

// 取得或建立 Token：同一工作階段重複使用，避免多分頁問題
if ($mode === "synchronizer") {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION["csrf_token"];
} else {
    $csrfToken = $_COOKIE[$cookieName] ?? "";

    if ($mode === "signed") {
        $valid = validSignedToken($csrfToken, $secretKey);
    } else {
        $valid = is_string($csrfToken) &&
                 preg_match('/^[a-f0-9]{64}$/D', $csrfToken) === 1;
    }

    if (!$valid) {
        $token = bin2hex(random_bytes(32));
        $csrfToken = $mode === "signed"
            ? signToken($token, $secretKey) . "." . $token
            : $token;

        setcookie($cookieName, $csrfToken, [
            "path" => "/",
            "secure" => $secure,
            "httponly" => true,
            "samesite" => "Lax"
        ]);
    }
}
header("Cache-Control: no-store");
?>
<h2><?= htmlspecialchars($mode, ENT_QUOTES, "UTF-8") ?></h2>
<p><?= htmlspecialchars($_SESSION["demo_saved"] ?? "尚未儲存", ENT_QUOTES, "UTF-8") ?></p>
<form method="post">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, "UTF-8") ?>">
    <button type="submit">儲存測試資料</button>
</form>
```

開啟 http://localhost:8000/csrf-demo.php，透過 F12 觀察 Application 中的測試 CSRF Cookie，以及 Network → Payload 中的表單欄位。Synchronizer 模式不會設定 CSRF Cookie；先前其他模式的測試 Cookie 可能仍存在，但不參與該模式驗證。

| 防護測試 | 預期結果 |
|---|---|
| 正常表單提交 | 驗證成功，儲存測試資料 |
| 缺少 Token | HTTP 403 |
| Token 不符合 | HTTP 403 |
| Signed Token 簽章不正確 | HTTP 403 |

範例僅供本機防護教學，未包含完整的金鑰輪替、登入／授權、Cookie 命名強化及 Session 生命週期管理。正式部署應由框架或經審查的安全元件提供防護；Signed 模式應採用 HTTPS、妥善的 Cookie 範圍與工作階段綁定。

## 11. 教學總結：假傳聖旨

| 驗證層次 | 古裝短劇比喻 | 網站安全 |
|---|---|---|
| 身分 | 太監持有有效令牌嗎？ | SessionID／Authentication |
| 權限 | 有權傳旨嗎？ | Authorization |
| 來源 | 來源符合規則嗎？ | SameSite／Origin |
| 請求防偽 | 有有效防偽憑證嗎？ | CSRF Token |
| 重大操作 | 事關重大，要求面見皇上 | Re-authentication／操作確認 |

**身分是真的，命令卻未必是真的。**

**預設不信任，依風險驗證後才接受。驗證是目的，技術是手段。**

參考：

- PHP Session 管理：https://www.php.net/manual/en/features.session.security.management.php
- PHP session_regenerate_id：https://www.php.net/manual/en/function.session-regenerate-id.php
- OWASP CSRF 防護指南：https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html

