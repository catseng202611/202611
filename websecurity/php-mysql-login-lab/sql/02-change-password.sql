-- 由具有 UPDATE 權限的資料庫管理帳號執行。
USE school_lab;

UPDATE appusers
SET userpwd = SHA2('LabNext!2026', 256)
WHERE userid = 'lab_student';

-- 不輸出密碼或雜湊值。
SELECT userid, username, isactive
FROM appusers
WHERE userid = 'lab_student';
