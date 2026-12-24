# F12 觀察 Cookie 與 Session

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

## 9. 銜接網站安全教學

- XSS：不受信任的 JavaScript 執行；使用適當輸出編碼與 CSP 等防護。
- CSRF：瀏覽器自動攜帶 Cookie；使用 CSRF Token、SameSite 等防護。
- Session Hijacking：Session ID 遭竊用；保護傳輸與憑證。
- Session Fixation：登入時應妥善更新 Session ID。

**Cookie 是資料載體，Session ID 是狀態索引，Session 是 Server 保存的狀態。**
