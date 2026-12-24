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
