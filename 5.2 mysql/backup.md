# MySQL 資料庫排程備份

## 1. mysqldump 基礎指令

備份指定資料庫：

```bash
mysqldump -u username -p school_lab > school_lab.sql
```

備份所有資料庫：

```bash
mysqldump -u username -p --all-databases > all.sql
```

還原資料庫：

```bash
mysql -u username -p school_lab < school_lab.sql
```

## 2. 建立專用備份帳號

遵循最小權限原則，不使用 root 或網站應用程式帳號執行備份。

使用資料庫管理員身分登入：

```bash
sudo mysql
```

建立備份帳號：

```sql
CREATE USER 'backup_user'@'localhost'
IDENTIFIED BY 'KaliMysql';
```

授予指定資料庫的備份權限：

```sql
GRANT SELECT, SHOW VIEW, TRIGGER
ON school_lab.*
TO 'backup_user'@'localhost';
```

確認帳號權限：

```sql
SHOW GRANTS FOR 'backup_user'@'localhost';
```

### 權限說明

| 權限 | 說明 |
| --- | --- |
| SELECT | 讀取資料表內容 |
| SHOW VIEW | 取得 View 定義 |
| TRIGGER | 取得 Trigger 定義 |
| EVENT | 備份 Event 時需要 |
| LOCK TABLES | 鎖定資料表，使用 InnoDB 搭配 --single-transaction 通常不需要 |

若需要備份 Stored Procedure、Function，須依 MySQL 或 MariaDB 版本確認額外權限。

備份帳號不需要授予下列權限：

- INSERT
- UPDATE
- DELETE
- CREATE
- DROP
- ALTER
- FILE
- GRANT OPTION

### 資料庫帳號分工

| 帳號 | 用途 |
| --- | --- |
| root | 資料庫管理 |
| app_user | 網站應用程式 |
| backup_user | 排程備份 |
| restore_user | 資料庫還原 |

注意：Linux 作業系統帳號與 MySQL 資料庫帳號是不同的帳號體系。

## 3. 建立資料庫連線設定

避免將帳號及密碼直接寫在備份腳本或 crontab 中。

使用負責執行備份排程的 Linux 帳號建立設定檔：

```bash
nano ~/.my.cnf
```

設定內容：

```ini
[client]
host=localhost
user=backup_user
password=your_password
```

限制檔案權限：

```bash
chmod 600 ~/.my.cnf
```

只有檔案擁有者可以讀取及修改。

測試連線：

```bash
mysql -e "SHOW DATABASES;"
```

測試備份：

```bash
mysqldump --single-transaction --no-tablespaces school_lab > school_lab.sql
```

## 4. 建立備份腳本

```bash
nano ~/backup_mysql.sh
```

腳本內容：

```bash
#!/bin/bash

set -e
set -o pipefail
umask 077

BACKUP_DIR="$HOME/backup/mysql"
DB_NAME="school_lab"
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_FILE="$BACKUP_DIR/${DB_NAME}_${DATE}.sql.gz"

mkdir -p "$BACKUP_DIR"

trap 'rm -f "${BACKUP_FILE}.tmp"' EXIT

mysqldump --single-transaction --no-tablespaces "$DB_NAME" \
    | gzip > "${BACKUP_FILE}.tmp"

gzip -t "${BACKUP_FILE}.tmp"

mv "${BACKUP_FILE}.tmp" "$BACKUP_FILE"

echo "$(date) Backup completed: $BACKUP_FILE"
```

### 參數說明

| 參數 | 說明 |
| --- | --- |
| set -e | 指令執行失敗時停止腳本 |
| set -o pipefail | 管線中任一指令失敗時回報錯誤 |
| umask 077 | 限制新建檔案及目錄的存取權限 |
| mkdir -p | 建立目錄，已存在時不報錯 |
| --single-transaction | 提供 InnoDB 一致性快照備份 |
| --no-tablespaces | 不備份 Tablespace 資訊，減少額外權限需求 |
| gzip | 壓縮備份檔案 |
| gzip -t | 檢查壓縮檔完整性 |
| trap | 腳本結束時清除暫存檔 |
| mv | 備份成功後才產生正式備份檔 |
| date | 產生包含日期及時間的檔名 |

注意：--single-transaction 主要適用於 InnoDB，
無法保證非交易型資料表的一致性，
備份期間也應避免執行資料表結構異動。

## 5. 手動執行與驗證

設定腳本執行權限：

```bash
chmod 700 ~/backup_mysql.sh
```

執行備份：

```bash
~/backup_mysql.sh
```

查看備份結果：

```bash
ls -lh ~/backup/mysql/
```

檢查壓縮檔完整性：

```bash
gzip -t ~/backup/mysql/school_lab_20261224_030000.sql.gz
```

查看備份內容：

```bash
zcat ~/backup/mysql/school_lab_20261224_030000.sql.gz | head -n 30
```

請將範例檔名替換成實際產生的備份檔名。

