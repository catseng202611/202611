# AI 輔助網站安全開發實習

PHP + SQLite｜學生操作手冊

## 0. 道德與法律遵守宣告

本教材僅供網站安全教育、安全修復與防禦驗證。遵守中華民國相關法律（包括刑法妨害電腦使用罪章、個人資料保護法）、學校資訊安全政策與學術倫理。僅在本人擁有或明確授權的隔離環境操作；不得測試未授權系統、蒐集他人資料或使用真實帳密。不得公開部署含教學漏洞的程式。學生須審查 AI 產出並對自己的操作負責。

**理解漏洞是為了修復漏洞；技術能力不代表行為授權。**

## 1. 學習路線

| 階段 | 主題 | 登入方式 | 資料庫介面 |
|---|---|---|---|
| 第一階段 | XSS、CSRF、CSP | 按鈕直接登入 student | SQLite3 |
| 第二階段 | SQL Injection、密碼安全 | 帳號與密碼 | SQLite3 → PDO |

每一步先閱讀提示詞，再交給 AI；確認修改範圍、執行指令、驗收結果後才進入下一步。不要一次貼上整份教材要求 AI 全部完成。

# 第一階段：XSS 與 CSRF

## STEP 01｜準備環境

以下以 Kali Linux、Bash 為例。若目前使用其他 shell，可先執行 `bash`。

```bash
sudo apt update
sudo apt install php-cli php-sqlite3 sqlite3 git
php -v
php -m | grep -Ei '^(sqlite3|session)$'
sqlite3 --version
git --version
```

建立專案：

```bash
mkdir -p ~/projects/guestbook
cd ~/projects/guestbook
git init
```

以 AI IDE 開啟此目錄，例如已安裝 VS Code 時執行 `code .`。

驗收：確認 PHP、SQLite3、Session、Git 可用。

## STEP 02｜建立 AGENTS.md

將以下提示詞交給 AI：

```text
請建立 AGENTS.md，作為本專案共同開發規範。

本專案僅供授權的本機資安教學，遵守法律、學校資安政策及學術倫理，不得公開部署教學漏洞，不使用真實個資。

使用 PHP、SQLite、HTML、JavaScript，不使用 Framework、Composer 或額外套件。
第一階段使用 SQLite3，資料庫操作使用安全的參數化查詢，不展開 SQL Injection 教學。
未套版前使用 Pure HTML；套版只使用 Bootstrap 5，必要自訂 CSS 使用 aicus.css，class 使用 aicus- 前綴。
GET 不得改變資料或登入狀態。依輸出情境編碼；DOM 優先使用 textContent。
動態 URL 僅允許合法 HTTP、HTTPS 或單一 / 開頭的站內路徑；拒絕偽協定、//、反斜線、控制字元及 .、.. 路徑區段（含編碼變體）。此限制針對不可信動態輸入，不限制開發者固定的靜態資源路徑。
CSRF 預設使用 Synchronizer Token；STEP 06 暫不設定 Cookie 屬性，於 STEP 10.1 透過 cookie 開關及 cookie_fix.php 補上 HttpOnly、SameSite=Lax、Secure（HTTPS）。必要 inline JavaScript 使用每次回應的 CSP Nonce。
除明確指定的隔離教學情境外，遵守安全開發規範。

以本教材各 STEP 作為操作腳本，每次僅執行學生貼上的當前步驟，不另建 TODO.md 或其他待辦文件。單一檔案修改直接執行；若需一次修改多個檔案，先說明原因、檔案清單、各檔目的、影響與驗證方式，取得明確同意後才執行。已核准範圍不必逐檔確認，擴大範圍須重新確認。完成後提供必要 Diff 與執行情況，未驗證明確標示。除非學生要求，不撰寫測試程式。不要自行進入下一個 STEP。

目前僅建立 AGENTS.md，不建立其他檔案。
```

```bash
cat AGENTS.md
git add AGENTS.md
git commit -m "Add development guidelines"
```

若 Git 要求身分設定，使用自己的姓名及適當的 Git 電郵設定本專案的 `user.name`、`user.email`。

## STEP 03｜需求分析

提示詞：

