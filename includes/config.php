<?php
// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'parascolaire_db');

// URL de base
define('BASE_URL', 'http://localhost/parascolaire/');

// Paramètres de session
define('SESSION_TIMEOUT', 3600); // 1 heure en secondes

// Dossiers
define('UPLOAD_DIR', 'uploads/');
define('CSS_DIR', 'css/');
define('JS_DIR', 'js/');

// Niveaux d'accès
define('ROLE_ADMIN', 'admin');
define('ROLE_PRESIDENT', 'president');
define('ROLE_ETUDIANT', 'etudiant');

// Configuration d'upload
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'application/pdf']);

// Mode debug
define('DEBUG_MODE', true);

// Gestion des erreurs
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Fonction pour charger les classes automatiquement
spl_autoload_register(function ($class_name) {
    $file = __DIR__ . '/' . $class_name . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Fonction pour rediriger avec message
function redirectWithMessage($url, $type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
    header("Location: $url");
    exit();
}

// Fonction pour afficher les messages flash
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $message['type'];
        $text = $message['message'];
        
        echo "<div class='alert alert-$type'>$text</div>";
        
        unset($_SESSION['flash_message']);
    }
}

// Fonction pour vérifier l'accès
function checkAccess($requiredRole) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $requiredRole) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    }
}

// Fonction pour formater la date
function formatDate($date, $format = 'd/m/Y H:i') {
    return date($format, strtotime($date));
}

// Fonction pour sécuriser les données
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>