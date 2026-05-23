<?php
session_start();

// Vérifier le role actuel
$role = $_SESSION['role'] ?? '';

// Supprimer toutes les données de session
session_unset();
session_destroy();

// Supprimer le cookie de session pour plus de sécurité
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Redirection selon le role
switch($role){
    case 'student':
        header("Location: ../connexion/student_login.php?message=deconnecte");
        break;
    case 'president':
        header("Location: ../connexion/president_login.php?message=deconnecte");
        break;
    case 'admin':
        header("Location: ../connexion/admin_login.php?message=deconnecte");
        break;
    default:
        header("Location: ../connexion/student_login.php?message=deconnecte");
        break;
}
exit();
?>