```text
閱讀 AGENTS.md，規劃第一階段 PHP + SQLite3 留言板。
登入畫面只有一個按鈕，直接以 student 登入，不需要帳密。使用 Session、登入成功換發 SessionID、POST 登出、未登入拒絕存取。
SQLite 包含 users（id、username、display_name、created_at）與 comments（id、user_id、board_id、display_name、content、created_at）。預建 student，username 唯一，comments.user_id 為外鍵。此階段不建立密碼欄位。
留言板包含留言板編號、姓名、留言、預覽、送出、搜尋、搜尋關鍵字、留言清單及時間。實際 user_id 由 Session 取得。預覽使用純文字。
第一階段學習 Reflected XSS（留言板編號）、Stored XSS（留言內容清單）、DOM XSS（搜尋關鍵字）、CSRF（送出留言）及 CSP。
使用 config/security.php 集中管理各項防禦開關；各模組獨立，修復版本使用 _fix.php。
使用 .dev.env、.env、.env.example 與 .gitignore，SQLite 路徑由 SQLITE_DB_PATH 提供。public/ 為唯一 Web Document Root。
先建立安全功能基準，再進行各項隔離教學與修復驗證。第二階段才擴充帳密登入及 SQLi，不提前實作。
本步驟僅在回覆中說明目錄結構、資料庫設計與驗收方式，不建立或修改檔案，不產生 TODO.md。後續依教材各 STEP 逐步執行；需要一次修改多個檔案時，才先列出修改說明，取得我同意後執行。
```

建議結構（依實際核准的設計調整）：

```text
guestbook/
  AGENTS.md
  .gitignore
  .dev.env
  .env
  .env.example
  config/       # db.php、security.php
  database/     # init.sql
  modules/      # auth.php、安全實習模組
  public/       # index.php、login.php、logout.php、board.php、comment.php
```

## STEP 04｜環境變數與 Git 排除

先確認下列檔案尚未存在；若已存在，先檢查內容，不要直接覆寫。本步驟會建立多個檔案，先請 AI 列出修改說明，取得同意後再執行下列指令。

```bash
cat > .gitignore <<'GITIGNORE'
.env
.dev.env
*.sqlite
*.sqlite-journal
*.sqlite-wal
*.sqlite-shm
.DS_Store
GITIGNORE
mkdir -p ~/.local/share/guestbook
chmod 700 ~/.local/share/guestbook
umask 077
printf '%s\n' 'SQLITE_DB_PATH="$HOME/.local/share/guestbook/dev.sqlite"' > .dev.env
printf '%s\n' 'SQLITE_DB_PATH="/var/lib/guestbook/guestbook.sqlite"' > .env
printf '%s\n' 'SQLITE_DB_PATH="/absolute/path/to/guestbook.sqlite"' > .env.example
chmod 600 .dev.env .env
```

`.env` 僅為正式環境設定示意，本實習不載入、不部署正式環境。

```bash
set -a
source .dev.env
set +a
printenv SQLITE_DB_PATH
git check-ignore .dev.env .env
```

提示詞：

```text
依本步驟 完成 SQLite3 共用連線設定。使用 getenv('SQLITE_DB_PATH')，缺失或無效時停止，不硬編碼、不使用備援路徑。每次連線啟用 PRAGMA foreign_keys = ON。資料庫與環境設定均位於 public/ 外。錯誤不向瀏覽器透露敏感路徑。先說明修改範圍。
```

## STEP 05｜初始化 SQLite

提示詞：

```text
依本步驟 建立 database/init.sql，包含 users、comments、PK、FK、必要索引與 student 初始資料。初始化可重複執行且不刪除既有資料。提供驗證方式。本階段不建立密碼欄位。
```

```bash
sqlite3 -bail "$SQLITE_DB_PATH" < database/init.sql
chmod 600 "$SQLITE_DB_PATH"
sqlite3 "$SQLITE_DB_PATH" '.tables'
sqlite3 "$SQLITE_DB_PATH" '.schema'
sqlite3 "$SQLITE_DB_PATH" 'SELECT * FROM users;'
```

驗收：兩張資料表、唯一 student、外鍵正確。

## STEP 06｜登入、登出與 Session

提示詞：

