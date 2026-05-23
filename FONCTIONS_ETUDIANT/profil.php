<?php
session_start();
require_once "../includes/database.php";

/* Protection de la page */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: ../connexion/student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

/* Récupérer les informations de l'étudiant */
$sql = "SELECT nom, prenom, email, filiere, password FROM users WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Utilisateur introuvable.");
}

/* Changer le mot de passe */
if (isset($_POST['changer'])) {
    $current = $_POST['currentPassword'];
    $new = $_POST['newPassword'];
    $confirm = $_POST['confirmPassword'];

    if (empty($current) || empty($new) || empty($confirm)) {
        $message = "❌ Tous les champs sont requis.";
        $message_class = "error";
    } elseif (!password_verify($current, $user['password'])) {
        $message = "❌ Mot de passe actuel incorrect.";
        $message_class = "error";
    } elseif ($new !== $confirm) {
        $message = "❌ Les nouveaux mots de passe ne correspondent pas.";
        $message_class = "error";
    } elseif (strlen($new) < 6) {
        $message = "❌ Le mot de passe doit contenir au moins 6 caractères.";
        $message_class = "error";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$hash, $user_id]);
        $message = "✅ Mot de passe mis à jour avec succès.";
        $message_class = "success";
        
        // Clear the password fields
        $_POST['currentPassword'] = $_POST['newPassword'] = $_POST['confirmPassword'] = '';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>👤 Mon Profil | ParaScolaire</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --primary: #23035cff;
        --primary-light: #080e72ff;
        --primary-dark: #0b0954ff;
        --secondary: #1b97c4ff;
        --secondary-light: #252857ff;
        --warning: #f59e0b;
        --danger: #ef4444;
        --dark: #1f2937;
        --light: #f9fafb;
        --gray: #6b7280;
        --gray-light: #e5e7eb;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Inter', sans-serif;
    }

    body {
        background: linear-gradient(135deg, #04273dff 0%, #0871dbff 100%);
        min-height: 100vh;
        color: var(--dark);
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }

    /* Main Container */
    .main-container {
        width: 100%;
        max-width: 1000px;
        display: flex;
        gap: 30px;
        animation: fadeIn 0.6s ease;
    }

    /* Sidebar Profile */
    .sidebar-profile {
        width: 280px;
        flex-shrink: 0;
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        border: 1px solid var(--gray-light);
        position: relative;
        overflow: hidden;
    }

    .sidebar-profile::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 6px;
        background: linear-gradient(90deg, var(--primary), var(--secondary));
    }

    .back-container {
        margin-bottom: 30px;
    }

    .back-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: var(--primary);
        text-decoration: none;
        font-weight: 600;
        font-size: 15px;
        padding: 8px 16px;
        border-radius: 10px;
        background: rgba(124, 58, 237, 0.1);
        transition: all 0.3s ease;
    }

    .back-btn:hover {
        background: rgba(124, 58, 237, 0.2);
        transform: translateX(-3px);
    }

    .avatar-container {
        text-align: center;
        margin-bottom: 30px;
    }

    .avatar {
        width: 110px;
        height: 110px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 36px;
        font-weight: bold;
        margin: 0 auto 20px;
        border: 5px solid white;
        box-shadow: 0 8px 20px rgba(124, 58, 237, 0.3);
        position: relative;
    }

    .avatar::after {
        content: '';
        position: absolute;
        inset: -8px;
        border-radius: 50%;
        border: 2px dashed rgba(124, 58, 237, 0.2);
    }

    .user-name {
        font-size: 22px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 5px;
    }

    .user-role {
        color: var(--gray);
        font-size: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-bottom: 25px;
    }

    .stats-container {
        display: flex;
        gap: 15px;
        margin-bottom: 30px;
    }

    .stat-item {
        flex: 1;
        text-align: center;
        padding: 15px;
        background: var(--light);
        border-radius: 12px;
        border: 1px solid var(--gray-light);
        transition: all 0.3s ease;
    }

    .stat-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .stat-number {
        font-size: 24px;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 5px;
    }

    .stat-label {
        font-size: 12px;
        color: var(--gray);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .profile-actions {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .profile-action {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 18px;
        background: var(--light);
        border-radius: 12px;
        color: var(--dark);
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        border: 1px solid var(--gray-light);
    }

    .profile-action:hover {
        background: white;
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }

    .profile-action i {
        color: var(--primary);
        width: 20px;
        text-align: center;
    }

    .profile-action.active {
        background: linear-gradient(135deg, rgba(124, 58, 237, 0.1) 0%, rgba(16, 185, 129, 0.1) 100%);
        color: var(--primary);
        border-color: var(--primary);
    }

    /* Main Content */
    .main-content {
        flex: 1;
        background: white;
        border-radius: 20px;
        padding: 40px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        border: 1px solid var(--gray-light);
    }

    .content-header {
        margin-bottom: 40px;
    }

    .content-title {
        font-size: 28px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .content-title::before {
        content: '';
        width: 40px;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--secondary));
        border-radius: 2px;
    }

    .content-subtitle {
        color: var(--gray);
        font-size: 15px;
        line-height: 1.6;
    }

    /* Tabs */
    .tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 30px;
        border-bottom: 2px solid var(--gray-light);
        padding-bottom: 20px;
    }

    .tab {
        padding: 12px 24px;
        background: var(--light);
        border-radius: 10px;
        border: none;
        font-weight: 600;
        color: var(--gray);
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .tab:hover {
        background: var(--gray-light);
        color: var(--dark);
    }

    .tab.active {
        background: var(--primary);
        color: white;
    }

    /* Section */
    .section {
        margin-bottom: 40px;
    }

    .section-title {
        font-size: 18px;
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .section-title i {
        color: var(--primary);
        background: rgba(124, 58, 237, 0.1);
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Info Grid */
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }

    .info-card {
        background: var(--light);
        border-radius: 15px;
        padding: 20px;
        border: 1px solid var(--gray-light);
        transition: all 0.3s ease;
    }

    .info-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        border-color: var(--primary);
    }

    .info-icon {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
        margin-bottom: 15px;
    }

    .info-label {
        font-size: 13px;
        color: var(--gray);
        margin-bottom: 5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .info-value {
        font-size: 16px;
        font-weight: 600;
        color: var(--dark);
    }

    /* Form */
    .form-container {
        background: var(--light);
        border-radius: 15px;
        padding: 30px;
        border: 1px solid var(--gray-light);
    }

    .form-row {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 25px;
    }

    .form-group {
        margin-bottom: 25px;
    }

    .form-label {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 10px;
    }

    .form-label i {
        color: var(--primary);
    }

    .form-control {
        width: 100%;
        padding: 16px 20px;
        border: 2px solid var(--gray-light);
        border-radius: 12px;
        font-size: 15px;
        transition: all 0.3s ease;
        background: white;
        color: var(--dark);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.1);
    }

    .form-control::placeholder {
        color: var(--gray);
    }

    .password-strength-container {
        margin-top: 15px;
    }

    .strength-meter {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }

    .strength-bars {
        flex: 1;
        display: flex;
        gap: 4px;
    }

    .strength-bar {
        flex: 1;
        height: 8px;
        background: var(--gray-light);
        border-radius: 4px;
        transition: all 0.3s ease;
    }

    .strength-bar.active {
        background: var(--primary);
    }

    .strength-text {
        font-size: 13px;
        color: var(--gray);
        font-weight: 500;
    }

    .password-hints {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 15px;
    }

    .hint-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        color: var(--gray);
    }

    .hint-item.valid {
        color: var(--secondary);
    }

    .hint-item i {
        font-size: 12px;
    }

    /* Message */
    .message {
        padding: 18px 24px;
        border-radius: 12px;
        margin-bottom: 30px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 15px;
        animation: slideIn 0.4s ease;
    }

    .message.success {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
        color: #065f46;
        border: 2px solid var(--secondary);
    }

    .message.error {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(239, 68, 68, 0.05) 100%);
        color: #7f1d1d;
        border: 2px solid var(--danger);
    }

    /* Buttons */
    .btn {
        padding: 16px 32px;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
        box-shadow: 0 5px 15px rgba(124, 58, 237, 0.3);
    }

    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(124, 58, 237, 0.4);
    }

    .btn-primary:active {
        transform: translateY(-1px);
    }

    .btn-full {
        width: 100%;
    }

    /* Security Tips */
    .security-tips {
        background: linear-gradient(135deg, rgba(124, 58, 237, 0.05) 0%, rgba(16, 185, 129, 0.05) 100%);
        border-radius: 15px;
        padding: 25px;
        margin-top: 40px;
        border: 1px solid rgba(124, 58, 237, 0.2);
    }

    .security-tips h4 {
        display: flex;
        align-items: center;
        gap: 12px;
        color: var(--dark);
        margin-bottom: 20px;
        font-size: 17px;
    }

    .security-tips h4 i {
        color: var(--primary);
    }

    .tips-list {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }

    .tip-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        font-size: 14px;
        color: var(--gray);
        line-height: 1.5;
    }

    .tip-item i {
        color: var(--secondary);
        margin-top: 2px;
        flex-shrink: 0;
    }

    /* Responsive */
    @media (max-width: 992px) {
        .main-container {
            flex-direction: column;
            max-width: 600px;
        }
        
        .sidebar-profile {
            width: 100%;
        }
        
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .form-row {
            grid-template-columns: 1fr;
        }
        
        .tips-list {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 576px) {
        .main-content {
            padding: 25px;
        }
        
        .stats-container {
            flex-direction: column;
        }
        
        .tabs {
            flex-direction: column;
        }
        
        .content-title {
            font-size: 24px;
        }
    }

    /* Animations */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-30px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.5;
        }
    }

    /* Custom Scrollbar */
    ::-webkit-scrollbar {
        width: 8px;
    }

    ::-webkit-scrollbar-track {
        background: var(--gray-light);
        border-radius: 4px;
    }

    ::-webkit-scrollbar-thumb {
        background: var(--primary);
        border-radius: 4px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: var(--primary-dark);
    }
