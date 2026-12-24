-- 僅供獨立教學資料庫；執行前確認資料庫名稱與是否已有同名資料表。
USE school_lab;

CREATE TABLE appusers (
    userid VARCHAR(50) PRIMARY KEY,
    userpwd VARCHAR(255) NOT NULL,
    username VARCHAR(100) NOT NULL,
    isactive TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARSET=utf8mb4;

INSERT INTO appusers (userid, userpwd, username)
VALUES
    ('lab_admin', SHA2('LabOnly!2026', 256), '教學管理者'),
    ('lab_student', SHA2('LabOnly!2026', 256), '教學學生');

SELECT userid, username, isactive FROM appusers;