```text
依本步驟 建立 Pure HTML 登入頁，僅有以 student 身分登入的按鈕。POST 後由伺服器查詢固定 student，建立 Session 並換發 SessionID。登出使用 POST，清除登入狀態及 Session Cookie。未登入不得存取留言板或新增留言。登入及登出也須有適當的 CSRF 防護，不受留言 CSRF 教學開關影響。本階段不加入帳密欄位，暫不設定 Cookie 的 HttpOnly、SameSite、Secure 屬性。若需一次修改多個檔案，先列出修改說明，取得我同意後執行。
```

```bash
php -S localhost:8000 -t public
```

開啟 http://localhost:8000 。以 F12 Network、Application 觀察 POST、SessionID 換發及登出。

## STEP 07｜留言板功能

提示詞：

```text
依本步驟 逐步完成 Pure HTML 留言板：留言板編號、姓名、留言、純文字預覽、送出、搜尋、關鍵字顯示、留言清單及時間。新增使用 POST，搜尋使用 GET；實際 user_id 由 Session 取得。驗證空值與長度，使用 SQLite3 參數化查詢，新增成功採 Post/Redirect/Get。先完成安全基準，暫不套版。僅處理本步驟；若需一次修改多個檔案，先列出修改說明，取得我同意後執行。
```

在另一個終端機載入 `.dev.env` 後檢查：

```bash
set -a; source .dev.env; set +a
sqlite3 -header -column "$SQLITE_DB_PATH" 'SELECT * FROM comments;'
```

驗收：登入、留言、搜尋、預覽、重新整理不重複新增。

## STEP 08｜集中管理安全開關

建議 `config/security.php` 初始設定（Cookie 與 CSP 於後續步驟啟用）：

```php
<?php
return [
    'xss_reflected' => true,
    'xss_stored'    => true,
    'xss_dom'       => true,
    'csrf'          => true,
    'cookie'        => false, // STEP 10.1 完成後改為 true
    'csp'           => false,
];
```

`true` 表示核心防禦啟用，`false` 表示指定教學情境；CSP 則表示啟用或停用。僅在對應模組完成且教師確認隔離環境後才切換單項。測試完立即恢復 true。cookie 初始為 false，沿用 STEP 06 的 Session 設定；完成 STEP 10.1 後設為 true。

| 開關 | 教學模組 | 修復模組 |
|---|---|---|
| xss_reflected | xss_reflected_vuln.php | xss_reflected_fix.php |
| xss_stored | xss_stored_vuln.php | xss_stored_fix.php |
| xss_dom | xss_dom_vuln.php | xss_dom_fix.php |
| csrf | csrf_vuln.php | csrf_fix.php |
| cookie | 沿用 STEP 06 Session 設定 | cookie_fix.php |

提示詞：

```text
建立 config/security.php，使用 PHP Boolean Array 集中管理指定開關。只能由伺服器端設定，禁止 GET、POST、Cookie 或前端修改。使用固定模組路徑，未完成的教學模組不得被載入。CSP 獨立控制。先規劃模組介面及驗收方式，不一次修改所有模組。
```

## STEP 09｜三種 XSS

依序使用以下三段提示詞，每次只處理一項。教學情境由教師在隔離環境提供或確認；學生以無害文字、特殊字元與 DOM 檢查驗證修復，不蒐集 Cookie 或其他資料。

### 9.1 Reflected XSS：留言板編號

```text
分析留言板編號的資料來源、HTTP 傳遞、輸出位置與反射型 XSS 風險。完成 xss_reflected_fix.php，驗證編號型態及範圍，依 HTML 輸出情境編碼。與教師提供的教學情境比較。驗證正常編號、非法編號與特殊字元，不修改其他模組。
```

### 9.2 Stored XSS：留言內容清單

```text
分析留言輸入、SQLite 儲存、讀取及 HTML 輸出的關係。完成 xss_stored_fix.php，資料庫保留原始文字，輸出時依情境編碼。驗證新舊留言及顯示姓名的特殊字元安全呈現，不破壞原始資料。
```

### 9.3 DOM XSS：搜尋關鍵字

```text
分析搜尋關鍵字的 JavaScript Source 與 Sink。完成 xss_dom_fix.php，使用 textContent 等安全 API 顯示文字。以 F12 Elements 觀察特殊字元是否被當成文字，而非新增 HTML 元素。不得改變搜尋功能。
```

