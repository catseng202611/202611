<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h1>PHP HTML</h1>

<?php
  echo "script 前";
?>

    
<div id="output"></div>

    <script>
        // 2. 使用 setTimeout 設定延遲 3000 毫秒 (3秒)
        setTimeout(function() {
            // 3. 透過 innerHTML 將 HTML 寫入指定的容器中，避免覆蓋整個網頁
            document.getElementById("output").innerHTML = "<p>這是一個JS 輸出 HTML的網頁</p>";
        }, 3000);
    </script>

<?php
  echo "script 後";
?>
</body>
</html>