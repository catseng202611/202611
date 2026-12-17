SELECT ProductID, Name, ListPrice FROM Product
ORDER BY ListPrice DESC, ProductID ASC
LIMIT 3;

SELECT ProductID, Name, ListPrice FROM Product
ORDER BY ProductID LIMIT 20 OFFSET 20;