## STEP 10｜CSRF：送出留言

```text
分析 Session Cookie 自動攜帶與非預期請求的關係。完成 csrf_fix.php，使用 random_bytes 產生 Synchronizer Token，儲存於 Session，POST 使用 hash_equals 驗證。缺少或錯誤 Token 拒絕請求，不得寫入資料庫。正常 Token 可新增留言；未登入一律拒絕。與教師提供的隔離教學情境比較，說明 SameSite 可能影響觀察結果，不為了示範而全面降低 Cookie 防護。
```

驗收：正常、缺少、錯誤 Token、未登入四種情境；使用 SQLite 確認拒絕的請求沒有新增資料。

### 10.1 Session Cookie 防護：fix 與開關

提示詞：

```text
補上 STEP 06 暫緩的 Session Cookie 防護。使用 config/security.php 的 cookie Boolean 開關，true 載入 modules/cookie_fix.php，false 沿用 STEP 06 的 Session 設定，不另建弱化模組。開關僅由伺服器設定，不接受 GET、POST、Cookie 或前端控制。
cookie_fix.php 必須在任何輸出及 session_start() 前載入，使用 session_set_cookie_params 設定 HttpOnly=true、SameSite=Lax；Secure 依明確的環境設定，本機 HTTP 為 false，正式 HTTPS 為 true，不直接信任外部傳入的 X-Forwarded-Proto。不得重複啟動 Session。登出刪除 Cookie 時，Path、Domain 及相關屬性須與原設定一致。保留登入成功換發 SessionID 與既有 CSRF 防護。
完成後將 cookie 設為 true；後續階段保持啟用。需要一次修改多個檔案時，先列出原因、檔案清單、各檔目的、影響與驗證方式，取得我同意後執行。不要撰寫測試程式。
```

手動驗收：

1. 以 F12 → Network 查看登入回應的 Set-Cookie，並在 Application → Cookies 確認 HttpOnly、SameSite=Lax；本機 HTTP 的 Secure 為 false，HTTPS 環境才驗證 Secure=true。
2. 確認登入成功換發 SessionID、重新整理仍維持登入、POST 登出後無法存取留言板。
3. 如需比較開關，僅於隔離環境切換，登出並清除既有 Session Cookie 後重新登入，避免沿用舊 Cookie 影響觀察；完成後恢復 cookie=true。

HttpOnly 限制 JavaScript 讀取 Cookie；SameSite=Lax 不能取代 CSRF Token。cookie=true 表示啟用修復設定，本機 HTTP 的 Secure=false 不代表 cookie 開關關閉。
## STEP 11｜CSP 縱深防禦

```text
使用 csp 開關加入 Content-Security-Policy。優先本站資源，必要 inline JavaScript 使用每次回應產生的 Nonce，不使用 unsafe-inline 或 unsafe-eval。明確列出必要 CDN 來源。說明 CSP 不等於修復 XSS，也不能取代 CSRF Token。使用 F12 Network、Console、Elements 驗證。
```

先在核心修復啟用、CSP 關閉時驗收，再啟用 CSP 重測。教師可於隔離環境比較單一教學情境搭配 CSP 的差異；CSP 不保證阻擋所有 XSS。

### 11.1 PHP CSP 與 Nonce 範例

以下範例允許 jQuery 官方 CDN（`https://code.jquery.com`）、Bootstrap 5 的 jsDelivr CDN（`https://cdn.jsdelivr.net`）、Google Fonts 與 Font Awesome 的 cdnjs CDN；自訂 `aicus.css` 與 JavaScript 放在 `public/`。範例固定使用 jQuery 3.7.1 與 Bootstrap 5.3.8，並附上 SRI，升級時須同步更新網址與 integrity。原有 `config/security.php` 的 `csp` 開關設為 `true` 才啟用政策，其他防禦開關維持 `true`。

新增 `modules/csp.php`，每個請求只載入一次，且必須在任何 HTML、空白或其他輸出之前載入：

