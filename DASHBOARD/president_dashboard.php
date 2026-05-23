<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'president') {
    header("Location: ../connexion/president_login.php");
    exit();
}

// Get president info
$president_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT nom, prenom, email, filiere FROM users WHERE id = ?");
$stmt->execute([$president_id]);
$president = $stmt->fetch();

// Get statistics
$members_count = $pdo->query("SELECT COUNT(*) FROM membres")->fetchColumn();
$events_count = $pdo->query("SELECT COUNT(*) FROM evenements WHERE id_president = $president_id")->fetchColumn();
$publications_count = $pdo->query("SELECT COUNT(*) FROM publications WHERE president_id = $president_id")->fetchColumn();
$pending_requests = $pdo->query("SELECT COUNT(*) FROM participations WHERE statut = 'en_attente'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Président | ParaScolaire</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --primary: #7c3aed;
        --primary-light: #8b5cf6;
        --primary-dark: #5b21b6;
        --secondary: #10b981;
        --secondary-light: #34d399;
        --accent: #f59e0b;
        --accent-light: #fbbf24;
        --danger: #ef4444;
        --danger-light: #f87171;
        --dark: #536561ff;
        --dark-light: #8194b1ff;
        --light: #f8fafc;
        --gray: #64748b;
        --gray-light: #e2e8f0;
        --gradient-primary: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        --gradient-secondary: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-light) 100%);
        --gradient-accent: linear-gradient(135deg, var(--accent) 0%, var(--accent-light) 100%);
        --gradient-dark: linear-gradient(135deg, var(--dark) 0%, var(--dark-light) 100%);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Inter', sans-serif;
    }

    body {
        background: var(--dark);
        color: white;
        min-height: 100vh;
        overflow-x: hidden;
    }

    /* Glass Effect */
    .glass {
        background: rgba(96, 215, 198, 0.05);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .glass-dark {
        background: rgba(120, 252, 243, 0.7);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(120, 252, 243, 0.7);
    }

    /* Layout */
    .dashboard {
        display: grid;
        grid-template-columns: 280px 1fr;
        min-height: 100vh;
    }

    /* Sidebar */
    .sidebar {
        background: var(--gradient-dark);
        padding: 40px 0;
        position: fixed;
        width: 280px;
        height: 100vh;
        z-index: 100;
        box-shadow: 5px 0 30px rgba(198, 140, 59, 0.3);
        overflow-y: auto;
    }

    .sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar::-webkit-scrollbar-thumb {
        background: var(--primary);
        border-radius: 3px;
    }

    .profile-section {
        padding: 0 30px 40px;
        border-bottom: 1px solid rgba(237, 36, 36, 0.1);
        margin-bottom: 30px;
        text-align: center;
    }

    .profile-avatar {
        width: 100px;
        height: 100px;
        background: var(--gradient-primary);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 36px;
        font-weight: bold;
        margin: 0 auto 25px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(124, 58, 237, 0.4);
    }

    .profile-avatar::after {
        content: '';
        position: absolute;
        inset: -2px;
        background: var(--gradient-primary);
        border-radius: 22px;
        z-index: -1;
        opacity: 0.5;
        filter: blur(10px);
    }

    .profile-badge {
        position: absolute;
        bottom: -10px;
        right: -10px;
        background: var(--gradient-secondary);
        color: white;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        border: 3px solid var(--dark);
    }

    .profile-info h2 {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 8px;
        background: linear-gradient(90deg, white, #c7d2fe);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .profile-info p {
        color: #94a3b8;
        font-size: 14px;
        margin-bottom: 15px;
    }

    .profile-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: hsla(157, 29%, 95%, 1.00);
        border: 1px solid rgba(16, 185, 129, 0.3);
        border-radius: 20px;
        font-size: 12px;
        color: #34d399;
    }

    .profile-status::before {
        content: '';
        width: 8px;
        height: 8px;
        background: #34d399;
        border-radius: 50%;
        animation: pulse 2s infinite;
    }

    /* Navigation */
    .nav-section {
        padding: 0 25px;
    }

    .nav-title {
        color: #94a3b8;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 20px;
        padding-left: 15px;
    }

    .nav-links {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .nav-link {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 18px 20px;
        color: #cbd5e1;
        text-decoration: none;
        border-radius: 16px;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .nav-link::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 0;
        background: var(--gradient-primary);
        transition: width 0.3s ease;
        z-index: -1;
    }

    .nav-link:hover {
        color: white;
        transform: translateX(10px);
        background: rgba(124, 58, 237, 0.1);
    }

    .nav-link:hover::before {
        width: 4px;
    }

    .nav-link.active {
        background: rgba(58, 255, 242, 0.15);
        color: white;
        font-weight: 600;
        box-shadow: inset 0 0 0 1px rgba(124, 58, 237, 0.3);
    }

    .nav-link.active i {
        color: var(--primary-light);
    }

    .nav-link i {
        font-size: 20px;
        width: 24px;
        color: #94a3b8;
        transition: all 0.3s ease;
    }

    .nav-link span {
        flex: 1;
        font-size: 15px;
    }

    .nav-link .badge {
        background: var(--gradient-accent);
        color: white;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }

    /* Logout */
    .logout-section {
        margin-top: auto;
        padding: 30px 25px 0;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .logout-link {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 18px 20px;
        background: rgba(239, 68, 68, 0.1);
        color: #fecaca;
        text-decoration: none;
        border-radius: 16px;
        transition: all 0.3s ease;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }

    .logout-link:hover {
        background: rgba(239, 68, 68, 0.2);
        transform: translateX(10px);
        color: white;
    }

    /* Main Content */
    .main-content {
        grid-column: 2;
        padding: 40px;
        background: var(--dark);
        min-height: 100vh;
    }

    /* Header */
    .main-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 40px;
        flex-wrap: wrap;
        gap: 20px;
    }

    .header-left h1 {
        font-size: 36px;
        font-weight: 800;
        margin-bottom: 10px;
        background: linear-gradient(90deg, white, var(--primary-light));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .header-left p {
        color: #94a3b8;
        font-size: 16px;
        max-width: 600px;
    }

    .header-actions {
        display: flex;
        gap: 15px;
        align-items: center;
    }

    .back-btn {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px 28px;
        background: rgba(255, 255, 255, 0.05);
        color: white;
        text-decoration: none;
        border-radius: 16px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .back-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        transform: translateY(-3px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }

    .notification-btn {
        width: 56px;
        height: 56px;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-decoration: none;
        position: relative;
        transition: all 0.3s ease;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .notification-btn:hover {
        background: rgba(255, 255, 255, 0.1);
        transform: translateY(-3px);
    }

    .notification-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: var(--gradient-secondary);
        color: white;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        font-weight: 700;
        border: 2px solid var(--dark);
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 25px;
        margin-bottom: 40px;
    }

    .stat-card {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 24px;
        padding: 30px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        transition: all 0.4s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card:hover {
        transform: translateY(-10px);
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(124, 58, 237, 0.3);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--gradient-primary);
    }

    .stat-card:nth-child(2)::before {
        background: var(--gradient-secondary);
    }

    .stat-card:nth-child(3)::before {
        background: var(--gradient-accent);
    }

    .stat-card:nth-child(4)::before {
        background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
    }

    .stat-content {
        display: flex;
        align-items: center;
        gap: 25px;
    }

    .stat-icon {
        width: 70px;
        height: 70px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        color: white;
        flex-shrink: 0;
    }

    .stat-card:nth-child(1) .stat-icon {
        background: var(--gradient-primary);
        box-shadow: 0 10px 30px rgba(124, 58, 237, 0.4);
    }

    .stat-card:nth-child(2) .stat-icon {
        background: var(--gradient-secondary);
        box-shadow: 0 10px 30px rgba(16, 185, 129, 0.4);
    }

    .stat-card:nth-child(3) .stat-icon {
        background: var(--gradient-accent);
        box-shadow: 0 10px 30px rgba(245, 158, 11, 0.4);
    }

    .stat-card:nth-child(4) .stat-icon {
        background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
        box-shadow: 0 10px 30px rgba(236, 72, 153, 0.4);
    }

    .stat-info h3 {
        font-size: 42px;
        font-weight: 800;
        margin-bottom: 5px;
        background: linear-gradient(90deg, white, #c7d2fe);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .stat-info p {
        color: #94a3b8;
        font-size: 14px;
        margin-bottom: 10px;
    }

    .stat-trend {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        background: rgba(16, 185, 129, 0.1);
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        color: #34d399;
    }

    .stat-trend.down {
        background: rgba(239, 68, 68, 0.1);
        color: #f87171;
    }

    /* Quick Actions */
    .quick-actions {
        margin-bottom: 40px;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .section-title {
        font-size: 28px;
        font-weight: 700;
        color: white;
    }

    .section-subtitle {
        color: #94a3b8;
        font-size: 16px;
    }

    .actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 25px;
    }

    .action-card {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 24px;
        padding: 35px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        transition: all 0.4s ease;
        position: relative;
        overflow: hidden;
        text-decoration: none;
        display: block;
    }

    .action-card:hover {
        transform: translateY(-10px);
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(124, 58, 237, 0.3);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    }

    .action-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: var(--gradient-primary);
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: 1;
    }

    .action-card:hover::before {
        opacity: 0.05;
    }

    .action-content {
        position: relative;
        z-index: 2;
    }

    .action-icon {
        width: 80px;
        height: 80px;
        border-radius: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        color: white;
        margin-bottom: 25px;
        position: relative;
        overflow: hidden;
    }

    .action-card:nth-child(1) .action-icon {
        background: var(--gradient-primary);
    }

    .action-card:nth-child(2) .action-icon {
        background: var(--gradient-secondary);
    }

    .action-card:nth-child(3) .action-icon {
        background: var(--gradient-accent);
    }

    .action-card:nth-child(4) .action-icon {
        background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
    }

    .action-card:nth-child(5) .action-icon {
        background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
    }

    .action-icon::after {
        content: '';
        position: absolute;
        inset: -2px;
        background: inherit;
        border-radius: 26px;
        filter: blur(15px);
        opacity: 0.5;
    }

    .action-content h4 {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 15px;
        color: white;
    }

    .action-content p {
        color: #94a3b8;
        font-size: 15px;
        line-height: 1.6;
        margin-bottom: 25px;
    }

    .action-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 14px 28px;
        background: rgba(255, 255, 255, 0.1);
        color: white;
        text-decoration: none;
        border-radius: 16px;
        font-weight: 600;
        font-size: 14px;
        transition: all 0.3s ease;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .action-btn:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: translateX(10px);
    }

    /* Recent Activity */
    .activity-section {
        background: rgba(43, 236, 223, 0.03);
        border-radius: 24px;
        padding: 35px;
        border: 1px solid rgba(255, 255, 255, 0.05);
    }

    .activity-list {
        list-style: none;
    }

    .activity-item {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 25px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        transition: all 0.3s ease;
    }

    .activity-item:hover {
        background: rgba(255, 255, 255, 0.03);
        border-radius: 16px;
    }

    .activity-item:last-child {
        border-bottom: none;
    }

    .activity-icon {
        width: 56px;
        height: 56px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        color: white;
        flex-shrink: 0;
    }

    .activity-content h5 {
        font-size: 16px;
        font-weight: 600;
        color: white;
        margin-bottom: 5px;
    }

    .activity-content p {
        color: #94a3b8;
        font-size: 14px;
        margin-bottom: 5px;
    }

    .activity-time {
        font-size: 12px;
        color: #64748b;
    }

    /* Responsive */
    @media (max-width: 1200px) {
        .dashboard {
            grid-template-columns: 250px 1fr;
        }
        
        .sidebar {
            width: 250px;
        }
    }

    @media (max-width: 992px) {
        .dashboard {
            grid-template-columns: 1fr;
        }
        
        .sidebar {
            position: relative;
            width: 100%;
            height: auto;
        }
        
        .main-content {
            grid-column: 1;
        }
        
        .nav-links {
            flex-direction: row;
            flex-wrap: wrap;
        }
        
        .nav-link {
            flex: 1;
            min-width: 200px;
        }
    }

    @media (max-width: 768px) {
        .main-content {
            padding: 25px;
        }
        
        .main-header {
            flex-direction: column;
            text-align: center;
        }
        
        .header-left {
            text-align: center;
        }
        
        .stats-grid,
        .actions-grid {
            grid-template-columns: 1fr;
        }
        
        .nav-links {
            flex-direction: column;
        }
        
        .nav-link {
            min-width: 100%;
        }
        
        .stat-content {
            flex-direction: column;
            text-align: center;
            gap: 15px;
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

    .stat-card, .action-card, .activity-section {
        animation: fadeIn 0.6s ease-out forwards;
        opacity: 0;
    }

    .stat-card:nth-child(1) { animation-delay: 0.1s; }
    .stat-card:nth-child(2) { animation-delay: 0.2s; }
    .stat-card:nth-child(3) { animation-delay: 0.3s; }
    .stat-card:nth-child(4) { animation-delay: 0.4s; }

    .action-card:nth-child(1) { animation-delay: 0.5s; }
    .action-card:nth-child(2) { animation-delay: 0.6s; }
    .action-card:nth-child(3) { animation-delay: 0.7s; }
    .action-card:nth-child(4) { animation-delay: 0.8s; }
    .action-card:nth-child(5) { animation-delay: 0.9s; }

    .activity-section { animation-delay: 1s; }

    /* Custom Scrollbar */
    ::-webkit-scrollbar {
        width: 10px;
    }

    ::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.05);
        border-radius: 5px;
    }

    ::-webkit-scrollbar-thumb {
        background: var(--gradient-primary);
        border-radius: 5px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: var(--primary-dark);
    }
</style>
</head>
<body>

<div class="dashboard">
    <!-- Sidebar -->
    <div class="sidebar glass-dark">
        <div class="profile-section">
            <div class="profile-avatar">
                <?= strtoupper(substr($president['prenom'], 0, 1) . substr($president['nom'], 0, 1)) ?>
                <div class="profile-badge">
                    <i class="fas fa-crown"></i>
                </div>
            </div>
            <div class="profile-info">
                <h2><?= htmlspecialchars($president['prenom'] . ' ' . $president['nom']) ?></h2>
                <p><?= htmlspecialchars($president['filiere']) ?></p>
                <div class="profile-status">
                    Président actif
                </div>
            </div>
        </div>

        <div class="nav-section">
            <div class="nav-title">Navigation principale</div>
            <div class="nav-links">
                <a href="../FONCTIONS_PRESIDENT/inscriptions.php" class="nav-link active">
                    <i class="fas fa-user-check"></i>
                    <span>Gestion des membres</span>
                    <span class="badge"><?= $pending_requests ?> en attente</span>
                </a>
                 <a href="../FONCTIONS_PRESIDENT/evenements_participants.php" class="nav-link active">
                    <i class="fas fa-user-check"></i>
                    <span>listes des participants</span>
                </a>
                
                
                <a href="../FONCTIONS_PRESIDENT/evenements.php" class="nav-link">
                    <i class="fas fa-calendar-star"></i>
                    <span>Événements</span>
                </a>
                
                <a href="../FONCTIONS_PRESIDENT/create_publication.php" class="nav-link">
                    <i class="fas fa-megaphone"></i>
                    <span>Annonces</span>
                </a>
                
                <a href="../FONCTIONS_PRESIDENT/import_rapport.php" class="nav-link">
                    <i class="fas fa-chart-network"></i>
                    <span>Rapports & Analytics</span>
                </a>
                
                <a href="../FONCTIONS_PRESIDENT/profil president.php" class="nav-link">
                    <i class="fas fa-user-cog"></i>
                    <span>Paramètres</span>
                </a>
            </div>
        </div>

        <div class="logout-section">
            <a href="../includes/logout.php" class="logout-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="main-header">
            <div class="header-left">
                <h1>Bonjour, <?= htmlspecialchars($president['prenom']) ?> 👋</h1>
                <p>Voici votre tableau de bord présidentiel. Gérez toutes les activités de votre club.</p>
            </div>
            <div class="header-actions">
                <a href="#" class="notification-btn">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </a>
                <a href="/parascolaire/index.php" class="back-btn">
                    <i class="fas fa-home"></i>
                    Accueil
                </a>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card glass">
                <div class="stat-content">
                    <div class="stat-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $members_count ?></h3>
                        <p>Membres actifs</p>
                        <span class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            +12% ce mois
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card glass">
                <div class="stat-content">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $events_count ?></h3>
                        <p>Événements créés</p>
                        <span class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            +3 nouveaux
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card glass">
                <div class="stat-content">
                    <div class="stat-icon">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $publications_count ?></h3>
                        <p>Publications</p>
                        <span class="stat-trend">
                            <i class="fas fa-arrow-up"></i>
                            +5 cette semaine
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card glass">
                <div class="stat-content">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $pending_requests ?></h3>
                        <p>En attente</p>
                        <span class="stat-trend down">
                            <i class="fas fa-exclamation"></i>
                            Nécessite action
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Actions rapides</h2>
                    <p class="section-subtitle">Accédez rapidement aux fonctionnalités principales</p>
                </div>
            </div>

            <div class="actions-grid">
                <a href="../FONCTIONS_PRESIDENT/inscriptions.php" class="action-card glass">
                    <div class="action-content">
                        <div class="action-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h4>Gérer les membres</h4>
                        <p>Ajoutez, modifiez ou supprimez des membres. Validez les nouvelles inscriptions.</p>
                        <span class="action-btn">
                            Accéder
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

                <a href="../FONCTIONS_PRESIDENT/evenements.php" class="action-card glass">
                    <div class="action-content">
                        <div class="action-icon">
                            <i class="fas fa-calendar-plus"></i>
                        </div>
                        <h4>Créer un événement</h4>
                        <p>Planifiez de nouvelles activités, réservez des salles et gérez les participants.</p>
                        <span class="action-btn">
                            Commencer
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

                <a href="../FONCTIONS_PRESIDENT/create_publication.php" class="action-card glass">
                    <div class="action-content">
                        <div class="action-icon">
                            <i class="fas fa-edit"></i>
                        </div>
                        <h4>Publier une annonce</h4>
                        <p>Partagez des nouvelles, des photos et des documents avec les membres du club.</p>
                        <span class="action-btn">
                            Publier
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

                <a href="../FONCTIONS_PRESIDENT/import_rapport.php" class="action-card glass">
                    <div class="action-content">
                        <div class="action-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4>Analytiques & Rapports</h4>
                        <p>Consultez les statistiques, générez des rapports et suivez les performances.</p>
                        <span class="action-btn">
                            Voir les rapports
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>

                <a href="../FONCTIONS_PRESIDENT/profil president.php" class="action-card glass">
                    <div class="action-content">
                        <div class="action-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h4>Paramètres du compte</h4>
                        <p>Modifiez vos informations personnelles, votre mot de passe et vos préférences.</p>
                        <span class="action-btn">
                            Modifier
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </a>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="activity-section glass">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Activité récente</h2>
                    <p class="section-subtitle">Dernières actions sur votre compte</p>
                </div>
            </div>

            <ul class="activity-list">
                <li class="activity-item">
                    <div class="activity-icon" style="background: var(--gradient-primary);">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="activity-content">
                        <h5>Nouveau membre ajouté</h5>
                        <p>Ahmed Benali a rejoint le club</p>
                        <span class="activity-time">Il y a 2 heures</span>
                    </div>
                </li>

                <li class="activity-item">
                    <div class="activity-icon" style="background: var(--gradient-secondary);">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="activity-content">
                        <h5>Événement programmé</h5>
                        <p>"Atelier de programmation" le 15 Janvier</p>
                        <span class="activity-time">Il y a 6 heures</span>
                    </div>
                </li>

                <li class="activity-item">
                    <div class="activity-icon" style="background: var(--gradient-accent);">
                        <i class="fas fa-file-upload"></i>
                    </div>
                    <div class="activity-content">
                        <h5>Rapport téléchargé</h5>
                        <p>Rapport mensuel d'activités</p>
                        <span class="activity-time">Hier à 14:30</span>
                    </div>
                </li>

                <li class="activity-item">
                    <div class="activity-icon" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="activity-content">
                        <h5>Inscriptions validées</h5>
                        <p>5 nouvelles inscriptions approuvées</p>
                        <span class="activity-time">Avant-hier</span>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</div>

<script>
    // Animations and interactions
    document.addEventListener('DOMContentLoaded', function() {
        // Add hover effects with delays
        const cards = document.querySelectorAll('.stat-card, .action-card');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
            
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Update time dynamically
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('fr-FR', { 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            const dateString = now.toLocaleDateString('fr-FR', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            
            document.querySelector('.header-left p').innerHTML = 
                `Voici votre tableau de bord présidentiel. Gérez toutes les activités de votre club.<br>
                <small style="color: var(--primary-light); font-size: 14px; margin-top: 5px; display: block;">
                    ${dateString} • ${timeString}
                </small>`;
        }

        updateTime();
        setInterval(updateTime, 60000); // Update every minute

        // Highlight active nav based on current page
        const currentPage = window.location.pathname.split('/').pop();
        document.querySelectorAll('.nav-link').forEach(link => {
            const href = link.getAttribute('href');
            if (href && currentPage.includes(href.split('/').pop())) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });

        // Notification bell animation
        const notificationBtn = document.querySelector('.notification-btn');
        notificationBtn.addEventListener('click', function(e) {
            e.preventDefault();
            this.style.transform = 'scale(0.9)';
            setTimeout(() => {
                this.style.transform = '';
            }, 200);
            alert('Notifications:\n• 3 nouvelles inscriptions en attente\n• 1 événement à venir demain\n• 2 messages non lus');
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'm') {
                window.location.href = '../FONCTIONS_PRESIDENT/inscriptions.php';
            }
            if (e.ctrlKey && e.key === 'e') {
                window.location.href = '../FONCTIONS_PRESIDENT/evenements.php';
            }
            if (e.ctrlKey && e.key === 'p') {
                window.location.href = '../FONCTIONS_PRESIDENT/create_publication.php';
            }
            if (e.key === 'Escape') {
                window.location.href = '/parascolaire/index.php';
            }
        });

        // Add loading animation
        document.body.style.opacity = '0';
        setTimeout(() => {
            document.body.style.transition = 'opacity 0.5s ease';
            document.body.style.opacity = '1';
        }, 100);
    });
</script>

</body>
</html>