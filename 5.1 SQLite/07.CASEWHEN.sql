SELECT Name, ListPrice,
       CASE WHEN ListPrice >= 1000 THEN '高價'
            ELSE '一般' END AS PriceBand
FROM Product;