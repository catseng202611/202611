# 課堂 mysql 練習
![alt text](image.png)
## 確認 mysql 服務：

``` bash
mysql --version
```

```bash
sudo systemctl status mysql
# 若沒有啟用
sudo systemctl start mysql
# 沒有安裝
sudo apt update
sudo apt install default-mysql-server default-mysql-clientsudo
```

## 使用 root 建立資料庫與帳號

``` bash
sudo mysql
```

``` sql
-- 'localhost' | '%'
CREATE DATABASE school_lab
CHARACTER SET utf8mb4;

CREATE USER 'dbschoolowner'@'localhost'
IDENTIFIED BY 'KaliMysql';


CREATE USER 'dbschoolcrud'@'localhost'
IDENTIFIED BY 'KaliMysql';

GRANT ALL PRIVILEGES ON school_lab.*
TO 'dbschoolowner'@'localhost'
WITH GRANT OPTION;

CREATE USER 'dbschoolexec'@'localhost'
IDENTIFIED BY 'KaliMysql';

```

## 使用 root 看資料庫與帳號資訊

### 通用指令
``` sql
-- 查看目前登入帳號
SELECT USER();

-- 查看目前有效權限帳號
SELECT CURRENT_USER();

-- 查看目前資料庫
SELECT DATABASE();

-- 查看資料庫版本
SELECT VERSION();

-- 查看伺服器名稱
SELECT @@hostname;

-- 查看伺服器時間
SELECT NOW();

-- 執行基本運算
SELECT 1 + 2;

-- 查看自身權限
SHOW GRANTS;

-- 查看連線編號
SELECT CONNECTION_ID();
```
### 受權限限制的資訊查詢

```sql
-- 查看可見的資料庫
SHOW DATABASES;

-- 進入 school_lab 資料庫
USE school_lab;

-- 查看可見的資料表
SHOW TABLES;

-- 查看資料表結構
DESCRIBE Product;

-- 查看資料表建立語法
SHOW CREATE TABLE Product;

-- 查看資料表索引
SHOW INDEX FROM Product;

-- 查看預存程序
SHOW PROCEDURE STATUS;

-- 查看資料庫使用者（需要額外授權）
SELECT User, Host FROM mysql.user;
```

## 使用 dbschoolowner

``` bash
mysql -u dbschoolowner -p school_lab
```

``` sql
-- CRUD 帳號
CREATE TABLE courses (
    cid INT PRIMARY KEY AUTO_INCREMENT,
    cname VARCHAR(100) NOT NULL
);

INSERT INTO courses (cname) VALUES
('PHP'),
('MySQL'),
('Website Security');

GRANT SELECT, INSERT, UPDATE, DELETE ON school_lab.* 
TO 'dbschoolcrud'@'localhost';

-- SP 帳號
DELIMITER //

CREATE PROCEDURE list_courses()
BEGIN
    SELECT cid, cname FROM courses;
END //

CREATE PROCEDURE list_courses_by_cid(IN p_cid INT)
BEGIN
    SELECT cid, cname FROM courses WHERE cid = p_cid;
END //

DELIMITER ;

GRANT EXECUTE ON school_lab.* 
TO 'dbschoolexec'@'localhost';

```

## 使用 dbschoolcrud

``` bash
mysql -u dbschoolcrud -p school_lab
```
```sql
-- 成功
SELECT * FROM school_lab.courses;
-- 成功
INSERT INTO courses (cname) VALUES
('ASP');
-- 成功
UPDATE courses set cname = 'ASP.NET' where cname = 'ASP';
-- 成功
DELETE FROM courses where cname = 'ASP.NET';

-- 失敗
CALL list_courses();
CALL list_courses_by_cid(1);

```

## 使用 dbschoolexec

``` bash
mysql -u dbschoolexec -p school_lab
```
```sql
-- 失敗
SELECT * FROM school_lab.courses;
-- 失敗
INSERT INTO courses (cname) VALUES
('ASP');
-- 失敗
UPDATE courses set cname = 'ASP.NET' where cname = 'ASP';
-- 失敗
DELETE courses where cname = 'ASP.NET';

-- 成功
CALL list_courses();
CALL list_courses_by_cid(1);

```

## PHP SAMPLE


``` php
<?php

$conn = new mysqli(
    "localhost",
    "dbschoolexec",
    "KaliMysql",
    "school_lab"
);

$conn->set_charset("utf8mb4");

$sp = $_GET["sp"] ?? "CALL list_courses();";

// 刻意保留 SQL Injection 漏洞
$sql = $sp;

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    echo $row["cid"] . "<br />";
    echo $row["cname"] . "<br />";
}

$conn->close();

?>
```

### 組字串呼叫 `list_courses_by_cid`（含 SQL Injection 漏洞）

``` php
<?php

$conn = new mysqli(
    "localhost",
    "dbschoolexec",
    "KaliMysql",
    "school_lab"
);

$conn->set_charset("utf8mb4");

$cid = $_GET["cid"] ?? "1";

// 刻意保留 SQL Injection 漏洞（直接組字串）
$sql = "CALL list_courses_by_cid(" . $cid . ");";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    echo $row["cid"] . "<br />";
    echo $row["cname"] . "<br />";
}

$conn->close();

?>
```

### 用 SQL 組字串查詢（含 SQL Injection 漏洞）

``` php
<?php

$conn = new mysqli(
    "localhost",
    "dbschoolcrud",
    "KaliMysql",
    "school_lab"
);

$conn->set_charset("utf8mb4");

$cid = $_GET["cid"] ?? "1";

// 刻意保留 SQL Injection 漏洞（直接組字串）
$sql = "SELECT cid, cname FROM courses WHERE cid = " . $cid . ";";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    echo $row["cid"] . "<br />";
    echo $row["cname"] . "<br />";
}

$conn->close();

?>
```

### 使用 PDO 參數化呼叫 `list_courses_by_cid`（防止 SQL Injection）

``` php
<?php

$pdo = new PDO(
    "mysql:host=localhost;dbname=school_lab;charset=utf8mb4",
    "dbschoolexec",
    "KaliMysql",
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

$cid = $_GET["cid"] ?? "1";

$stmt = $pdo->prepare("CALL list_courses_by_cid(:cid)");
$stmt->bindValue(":cid", $cid, PDO::PARAM_INT);
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row["cid"] . "<br />";
    echo $row["cname"] . "<br />";
}

$pdo = null;

?>
```

### 使用 PDO 參數化查詢 SQL（防止 SQL Injection）

``` php
<?php

$pdo = new PDO(
    "mysql:host=localhost;dbname=school_lab;charset=utf8mb4",
    "dbschoolcrud",
    "KaliMysql",
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

$cid = $_GET["cid"] ?? "1";

$stmt = $pdo->prepare("SELECT cid, cname FROM courses WHERE cid = :cid");
$stmt->bindValue(":cid", $cid, PDO::PARAM_INT);
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row["cid"] . "<br />";
    echo $row["cname"] . "<br />";
}

$pdo = null;

?>
```

### 資料庫備份還原

1. 備份

Kali 終端機

``` bash
sudo mysqldump school_lab > school_lab.sql
ls -lh school_lab.sql
```

2. 還原

Kali 終端機

``` bash
sudo mysql school_lab < school_lab.sql
sudo mysql school_lab -e "SHOW TABLES;"
```