```php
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

在 `public/` 的頁面最前方載入模組，將同一個 Nonce 加到可信任的行內 `<script>`。允許清單內的外部腳本不需 Nonce。既有頁面請整合至共用入口或版型，避免重複產生 Nonce 或覆蓋其他安全標頭。

```php
<?php
require_once __DIR__ . '/../modules/csp.php';
$nonceAttr = htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <title>CSP 範例</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+TC:wght@400;700&amp;display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
          integrity="sha384-nRgPTkuX86pH8yjPJUAFuASXQSSl2/bBUiNV47vSYpKFxHJhbcrGnmlYpYJMeD7a" crossorigin="anonymous">
    <link rel="stylesheet" href="/aicus.css">
</head>
<body>
    <button type="button" id="hello" class="btn btn-primary"><i class="fa-solid fa-comment" aria-hidden="true"></i> 顯示訊息</button>
    <p id="message" aria-live="polite"></p>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
            integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <script nonce="<?= $nonceAttr ?>">
    document.getElementById('hello').addEventListener('click', () => {
        document.getElementById('message').textContent = '可信任的程式已執行';
    });
    </script>
</body>
</html>
```

| 指令 | 本範例的效果 |
|---|---|
| `default-src 'self'` | 未另訂規則的資源，預設只允許本站來源 |
| `script-src` | 允許本站、jQuery 官方 CDN、jsDelivr 的外部腳本；行內腳本仍須本次回應的 Nonce |
| `script-src-attr 'none'` | 禁止 `onclick` 等行內事件，改用 `addEventListener` |
| `style-src` | 允許本站、jsDelivr、Google Fonts 與 cdnjs CSS；行內樣式仍不允許 |
| `font-src` | 允許本站、Google Fonts 的 fonts.gstatic.com 與 cdnjs 字型檔 |
| `img-src 'self' data:` | 允許本站圖片及 Bootstrap CSS 使用的 data URI SVG |
| `object-src 'none'` | 禁止 `<object>` 等外掛內容 |
| `base-uri 'none'` | 禁止 `<base>` 改變相對網址基準 |
| `frame-ancestors 'none'` | 禁止其他頁面以 iframe 嵌入此頁 |
| `form-action 'self'` | 表單只允許提交至本站來源 |

將以下設定加入 `public/aicus.css`，套用 Google Fonts 的 Noto Sans TC（思源黑體）：

```css
body {
    font-family: 'Noto Sans TC', sans-serif;
}
```

Google Fonts 的 CSS 與字型檔來源不同，因此分別加入 `style-src` 的 `fonts.googleapis.com` 與 `font-src` 的 `fonts.gstatic.com`。Google Fonts CSS 可能依瀏覽器回傳不同內容，本例不設定固定 SRI。Font Awesome 使用固定 6.7.2 的 CSS + Web Fonts，CSS 附 SRI；僅開放 cdnjs 的樣式與字型來源，不需新增 JavaScript 來源或使用 Kit。裝飾圖示加上 `aria-hidden="true"`，保留按鈕文字。

Nonce 每次回應重新產生，不可寫死或保存在 Session 重複使用；只加在開發者確認可信任的腳本上，不可替使用者輸入的 HTML 自動補上 Nonce。外部腳本可寫成 `<script nonce="<?= $nonceAttr ?>" src="/app.js"></script>`。不要將 Nonce 放入 `onclick`，它不會授權行內事件。

此政策不含 `unsafe-inline`、`unsafe-eval`，僅圖片允許 `data:`，供 Bootstrap 內嵌 SVG 使用。Bootstrap 5 本身不依賴 jQuery；jQuery 供自訂功能使用，更新文字請用 `.text()`，不要將不可信任內容傳入 `.html()`。CDN 網域放行涵蓋該來源的其他腳本，因此載入標籤以固定版本及 SRI 限定檔案；不要加入萬用 `https:` 或 `*`。CSP 不取代輸出編碼、`textContent` 或 CSRF Token。

### 11.2 瀏覽器操作範例

1. 將 `csp` 設為 `true`，開啟頁面並按下按鈕，應顯示「可信任的程式已執行」。
2. 在 F12 → Network 選取 HTML 文件，查看 Response Headers 的 `Content-Security-Policy`，確認其 Nonce 與頁面腳本一致；重新整理後 Nonce 應改變。
3. 僅在隔離的教學頁面暫時移除該腳本的 `nonce` 屬性並重新載入；按鈕應失效，Console 應出現 CSP 阻擋訊息。完成後還原。
4. 在 Network 確認 Google Fonts CSS、字型檔及 Font Awesome 字型檔成功載入；按鈕應顯示留言圖示，Console 無相關 CSP 違規。
5. 如需先觀察相容性，可暫將標頭名稱改成 `Content-Security-Policy-Report-Only`；此模式只觀察、不阻擋，正式驗收須改回 `Content-Security-Policy`。本範例未設定報告接收端，請由開發者工具查看違規訊息。

參考：[MDN CSP 說明](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/CSP)、[script-src 指令](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Content-Security-Policy/script-src)、[Google Fonts CSS API](https://developers.google.com/fonts/docs/css2)、[Font Awesome 6.7.2 CDN](https://cdnjs.com/libraries/font-awesome/6.7.2)。

## STEP 12｜Bootstrap 5 套版與驗收

```text
使用 Bootstrap 5（jsDelivr CDN）美化登入與留言板，允許 jQuery 官方 CDN、Google Fonts 與 Font Awesome（cdnjs CSS + Web Fonts）；jQuery、Bootstrap 與 Font Awesome 版本固定並加入 SRI，保留原有功能及防禦。優先使用內建 class，必要 CSS 使用 public/aicus.css 與 aicus- 前綴。資源符合 CSP。若需一次修改多個檔案，先列出修改範圍與說明，取得我同意後執行。完成後審查 XSS、CSRF、Session、Cookie、CSP、資料庫路徑及 Git 排除規則，列出實際測試與尚未驗證項目。
```

```bash
find . -type f -name '*.php' -exec php -l {} \;
git status --short
git diff
git ls-files
```

確認所有核心防禦與 CSP 已啟用，且沒有敏感檔案被追蹤，再提交：

```bash
git add .
git diff --cached
git commit -m "Complete phase 1 XSS and CSRF lab"
git tag phase1-complete
```

# 第二階段：SQL Injection 與 PDO

沿用第一階段專案，不重建留言板。維持所有 XSS、CSRF、Cookie 與 CSP 防禦。

## STEP 13｜備份與建立第二階段分支

停止 PHP Server（Ctrl+C），在專案目錄執行：

```bash
git status --short
git switch -c phase2-sqli
set -a; source .dev.env; set +a
sqlite3 "$SQLITE_DB_PATH" '.backup /tmp/guestbook-phase1-backup.sqlite'
chmod 600 /tmp/guestbook-phase1-backup.sqlite
php -m | grep -Ei '^(PDO|pdo_sqlite|sqlite3)$'
```

備份僅含虛構實習資料；若備份檔已存在，先選擇其他檔名，避免覆寫。Git 分支不會備份 SQLite 資料。

提示詞：

```text
閱讀 AGENTS.md 及第一階段程式。規劃第二階段：帳密登入、密碼雜湊、登入與留言板查詢的 SQL Injection 原理及防禦、SQLite3 參數化查詢、PDO Prepared Statement。維持第一階段安全機制。僅在回覆中提出資料庫遷移與驗收方式，不建立待辦文件，不修改應用程式。後續依教材步驟執行；需要一次修改多個檔案時，先列出修改說明，取得我同意後執行。
```

## STEP 14｜資料庫遷移與帳密登入

```text
依本步驟 規劃 users 增加 password_hash 欄位的非破壞性遷移。使用 PHP password_hash() 建立虛構 student 的實習密碼雜湊，使用 password_verify() 驗證。不得儲存明文密碼，不在 Git 提交密碼。登入畫面改為帳號與密碼，移除直接登入按鈕及舊的免密碼登入入口。登入成功換發 SessionID，保留登入 CSRF 防護。失敗使用一致的錯誤訊息。先說明修改範圍及回復方式。
```

依 AI 提供且經審查的遷移指令執行，再檢查：

```bash
sqlite3 "$SQLITE_DB_PATH" '.schema users'
```

驗收：正確帳密登入、錯誤帳密拒絕、未登入拒絕、舊免密碼入口失效。

## STEP 15｜登入與留言板 SQL Injection 原理

```text
針對帳密登入的使用者查詢與留言板搜尋，分析 SQL 語句結構、資料來源、參數及 SQL Injection 風險。使用教師提供的隔離教學案例進行對照，不對外部網站測試。分別規劃 sqli_login 與 sqli_board 兩個實習開關及對應修復模組，預設 true。說明參數化查詢如何分離 SQL 結構與資料。先提供分析及測試計畫，不修改其他防禦。
```

驗收：正常輸入可查詢；含引號等特殊字元的輸入不改變查詢結構；錯誤帳密不登入；搜尋不回傳非預期資料；資料庫無非預期異動。

## STEP 16｜SQLite3 參數化查詢

```text
逐一審查登入與留言板 SQL。說明 SQLite3 prepare、bindValue、execute 的角色，確保所有外部輸入以參數傳遞。排序欄位等無法參數化的 SQL 識別字使用固定白名單。保留 password_verify 與既有防禦。僅處理本步驟，提供實際驗證結果；需要一次修改多個檔案時，先列出修改說明，取得我同意後執行。
```

## STEP 17｜導入 PDO

```text
說明 SQLite3 與 PDO 的差異。依本步驟 將資料庫連線及查詢逐步改為 PDO SQLite，使用 prepare、execute 與適當的參數型態。每次連線啟用外鍵約束，錯誤不向使用者揭露敏感資訊。維持既有資料、帳密登入、留言板與所有安全防禦。多檔案修改須先取得同意。
```

```bash
php -m | grep -Ei '^(PDO|pdo_sqlite)$'
php -S localhost:8000 -t public
```

重新驗證登入、登出、新增、搜尋、XSS、CSRF、CSP 及 SQLi 防禦。

## STEP 18｜最終安全審查

```text
閱讀 AGENTS.md 與所有程式碼，進行安全審查。檢查 SQL Injection、密碼雜湊、登入繞過、Session、cookie 開關與 cookie_fix.php、Cookie 屬性、三種 XSS、CSRF、CSP、URL 驗證、環境設定、資料庫權限及 Web Document Root。列出高、中、低風險、檔案及行號、修復建議與驗證方式。區分教師指定教學情境與非預期漏洞；未測試標示未驗證。僅審查，不直接修改。
```

```bash
find . -type f -name '*.php' -exec php -l {} \;
git status --short
git diff
git ls-files
```

確認所有防禦開關均啟用，完成審查後提交：

```bash
git add .
git diff --cached
git commit -m "Complete phase 2 SQL injection defense lab"
git log --oneline
```

# 附錄 A｜日常啟動

```bash
cd ~/projects/guestbook
set -a
source .dev.env
set +a
php -S localhost:8000 -t public
```

停止使用 Ctrl+C。僅載入自己建立並已審查的環境檔，因為 source 會執行 shell 內容。

# 附錄 B｜通用逐步操作提示詞

```text
閱讀 AGENTS.md，依我貼上的教材 STEP 執行，不另建 TODO.md 或其他待辦文件。單一檔案修改直接執行；若需一次修改多個檔案，先說明目的、檔案清單、各檔修改原因、影響與驗證方式，等待我明確同意後執行。完成後提供必要 Diff 與執行情況，未驗證明確標示。除非我要求，不撰寫測試程式。不要擅自進行下一個 STEP。
```

# 附錄 C｜學生繳交清單

- [ ] AGENTS.md、初始化與遷移 SQL、環境設定範本
- [ ] 第一階段與第二階段 Git 提交紀錄
- [ ] 登入、留言、搜尋功能驗證
- [ ] 三種 XSS 與 CSRF 修復前後觀察紀錄
- [ ] CSP 與 Cookie 屬性觀察紀錄
- [ ] SQLite3 與 PDO 參數化查詢比較
- [ ] SQLi 防禦驗收及 AI 安全審查報告
- [ ] 所有防禦已啟用，無真實個資、密碼、SessionID 或環境設定檔提交

本手冊提供操作流程與提示詞，並非已執行驗證的完整 PHP 專案。教學模組及其對照案例由教師確認後使用；實際檔案結構與遷移指令以核准的專案設計為準。
