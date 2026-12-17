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