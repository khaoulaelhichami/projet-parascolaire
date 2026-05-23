<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "parascolaire_v2";

// اسم ملف النسخة الاحتياطية
$date = date("Y-m-d_H-i-s");
$filename = "backup_" . $db . "_" . $date . ".sql";

// إعداد التحميل
header("Content-Type: application/sql");
header("Content-Disposition: attachment; filename=$filename");
header("Pragma: no-cache");
header("Expires: 0");

// الاتصال بقاعدة البيانات
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Erreur de connexion");
}

// جلب جميع الجداول
$tables = [];
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_array()) {
    $tables[] = $row[0];
}

// إنشاء النسخة الاحتياطية
foreach ($tables as $table) {

    // structure
    $create = $conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc();
    echo "\n\n" . $create['Create Table'] . ";\n\n";

    // data
    $rows = $conn->query("SELECT * FROM `$table`");
    while ($row = $rows->fetch_assoc()) {

        $values = array_map(function ($value) use ($conn) {
            return is_null($value)
                ? "NULL"
                : "'" . $conn->real_escape_string($value) . "'";
        }, array_values($row));

        echo "INSERT INTO `$table` VALUES (" . implode(",", $values) . ");\n";
    }
}

$conn->close();
exit;
