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
