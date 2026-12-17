SELECT p.Name AS Product, c.Name AS Category
FROM Product AS p INNER JOIN ProductCategory AS c
  ON p.ProductCategoryID = c.ProductCategoryID;

  SELECT c.Name AS Category, p.Name AS Product
FROM ProductCategory AS c LEFT JOIN Product AS p
  ON c.ProductCategoryID = p.ProductCategoryID;

  SELECT c.Name FROM ProductCategory AS c
LEFT JOIN Product AS p
  ON c.ProductCategoryID = p.ProductCategoryID
WHERE p.ProductID IS NULL;

SELECT p.Name AS Product,
       c.Name AS Category,
       d.SalesOrderID, d.OrderQty,
       h.OrderDate
FROM Product AS p
INNER JOIN ProductCategory AS c
    ON p.ProductCategoryID = c.ProductCategoryID
LEFT JOIN SalesOrderDetail AS d
    ON p.ProductID = d.ProductID
LEFT JOIN SalesOrderHeader AS h
    ON d.SalesOrderID = h.SalesOrderID;
