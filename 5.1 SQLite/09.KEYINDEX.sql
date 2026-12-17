-- SQLITE 專用
-- 主鍵與唯一鍵
PRAGMA table_info('Product');
PRAGMA index_list('Product');
-- 外鍵與複合鍵
PRAGMA table_info('SalesOrderDetail');
PRAGMA foreign_key_list('SalesOrderDetail');--
-- 資料完整性與約束
SELECT sql FROM sqlite_schema
WHERE type = 'table' AND name = 'Product';
-- 外鍵與刪除行為
PRAGMA foreign_keys = ON;
PRAGMA foreign_key_list('SalesOrderDetail');
-- 查看索引與執行計畫
EXPLAIN QUERY PLAN
SELECT Name FROM Product WHERE ProductID = 680;
-- 練習建立排序索引
CREATE INDEX idx_practice_price ON ProductPractice(ListPrice);
EXPLAIN QUERY PLAN
SELECT Name FROM ProductPractice ORDER BY ListPrice;
-- 讓查詢條件更容易使用索引
EXPLAIN QUERY PLAN
SELECT Name FROM ProductPractice WHERE ListPrice >= 1000;
