<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h1>Html Form</h1>
    <?php

$getname = $_GET["name"] ?? "";
echo htmlspecialchars( "Get" . $getname,
  ENT_QUOTES, "UTF-8");
   
$postname = $_POST["name"] ?? "";
echo htmlspecialchars( "Post" . post$name,
  ENT_QUOTES, "UTF-8");  

$name = $_REQUEST["name"] ?? "";
echo htmlspecialchars( "Request" . post$name,
  ENT_QUOTES, "UTF-8");  

    ?>
<form action="" method="post">
  <input name="name" required>
  <button type="submit">送出</button>
</form>

</body>
</html>