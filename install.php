<?php
// install.php - PLACE CE FICHIER À LA RACINE
echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Installation - Gestion Parascolaire</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .success { color: green; padding: 10px; background: #d4ffd4; border-left: 4px solid green; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #ffd4d4; border-left: 4px solid red; margin: 10px 0; }
        .step { margin: 20px 0; padding: 15px; background: #f0f8ff; border-radius: 5px; }
        button {
            background: #4CAF50;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin: 10px 5px;
        }
        button:hover { background: #45a049; }
        .danger { background: #f44336; }
        .danger:hover { background: #d32f2f; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🛠️ Installation du Système Parascolaire</h1>
        <p>Ce script va créer la base de données et les tables nécessaires.</p>";
        
// Configuration
$host = 'localhost';
$username = 'root';
$password = '';

// Essayer de se connecter
try {
    echo "<div class='step'>";
    echo "1. Connexion au serveur MySQL...<br>";
    
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='success'>✅ Connexion au serveur MySQL réussie</div>";
    echo "</div>";
    
    // 2. Créer la base de données
    echo "<div class='step'>";
    echo "2. Création de la base de données...<br>";
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS parascolaire_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    echo "<div class='success'>✅ Base de données 'parascolaire_db' créée</div>";
    
    // 3. Utiliser la base de données
    $pdo->exec("USE parascolaire_db");
    echo "<div class='success'>✅ Base de données sélectionnée</div>";
    echo "</div>";
    
    // 4. Créer les tables
    echo "<div class='step'>";
    echo "3. Création des tables...<br>";
    
    // Table users
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            user_id INT PRIMARY KEY AUTO_INCREMENT,
            nom VARCHAR(100) NOT NULL,
            prenom VARCHAR(100) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            telephone VARCHAR(20),
            filiere VARCHAR(100),
            niveau VARCHAR(50),
            role ENUM('student', 'president', 'admin') NOT NULL DEFAULT 'student',
            date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            statut ENUM('actif', 'inactif') DEFAULT 'actif'
        )
    ");
    echo "<div class='success'>✅ Table 'users' créée</div>";
    
    // Table clubs
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS clubs (
            club_id INT PRIMARY KEY AUTO_INCREMENT,
            nom VARCHAR(200) NOT NULL,
            description TEXT,
            categorie VARCHAR(100),
            president_id INT,
            date_creation DATE NOT NULL,
            statut ENUM('actif', 'inactif') DEFAULT 'actif'
        )
    ");
    echo "<div class='success'>✅ Table 'clubs' créée</div>";
    
    // Table membres_club
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS membres_club (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            club_id INT NOT NULL,
            role_membre ENUM('president', 'vice_president', 'secretaire', 'tresorier', 'membre') DEFAULT 'membre',
            date_adhesion DATE NOT NULL,
            statut ENUM('actif', 'ancien') DEFAULT 'actif'
        )
    ");
    echo "<div class='success'>✅ Table 'membres_club' créée</div>";
    
    // Table evenements
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS evenements (
            evenement_id INT PRIMARY KEY AUTO_INCREMENT,
            club_id INT NOT NULL,
            nom VARCHAR(200) NOT NULL,
            description TEXT,
            type_evenement VARCHAR(50),
            date_debut DATETIME NOT NULL,
            date_fin DATETIME NOT NULL,
            lieu VARCHAR(255) NOT NULL,
            capacite_max INT,
            cout_participation DECIMAL(10,2) DEFAULT 0.00,
            statut ENUM('planifie', 'en_cours', 'termine', 'annule') DEFAULT 'planifie',
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "<div class='success'>✅ Table 'evenements' créée</div>";
    
    echo "</div>";
    
    // 5. Insérer l'administrateur par défaut
    echo "<div class='step'>";
    echo "4. Création de l'administrateur...<br>";
    
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    
    // Vérifier si l'admin existe déjà
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = 'admin@parascolaire.ma'");
    $stmt->execute();
    $admin_exists = $stmt->fetchColumn();
    
    if ($admin_exists == 0) {
        $stmt = $pdo->prepare("
            INSERT INTO users (nom, prenom, email, password, role) 
            VALUES ('Admin', 'System', 'admin@parascolaire.ma', ?, 'admin')
        ");
        $stmt->execute([$admin_password]);
        echo "<div class='success'>✅ Administrateur créé</div>";
    } else {
        echo "<div class='success'>✅ Administrateur existe déjà</div>";
    }
    echo "</div>";
    
    // 6. Insérer des données de test
    echo "<div class='step'>";
    echo "5. Données de test...<br>";
    
    // Créer un étudiant de test
    $student_password = password_hash('student123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO users (nom, prenom, email, password, role, filiere, niveau) 
        VALUES ('Étudiant', 'Test', 'etudiant@test.ma', ?, 'student', 'Informatique', 'L2')
    ");
    $stmt->execute([$student_password]);
    
    // Créer un président de test
    $president_password = password_hash('president123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO users (nom, prenom, email, password, role, filiere, niveau) 
        VALUES ('Président', 'Club', 'president@test.ma', ?, 'president', 'Commerce', 'M1')
    ");
    $stmt->execute([$president_password]);
    
    // Créer un club de test
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO clubs (nom, description, categorie, president_id, date_creation) 
        VALUES ('Club Informatique', 'Club de programmation et nouvelles technologies', 'Technologie', 2, CURDATE())
    ");
    $stmt->execute();
    
    echo "<div class='success'>✅ Données de test créées</div>";
    echo "</div>";
    
    // 7. Vérification finale
    echo "<div class='step'>";
    echo "6. Vérification finale...<br>";
    
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<div class='success'>✅ " . count($tables) . " tables créées</div>";
    
    $users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    echo "<div class='success'>✅ " . $users . " utilisateurs créés</div>";
    
    echo "</div>";
    
    // Message de succès
    echo "<h2 style='color: green; text-align: center;'>🎉 Installation terminée avec succès !</h2>";
    
    echo "<div style='background: #e8f5e9; padding: 20px; border-radius: 5px; margin: 20px 0;'>
            <h3>📋 Identifiants de test :</h3>
            <p><strong>Administrateur :</strong></p>
            <ul>
                <li>Email : <code>admin@parascolaire.ma</code></li>
                <li>Mot de passe : <code>admin123</code></li>
            </ul>
            <p><strong>Président :</strong></p>
            <ul>
                <li>Email : <code>president@test.ma</code></li>
                <li>Mot de passe : <code>president123</code></li>
            </ul>
            <p><strong>Étudiant :</strong></p>
            <ul>
                <li>Email : <code>etudiant@test.ma</code></li>
                <li>Mot de passe : <code>student123</code></li>
            </ul>
          </div>";
    
    echo "<div style='text-align: center; margin-top: 30px;'>
            <a href='index.php'><button>🏠 Aller à l'accueil</button></a>
            <a href='CONNEXION/admin_login.php'><button>🔐 Connexion Admin</button></a>
            <a href='#' onclick='location.reload()'><button>🔄 Vérifier à nouveau</button></a>
          </div>";
    
} catch (PDOException $e) {
    echo "<div class='error'>❌ Erreur lors de l'installation : " . $e->getMessage() . "</div>";
    echo "<div style='margin-top: 20px;'>
            <h3>🛠️ Dépannage :</h3>
            <ol>
                <li>Vérifie que XAMPP/WAMP est démarré</li>
                <li>Vérifie que MySQL est en cours d'exécution</li>
                <li>Vérifie tes identifiants MySQL dans le code</li>
                <li>Essaie avec le mot de passe root si tu en as un</li>
            </ol>
            <p>Si tu as un mot de passe pour root, modifie la ligne :<br>
            <code>\$password = '';</code> par <code>\$password = 'ton_mot_de_passe';</code></p>
          </div>";
}

echo "</div></body></html>";
?>