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
