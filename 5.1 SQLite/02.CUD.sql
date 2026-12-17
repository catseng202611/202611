CREATE TEMP TABLE ProductPractice AS
SELECT ProductID, Name, ListPrice FROM Product;
INSERT INTO ProductPractice (ProductID, Name, ListPrice)
VALUES (-1, 'Practice Bike', 100);

SELECT * FROM ProductPractice WHERE ProductID = -1;
UPDATE ProductPractice SET ListPrice = 120
WHERE ProductID = -1;
SELECT * FROM ProductPractice WHERE ProductID = -1;

DELETE FROM ProductPractice WHERE ProductID = -1;
SELECT * FROM ProductPractice WHERE ProductID = -1;