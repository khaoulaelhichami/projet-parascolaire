<?php
// Fichier pour vérifier les identifiants
session_start();

// Simuler une base de données
$admins = [
    'admin' => [
        'password' => 'admin123', // En vrai, utiliser password_hash()
        'name' => 'Administrateur Principal',
        'email' => 'admin@parascolaire.com',
        'role' => 'super_admin'
    ],
    'admin2' => [
        'password' => 'admin456',
        'name' => 'Admin Secondaire',
        'email' => 'admin2@parascolaire.com',
        'role' => 'admin'
    ]
];

// Fonction de vérification
function verifyAdmin($username, $password) {
    global $admins;
    
    if (!isset($admins[$username])) {
        return false;
    }
    
    // En production : password_verify($password, $admins[$username]['password'])
    if ($password === $admins[$username]['password']) {
        return [
            'username' => $username,
            'name' => $admins[$username]['name'],
            'email' => $admins[$username]['email'],
            'role' => $admins[$username]['role']
        ];
    }
    
    return false;
}

// Vérifier si admin est connecté
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// Rediriger si pas connecté
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: admin_login.php');
        exit();
    }
}
?>