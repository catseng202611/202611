# XSS 

1. Reflected XSS（反射型）

`reflected.php`

``` php
<form method="get">
    <input type="text" name="keyword">
    <button type="submit">搜尋</button>
</form>

<?php
$keyword = $_GET["keyword"] ?? "";
echo "搜尋關鍵字：" . $keyword;
?>

```

`reflected_fix.php`

``` php
echo htmlspecialchars($keyword, ENT_QUOTES, "UTF-8");
```

2. Stored XSS（儲存型）

`stored.php`

```php
<form method="post">
    <textarea name="message"></textarea>
    <button type="submit">留言</button>
</form>

<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    file_put_contents(
        "messages.txt",
        $_POST["message"] . PHP_EOL,
        FILE_APPEND
    );
}

if (file_exists("messages.txt")) {
    foreach (file("messages.txt") as $message) {
        echo "<p>" . $message . "</p>";
    }
}
?>
```

`stored_fix.php`

``` php
echo "<p>" . htmlspecialchars($message, ENT_QUOTES, "UTF-8") . "</p>";
```

3. DOM-based XSS（DOM 型）

`dom.php`

``` php
<h3>搜尋結果</h3>
<div id="result"></div>

<script>
    const params = new URLSearchParams(location.search);
    const keyword = params.get("keyword") || "";

    document.getElementById("result").innerHTML = keyword;
</script>
```

`dom_fix.php`

``` php
document.getElementById("result").textContent = keyword;
```