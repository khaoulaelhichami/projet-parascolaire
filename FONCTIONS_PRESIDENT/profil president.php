<?php
session_start();
require_once "../includes/database.php";

/* Protection de la page */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'president') {
    header("Location: ../connexion/president_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$message_type = ""; // success, error, warning, info

/* Récupérer les informations complètes de l'utilisateur */
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Utilisateur introuvable.");
}

/* Récupérer les informations du club dont l'utilisateur est président */
$club = null;
$sql_club = "SELECT * FROM clubs WHERE president_id = ?";
$stmt_club = $pdo->prepare($sql_club);
$stmt_club->execute([$user_id]);
$club = $stmt_club->fetch(PDO::FETCH_ASSOC);

// Si aucun club trouvé, vérifier si l'utilisateur est président d'un club via l'email
if (!$club && !empty($user['email'])) {
    $sql_club_email = "SELECT * FROM clubs WHERE president_email = ?";
    $stmt_club_email = $pdo->prepare($sql_club_email);
    $stmt_club_email->execute([$user['email']]);
    $club = $stmt_club_email->fetch(PDO::FETCH_ASSOC);
}

/* Mettre à jour les informations du profil */
if (isset($_POST['update_profile'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $filiere = $_POST['filiere'];

    // Validation de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "❌ Adresse email invalide.";
        $message_type = "error";
    } elseif ($email !== $user['email']) {
        // Vérifier si l'email existe déjà
        $check_email = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_email->execute([$email, $user_id]);
        if ($check_email->fetch()) {
            $message = "❌ Cet email est déjà utilisé par un autre utilisateur.";
            $message_type = "error";
        } else {
            $update = $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ?, filiere = ?, updated_at = NOW() WHERE id = ?");
            if ($update->execute([$nom, $prenom, $email, $telephone, $filiere, $user_id])) {
                $message = "✅ Profil mis à jour avec succès.";
                $message_type = "success";
                // Mettre à jour les données de session
                $_SESSION['username'] = $prenom . ' ' . $nom;
                $_SESSION['email'] = $email;
                // Rafraîchir les données utilisateur
                $stmt->execute([$user_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $message = "❌ Erreur lors de la mise à jour du profil.";
                $message_type = "error";
            }
        }
    } else {
        $update = $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, telephone = ?, filiere = ?, updated_at = NOW() WHERE id = ?");
        if ($update->execute([$nom, $prenom, $telephone, $filiere, $user_id])) {
            $message = "✅ Profil mis à jour avec succès.";
            $message_type = "success";
            $_SESSION['username'] = $prenom . ' ' . $nom;
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $message = "❌ Erreur lors de la mise à jour du profil.";
            $message_type = "error";
        }
    }
}

/* Changer le mot de passe */
if (isset($_POST['changer_password'])) {
    $current = $_POST['currentPassword'];
    $new = $_POST['newPassword'];
    $confirm = $_POST['confirmPassword'];

    if (empty($current) || empty($new) || empty($confirm)) {
        $message = "❌ Tous les champs sont requis.";
        $message_type = "error";
    } elseif (!password_verify($current, $user['password'])) {
        $message = "❌ Mot de passe actuel incorrect.";
        $message_type = "error";
    } elseif (strlen($new) < 8) {
        $message = "❌ Le nouveau mot de passe doit contenir au moins 8 caractères.";
        $message_type = "error";
    } elseif ($new !== $confirm) {
        $message = "❌ Les mots de passe ne correspondent pas.";
        $message_type = "error";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        if ($update->execute([$hash, $user_id])) {
            $message = "✅ Mot de passe mis à jour avec succès.";
            $message_type = "success";
        } else {
            $message = "❌ Erreur lors de la mise à jour du mot de passe.";
            $message_type = "error";
        }
    }
}

/* Récupérer les filières disponibles */
$filieres = [];
try {
    $stmt = $pdo->query("SELECT DISTINCT filiere FROM users WHERE filiere IS NOT NULL AND filiere != '' ORDER BY filiere");
    $filieres = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // Si erreur, utiliser une liste par défaut
    $filieres = ['Informatique', 'Gestion', 'Marketing', 'Finance', 'Ressources Humaines'];
}

/* Récupérer les statistiques de l'utilisateur */
$stats = [
    'events_created' => 0,
    'publications' => 0,
    'participants' => 0,
    'club_members' => 0,
    'club_events' => 0
];

try {
    // Nombre d'événements créés
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM evenements WHERE id_president = ?");
    $stmt->execute([$user_id]);
    $stats['events_created'] = $stmt->fetchColumn();

    // Nombre de publications
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM publications WHERE president_id = ?");
    $stmt->execute([$user_id]);
    $stats['publications'] = $stmt->fetchColumn();

    // Nombre de participants (approximatif)
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT p.etudiant_id) 
        FROM participations p 
        JOIN evenements e ON p.evenement_id = e.id 
        WHERE e.id_president = ?
    ");
    $stmt->execute([$user_id]);
    $stats['participants'] = $stmt->fetchColumn();

    // Statistiques spécifiques au club si l'utilisateur est président d'un club
    if ($club) {
        // Nombre d'événements du club
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM evenements WHERE club_id = ?");
        $stmt->execute([$club['id']]);
        $stats['club_events'] = $stmt->fetchColumn();
        
        // Nombre de membres du club (utilisateurs ayant le club_id)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE club_id = ?");
        $stmt->execute([$club['id']]);
        $stats['club_members'] = $stmt->fetchColumn();
    }

} catch (PDOException $e) {
    // En cas d'erreur, garder les valeurs par défaut
}
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Président | Tableau de Bord</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        :root {
            --primary-green: #253925ff;
            --dark-green: #035422ff;
            --light-green: #225c3aff;
            --accent-green: #65e395ff;
            --light-gold: #f5e8c7;
            --white: #ffffff;
            --light-gray: #f8fafc;
            --medium-gray: #e2e8f0;
            --dark-gray: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.15);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f0f9ff 0%, #f0fff4 100%);
            color: var(--dark-green);
            min-height: 100vh;
            padding: 20px;
            direction: ltr;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px 0;
            border-bottom: 2px solid var(--medium-gray);
        }

        .header h1 {
            font-size: 2.2rem;
            color: var(--primary-green);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header h1 i {
            color: var(--accent-green);
        }

        /* Back Button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, var(--primary-green), var(--light-green));
            color: var(--white);
            text-decoration: none;
            padding: 12px 24px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            transition: var(--transition);
            box-shadow: var(--shadow-md);
            border: 2px solid transparent;
        }

        .back-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--accent-green);
        }

        /* Main Layout */
        .main-layout {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 992px) {
            .main-layout {
                grid-template-columns: 1fr;
            }
        }

        /* Sidebar - Profile Card */
        .profile-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            text-align: center;
            position: sticky;
            top: 20px;
            height: fit-content;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--light-green), var(--accent-green));
            color: var(--white);
            font-size: 48px;
            font-weight: bold;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            border: 5px solid var(--white);
            box-shadow: var(--shadow-md);
            transition: var(--transition);
        }

        .profile-avatar:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-lg);
        }

        .profile-name {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark-green);
            margin-bottom: 5px;
        }

        .profile-role {
            display: inline-block;
            padding: 6px 16px;
            background: rgba(101, 227, 149, 0.1);
            color: var(--light-green);
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .profile-info {
            text-align: left;
            margin-top: 20px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
            padding: 12px;
            background: var(--light-gray);
            border-radius: var(--radius-sm);
            transition: var(--transition);
        }

        .info-item:hover {
            background: rgba(101, 227, 149, 0.05);
            transform: translateX(5px);
        }

        .info-item i {
            color: var(--accent-green);
            font-size: 18px;
            width: 24px;
        }

        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 25px 0;
        }

        .stat-card {
            background: var(--white);
            padding: 15px;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-md);
            text-align: center;
            transition: var(--transition);
            border-top: 4px solid var(--accent-green);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            background: rgba(101, 227, 149, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: var(--light-green);
            font-size: 18px;
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--dark-green);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--dark-gray);
            font-size: 12px;
            font-weight: 500;
        }

        /* Club Info */
        .club-info {
            margin-top: 30px;
            padding: 20px;
            background: linear-gradient(135deg, rgba(37, 57, 37, 0.05) 0%, rgba(101, 227, 149, 0.05) 100%);
            border-radius: var(--radius-md);
            border: 2px solid rgba(101, 227, 149, 0.2);
        }

        .no-club-info {
            margin-top: 30px;
            padding: 25px;
            text-align: center;
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.05) 0%, rgba(245, 158, 11, 0.05) 100%);
            border-radius: var(--radius-md);
            border: 2px dashed var(--medium-gray);
        }

        /* Main Content */
        .content-section {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 30px;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--primary-green);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--medium-gray);
        }

        .section-header i {
            color: var(--accent-green);
            font-size: 24px;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
        }

        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-green);
            font-size: 15px;
        }

        .form-group label i {
            color: var(--accent-green);
            margin-right: 8px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--medium-gray);
            border-radius: var(--radius-sm);
            font-size: 16px;
            transition: var(--transition);
            background: var(--light-gray);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--light-green);
            box-shadow: 0 0 0 3px rgba(101, 227, 149, 0.1);
            background: var(--white);
        }

        .form-control[readonly] {
            background-color: #f0f9ff;
            cursor: not-allowed;
        }

        .password-input {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--dark-gray);
            cursor: pointer;
            font-size: 18px;
        }

        .form-row {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .form-row .form-group {
            flex: 1;
            min-width: 200px;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 28px;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            min-width: 160px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green), var(--light-green));
            color: var(--white);
            box-shadow: var(--shadow-md);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--dark-green), var(--primary-green));
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .btn-secondary {
            background: var(--medium-gray);
            color: var(--dark-gray);
        }

        .btn-secondary:hover {
            background: var(--dark-gray);
            color: var(--white);
            transform: translateY(-3px);
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 14px;
            min-width: auto;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            border-bottom: 2px solid var(--medium-gray);
            padding-bottom: 10px;
            flex-wrap: wrap;
        }

        .tab {
            padding: 12px 24px;
            background: none;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 16px;
            font-weight: 600;
            color: var(--dark-gray);
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }

        .tab:hover {
            color: var(--light-green);
        }

        .tab.active {
            color: var(--light-green);
            background: rgba(101, 227, 149, 0.1);
        }

        .tab.active::after {
            content: "";
            position: absolute;
            bottom: -12px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--accent-green);
            border-radius: 3px 3px 0 0;
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Password Strength */
        .password-strength {
            height: 5px;
            background: var(--medium-gray);
            border-radius: 5px;
            margin-top: 5px;
            overflow: hidden;
        }

        .strength-meter {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 5px;
        }

        .strength-weak { background: var(--danger); width: 25%; }
        .strength-fair { background: var(--warning); width: 50%; }
        .strength-good { background: #f59e0b; width: 75%; }
        .strength-strong { background: var(--success); width: 100%; }

        .strength-text {
            font-size: 12px;
            color: var(--dark-gray);
            margin-top: 5px;
            text-align: left;
        }

        /* Alerts */
        .alert {
            padding: 18px 22px;
            border-radius: var(--radius-md);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
            border-right: 4px solid;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border-color: var(--success);
        }

        .alert-error {
            background-color: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border-color: var(--danger);
        }

        .alert-warning {
            background-color: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border-color: var(--warning);
        }

        .alert-info {
            background-color: rgba(59, 130, 246, 0.1);
            color: var(--info);
            border-color: var(--info);
        }

        .alert i {
            font-size: 20px;
        }

        /* Activity Timeline */
        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: "";
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: var(--medium-gray);
        }

        .timeline-item {
            position: relative;
            margin-bottom: 25px;
            padding: 15px;
            background: var(--light-gray);
            border-radius: var(--radius-md);
            border-right: 4px solid var(--accent-green);
        }

        .timeline-item::before {
            content: "";
            position: absolute;
            left: -30px;
            top: 20px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--accent-green);
            border: 3px solid var(--white);
        }

        .timeline-date {
            font-size: 12px;
            color: var(--dark-gray);
            margin-bottom: 5px;
        }

        .timeline-content {
            color: var(--dark-green);
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
            }
            
            .header h1 {
                font-size: 1.8rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .content-section {
                padding: 20px;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                text-align: center;
            }
            
            .tab.active::after {
                bottom: -2px;
                left: 0;
                width: 100%;
                height: 3px;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .form-row {
                flex-direction: column;
            }
        }

        /* Floating Elements */
        .floating-icon {
            position: fixed;
            font-size: 24px;
            opacity: 0.1;
            color: var(--accent-green);
            z-index: -1;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .floating-icon:nth-child(1) {
            top: 10%;
            left: 5%;
            animation-delay: 0s;
        }

        .floating-icon:nth-child(2) {
            bottom: 20%;
            right: 5%;
            animation-delay: 2s;
        }

        .floating-icon:nth-child(3) {
            top: 30%;
            right: 10%;
            animation-delay: 4s;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--dark-gray);
        }

        .empty-state i {
            font-size: 48px;
            color: var(--medium-gray);
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--dark-gray);
        }

        /* Club Header */
        .club-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .club-logo-placeholder {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--light-green), var(--accent-green));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
            border: 3px solid var(--accent-green);
        }

        .club-category {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(101, 227, 149, 0.2);
            color: var(--light-green);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .club-description {
            margin-bottom: 15px;
            padding: 15px;
            background: white;
            border-radius: var(--radius-sm);
            border-left: 4px solid var(--accent-green);
        }

        .club-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
            margin-bottom: 20px;
        }

        .club-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <!-- Floating Decorations -->
    <div class="floating-icon"><i class="fas fa-user-shield"></i></div>
    <div class="floating-icon"><i class="fas fa-cog"></i></div>
    <div class="floating-icon"><i class="fas fa-chart-line"></i></div>

    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-user-cog"></i> Mon Profil - Président</h1>
            <a href="../DASHBOARD/president_dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Retour au Tableau de Bord
            </a>
        </div>

        <!-- Alert Messages -->
        <?php if($message): ?>
        <div class="alert alert-<?= $message_type ?>">
            <i class="fas fa-<?= $message_type === 'error' ? 'exclamation-circle' : ($message_type === 'warning' ? 'exclamation-triangle' : ($message_type === 'info' ? 'info-circle' : 'check-circle')) ?>"></i>
            <?= $message ?>
            <button onclick="this.parentElement.remove()" style="margin-left:auto; background:none; border:none; cursor:pointer; color:inherit;">&times;</button>
        </div>
        <?php endif; ?>

        <div class="main-layout">
            <!-- Sidebar - Profile Card -->
            <div class="profile-card">
                <div class="profile-avatar">
                    <?= strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)) ?>
                </div>
                
                <h2 class="profile-name"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h2>
                <span class="profile-role"><i class="fas fa-crown"></i> Président</span>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="stat-number"><?= $stats['events_created'] ?></div>
                        <div class="stat-label">Événements</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-newspaper"></i></div>
                        <div class="stat-number"><?= $stats['publications'] ?></div>
                        <div class="stat-label">Publications</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-number"><?= $stats['participants'] ?></div>
                        <div class="stat-label">Participants</div>
                    </div>
                    <?php if($club): ?>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
                        <div class="stat-number"><?= $stats['club_events'] ?></div>
                        <div class="stat-label">Év. Club</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-user-friends"></i></div>
                        <div class="stat-number"><?= $stats['club_members'] ?></div>
                        <div class="stat-label">Membres</div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="profile-info">
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <span><?= htmlspecialchars($user['email']) ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <span><?= htmlspecialchars($user['telephone'] ?? 'Non renseigné') ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-graduation-cap"></i>
                        <span><?= htmlspecialchars($user['filiere'] ?? 'Non spécifié') ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-user-clock"></i>
                        <span>Membre depuis <?= date('d/m/Y', strtotime($user['created_at'] ?? 'now')) ?></span>
                    </div>
                </div>

                <!-- Section Club du Président -->
                <?php if($club): ?>
                <div class="club-info">
                    <h3 style="color: var(--primary-green); margin-bottom: 20px; display: flex; align-items: center; gap: 12px; font-size: 1.3rem;">
                        <i class="fas fa-crown" style="color: var(--accent-green);"></i> Club Présidé
                    </h3>
                    
                    <div class="club-header">
                        <?php if(!empty($club['logo_url'])): ?>
                        <div class="club-logo" style="width: 60px; height: 60px; border-radius: 50%; overflow: hidden; border: 3px solid var(--accent-green);">
                            <img src="<?= htmlspecialchars($club['logo_url']) ?>" alt="Logo <?= htmlspecialchars($club['nom']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <?php else: ?>
                        <div class="club-logo-placeholder">
                            <?= strtoupper(substr($club['nom'], 0, 2)) ?>
                        </div>
                        <?php endif; ?>
                        
                        <div>
                            <h4 style="font-size: 1.4rem; color: var(--dark-green); margin-bottom: 5px;"><?= htmlspecialchars($club['nom']) ?></h4>
                            <?php if(!empty($club['categorie'])): ?>
                            <span class="club-category">
                                <?= htmlspecialchars($club['categorie']) ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if(!empty($club['description'])): ?>
                    <div class="club-description">
                        <p style="color: var(--dark-green); line-height: 1.5; font-size: 14px;">
                            <i class="fas fa-quote-left" style="color: var(--accent-green); margin-right: 5px;"></i>
                            <?= htmlspecialchars($club['description']) ?>
                        </p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="club-details">
                        <div class="detail-item" style="text-align: center; padding: 10px; background: white; border-radius: var(--radius-sm);">
                            <div style="font-size: 20px; color: var(--light-green); margin-bottom: 5px;">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            <div style="font-size: 12px; color: var(--dark-gray);">
                                Créé le<br>
                                <strong style="color: var(--dark-green);">
                                    <?= !empty($club['date_creation']) ? date('d/m/Y', strtotime($club['date_creation'])) : 'N/A' ?>
                                </strong>
                            </div>
                        </div>
                        
                        <div class="detail-item" style="text-align: center; padding: 10px; background: white; border-radius: var(--radius-sm);">
                            <div style="font-size: 20px; color: var(--light-green); margin-bottom: 5px;">
                                <i class="fas fa-toggle-on"></i>
                            </div>
                            <div style="font-size: 12px; color: var(--dark-gray);">
                                Statut<br>
                                <strong style="color: <?= ($club['statut'] ?? 'inactif') === 'actif' ? 'var(--success)' : 'var(--danger)' ?>;">
                                    <?= ucfirst($club['statut'] ?? 'inactif') ?>
                                </strong>
                            </div>
                        </div>
                    </div>
                    
                    <div class="club-actions">
                        <a href="../CLUBS/manage_club.php?id=<?= $club['id'] ?>" class="btn btn-primary btn-sm" style="flex: 1;">
                            <i class="fas fa-cog"></i> Gérer
                        </a>
                        <a href="../CLUBS/club_details.php?id=<?= $club['id'] ?>" class="btn btn-sm" style="flex: 1; background: var(--light-gray); color: var(--dark-green); border: 1px solid var(--medium-gray);">
                            <i class="fas fa-external-link-alt"></i> Voir
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <div class="no-club-info">
                    <i class="fas fa-users-slash" style="font-size: 2.5rem; color: var(--dark-gray); margin-bottom: 15px; opacity: 0.5;"></i>
                    <h4 style="color: var(--dark-gray); margin-bottom: 10px;">Aucun club assigné</h4>
                    <p style="color: var(--dark-gray); font-size: 14px; margin-bottom: 20px;">Vous n'êtes pas président d'un club pour le moment.</p>
                    <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                        <a href="../CLUBS/create_club.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Créer un Club
                        </a>
                        <a href="../CLUBS/join_club.php" class="btn btn-sm" style="background: var(--light-gray); color: var(--dark-green); border: 1px solid var(--medium-gray);">
                            <i class="fas fa-sign-in-alt"></i> Rejoindre
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Main Content -->
            <div class="content-section">
                <!-- Tabs -->
                <div class="tabs">
                    <button class="tab active" onclick="switchTab('profile')">
                        <i class="fas fa-user-edit"></i> Modifier le Profil
                    </button>
                    <button class="tab" onclick="switchTab('password')">
                        <i class="fas fa-key"></i> Changer le Mot de Passe
                    </button>
                    <?php if($club): ?>
                    <button class="tab" onclick="switchTab('club')">
                        <i class="fas fa-users"></i> Mon Club
                    </button>
                    <?php endif; ?>
                    <button class="tab" onclick="switchTab('activity')">
                        <i class="fas fa-history"></i> Activité Récente
                    </button>
                </div>

                <!-- Profile Tab -->
                <div id="profile-tab" class="tab-content active">
                    <div class="section-header">
                        <i class="fas fa-user-edit"></i>
                        <h2 class="section-title">Modifier les Informations du Profil</h2>
                    </div>
                    
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="prenom"><i class="fas fa-user"></i> Prénom</label>
                                <input type="text" id="prenom" name="prenom" class="form-control" 
                                       value="<?= htmlspecialchars($user['prenom']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="nom"><i class="fas fa-user"></i> Nom</label>
                                <input type="text" id="nom" name="nom" class="form-control" 
                                       value="<?= htmlspecialchars($user['nom']) ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email"><i class="fas fa-envelope"></i> Adresse Email</label>
                                <input type="email" id="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="telephone"><i class="fas fa-phone"></i> Téléphone</label>
                                <input type="tel" id="telephone" name="telephone" class="form-control" 
                                       value="<?= htmlspecialchars($user['telephone'] ?? '') ?>" 
                                       placeholder="Entrez votre numéro de téléphone">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="filiere"><i class="fas fa-graduation-cap"></i> Filière</label>
                            <select id="filiere" name="filiere" class="form-control" required>
                                <option value="">Sélectionnez une filière</option>
                                <?php foreach($filieres as $filiere): ?>
                                    <option value="<?= htmlspecialchars($filiere) ?>" 
                                            <?= ($user['filiere'] ?? '') === $filiere ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($filiere) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if($club): ?>
                        <div class="form-group">
                            <label for="club_nom"><i class="fas fa-users"></i> Nom du Club</label>
                            <input type="text" id="club_nom" name="club_nom" class="form-control" 
                                   value="<?= htmlspecialchars($club['nom']) ?>" readonly>
                            <small style="color: var(--dark-gray); font-size: 12px; display: block; margin-top: 5px;">
                                <i class="fas fa-info-circle"></i> Pour modifier les informations du club, utilisez l'onglet "Mon Club"
                            </small>
                        </div>
                        <?php endif; ?>
                        
                        <div class="btn-group">
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer les Modifications
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Réinitialiser
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Password Tab -->
                <div id="password-tab" class="tab-content">
                    <div class="section-header">
                        <i class="fas fa-key"></i>
                        <h2 class="section-title">Changer le Mot de Passe</h2>
                    </div>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="currentPassword"><i class="fas fa-lock"></i> Mot de Passe Actuel</label>
                            <div class="password-input">
                                <input type="password" id="currentPassword" name="currentPassword" 
                                       class="form-control" placeholder="Entrez votre mot de passe actuel" required>
                                <button type="button" class="toggle-password" onclick="togglePassword('currentPassword')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="newPassword"><i class="fas fa-lock"></i> Nouveau Mot de Passe</label>
                                <div class="password-input">
                                    <input type="password" id="newPassword" name="newPassword" 
                                           class="form-control" placeholder="Entrez le nouveau mot de passe" required
                                           oninput="checkPasswordStrength(this.value)">
                                    <button type="button" class="toggle-password" onclick="togglePassword('newPassword')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="password-strength">
                                    <div class="strength-meter" id="strengthMeter"></div>
                                </div>
                                <div class="strength-text" id="strengthText">Force du mot de passe</div>
                            </div>
                            <div class="form-group">
                                <label for="confirmPassword"><i class="fas fa-lock"></i> Confirmer le Mot de Passe</label>
                                <div class="password-input">
                                    <input type="password" id="confirmPassword" name="confirmPassword" 
                                           class="form-control" placeholder="Confirmez le nouveau mot de passe" required>
                                    <button type="button" class="toggle-password" onclick="togglePassword('confirmPassword')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div id="passwordMatch" class="strength-text"></div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            Votre mot de passe doit contenir au moins 8 caractères, incluant des majuscules, minuscules, chiffres et caractères spéciaux.
                        </div>
                        
                        <div class="btn-group">
                            <button type="submit" name="changer_password" class="btn btn-primary">
                                <i class="fas fa-key"></i> Changer le Mot de Passe
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Club Tab (si l'utilisateur a un club) -->
                <?php if($club): ?>
                <div id="club-tab" class="tab-content">
                    <div class="section-header">
                        <i class="fas fa-users"></i>
                        <h2 class="section-title">Gestion du Club</h2>
                    </div>
                    
                    <div style="text-align: center; padding: 40px 20px;">
                        <div class="club-logo-placeholder" style="width: 100px; height: 100px; margin: 0 auto 20px; font-size: 36px;">
                            <?= strtoupper(substr($club['nom'], 0, 2)) ?>
                        </div>
                        <h3 style="color: var(--primary-green); margin-bottom: 15px; font-size: 1.8rem;"><?= htmlspecialchars($club['nom']) ?></h3>
                        <p style="color: var(--dark-gray); margin-bottom: 30px; max-width: 600px; margin-left: auto; margin-right: auto; font-size: 16px;">
                            <?= !empty($club['description']) ? htmlspecialchars($club['description']) : 'Aucune description disponible.' ?>
                        </p>
                        
                        <div class="club-details" style="max-width: 400px; margin: 0 auto 30px;">
                            <div class="detail-item" style="text-align: center; padding: 15px; background: var(--light-gray); border-radius: var(--radius-md);">
                                <div style="font-size: 24px; color: var(--light-green); margin-bottom: 10px;">
                                    <i class="fas fa-calendar-day"></i>
                                </div>
                                <div style="font-size: 14px; color: var(--dark-gray);">
                                    <strong>Date de création</strong><br>
                                    <?= !empty($club['date_creation']) ? date('d/m/Y', strtotime($club['date_creation'])) : 'Non spécifiée' ?>
                                </div>
                            </div>
                            
                            <div class="detail-item" style="text-align: center; padding: 15px; background: var(--light-gray); border-radius: var(--radius-md);">
                                <div style="font-size: 24px; color: var(--light-green); margin-bottom: 10px;">
                                    <i class="fas fa-tag"></i>
                                </div>
                                <div style="font-size: 14px; color: var(--dark-gray);">
                                    <strong>Catégorie</strong><br>
                                    <?= !empty($club['categorie']) ? htmlspecialchars($club['categorie']) : 'Non spécifiée' ?>
                                </div>
                            </div>
                            
                            <div class="detail-item" style="text-align: center; padding: 15px; background: var(--light-gray); border-radius: var(--radius-md);">
                                <div style="font-size: 24px; color: var(--light-green); margin-bottom: 10px;">
                                    <i class="fas fa-toggle-on"></i>
                                </div>
                                <div style="font-size: 14px; color: var(--dark-gray);">
                                    <strong>Statut</strong><br>
                                    <span style="color: <?= ($club['statut'] ?? 'inactif') === 'actif' ? 'var(--success)' : 'var(--danger)' ?>; font-weight: bold;">
                                        <?= ucfirst($club['statut'] ?? 'inactif') ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="btn-group" style="justify-content: center; max-width: 500px; margin: 0 auto;">
                            <a href="../CLUBS/manage_members.php?club_id=<?= $club['id'] ?>" class="btn btn-primary">
                                <i class="fas fa-user-friends"></i> Gérer les Membres
                            </a>
                            <a href="../CLUBS/manage_events.php?club_id=<?= $club['id'] ?>" class="btn btn-primary">
                                <i class="fas fa-calendar-alt"></i> Événements
                            </a>
                            <a href="../CLUBS/club_settings.php?id=<?= $club['id'] ?>" class="btn" style="background: var(--light-gray); color: var(--dark-green); border: 1px solid var(--medium-gray);">
                                <i class="fas fa-cog"></i> Paramètres
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Activity Tab -->
                <div id="activity-tab" class="tab-content">
                    <div class="section-header">
                        <i class="fas fa-history"></i>
                        <h2 class="section-title">Activité Récente</h2>
                    </div>
                    
                    <div class="timeline">
                        <?php
                        // Récupérer l'activité récente
                        try {
                            $activity_stmt = $pdo->prepare("
                                (SELECT 'Événement créé' as type, titre, created_at as date 
                                 FROM evenements 
                                 WHERE id_president = ? 
                                 ORDER BY created_at DESC 
                                 LIMIT 3)
                                UNION
                                (SELECT 'Publication' as type, titre, created_at as date 
                                 FROM publications 
                                 WHERE president_id = ? 
                                 ORDER BY created_at DESC 
                                 LIMIT 3)
                                ORDER BY date DESC 
                                LIMIT 5
                            ");
                            $activity_stmt->execute([$user_id, $user_id]);
                            $activities = $activity_stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (empty($activities)) {
                                echo '<div class="empty-state">
                                        <i class="fas fa-history"></i>
                                        <h3>Aucune activité récente</h3>
                                        <p>Vos activités apparaîtront ici.</p>
                                      </div>';
                            } else {
                                foreach($activities as $activity) {
                                    echo '<div class="timeline-item">
                                            <div class="timeline-date">
                                                <i class="far fa-calendar"></i> ' . date('d/m/Y H:i', strtotime($activity['date'])) . '
                                            </div>
                                            <div class="timeline-content">
                                                <strong>' . htmlspecialchars($activity['type']) . ':</strong> ' . 
                                                htmlspecialchars($activity['titre']) . '
                                            </div>
                                          </div>';
                                }
                            }
                        } catch (PDOException $e) {
                            echo '<div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    Impossible de charger l\'activité récente.
                                  </div>';
                        }
                        ?>
                    </div>
                    
                    <div class="btn-group">
                        <a href="../DASHBOARD/president_dashboard.php" class="btn btn-primary">
                            <i class="fas fa-chart-bar"></i> Voir les Statistiques Complètes
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Security Notice -->
        <div class="content-section">
            <div class="section-header">
                <i class="fas fa-shield-alt"></i>
                <h2 class="section-title">Sécurité du Compte</h2>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <div class="info-item">
                        <i class="fas fa-check-circle" style="color:var(--success);"></i>
                        <div>
                            <strong>Dernière connexion</strong><br>
                            <small><?= date('d/m/Y H:i', strtotime($_SESSION['last_login'] ?? 'now')) ?></small>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="info-item">
                        <i class="fas fa-user-shield" style="color:var(--info);"></i>
                        <div>
                            <strong>Rôle du compte</strong><br>
                            <small>Président - Accès complet</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                Pour la sécurité de votre compte, déconnectez-vous toujours après utilisation et ne partagez jamais vos identifiants.
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Add active class to clicked tab
            event.target.classList.add('active');
        }
        
        // Toggle password visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const button = event.target.tagName === 'I' ? event.target.parentElement : event.target;
            const icon = button.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Check password strength
        function checkPasswordStrength(password) {
            const meter = document.getElementById('strengthMeter');
            const text = document.getElementById('strengthText');
            
            let strength = 0;
            let feedback = '';
            
            // Check password length
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            
            // Check for mixed case
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            
            // Check for numbers
            if (password.match(/\d/)) strength++;
            
            // Check for special characters
            if (password.match(/[^a-zA-Z\d]/)) strength++;
            
            // Update strength meter
            meter.className = 'strength-meter';
            if (strength <= 1) {
                meter.classList.add('strength-weak');
                feedback = 'Faible';
            } else if (strength === 2) {
                meter.classList.add('strength-fair');
                feedback = 'Moyen';
            } else if (strength === 3) {
                meter.classList.add('strength-good');
                feedback = 'Bon';
            } else {
                meter.classList.add('strength-strong');
                feedback = 'Fort';
            }
            
            text.textContent = 'Force du mot de passe: ' + feedback;
            
            // Check password match
            const confirmPassword = document.getElementById('confirmPassword').value;
            const matchText = document.getElementById('passwordMatch');
            
            if (confirmPassword) {
                if (password === confirmPassword) {
                    matchText.innerHTML = '<i class="fas fa-check-circle" style="color:var(--success);"></i> Les mots de passe correspondent';
                } else {
                    matchText.innerHTML = '<i class="fas fa-times-circle" style="color:var(--danger);"></i> Les mots de passe ne correspondent pas';
                }
            }
        }
        
        // Check password match on confirm password input
        document.getElementById('confirmPassword').addEventListener('input', function() {
            const password = document.getElementById('newPassword').value;
            const matchText = document.getElementById('passwordMatch');
            
            if (password && this.value) {
                if (password === this.value) {
                    matchText.innerHTML = '<i class="fas fa-check-circle" style="color:var(--success);"></i> Les mots de passe correspondent';
                } else {
                    matchText.innerHTML = '<i class="fas fa-times-circle" style="color:var(--danger);"></i> Les mots de passe ne correspondent pas';
                }
            }
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                // Basic validation
                const requiredInputs = this.querySelectorAll('input[required], select[required]');
                let isValid = true;
                
                requiredInputs.forEach(input => {
                    if (!input.value.trim()) {
                        isValid = false;
                        input.style.borderColor = 'var(--danger)';
                        
                        // Remove error style on input
                        input.addEventListener('input', function() {
                            this.style.borderColor = '';
                        });
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Veuillez remplir tous les champs obligatoires.');
                }
            });
        });
        
        // Initialize tooltips
        $(document).ready(function() {
            $('[title]').tooltip();
        });
    </script>
</body>
</html>