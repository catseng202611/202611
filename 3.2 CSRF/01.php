<?php

session_start();

setcookie("username", "student");
setcookie("userschool", "陽明交大");
//print_r($_COOKIE);
echo "Cookie: " . $_COOKIE["username"] . "<br>";
echo "Cookie: " . $_COOKIE["userschool"] . "<br>";
?>