
<?php

$conn = new mysqli(
    "localhost",
    "dbschoolexec",
    //"dbschoolcrud",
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
                    <div class="card-header bg-primary text-white px-4 py-3">
                        <h1 class="h4 mb-0 fw-semibold">Course List</h1>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="ps-4 w-25">Course ID</th>
                                        <th scope="col" class="pe-4">Course Name</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $count = 0;
                                    $result = $conn->query($sql);
                                    while ($row = $result->fetch_assoc()):
                                        $count++;
                                    ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold text-primary"><?php echo $row["cid"]; ?></td>
                                        <td class="pe-4"><?php echo $row["cname"]; ?></td>
                                    </tr>
                                    <?php
                                    endwhile;
                                    $conn->close();
                                    ?>
                                    <?php if ($count === 0): ?>
                                    <tr>
                                        <td colspan="2" class="text-center text-muted py-4">No courses found.</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-white text-muted small px-4 py-2 text-end">
                        Total: <?php echo $count; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>