SELECT ProductID, Name, ListPrice FROM Product
ORDER BY ProductID LIMIT 20 OFFSET 20;

SELECT COUNT(*) AS Products, AVG(ListPrice) AS AvgPrice
FROM Product;

SELECT ProductCategoryID, COUNT(*) AS ProductCount
FROM Product
GROUP BY ProductCategoryID
HAVING COUNT(*) > 10 ORDER BY ProductCount DESC;

SELECT ProductCategoryID, ProductCount
FROM (
    SELECT ProductCategoryID, COUNT(*) AS ProductCount
    FROM Product
    GROUP BY ProductCategoryID
) AS T
WHERE ProductCount > 10
ORDER BY ProductCount DESC;
