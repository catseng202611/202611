<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h1>DISPLAY PHP and JS TEXT</h1>
    <p>
    <?php

$total = 10 + 20;
if ($total === "30") {
  echo "=== Yes";
} else {
    echo "=== No";
}

if ($total == "30") {
  echo "== Yes";
} else {
  echo "== No";  
}
        

    ?>
    </p>
    <script>
let name = "TomJs";
const age = 18;
console.log(name);

    </script>
</body>
</html>