## 6. 使用 crontab 設定排程

編輯目前 Linux 使用者的排程：

```bash
crontab -e
```

每天凌晨 3 點執行備份：

```cron
0 3 * * * /bin/bash "$HOME/backup_mysql.sh" >> "$HOME/backup_mysql.log" 2>&1
```

查看目前排程：

```bash
crontab -l
```

查看執行紀錄：

```bash
cat ~/backup_mysql.log
```

確認 Cron 服務狀態：

```bash
systemctl status cron
```

若尚未啟動：

```bash
sudo systemctl enable --now cron
```

### 常用排程設定

| 排程 | 說明 |
| --- | --- |
| `0 3 * * *` | 每天凌晨 3 點 |
| `0 3 * * 0` | 每週日凌晨 3 點 |
| `0 3 1 * *` | 每月 1 日凌晨 3 點 |
| `0 */6 * * *` | 每 6 小時 |
| `*/5 * * * *` | 每 5 分鐘，適合測試 |

排程時間以伺服器的時區設定為準。

確認時區：

```bash
timedatectl
```

## 7. 自動清除過期備份

查看超過 30 天的備份：

```bash
find "$HOME/backup/mysql" -type f -name "school_lab_*.sql.gz" -mtime +30
```

確認清單無誤後，才加入刪除參數：

```bash
find "$HOME/backup/mysql" -type f -name "school_lab_*.sql.gz" -mtime +30 -delete
```

可將此指令加入備份腳本最後一行，
使其在新備份成功後才清除過期備份。

## 8. 還原資料庫

建議先建立獨立的測試資料庫，避免覆蓋正式資料。

使用資料庫管理員建立測試資料庫：

```sql
CREATE DATABASE school_lab_test
CHARACTER SET utf8mb4;
```

使用具備還原權限的帳號執行還原：

```bash
gunzip -c school_lab_20261224_030000.sql.gz \
    | mysql -u restore_user -p school_lab_test
```

還原帳號必須具備目標資料庫所需的建立及寫入權限。

注意：backup_user 只有備份所需權限，
不能直接用來還原資料庫。

還原後檢查：

- 資料表數量
- 資料筆數
- View
- Trigger
- 資料完整性
- 應用程式是否正常運作

## 9. mysqldump 常用參數

| 參數 | 說明 |
| --- | --- |
| --single-transaction | InnoDB 一致性快照備份 |
| --no-tablespaces | 不備份 Tablespace 資訊 |
| --all-databases | 備份所有資料庫 |
| --databases | 包含建立及選擇資料庫的語句 |
| --no-data | 僅備份資料表結構 |
| --no-create-info | 僅備份資料 |
| --routines | 備份 Stored Procedure 與 Function |
| --triggers | 備份 Trigger，預設啟用 |
| --events | 備份 Event Scheduler |

僅備份資料表結構：

```bash
mysqldump --no-data --no-tablespaces school_lab > schema.sql
```

僅備份資料：

```bash
mysqldump --no-create-info --no-tablespaces school_lab > data.sql
```

備份資料庫及相關物件：

```bash
mysqldump --single-transaction --no-tablespaces \
    --routines --triggers --events school_lab > school_lab.sql
```

注意：備份相關物件可能需要額外的資料庫權限。

## 10. MariaDB 相容性

Kali Linux 使用的資料庫可能為 MariaDB。

確認版本：

```bash
mysql --version
```

MariaDB 建議使用：

```bash
mariadb-dump --single-transaction --no-tablespaces school_lab > school_lab.sql
```

還原：

```bash
mariadb -u restore_user -p school_lab_test < school_lab.sql
```

基本操作與 MySQL 相近，但部分參數及權限要求可能因版本而異。

## 11. 備份安全注意事項

- 使用獨立的備份帳號。
- 遵循最小權限原則。
- 不使用 root 執行例行備份。
- 不將資料庫密碼直接寫在指令或 crontab 中。
- 不將備份檔案放在網站公開目錄。
- 限制備份檔案及連線設定檔的存取權限。
- 避免將連線設定檔提交至 Git。
- 定期檢查備份執行紀錄。
- 定期執行還原測試。
- 避免保留執行失敗產生的不完整備份。
- 建立異地備份及離線備份機制。
- 涉及個人資料的備份應考慮加密。
- 注意 gzip 僅提供壓縮功能，不提供加密功能。

## 12. 3-2-1 備份原則

- 3：至少保留三份資料，包含原始資料。
- 2：使用至少兩種不同的儲存媒介。
- 1：至少保留一份異地備份。

## 重點

- 備份與還原使用不同權限的帳號。
- 備份帳號不應具有修改正式資料的權限。
- 自動備份不代表備份一定成功。
- 壓縮檔完整不代表資料庫一定可以還原。
- 同一台主機上的備份無法防範主機整體損毀。

**備份成功不代表還原成功，只有經過實際還原驗證的備份，才能確認其可用性。**