<?php
// test.php - À mettre à la racine
echo "<h1>Test de connexion</h1>";

// Test 1: Vérifier les chemins
echo "<h3>1. Test des chemins:</h3>";
echo "Chemin login: http://" . $_SERVER['HTTP_HOST'] . "/parascolaire/CONNEXION/admin_login.php<br>";
echo "Chemin dashboard: http://" . $_SERVER['HTTP_HOST'] . "/parascolaire/DASHBOARD/admin_dashboard.php<br>";

// Test 2: Liens cliquables
echo "<h3>2. Liens à tester:</h3>";
echo "<a href='/parascolaire/CONNEXION/admin_login.php' target='_blank'>👉 Test Login</a><br>";
echo "<a href='/parascolaire/DASHBOARD/admin_dashboard.php' target='_blank'>👉 Test Dashboard (doit rediriger vers login)</a>";

// Test 3: Formulaire direct
echo "<h3>3. Formulaire de test:</h3>";
echo "<form action='/parascolaire/CONNEXION/admin_login.php' method='POST'>";
echo "<input type='hidden' name='email' value='admin@parascolaire.ma'>";
echo "<input type='hidden' name='password' value='admin123'>";
echo "<button type='submit'>🔓 Tester la connexion directe</button>";
echo "</form>";
?>