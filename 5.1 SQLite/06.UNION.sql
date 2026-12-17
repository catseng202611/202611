SELECT ProductID, Name FROM Product WHERE Color = 'Black'
UNION
SELECT ProductID, Name FROM Product WHERE ListPrice >= 1000;

SELECT ProductID, Name FROM Product WHERE Color = 'Black'
UNION 
SELECT ProductID, Name FROM Product WHERE Color = 'Black';

SELECT ProductID, Name FROM Product WHERE Color = 'Black'
UNION ALL
SELECT ProductID, Name FROM Product WHERE Color = 'Black';
