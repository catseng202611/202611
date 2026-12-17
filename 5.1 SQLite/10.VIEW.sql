CREATE TEMP VIEW HighPriceProduct AS
SELECT ProductID, Name, ListPrice FROM Product WHERE ListPrice >= 1000;
SELECT * FROM HighPriceProduct;