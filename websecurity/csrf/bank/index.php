<?php
/**
 * CSRF 教學實作 - 受害銀行系統 (Port 8000)
 * 啟動指令: php -S 127.0.0.1:8000 -t bank
 * 
 * 包含三種教學情境切換：
 * 1. get_vuln   (情境一：GET 轉帳漏洞)
 * 2. post_vuln  (情境二：POST 轉帳漏洞)
 * 3. csrf_token (情境三：CSRF Token 防禦)
 */

// 為了教學展示，設定 Session Cookie
// 注意：在真實防禦中，應設定 'samesite' => 'Lax' 或 'Strict' 並搭配 CSRF Token
session_start();

// 初始化模擬資料庫 (存放在 Session 中方便課堂重複重置)
if (!isset($_SESSION['balance'])) {
    $_SESSION['balance'] = 10000;
}
if (!isset($_SESSION['logs'])) {
    $_SESSION['logs'] = [];
}
if (!isset($_SESSION['mode'])) {
    $_SESSION['mode'] = 'get_vuln'; // 預設情境一
}
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

$message = '';
$msg_type = 'info';

// 切換教學情境模式
if (isset($_GET['set_mode'])) {
    $allowed_modes = ['get_vuln', 'post_vuln', 'csrf_token'];
    if (in_array($_GET['set_mode'], $allowed_modes)) {
        $_SESSION['mode'] = $_GET['set_mode'];
        // 每次切換模式重新產生 Token
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
        $message = "已切換教學情境為：" . htmlspecialchars($_GET['set_mode']);
        $msg_type = 'success';
    }
}

// 處理重置帳戶
if (isset($_GET['action']) && $_GET['action'] === 'reset') {
    $_SESSION['balance'] = 10000;
    $_SESSION['logs'] = [];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    $message = "帳戶餘額與紀錄已重置！";
    $msg_type = 'info';
}

// 處理登出
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION['logged_in'] = false;
    unset($_SESSION['user']);
    $message = "已登出銀行，清除登入狀態。";
    $msg_type = 'info';
}

// 處理登入
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $_SESSION['logged_in'] = true;
    $_SESSION['user'] = $_POST['username'] ?? 'student_alice';
    // 登入後重新產生 Session ID 避免 Session Fixation
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    $message = "登入成功！Session 已建立。";
    $msg_type = 'success';
}

// 核心轉帳處理函式
function process_transfer($to, $amount, $method, $token_provided = null) {
    global $message, $msg_type;
    $mode = $_SESSION['mode'];
    $now = date('H:i:s');

    if (empty($_SESSION['logged_in'])) {
        $message = "❌ 轉帳失敗：使用者未登入 (無有效 Session)！";
        $msg_type = 'danger';
        return;
    }

    if ($amount <= 0) {
        $message = "❌ 轉帳失敗：金額必須大於 0。";
        $msg_type = 'warning';
        return;
    }

    // --- 情境三：CSRF Token 防禦驗證 ---
    if ($mode === 'csrf_token') {
        if (!$token_provided || !hash_equals($_SESSION['csrf_token'], $token_provided)) {
            $_SESSION['logs'][] = [
                'time' => $now,
                'to' => $to,
                'amount' => $amount,
                'method' => $method,
                'status' => 'blocked',
                'note' => '缺少或無效的 CSRF Token (已攔截)'
            ];
            $message = "🛡️ 防禦成功！偵測到無效的 CSRF Token，已阻擋來自外部的轉帳請求 ($method)！";
            $msg_type = 'success';
            return;
        }
    }

    // --- 情境二：僅接受 POST (但未驗證 Token，依然有 CSRF 漏洞) ---
    if ($mode === 'post_vuln' && $method !== 'POST') {
        $message = "⚠️ 情境二僅接受 POST 請求，請使用 POST 表單轉帳。";
        $msg_type = 'warning';
        return;
    }

    if ($_SESSION['balance'] < $amount) {
        $message = "❌ 餘額不足！";
        $msg_type = 'danger';
        return;
    }

    // 執行扣款
    $_SESSION['balance'] -= $amount;
    $is_evil = ($to === 'hacker_evil');
    $_SESSION['logs'][] = [
        'time' => $now,
        'to' => $to,
        'amount' => $amount,
        'method' => $method,
        'status' => $is_evil ? 'hacked' : 'ok',
        'note' => $is_evil ? '遭受 CSRF 跨站攻擊轉出！' : '正常轉帳'
    ];

    if ($is_evil) {
        $message = "🚨 警告！帳戶剛被轉出 \$$amount 給 $to (請求方式: $method)！";
        $msg_type = 'danger';
    } else {
        $message = "✅ 成功轉出 \$$amount 給 $to (請求方式: $method)。";
        $msg_type = 'success';
    }
}

