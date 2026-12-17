SELECT ProductID, Name, ListPrice
FROM Product
WHERE Color = 'Black';

SELECT * FROM Product ORDER BY ProductID LIMIT 5;
SELECT Name, ListPrice
FROM Product ORDER BY ProductID LIMIT 5;

SELECT * FROM ProductCategory;
SELECT Name, ParentProductCategoryID FROM ProductCategory;

SELECT ProductID, Name, ListPrice
FROM Product
WHERE Color = 'Black' AND ListPrice >= 1000;


SELECT Name FROM Product WHERE Name LIKE 'Mountain%';