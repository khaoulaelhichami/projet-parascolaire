<?php
require_once 'database.php';

class Auth {
    
    // Connexion utilisateur
    public static function login($username, $password) {
        $db = Database::getInstance();
        
        // Rechercher l'utilisateur
        $user = $db->selectOne('users', '*', 'username = ? AND statut = ?', [$username, 'actif']);
        
        if (!$user) {
            return false;
        }
        
        // Vérifier le mot de passe
        if (password_verify($password, $user['password'])) {
            // Mettre à jour la session
            self::initSession($user);
            
            // Journaliser la connexion
            self::logLogin($user['id']);
            
            return true;
        }
        
        return false;
    }
    
    // Initialiser la session
    private static function initSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
        
        // Si président, récupérer son club
        if ($user['role'] == 'president') {
            $club = self::getClubByPresident($user['id']);
            if ($club) {
                $_SESSION['club_id'] = $club['id'];
                $_SESSION['club_nom'] = $club['nom'];
            }
        }
    }
    
    // Déconnexion
    public static function logout() {
        // Journaliser la déconnexion
        if (isset($_SESSION['user_id'])) {
            self::logLogout($_SESSION['user_id']);
        }
        
        // Détruire la session
        session_unset();
        session_destroy();
        
        // Redémarrer une session vide
        session_start();
    }
    
    // Vérifier si connecté
    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    // Vérifier le rôle
    public static function checkRole($requiredRole) {
        if (!self::isLoggedIn()) {
            header('Location: ' . BASE_URL . 'index.php');
            exit();
        }
        
        if ($_SESSION['role'] !== $requiredRole) {
            header('Location: ' . BASE_URL . 'unauthorized.php');
            exit();
        }
    }
    
    // Récupérer l'utilisateur courant
    public static function getCurrentUser() {
        if (!self::isLoggedIn()) {
            return null;
        }
        
        $db = Database::getInstance();
        return $db->selectOne('users', '*', 'id = ?', [$_SESSION['user_id']]);
    }
    
    // Récupérer le club d'un président
    public static function getClubByPresident($president_id) {
        $db = Database::getInstance();
        return $db->selectOne('clubs', '*', 'president_id = ?', [$president_id]);
    }
    
    // Vérifier si l'utilisateur est président d'un club
    public static function isPresidentOfClub($club_id) {
        if ($_SESSION['role'] !== 'president') {
            return false;
        }
        
        $db = Database::getInstance();
        $club = $db->selectOne('clubs', 'president_id', 'id = ?', [$club_id]);
        
        return $club && $club['president_id'] == $_SESSION['user_id'];
    }
    
    // Journaliser la connexion
    private static function logLogin($user_id) {
        $db = Database::getInstance();
        $data = [
            'user_id' => $user_id,
            'action' => 'login',
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        $db->insert('logs', $data);
    }
    
    // Journaliser la déconnexion
    private static function logLogout($user_id) {
        $db = Database::getInstance();
        $data = [
            'user_id' => $user_id,
            'action' => 'logout',
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        $db->insert('logs', $data);
    }
    
    // Vérifier le timeout de session
    public static function checkSessionTimeout() {
        if (!self::isLoggedIn()) {
            return;
        }
        
        $timeout = SESSION_TIMEOUT;
        $current_time = time();
        
        if (isset($_SESSION['login_time']) && ($current_time - $_SESSION['login_time']) > $timeout) {
            self::logout();
            header('Location: ' . BASE_URL . 'index.php?timeout=1');
            exit();
        }
        
        // Mettre à jour le temps de session
        $_SESSION['login_time'] = $current_time;
    }
    
    // Changer le mot de passe
    public static function changePassword($user_id, $current_password, $new_password) {
        $db = Database::getInstance();
        $user = $db->selectOne('users', 'password', 'id = ?', [$user_id]);
        
        if (!$user || !password_verify($current_password, $user['password'])) {
            return false;
        }
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        return $db->update('users', ['password' => $hashed_password], 'id = ?', [$user_id]);
    }
    
    // Créer un nouvel utilisateur
    public static function createUser($data) {
        $db = Database::getInstance();
        
        // Vérifier si l'username existe déjà
        $existing = $db->selectOne('users', 'id', 'username = ?', [$data['username']]);
        if ($existing) {
            return false;
        }
        
        // Vérifier si l'email existe déjà
        $existing = $db->selectOne('users', 'id', 'email = ?', [$data['email']]);
        if ($existing) {
            return false;
        }
        
        // Hasher le mot de passe
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Ajouter la date d'inscription
        $data['date_inscription'] = date('Y-m-d H:i:s');
        
        return $db->insert('users', $data);
    }
    
    // Mettre à jour le profil
    public static function updateProfile($user_id, $data) {
        $db = Database::getInstance();
        
        // Ne pas permettre de changer l'username ou l'email sans vérification
        if (isset($data['username']) || isset($data['email'])) {
            unset($data['username'], $data['email']);
        }
        
        return $db->update('users', $data, 'id = ?', [$user_id]);
    }
}

// Fonction pour vérifier l'accès à une page
function requireLogin() {
    if (!Auth::isLoggedIn()) {
        header('Location: ' . BASE_URL . 'index.php');
        exit();
    }
}

// Fonction pour vérifier si l'utilisateur est dans un club
function isMemberOfClub($club_id) {
    if (!Auth::isLoggedIn() || $_SESSION['role'] !== 'etudiant') {
        return false;
    }
    
    $db = Database::getInstance();
    $membership = $db->selectOne(
        'inscriptions_club', 
        'id', 
        'etudiant_id = ? AND club_id = ? AND statut = ?',
        [$_SESSION['user_id'], $club_id, 'accepte']
    );
    
    return $membership !== false;
}

// Fonction pour vérifier les permissions
function canAccessClub($club_id) {
    // Admins peuvent tout voir
    if ($_SESSION['role'] == 'admin') {
        return true;
    }
    
    // Présidents peuvent voir leur propre club
    if ($_SESSION['role'] == 'president') {
        return Auth::isPresidentOfClub($club_id);
    }
    
    // Étudiants peuvent voir les clubs où ils sont membres
    if ($_SESSION['role'] == 'etudiant') {
        return isMemberOfClub($club_id);
    }
    
    return false;
}
?>