// 接收 GET 轉帳請求 (情境一與情境三測試)
if (isset($_GET['action']) && $_GET['action'] === 'transfer') {
    $to = htmlspecialchars($_GET['to'] ?? '');
    $amount = (int)($_GET['amount'] ?? 0);
    $token = $_GET['csrf_token'] ?? null;
    process_transfer($to, $amount, 'GET', $token);
}

// 接收 POST 轉帳請求 (情境二與情境三測試)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'transfer') {
    $to = htmlspecialchars($_POST['to'] ?? '');
    $amount = (int)($_POST['amount'] ?? 0);
    $token = $_POST['csrf_token'] ?? null;
    process_transfer($to, $amount, 'POST', $token);
}

$mode = $_SESSION['mode'];
$is_logged_in = !empty($_SESSION['logged_in']);
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>MyBank 銀行系統 (Port 8000) - <?= strtoupper($mode) ?></title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #1e293b; margin: 0; padding: 20px; }
        .container { max-width: 750px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); overflow: hidden; }
        .header { background: #1e40af; color: #fff; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; }
        .nav-modes { background: #e2e8f0; padding: 10px 24px; display: flex; gap: 10px; font-size: 13px; align-items: center; }
        .nav-modes a { text-decoration: none; padding: 6px 12px; border-radius: 6px; color: #334155; background: #fff; font-weight: bold; }
        .nav-modes a.active { background: #0f172a; color: #38bdf8; }
        .content { padding: 24px; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; font-weight: 500; }
        .alert-info { background: #e0f2fe; color: #0369a1; }
        .alert-success { background: #dcfce7; color: #15803d; }
        .alert-warning { background: #fef3c7; color: #b45309; }
        .alert-danger { background: #fee2e2; color: #b91c1c; }
        .balance-card { background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .balance-card .amount { font-size: 32px; font-weight: bold; font-family: monospace; margin-top: 4px; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px; margin-bottom: 20px; }
        .btn { display: inline-block; padding: 8px 16px; background: #2563eb; color: #fff; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 14px; font-weight: bold; }
        .btn:hover { background: #1d4ed8; }
        .btn-outline { background: #fff; color: #334155; border: 1px solid #cbd5e1; }
        code { background: #1e293b; color: #4ade80; padding: 4px 8px; border-radius: 4px; font-size: 12px; display: block; margin: 8px 0; word-break: break-all; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 10px; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0; }
        tr.hacked { background: #fee2e2; color: #991b1b; }
        tr.blocked { background: #dcfce7; color: #166534; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div>
            <h2 style="margin:0;">🏦 MyBank 網路銀行</h2>
            <small>伺服器位址: http://127.0.0.1:8000 (受害網站)</small>
        </div>
        <div>
            <?php if ($is_logged_in): ?>
                <span>Hi, <strong><?= htmlspecialchars($_SESSION['user']) ?></strong></span>
                <a href="?action=reset" class="btn btn-outline" style="margin-left:8px; font-size:12px;">重置餘額</a>
                <a href="?action=logout" class="btn btn-outline" style="margin-left:4px; font-size:12px;">登出</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 教學情境切換列 -->
    <div class="nav-modes">
        <span><strong>切換教學情境：</strong></span>
        <a href="?set_mode=get_vuln" class="<?= $mode === 'get_vuln' ? 'active' : '' ?>">情境一：GET 漏洞</a>
        <a href="?set_mode=post_vuln" class="<?= $mode === 'post_vuln' ? 'active' : '' ?>">情境二：POST 漏洞</a>
        <a href="?set_mode=csrf_token" class="<?= $mode === 'csrf_token' ? 'active' : '' ?>">情境三：CSRF Token 防禦</a>
    </div>

    <div class="content">
        <?php if ($message): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= $message ?></div>
        <?php endif; ?>

        <?php if (!$is_logged_in): ?>
            <!-- 登入畫面 -->
            <div class="box" style="max-width: 360px; margin: 20px auto; text-align: center;">
                <h3>請先登入銀行</h3>
                <p style="font-size:13px; color:#64748b;">登入後伺服器會寫入 <code>PHPSESSID</code> Cookie</p>
                <form method="POST">
                    <input type="text" name="username" value="student_alice" readonly style="width:90%; padding:8px; margin-bottom:12px; border:1px solid #cbd5e1; border-radius:6px;">
                    <button type="submit" name="login" value="1" class="btn" style="width:100%;">登入銀行 (建立 Session)</button>
                </form>
            </div>
        <?php else: ?>
            <!-- 帳戶資料 -->
            <div class="balance-card">
                <div style="font-size:13px; opacity:0.9;">活期存款餘額 (TWD)</div>
                <div class="amount">$<?= number_format($_SESSION['balance']) ?></div>
            </div>

            <!-- 轉帳功能區 (依情境顯示) -->
            <div class="box">
                <?php if ($mode === 'get_vuln'): ?>
                    <h4 style="margin-top:0; color:#b45309;">⚠️ 情境一：有漏洞的 GET 轉帳連結</h4>
                    <p style="font-size:13px;">直接透過網址參數執行轉帳，外部網站只要用 <code>&lt;img src="..."&gt;</code> 就能偽造請求！</p>
                    <code>http://127.0.0.1:8000/?action=transfer&amp;to=bob&amp;amount=500</code>
                    <a href="?action=transfer&to=bob&amount=500" class="btn">正常轉帳 $500 給 bob (GET)</a>

                <?php elseif ($mode === 'post_vuln'): ?>
                    <h4 style="margin-top:0; color:#b45309;">⚠️ 情境二：僅用 POST 的轉帳表單 (仍無 CSRF Token)</h4>
                    <p style="font-size:13px;">雖然防住了 <code>&lt;img&gt;</code> GET 攻擊，但外部網站依然能用「隱藏的自動送出 POST 表單」攻擊！</p>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="transfer">
                        <input type="hidden" name="to" value="bob">
                        <input type="hidden" name="amount" value="500">
                        <button type="submit" class="btn">正常轉帳 $500 給 bob (POST)</button>
                    </form>

                <?php else: ?>
                    <h4 style="margin-top:0; color:#15803d;">🛡️ 情境三：已啟用 CSRF Token 防禦</h4>
                    <p style="font-size:13px;">伺服器核發隨機令牌，外部網站因為「同源政策」無法得知此 Token，偽造請求會被攔截。</p>
                    <code>目前的 CSRF Token: <?= $_SESSION['csrf_token'] ?></code>
                    <div style="display:flex; gap:10px; margin-top:10px;">
                        <a href="?action=transfer&to=bob&amount=500&csrf_token=<?= $_SESSION['csrf_token'] ?>" class="btn" style="background:#16a34a;">帶 Token 正常轉帳 (GET)</a>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="action" value="transfer">
                            <input type="hidden" name="to" value="bob">
                            <input type="hidden" name="amount" value="500">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <button type="submit" class="btn" style="background:#16a34a;">帶 Token 正常轉帳 (POST)</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 交易紀錄 -->
            <div>
                <h4 style="margin-bottom:8px;">交易紀錄</h4>
                <table>
                    <thead>
                        <tr><th>時間</th><th>對象</th><th>金額</th><th>方式</th><th>狀態/備註</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($_SESSION['logs'])): ?>
                            <tr><td colspan="5" style="text-align:center; color:#94a3b8;">尚無交易紀錄</td></tr>
                        <?php else: ?>
                            <?php foreach (array_reverse($_SESSION['logs']) as $log): ?>
                                <tr class="<?= $log['status'] === 'hacked' ? 'hacked' : ($log['status'] === 'blocked' ? 'blocked' : '') ?>">
                                    <td><?= $log['time'] ?></td>
                                    <td><strong><?= $log['to'] ?></strong></td>
                                    <td>$<?= number_format($log['amount']) ?></td>
                                    <td><?= $log['method'] ?></td>
                                    <td><?= $log['note'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>