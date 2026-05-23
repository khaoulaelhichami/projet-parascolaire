<?php
session_start();
require_once "../includes/database.php";
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// التأكد أن المستخدم طالب
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: ../connexion/student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get student info for header
$stmt = $pdo->prepare("SELECT nom, prenom, filiere FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

// تسجيل المشاركة بانتظار الموافقة
if (isset($_GET['participer'])) {
    $evenement_id = (int)$_GET['participer'];
    $etudiant_id = $_SESSION['user_id'];

    $stmt_check = $pdo->prepare("SELECT * FROM participations WHERE evenement_id=? AND etudiant_id=?");
    $stmt_check->execute([$evenement_id, $etudiant_id]);

    if (!$stmt_check->fetch()) {
        $stmt_insert = $pdo->prepare("
            INSERT INTO participations (evenement_id, etudiant_id, date_participation, statut) 
            VALUES (?, ?, NOW(), 'en_attente')
        ");
        $stmt_insert->execute([$evenement_id, $etudiant_id]);
        $_SESSION['success'] = "La demande de participation a été soumise avec succès et est en attente d'approbation. ";
    } else {
        $_SESSION['error'] = "Vous êtes déjà inscrit à cet événement.";
    }

    header("Location: evenements_student.php");
    exit();
}

// جلب جميع الأندية
$stmt_clubs = $pdo->query("SELECT id, nom FROM clubs ORDER BY nom ASC");
$clubs = $stmt_clubs->fetchAll(PDO::FETCH_ASSOC);

// جلب الأحداث مع حالة المشاركة لكل طالب
$query = "
    SELECT e.*, c.nom AS club_nom, u.nom AS president_nom,
           (SELECT COUNT(*) FROM participations p WHERE p.evenement_id=e.id AND p.statut='valide') AS nb_participants,
           (SELECT statut FROM participations p WHERE p.evenement_id=e.id AND p.etudiant_id=?) AS participation_statut
    FROM inscriptions_club ic
    INNER JOIN clubs c ON ic.club_id = c.id
    INNER JOIN evenements e ON e.id_president = c.president_id
    INNER JOIN users u ON e.id_president = u.id
    WHERE ic.etudiant_id = ?
      AND ic.statut = 'accepte'
    ORDER BY c.nom ASC, e.date_event ASC
";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id, $user_id]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);


// تنظيم الأحداث حسب النادي
$clubs_events = [];
foreach ($events as $e) {
    $club_id = $e['id_president'];
    if (!isset($clubs_events[$club_id])) {
        $clubs_events[$club_id] = [
            'nom' => $e['club_nom'] ?? 'غير معروف',
            'evenements' => []
        ];
    }
    $clubs_events[$club_id]['evenements'][] = $e;
}

// حساب الإحصائيات
$total_events = count($events);
$total_clubs = count($clubs_events);
$participated_count = 0;
$pending_count = 0;

foreach($events as $event) {
    if($event['participation_statut'] == 'valide') $participated_count++;
    elseif($event['participation_statut'] == 'en_attente') $pending_count++;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>📅 Les evenements | ParaScolaire</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
<style>
    :root {
       --primary:  #070e48ff;
        --primary-light:  #06175aff;
        --secondary: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --dark: #1e293b;
        --light: #f8fafc;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Tajawal', sans-serif;
    }

    body {
        background: linear-gradient(135deg, #04273dff 0%, #0871dbff 100%);
        min-height: 100vh;
        color: var(--dark);
        direction: rtl;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }

    /* Header */
    .header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
        padding: 30px;
        border-radius: 20px;
        margin-bottom: 30px;
        box-shadow: 0 15px 35px rgba(79, 70, 229, 0.2);
        position: relative;
        overflow: hidden;
    }

    .header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M40 0c22.091 0 40 17.909 40 40S62.091 80 40 80 0 62.091 0 40 17.909 0 40 0zm0 10c-16.542 0-30 13.458-30 30s13.458 30 30 30 30-13.458 30-30-13.458-30-30-30zm5 35l-10-10 10-10 10 10-10 10z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }

    .header-content {
        position: relative;
        z-index: 1;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .student-info {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .student-avatar {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, var(--secondary) 0%, #059669 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
        font-weight: bold;
    }

    .student-details h1 {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .student-details p {
        color: rgba(255, 255, 255, 0.9);
        font-size: 14px;
    }

    .back-btn {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        padding: 12px 25px;
        border-radius: 12px;
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s ease;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .back-btn:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: translateX(-5px);
    }

    /* Messages */
    .alert {
        padding: 20px;
        border-radius: 15px;
        margin-bottom: 30px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 15px;
        animation: fadeIn 0.5s ease;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .alert-success {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
        border: 2px solid #10b981;
    }

    .alert-error {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        color: #7f1d1d;
        border: 2px solid #ef4444;
    }

    /* Stats */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        display: flex;
        align-items: center;
        gap: 20px;
        transition: transform 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: white;
    }

    .stat-icon.total { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%); }
    .stat-icon.participated { background: linear-gradient(135deg, var(--secondary) 0%, #059669 100%); }
    .stat-icon.pending { background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%); }
    .stat-icon.clubs { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }

    .stat-content h3 {
        font-size: 28px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 5px;
    }

    .stat-content p {
        color: #64748b;
        font-size: 14px;
        font-weight: 500;
    }

    /* Search Bar */
    .search-container {
        background: white;
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        border: 1px solid #e2e8f0;
    }

    .search-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }

    .search-header i {
        color: var(--primary);
        font-size: 20px;
    }

    .search-header h3 {
        font-size: 18px;
        font-weight: 600;
        color: var(--dark);
    }

    .search-box {
        width: 100%;
        padding: 15px 20px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 16px;
        transition: all 0.3s ease;
        background: #f8fafc;
    }

    .search-box:focus {
        outline: none;
        border-color: var(--primary);
        background: white;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .search-box::placeholder {
        color: #94a3b8;
    }

    /* Club Sections */
    .club-section {
        background: white;
        border-radius: 20px;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        border: 1px solid #e2e8f0;
        overflow: hidden;
        animation: fadeIn 0.5s ease-out forwards;
        opacity: 0;
    }

    .club-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
        padding: 25px;
        position: relative;
        overflow: hidden;
    }

    .club-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.1'%3E%3Cpath d='M30 0c16.542 0 30 13.458 30 30S46.542 60 30 60 0 46.542 0 30 13.458 0 30 0zm0 10c-11.046 0-20 8.954-20 20s8.954 20 20 20 20-8.954 20-20-8.954-20-20-20z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }

    .club-title {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 15px;
        font-size: 22px;
        font-weight: 700;
    }

    .club-title i {
        font-size: 24px;
    }

    .club-search {
        position: relative;
        z-index: 1;
        width: 100%;
        padding: 12px 20px;
        margin-top: 15px;
        border: none;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.2);
        color: white;
        font-size: 14px;
        backdrop-filter: blur(10px);
    }

    .club-search::placeholder {
        color: rgba(255, 255, 255, 0.7);
    }

    .club-search:focus {
        outline: none;
        background: rgba(255, 255, 255, 0.3);
    }

    .events-container {
        padding: 25px;
    }

    /* Event Cards */
    .event-card {
        background: #f8fafc;
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 20px;
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
        border-right: 4px solid var(--primary);
    }

    .event-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        background: white;
    }

    .event-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
        flex-wrap: wrap;
        gap: 10px;
    }

    .event-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .event-title i {
        color: var(--primary);
    }

    .event-participants {
        display: flex;
        align-items: center;
        gap: 8px;
        background: #e0e7ff;
        color: var(--primary);
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 14px;
        font-weight: 600;
    }

    .event-content {
        color: #475569;
        line-height: 1.6;
        margin-bottom: 20px;
        font-size: 15px;
        white-space: pre-wrap;
    }

    .event-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
        background: #f1f5f9;
        padding: 15px;
        border-radius: 10px;
    }

    .detail-item {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #64748b;
        font-size: 14px;
    }

    .detail-item i {
        color: var(--primary);
        width: 20px;
    }

    .event-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 15px;
        border-top: 1px solid #e2e8f0;
        flex-wrap: wrap;
        gap: 10px;
    }

    .event-status {
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        text-align: center;
        font-size: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .status-valide {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
        border: 2px solid #10b981;
    }

    .status-en_attente {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #92400e;
        border: 2px solid #f59e0b;
    }

    .status-refuse {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        color: #7f1d1d;
        border: 2px solid #ef4444;
    }

    .btn {
        padding: 12px 24px;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        text-decoration: none;
        font-size: 14px;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
    }

    .btn-secondary {
        background: linear-gradient(135deg, #64748b 0%, #475569 100%);
        color: white;
    }

    .btn-secondary:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(100, 116, 139, 0.3);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 30px;
        background: white;
        border-radius: 15px;
        border: 2px dashed #e2e8f0;
        margin: 20px 0;
    }

    .empty-state i {
        font-size: 48px;
        color: #cbd5e1;
        margin-bottom: 20px;
    }

    .empty-state h3 {
        font-size: 18px;
        color: #64748b;
        margin-bottom: 10px;
    }

    .empty-state p {
        color: #94a3b8;
        font-size: 14px;
        max-width: 400px;
        margin: 0 auto;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .header-content {
            flex-direction: column;
            text-align: center;
        }
        
        .student-info {
            flex-direction: column;
            text-align: center;
        }
        
        .container {
            padding: 15px;
        }
        
        .event-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .event-actions {
            flex-direction: column;
            align-items: stretch;
        }
        
        .event-details {
            grid-template-columns: 1fr;
        }
    }

    /* Animations */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .club-section:nth-child(1) { animation-delay: 0.1s; }
    .club-section:nth-child(2) { animation-delay: 0.2s; }
    .club-section:nth-child(3) { animation-delay: 0.3s; }
    .club-section:nth-child(4) { animation-delay: 0.4s; }
    .club-section:nth-child(5) { animation-delay: 0.5s; }
</style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div class="student-info">
                    <div class="student-avatar">
                        <?= strtoupper(substr($student['prenom'], 0, 1) . substr($student['nom'], 0, 1)) ?>
                    </div>
                    <div class="student-details">
                        <h1>📅 Événements du club</h1>
                        <p><?= htmlspecialchars($student['prenom'] . ' ' . $student['nom']) ?> • <?= htmlspecialchars($student['filiere']) ?></p>
                    </div>
                </div>
                
                <a href="/parascolaire/DASHBOARD/student_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
        Retour à DASHBOARD
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $total_events ?></h3>
                    <p>Événements disponibles</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon participated">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $participated_count ?></h3>
                    <p>participation confirmé</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $pending_count ?></h3>
                    <p>En attente de confirmation</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon clubs">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $total_clubs ?></h3>
                    <p>les clubs de l'organisation</p>
                </div>
            </div>
        </div>

        <!-- Global Search -->
        <div class="search-container">
            <div class="search-header">
                <i class="fas fa-search"></i>
                <h3>rechercher tous les événements</h3>
            </div>
            <input type="text" id="globalSearch" class="search-box" placeholder="Recherche par titre, description, lieu ou club.....">
        </div>

        <!-- الأحداث حسب النادي -->
        <?php if(empty($clubs_events)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>Aucun événement disponible</h3>
                <p>Aucun événement n'est actuellement programmé par les clubs.</p>
            </div>
        <?php else: ?>
            <?php foreach($clubs_events as $club_id => $club): 
                $club_slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $club['nom']));
            ?>
                <div class="club-section" id="club-<?= $club_slug ?>">
                    <div class="club-header">
                        <div class="club-title">
                            <i class="fas fa-users"></i>
                            <?= htmlspecialchars($club['nom']) ?>
                        </div>
                        <input type="text" 
                               class="club-search" 
                               placeholder="Rechercher des événements<?= htmlspecialchars($club['nom']) ?>..."
                               data-club="<?= $club_slug ?>">
                    </div>
                    
                    <div class="events-container">
                        <?php foreach($club['evenements'] as $e): 
                            $date_event = new DateTime($e['date_event']);
                            $now = new DateTime();
                            $is_past = $date_event < $now;
                        ?>
                            <div class="event-card" 
                                 data-club="<?= $club_slug ?>"
                                 data-title="<?= htmlspecialchars(strtolower($e['titre'])) ?>"
                                 data-description="<?= htmlspecialchars(strtolower($e['description'])) ?>"
                                 data-lieu="<?= htmlspecialchars(strtolower($e['lieu'])) ?>"
                                 data-search="<?= htmlspecialchars(strtolower($e['titre'] . ' ' . $e['description'] . ' ' . $e['lieu'] . ' ' . $club['nom'])) ?>">
                                
                                <div class="event-header">
                                    <div class="event-title">
                                        <i class="fas fa-calendar-check"></i>
                                        <?= htmlspecialchars($e['titre']) ?>
                                        <?php if($is_past): ?>
                                            <span style="font-size: 12px; background: #f1f5f9; color: #64748b; padding: 4px 8px; border-radius: 12px; margin-left: 10px;">
                                                <i class="fas fa-history"></i> Termine
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="event-participants">
                                        <i class="fas fa-user-friends"></i>
                                        <?= $e['nb_participants'] ?> participant
                                    </div>
                                </div>
                                
                                <div class="event-content">
                                    <?= nl2br(htmlspecialchars($e['description'])) ?>
                                </div>
                                
                                <div class="event-details">
                                    <div class="detail-item">
                                        <i class="far fa-calendar"></i>
                                        <strong>Date:</strong> <?= date('d/m/Y', strtotime($e['date_event'])) ?>
                                    </div>
                                    <div class="detail-item">
                                        <i class="far fa-clock"></i>
                                        <strong>Temps:</strong> <?= date('H:i', strtotime($e['date_event'])) ?>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <strong>Lieu:</strong> <?= htmlspecialchars($e['lieu']) ?>
                                    </div>
                                    <div class="detail-item">
                                        <i class="fas fa-user-tie"></i>
                                        <strong>Organisateur :</strong> <?= htmlspecialchars($e['president_nom'] ?? 'Non spécifié') ?>
                                    </div>
                                </div>
                                
                                <div class="event-actions">
                                    <div class="event-status status-<?= $e['participation_statut'] ?? 'none' ?>">
                                        <?php if($e['participation_statut'] == 'valide'): ?>
                                            <i class="fas fa-check-circle"></i>
                                            La participation a été approuvée.
                                        <?php elseif($e['participation_statut'] == 'en_attente'): ?>
                                            <i class="fas fa-clock"></i>
                                            En attente d'approbation
                                        <?php elseif($e['participation_statut'] == 'refuse'): ?>
                                            <i class="fas fa-times-circle"></i>
                                            Participation diminuée
                                        <?php else: ?>
                                            <i class="fas fa-user-plus"></i>
                                             Non inscrit
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if(!$e['participation_statut'] && !$is_past): ?>
                                        <a href="?participer=<?= $e['id'] ?>" 
                                           class="btn btn-primary"
                                           onclick="return confirm(Voulez-vous vraiment participer à cet événement ?\n\n<?= htmlspecialchars($e['titre']) ?>\n<?= date('d/m/Y H:i', strtotime($e['date_event'])) ?>')">
                                            <i class="fas fa-user-plus"></i>
                                        Participation 
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // تأثيرات عند المرور فوق بطاقات الإحصائيات
            document.querySelectorAll('.stat-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // تأثيرات عند المرور فوق بطاقات الأحداث
            document.querySelectorAll('.event-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    if (!this.classList.contains('disabled')) {
                        this.style.transform = 'translateY(-5px)';
                    }
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // البحث الشامل
            const globalSearch = document.getElementById('globalSearch');
            const allEvents = document.querySelectorAll('.event-card');
            const allClubSections = document.querySelectorAll('.club-section');
            
            globalSearch.addEventListener('input', function() {
                const term = this.value.toLowerCase().trim();
                
                allClubSections.forEach(club => {
                    let clubHasVisibleEvent = false;
                    const clubEvents = club.querySelectorAll('.event-card');
                    
                    clubEvents.forEach(event => {
                        const searchData = event.dataset.search;
                        const isVisible = !term || searchData.includes(term);
                        
                        event.style.display = isVisible ? 'block' : 'none';
                        if (isVisible) clubHasVisibleEvent = true;
                    });
                    
                    club.style.display = clubHasVisibleEvent ? 'block' : 'none';
                    if (clubHasVisibleEvent) {
                        club.style.animation = 'fadeIn 0.3s ease-out';
                    }
                });
                
                // إظهار رسالة إذا لم توجد نتائج
                const visibleClubs = Array.from(allClubSections).filter(club => 
                    club.style.display !== 'none'
                );
                
                if (term && visibleClubs.length === 0) {
                    showNoResultsMessage(term);
                } else {
                    removeNoResultsMessage();
                }
            });
            
            // البحث حسب النادي
            document.querySelectorAll('.club-search').forEach(input => {
                input.addEventListener('input', function() {
                    const term = this.value.toLowerCase().trim();
                    const clubSlug = this.dataset.club;
                    const clubEvents = document.querySelectorAll(`.event-card[data-club="${clubSlug}"]`);
                    
                    clubEvents.forEach(event => {
                        const title = event.dataset.title;
                        const description = event.dataset.description;
                        const lieu = event.dataset.lieu;
                        const isVisible = !term || 
                                         title.includes(term) || 
                                         description.includes(term) ||
                                         lieu.includes(term) ||
                                         title.startsWith(term);
                        
                        event.style.display = isVisible ? 'block' : 'none';
                        if (isVisible) {
                            event.style.animation = 'fadeIn 0.3s ease-out';
                        }
                    });
                });
            });
            
            // رسوم متحركة عند التمرير
            const observerOptions = {
                threshold: 0.1
            };
            
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);
            
            document.querySelectorAll('.club-section').forEach(section => {
                observer.observe(section);
            });
            
            // اختصارات لوحة المفاتيح
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.location.href = '/parascolaire/DASHBOARD/student_dashboard.php';
                }
                if (e.ctrlKey && e.key === 'f') {
                    e.preventDefault();
                    globalSearch.focus();
                }
            });
            
            // تأكيد المشاركة
            document.querySelectorAll('a[href*="participer"]').forEach(link => {
                link.addEventListener('click', function(e) {
                    const eventTitle = this.closest('.event-card').querySelector('.event-title').textContent;
                    const eventDate = this.closest('.event-card').querySelector('.detail-item:nth-child(1)').textContent.replace('التاريخ:', '').trim();
                    
                    if (!confirm(`Voulez-vous vraiment participer à cet événement ?\n\n${eventTitle}\nالتاريخ: ${eventDate}`)) {
                        e.preventDefault();
                    }
                });
            });
            
            // دوال مساعدة
            function showNoResultsMessage(term) {
                removeNoResultsMessage();
                
                const message = document.createElement('div');
                message.className = 'empty-state';
                message.innerHTML = `
                    <i class="fas fa-search"></i>
                    <h3>Aucun résultat</h3>
                    <p>"Aucun événement ne correspond à"<strong>${term}</strong>"</p>
                `;
                
                document.querySelector('.search-container').after(message);
            }
            
            function removeNoResultsMessage() {
                const existingMsg = document.querySelector('.empty-state');
                if (existingMsg && existingMsg.previousElementSibling?.classList.contains('search-container')) {
                    existingMsg.remove();
                }
            }
            
            // التركيز على البحث عند التحميل
            globalSearch.focus();
        });
    </script>
</body>
</html> 