</style>
</head>
<body>

<div class="main-container">
    
    <!-- Sidebar Profile -->
    <div class="sidebar-profile">
        <div class="back-container">
            <a href="../DASHBOARD/student_dashboard.php" class="profile-action">
                <i class="fas fa-arrow-left"></i>
                Retour au Dashboard
            </a>
        </div>
        
        <div class="avatar-container">
            <div class="avatar">
                <?= strtoupper($user['prenom'][0] . $user['nom'][0]) ?>
            </div>
            <div class="user-name">
                <?= htmlspecialchars($user['prenom'] . " " . $user['nom']) ?>
            </div>
            <div class="user-role">
                <i class="fas fa-graduation-cap"></i>
                Étudiant
            </div>
        </div>
        
        <div class="stats-container">
            <div class="stat-item">
                <div class="stat-number">4.8</div>
                <div class="stat-label">Note</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">12</div>
                <div class="stat-label">Événements</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">3</div>
                <div class="stat-label">Clubs</div>
            </div>
        </div>
        
        <div class="profile-actions">
            <a href="#" class="profile-action active">
                <i class="fas fa-user-cog"></i>
                Paramètres du compte
            </a>
            <a href="publications.php" class="profile-action">
                <i class="fas fa-bell"></i>
                Notifications
            </a>
            <a href="#" class="profile-action">
                <i class="fas fa-history"></i>
                Activité récente
            </a>
            <a href="#" class="profile-action">
                <i class="fas fa-question-circle"></i>
                Aide & Support
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="content-header">
            <div class="content-title">
                Gestion du Profil
            </div>
            <div class="content-subtitle">
                Gérez vos informations personnelles et sécurisez votre compte avec un mot de passe fort.
            </div>
        </div>
        
        <div class="tabs">
            <button class="tab active">
                <i class="fas fa-user"></i>
                Informations personnelles
            </button>
            <button class="tab">
                <i class="fas fa-shield-alt"></i>
                Sécurité
            </button>
            <button class="tab">
                <i class="fas fa-cog"></i>
                Préférences
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?= $message_class ?>">
                <i class="fas <?= $message_class == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                <?= $message ?>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <div class="section-title">
                <i class="fas fa-id-card"></i>
                Informations personnelles
            </div>
            
            <div class="info-grid">
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="info-label">Adresse email</div>
                    <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
                </div>
                
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="info-label">Filière d'étude</div>
                    <div class="info-value"><?= htmlspecialchars($user['filiere']) ?></div>
                </div>
                
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="info-label">Nom de famille</div>
                    <div class="info-value"><?= htmlspecialchars($user['nom']) ?></div>
                </div>
                
                <div class="info-card">
                    <div class="info-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="info-label">Prénom</div>
                    <div class="info-value"><?= htmlspecialchars($user['prenom']) ?></div>
                </div>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">
                <i class="fas fa-lock"></i>
                Modification du mot de passe
            </div>
            
            <div class="form-container">
                <form method="POST" id="passwordForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-key"></i>
                                Mot de passe actuel
                            </label>
                            <input type="password" 
                                   name="currentPassword" 
                                   class="form-control" 
                                   placeholder="Saisissez votre mot de passe actuel"
                                   required
                                   value="<?= isset($_POST['currentPassword']) ? htmlspecialchars($_POST['currentPassword']) : '' ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-lock"></i>
                                Nouveau mot de passe
                            </label>
                            <input type="password" 
                                   name="newPassword" 
                                   id="newPassword"
                                   class="form-control" 
                                   placeholder="Créez un nouveau mot de passe"
                                   required
                                   value="<?= isset($_POST['newPassword']) ? htmlspecialchars($_POST['newPassword']) : '' ?>"
                                   oninput="checkPasswordStrength(this.value)">
                            
                            <div class="password-strength-container">
                                <div class="strength-meter">
                                    <div class="strength-bars">
                                        <div class="strength-bar" id="bar1"></div>
                                        <div class="strength-bar" id="bar2"></div>
                                        <div class="strength-bar" id="bar3"></div>
                                        <div class="strength-bar" id="bar4"></div>
                                    </div>
                                    <div class="strength-text" id="strengthText">Très faible</div>
                                </div>
                                
                                <div class="password-hints">
                                    <span class="hint-item" id="hintLength">
                                        <i class="fas fa-times"></i>
                                        6 caractères minimum
                                    </span>
                                    <span class="hint-item" id="hintUppercase">
                                        <i class="fas fa-times"></i>
                                        Lettre majuscule
                                    </span>
                                    <span class="hint-item" id="hintLowercase">
                                        <i class="fas fa-times"></i>
                                        Lettre minuscule
                                    </span>
                                    <span class="hint-item" id="hintNumber">
                                        <i class="fas fa-times"></i>
                                        Un chiffre
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-lock"></i>
                            Confirmation du mot de passe
                        </label>
                        <input type="password" 
                               name="confirmPassword" 
                               id="confirmPassword"
                               class="form-control" 
                               placeholder="Confirmez votre nouveau mot de passe"
                               required
                               value="<?= isset($_POST['confirmPassword']) ? htmlspecialchars($_POST['confirmPassword']) : '' ?>"
                               oninput="checkPasswordMatch()">
                        <div id="passwordMatch" style="font-size: 14px; margin-top: 10px;"></div>
                    </div>
                    
                    <button type="submit" name="changer" class="btn btn-primary btn-full">
                        <i class="fas fa-save"></i>
                        Mettre à jour le mot de passe
                    </button>
                </form>
            </div>
        </div>
        
        <div class="security-tips">
            <h4>
                <i class="fas fa-shield-alt"></i>
                Conseils de sécurité avancés
            </h4>
            <div class="tips-list">
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    Utilisez un gestionnaire de mots de passe pour générer des mots de passe uniques et complexes
                </div>
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    Activez l'authentification à deux facteurs lorsque disponible
                </div>
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    Évitez d'utiliser le même mot de passe sur différents sites
                </div>
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    Changez votre mot de passe tous les 3 à 6 mois
                </div>
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    Ne partagez jamais vos informations d'authentification par email ou message
                </div>
                <div class="tip-item">
                    <i class="fas fa-check"></i>
                    Vérifiez régulièrement l'activité de votre compte
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function checkPasswordStrength(password) {
        const bars = [
            document.getElementById('bar1'),
            document.getElementById('bar2'),
            document.getElementById('bar3'),
            document.getElementById('bar4')
        ];
        const strengthText = document.getElementById('strengthText');
        const hints = {
            length: document.getElementById('hintLength'),
            uppercase: document.getElementById('hintUppercase'),
            lowercase: document.getElementById('hintLowercase'),
            number: document.getElementById('hintNumber')
        };
        
        // Réinitialiser les barres
        bars.forEach(bar => {
            bar.classList.remove('active');
            bar.style.backgroundColor = '';
        });
        
        // Vérifications
        const hasLength = password.length >= 6;
        const hasUppercase = /[A-Z]/.test(password);
        const hasLowercase = /[a-z]/.test(password);
        const hasNumber = /[0-9]/.test(password);
        const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
        
        // Mettre à jour les hints
        updateHint(hints.length, hasLength);
        updateHint(hints.uppercase, hasUppercase);
        updateHint(hints.lowercase, hasLowercase);
        updateHint(hints.number, hasNumber);
        
        // Calculer le score
        const score = [hasLength, hasUppercase, hasLowercase, hasNumber, hasSpecial].filter(Boolean).length;
        
        // Mettre à jour les barres et le texte
        bars.forEach((bar, index) => {
            if (index < score) {
                bar.classList.add('active');
            }
        });
        
        // Mettre à jour le texte
        const texts = ['Très faible', 'Faible', 'Moyen', 'Fort', 'Très fort'];
        const colors = ['#ef4444', '#f59e0b', '#fbbf24', '#10b981', '#059669'];
        strengthText.textContent = texts[score - 1] || 'Très faible';
        strengthText.style.color = colors[score - 1] || '#ef4444';
        
        // Mettre à jour les couleurs des barres
        for (let i = 0; i < 4; i++) {
            if (bars[i].classList.contains('active')) {
                bars[i].style.backgroundColor = colors[score - 1] || '#ef4444';
            }
        }
        
        checkPasswordMatch();
    }
    
    function updateHint(element, isValid) {
        if (isValid) {
            element.classList.add('valid');
            element.querySelector('i').className = 'fas fa-check';
        } else {
            element.classList.remove('valid');
            element.querySelector('i').className = 'fas fa-times';
        }
    }
    
    function checkPasswordMatch() {
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const matchElement = document.getElementById('passwordMatch');
        
        if (!confirmPassword) {
            matchElement.innerHTML = '';
            return;
        }
        
        if (newPassword === confirmPassword) {
            matchElement.innerHTML = '<span style="color: #10b981;"><i class="fas fa-check-circle"></i> Les mots de passe correspondent</span>';
        } else {
            matchElement.innerHTML = '<span style="color: #ef4444;"><i class="fas fa-times-circle"></i> Les mots de passe ne correspondent pas</span>';
        }
    }
    
    // Validation du formulaire
    document.getElementById('passwordForm').addEventListener('submit', function(e) {
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        
        if (newPassword !== confirmPassword) {
            e.preventDefault();
            alert('Les mots de passe ne correspondent pas. Veuillez vérifier votre saisie.');
            return false;
        }
        
        if (newPassword.length < 6) {
            e.preventDefault();
            alert('Le mot de passe doit contenir au moins 6 caractères.');
            return false;
        }
        
        return true;
    });
    
    // Gestion des onglets
    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Animation au chargement
    document.addEventListener('DOMContentLoaded', function() {
        // Focus sur le premier champ
        document.querySelector('input[name="currentPassword"]').focus();
        
        // Animation des cartes
        const cards = document.querySelectorAll('.info-card, .stat-item');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
            card.style.animation = 'fadeIn 0.5s ease forwards';
        });
        
        // Effet de pulse sur l'avatar
        const avatar = document.querySelector('.avatar');
        setInterval(() => {
            avatar.style.animation = 'pulse 2s ease-in-out';
            setTimeout(() => {
                avatar.style.animation = '';
            }, 2000);
        }, 10000);
    });
    
    // Raccourci clavier pour retour
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.location.href = 'student_dashboard.php';
        }
    });
</script>

</body>
</html>