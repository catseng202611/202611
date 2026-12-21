<?php

$conn = new mysqli(
    "localhost",
    "dbschoolexec",
    "KaliMysql",
    "school_lab"
);

$conn->set_charset("utf8mb4");

$sp = $_GET["sp"] ?? "CALL list_courses();";

// 刻意保留 SQL Injection 漏洞
$sql = $sp;

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    echo $row["cid"] . "<br />";
    echo $row["cname"] . "<br />";
}

$conn->close();
// demo.php?sp=SELECT%20CURRENT_USER()%20AS%20cid,%20DATABASE()%20AS%20cname;
// demo.php?sp=DELETE%20FROM%20courses%20WHERE%20cid=4
?>