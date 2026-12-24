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
