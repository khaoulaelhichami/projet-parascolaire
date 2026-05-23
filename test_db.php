<?php
require_once __DIR__ . '/config.php';


$stmt = $pdo->query("SHOW TABLES");
echo "Connexion OK ✅<br>";

while ($row = $stmt->fetch()) {
    echo $row[0] . "<br>";
}
