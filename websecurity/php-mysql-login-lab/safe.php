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
