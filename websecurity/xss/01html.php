<?php
    $name = $_GET['name'] ?? 'guest';
    $name = "<p><span style='color:red;'>name</span>前面是紅色的字</p>";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    
<h1> XSS HTML 實驗 </h1>
<h2> 不安全 </h2>
<div><?= $name ?></div>
<h2> 安全 </h2>
<div><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></div>
</body>
</html>