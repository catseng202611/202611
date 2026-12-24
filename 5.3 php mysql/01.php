
<?php

$conn = new mysqli(
    "localhost",
    "dbschoolexec",
    "KaliMysql",
    "school_lab"
);

$conn->set_charset("utf8mb4");

$sp = "CALL list_courses();";
// $_GET["sp"] ?? "CALL list_courses();";

// 刻意保留 SQL Injection 漏洞
$sql = $sp;

// $result = $conn->query($sql);

// while ($row = $result->fetch_assoc()) {
//     echo $row["cid"] . " | ";
//     echo $row["cname"] . "<br />";
// }

// $conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <table>
        <tr>
            <th>Course ID</th>
            <th>Course Name</th>
        </tr>
        <?php 
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()):         
        ?>
        <tr>
            <td><?php echo $row["cid"]; ?></td>
            <td><?php echo $row["cname"]; ?></td>
        </tr>
        <?php 
        endwhile; 
        $conn->close();
        ?>
    </table>
</body>
</html>