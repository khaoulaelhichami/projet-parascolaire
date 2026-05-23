<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: ../connexion/student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// جلب جميع النوادي
$clubs = $pdo->query("SELECT * FROM clubs ORDER BY nom ASC")->fetchAll();

// تسجيل الطالب
if (isset($_POST['inscrire'])) {
    $club_id = (int)$_POST['club_id'];

    // التحقق من التسجيل من قبل
    $check = $pdo->prepare("SELECT * FROM inscriptions_club WHERE etudiant_id=? AND club_id=?");
    $check->execute([$user_id, $club_id]);

    if ($check->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO inscriptions_club (etudiant_id, club_id, date_inscription, statut) VALUES (?, ?, NOW(), 'en_attente')");
        $stmt->execute([$user_id, $club_id]);
        $message = "✅ Inscription envoyée, en attente de validation par le président";
    } else {
        $message = "⚠️ Vous avez déjà soumis une inscription pour ce club.";
    }
}

// Get student info for header
$stmt = $pdo->prepare("SELECT nom, prenom, filiere FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>📋 Inscription aux Clubs | ParaScolaire</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --primary:  #070e48ff;
        --primary-light:  #06175aff;
        --secondary: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --dark: #1e293b;
        --light: #1261afff;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
         background: linear-gradient(135deg, #04273dff 0%, #0871dbff 100%);
        min-height: 100vh;
        color: var(--dark);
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

    /* Message d'alerte */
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

    .alert-warning {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #92400e;
        border: 2px solid #f59e0b;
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
    .stat-icon.pending { background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%); }
    .stat-icon.accepted { background: linear-gradient(135deg, var(--secondary) 0%, #059669 100%); }
    .stat-icon.rejected { background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%); }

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

    /* Clubs Grid */
    .clubs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 25px;
        margin-top: 20px;
    }

    .club-card {
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        border: 1px solid #e2e8f0;
        animation: fadeIn 0.5s ease-out forwards;
        opacity: 0;
    }

    .club-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
    }

    .club-header {
        padding: 20px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
        position: relative;
    }

    .club-icon {
        width: 60px;
        height: 60px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 15px;
        font-size: 24px;
        backdrop-filter: blur(10px);
    }

    .club-title {
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .club-category {
        font-size: 13px;
        background: rgba(255, 255, 255, 0.2);
        padding: 4px 12px;
        border-radius: 20px;
        display: inline-block;
        backdrop-filter: blur(10px);
    }

    .club-body {
        padding: 20px;
    }

    .club-description {
        color: #64748b;
        font-size: 14px;
        line-height: 1.6;
        margin-bottom: 20px;
        min-height: 60px;
    }

    .club-actions {
        display: flex;
        flex-direction: column;
        gap: 15px;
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
        width: 100%;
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

    .btn-success {
        background: linear-gradient(135deg, var(--secondary) 0%, #059669 100%);
        color: white;
    }

    .btn-success:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
    }

    /* Badges de statut */
    .status-badge {
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        text-align: center;
        font-size: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-bottom: 15px;
    }

    .status-en_attente {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #92400e;
        border: 2px solid #f59e0b;
    }

    .status-accepte {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
        border: 2px solid #10b981;
    }

    .status-refuse {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        color: #7f1d1d;
        border: 2px solid #ef4444;
    }

    .status-link {
        display: block;
        text-align: center;
        padding: 12px;
        background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
        color: var(--primary);
        text-decoration: none;
        border-radius: 10px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: 2px solid var(--primary);
    }

    .status-link:hover {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
        transform: translateY(-3px);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 30px;
        background: white;
        border-radius: 15px;
        border: 2px dashed #e2e8f0;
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
        
        .clubs-grid {
            grid-template-columns: 1fr;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .container {
            padding: 15px;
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

    .club-card:nth-child(1) { animation-delay: 0.1s; }
    .club-card:nth-child(2) { animation-delay: 0.2s; }
    .club-card:nth-child(3) { animation-delay: 0.3s; }
    .club-card:nth-child(4) { animation-delay: 0.4s; }
    .club-card:nth-child(5) { animation-delay: 0.5s; }
    .club-card:nth-child(6) { animation-delay: 0.6s; }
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
                        <h1>📋 Inscription aux Clubs</h1>
                        <p><?= htmlspecialchars($student['prenom'] . ' ' . $student['nom']) ?> • <?= htmlspecialchars($student['filiere']) ?></p>
                    </div>
                </div>
                
                <a href="/parascolaire/DASHBOARD/student_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Retour au Dashboard
                </a>
            </div>
        </div>

        <!-- Message d'alerte -->
        <?php if($message): ?>
            <div class="alert <?= strpos($message, '✅') !== false ? 'alert-success' : 'alert-warning' ?>">
                <i class="fas <?= strpos($message, '✅') !== false ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
                <?= $message ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <?php
        // Calcul des statistiques
        $total_clubs = count($clubs);
        $pending_count = 0;
        $accepted_count = 0;
        $rejected_count = 0;
        
        foreach($clubs as $c) {
            $insc = $pdo->prepare("SELECT statut FROM inscriptions_club WHERE etudiant_id=? AND club_id=?");
            $insc->execute([$user_id, $c['id']]);
            $statut = $insc->fetchColumn();
            
            if($statut == 'en_attente') $pending_count++;
            elseif($statut == 'accepte') $accepted_count++;
            elseif($statut == 'refuse') $rejected_count++;
        }
        ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $total_clubs ?></h3>
                    <p>Clubs disponibles</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon pending">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $pending_count ?></h3>
                    <p>En attente</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon accepted">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $accepted_count ?></h3>
                    <p>Acceptées</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon rejected">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $rejected_count ?></h3>
                    <p>Refusées</p>
                </div>
            </div>
        </div>

        <!-- Liste des clubs -->
        <div class="section">
            <div class="section-header" style="margin-bottom: 30px; padding-bottom: 15px; border-bottom: 2px solid #e2e8f0;">
                <h2 style="font-size: 22px; font-weight: 700; color: var(--dark); display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-list-alt"></i>
                    Tous les Clubs
                </h2>
                <span style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%); color: white; padding: 8px 16px; border-radius: 20px; font-weight: 600; font-size: 14px;">
                    <?= $total_clubs ?>
                </span>
            </div>
            
            <?php if($total_clubs > 0): ?>
            <div class="clubs-grid">
                <?php foreach($clubs as $c): 
                    $insc = $pdo->prepare("SELECT statut FROM inscriptions_club WHERE etudiant_id=? AND club_id=?");
                    $insc->execute([$user_id, $c['id']]);
                    $statut = $insc->fetchColumn();
                ?>
                <div class="club-card">
                    <div class="club-header">
                        <div class="club-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="club-title"><?= htmlspecialchars($c['nom']) ?></div>
                        <div class="club-category">
                            <?= $c['categorie'] ?? 'Général' ?>
                        </div>
                    </div>
                    <div class="club-body">
                        <div class="club-description">
                            <?= htmlspecialchars($c['description']) ?>
                        </div>
                        
                        <div class="club-actions">
                            <?php if(!$statut): ?>
                                <form method="POST" style="width: 100%;">
                                    <input type="hidden" name="club_id" value="<?= $c['id'] ?>">
                                    <button type="submit" name="inscrire" class="btn btn-primary">
                                        <i class="fas fa-user-plus"></i>
                                        S'inscrire
                                    </button>
                                </form>
                            <?php elseif($statut == 'en_attente'): ?>
                                <div class="status-badge status-en_attente">
                                    <i class="fas fa-clock"></i>
                                    En attente de validation
                                </div>
                            <?php elseif($statut == 'refuse'): ?>
                                <div class="status-badge status-refuse">
                                    <i class="fas fa-times-circle"></i>
                                    Inscription refusée
                                </div>
                            <?php elseif($statut == 'accepte'): ?>
                                <div class="status-badge status-accepte">
                                    <i class="fas fa-check-circle"></i>
                                    Inscription acceptée
                                </div>
                                <a href="evenements_student.php?club_id=<?= $c['id'] ?>" class="status-link">
                                    <i class="fas fa-calendar-alt"></i>
                                    Voir les événements
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-users-slash"></i>
                <h3>Aucun club disponible</h3>
                <p>Il n'y a actuellement aucun club disponible pour l'inscription.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Animation des cartes au chargement
        document.addEventListener('DOMContentLoaded', function() {
            // Effet de survol sur les cartes de statistiques
            document.querySelectorAll('.stat-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // Effet de survol sur les cartes de clubs
            document.querySelectorAll('.club-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // Confirmation pour l'inscription
            document.querySelectorAll('button[name="inscrire"]').forEach(button => {
                button.addEventListener('click', function(e) {
                    const clubName = this.closest('.club-card').querySelector('.club-title').textContent;
                    if (!confirm(`Voulez-vous vraiment vous inscrire au club "${clubName}" ?`)) {
                        e.preventDefault();
                    }
                });
            });
            
            // Animation des éléments au défilement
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
            
            document.querySelectorAll('.club-card').forEach(card => {
                observer.observe(card);
            });
            
            // Raccourci clavier pour retour
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.location.href = '/parascolaire/DASHBOARD/student_dashboard.php';
                }
            });
        });
    </script>
</body>
</html>