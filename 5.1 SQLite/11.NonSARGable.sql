SELECT *
FROM Product
WHERE ListPrice * 2 > 1000;

SELECT *
FROM Product
WHERE ListPrice > 500;

SELECT *
FROM SalesOrderHeader
WHERE strftime('%Y', OrderDate) = '2008';

SELECT *
FROM SalesOrderHeader
WHERE OrderDate >= '2008-01-01'
  AND OrderDate < '2009-01-01';

SELECT *
FROM Product
WHERE substr(ProductNumber, 1, 2) = 'BK';

SELECT *
FROM Product
WHERE ProductNumber GLOB 'BK*'; -- SQLite 支援 GLOB 運算子 Sargable，Like 'BK%' 不支援 Sargable

EXPLAIN QUERY PLAN
SELECT *
FROM Product
WHERE substr(ProductNumber, 1, 2) = 'BK';


EXPLAIN QUERY PLAN
SELECT *
FROM Product
WHERE ProductNumber >= 'BK'
  AND ProductNumber < 'BL';

SELECT *
FROM SalesLT.Product
WHERE ProductNumber = 'BK-R93R-62'; -- N'BK-R93R-62'
'BK-R93R-62' ： varchar(50)
N'BK-R93R-62' ： nvarchar(50)

ProductNumber 
varchar(50) ascii ？
nvarchar(50) unicode 堃