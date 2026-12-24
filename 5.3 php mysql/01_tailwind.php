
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
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course List</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="min-h-screen bg-gray-100">
    <div class="mx-auto max-w-3xl px-4 py-12">
        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
            <div class="bg-blue-600 px-6 py-4 text-white">
                <h1 class="text-2xl font-semibold">Course List</h1>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead class="border-b border-gray-200 bg-gray-50 text-sm font-semibold text-gray-700">
                        <tr>
                            <th scope="col" class="w-1/4 py-3 pl-6 pr-3">Course ID</th>
                            <th scope="col" class="py-3 pl-3 pr-6">Course Name</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php
                        $count = 0;
                        $result = $conn->query($sql);
                        while ($row = $result->fetch_assoc()):
                            $count++;
                        ?>
                        <tr class="odd:bg-white even:bg-gray-50 hover:bg-gray-100 transition-colors">
                            <td class="py-3 pl-6 pr-3 align-middle font-semibold text-blue-600"><?php echo $row["cid"]; ?></td>
                            <td class="py-3 pl-3 pr-6 align-middle"><?php echo $row["cname"]; ?></td>
                        </tr>
                        <?php
                        endwhile;
                        $conn->close();
                        ?>
                        <?php if ($count === 0): ?>
                        <tr>
                            <td colspan="2" class="py-6 text-center text-gray-500">No courses found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 bg-white px-6 py-3 text-right text-sm text-gray-500">
                Total: <?php echo $count; ?>
            </div>
        </div>
    </div>
</body>
</html>