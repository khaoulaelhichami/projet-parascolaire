<?php
session_start();
require_once "../includes/database.php";

// التحقق من دخول الطالب
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: ../connexion/student_login.php");
    exit();
}

$etudiant_id = $_SESSION['user_id'];

// جلب معلومات الطالب
$stmt = $pdo->prepare("SELECT nom, prenom, filiere FROM users WHERE id = ?");
$stmt->execute([$etudiant_id]);
$etudiant = $stmt->fetch();

// جلب الأنشطة والأحداث اللي مسجل فيها الطالب
$sql = "SELECT e.id, e.titre, e.date_debut, e.date_fin, e.lieu, e.description, p.presence, c.nom as club_nom
        FROM evenements e
        INNER JOIN participations p ON e.id = p.evenement_id
        INNER JOIN clubs c ON e.clubs_id = c.id
        WHERE p.etudiant_id = ?
        ORDER BY e.date_debut ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$etudiant_id]);
$evenements = $stmt->fetchAll();

// جلب الأحداث المستقبلية فقط
$sql_futur = "SELECT e.titre, e.date_debut, e.lieu
              FROM evenements e
              INNER JOIN participations p ON e.id = p.evenement_id
              WHERE p.etudiant_id = ? AND e.date_debut >= NOW()
              ORDER BY e.date_debut ASC
              LIMIT 3";

$stmt_futur = $pdo->prepare($sql_futur);
$stmt_futur->execute([$etudiant_id]);
$evenements_futurs = $stmt_futur->fetchAll();

// جلب الأحداث المنتهية
$sql_passes = "SELECT e.titre, e.date_debut, p.presence
               FROM evenements e
               INNER JOIN participations p ON e.id = p.evenement_id
               WHERE p.etudiant_id = ? AND e.date_fin < NOW()
               ORDER BY e.date_debut DESC
               LIMIT 5";

$stmt_passes = $pdo->prepare($sql_passes);
$stmt_passes->execute([$etudiant_id]);
$evenements_passes = $stmt_passes->fetchAll();

// إحصائيات
$total_events = count($evenements);
$present_count = 0;
$absent_count = 0;
$waiting_count = 0;

foreach($evenements as $evt) {
    switch($evt['presence']) {
        case 'présent': $present_count++; break;
        case 'absent': $absent_count++; break;
        case 'en_attente': $waiting_count++; break;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>📅 Calendrier Étudiant | ParaScolaire</title>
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
        --light: #f8fafc;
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
    .stat-icon.present { background: linear-gradient(135deg, var(--secondary) 0%, #059669 100%); }
    .stat-icon.absent { background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%); }
    .stat-icon.waiting { background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%); }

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

    /* Sections */
    .section {
        margin-bottom: 40px;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e2e8f0;
    }

    .section-title {
        font-size: 20px;
        font-weight: 700;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .section-title i {
        color: var(--primary);
    }

    /* Events Grid */
    .events-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 25px;
    }

    .event-card {
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        border: 1px solid #e2e8f0;
    }

    .event-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
    }

    .event-header {
        padding: 20px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
        position: relative;
    }

    .event-date {
        font-size: 12px;
        opacity: 0.9;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 5px;
    }

    .event-title {
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .event-club {
        font-size: 13px;
        background: rgba(255, 255, 255, 0.2);
        padding: 4px 12px;
        border-radius: 20px;
        display: inline-block;
        backdrop-filter: blur(10px);
    }

    .event-body {
        padding: 20px;
    }

    .event-info {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 20px;
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #64748b;
        font-size: 14px;
    }

    .info-item i {
        color: var(--primary);
        width: 20px;
    }

    .event-status {
        padding: 12px;
        border-radius: 10px;
        font-weight: 600;
        text-align: center;
        font-size: 14px;
    }

    .status-present {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
        border: 2px solid #10b981;
    }

    .status-absent {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        color: #7f1d1d;
        border: 2px solid #ef4444;
    }

    .status-en_attente {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        color: #92400e;
        border: 2px solid #f59e0b;
    }

    /* Future Events */
    .future-events .event-card {
        border-left: 4px solid var(--secondary);
    }

    /* Past Events */
    .past-events .event-card {
        opacity: 0.9;
        border-left: 4px solid #94a3b8;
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
        
        .events-grid {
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

    .event-card {
        animation: fadeIn 0.5s ease-out forwards;
        opacity: 0;
    }

    .event-card:nth-child(1) { animation-delay: 0.1s; }
    .event-card:nth-child(2) { animation-delay: 0.2s; }
    .event-card:nth-child(3) { animation-delay: 0.3s; }
    .event-card:nth-child(4) { animation-delay: 0.4s; }
    .event-card:nth-child(5) { animation-delay: 0.5s; }
</style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div class="student-info">
                    <div class="student-avatar">
                        <?= strtoupper(substr($etudiant['prenom'], 0, 1) . substr($etudiant['nom'], 0, 1)) ?>
                    </div>
                    <div class="student-details">
                        <h1>📅 Mon Calendrier</h1>
                        <p><?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?> • <?= htmlspecialchars($etudiant['filiere']) ?></p>
                    </div>
                </div>
                
                <a href="/parascolaire/DASHBOARD/student_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Retour au Dashboard
                </a>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $total_events ?></h3>
                    <p>Événements inscrits</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon present">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $present_count ?></h3>
                    <p>Présences confirmées</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon absent">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $absent_count ?></h3>
                    <p>Absences</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon waiting">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $waiting_count ?></h3>
                    <p>En attente</p>
                </div>
            </div>
        </div>

        <!-- Événements Futurs -->
        <div class="section future-events">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-calendar-plus"></i>
                    Prochains Événements
                </h2>
                <span class="count-badge"><?= count($evenements_futurs) ?></span>
            </div>
            
            <?php if(count($evenements_futurs) > 0): ?>
            <div class="events-grid">
                <?php foreach($evenements_futurs as $evt): 
                    $status = '';
                    foreach($evenements as $e) {
                        if($e['titre'] == $evt['titre']) {
                            $status = $e['presence'];
                            break;
                        }
                    }
                ?>
                <div class="event-card">
                    <div class="event-header">
                        <div class="event-date">
                            <i class="far fa-calendar"></i>
                            <?= date('d/m/Y', strtotime($evt['date_debut'])) ?>
                        </div>
                        <div class="event-title"><?= htmlspecialchars($evt['titre']) ?></div>
                    </div>
                    <div class="event-body">
                        <div class="event-info">
                            <div class="info-item">
                                <i class="fas fa-clock"></i>
                                <?= date('H:i', strtotime($evt['date_debut'])) ?> - Fin
                            </div>
                            <div class="info-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($evt['lieu']) ?>
                            </div>
                        </div>
                        <div class="event-status status-<?= $status ?>">
                            <?= ucfirst($status) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h3>Aucun événement à venir</h3>
                <p>Vous n'êtes inscrit à aucun événement futur pour le moment.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Tous les Événements -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-list-alt"></i>
                    Tous mes Événements
                </h2>
                <span class="count-badge"><?= $total_events ?></span>
            </div>
            
            <?php if($total_events > 0): ?>
            <div class="events-grid">
                <?php foreach($evenements as $evt): ?>
                <div class="event-card">
                    <div class="event-header">
                        <div class="event-date">
                            <i class="far fa-calendar"></i>
                            <?= date('d/m/Y', strtotime($evt['date_debut'])) ?>
                        </div>
                        <div class="event-title"><?= htmlspecialchars($evt['titre']) ?></div>
                        <div class="event-club">
                            <i class="fas fa-users"></i>
                            <?= htmlspecialchars($evt['club_nom']) ?>
                        </div>
                    </div>
                    <div class="event-body">
                        <div class="event-info">
                            <div class="info-item">
                                <i class="fas fa-clock"></i>
                                <?= date('H:i', strtotime($evt['date_debut'])) ?> - <?= date('H:i', strtotime($evt['date_fin'])) ?>
                            </div>
                            <div class="info-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($evt['lieu']) ?>
                            </div>
                            <?php if($evt['description']): ?>
                            <div class="info-item">
                                <i class="fas fa-align-left"></i>
                                <span style="font-style: italic;"><?= htmlspecialchars(substr($evt['description'], 0, 100)) ?><?= strlen($evt['description']) > 100 ? '...' : '' ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="event-status status-<?= $evt['presence'] ?>">
                            <i class="fas fa-<?= $evt['presence'] == 'présent' ? 'check-circle' : ($evt['presence'] == 'absent' ? 'times-circle' : 'clock') ?>"></i>
                            <?= ucfirst($evt['presence']) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-user-clock"></i>
                <h3>Aucun événement trouvé</h3>
                <p>Vous n'êtes inscrit à aucun événement pour le moment.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Événements Passés -->
        <div class="section past-events">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-history"></i>
                    Historique des Événements
                </h2>
                <span class="count-badge"><?= count($evenements_passes) ?></span>
            </div>
            
            <?php if(count($evenements_passes) > 0): ?>
            <div class="events-grid">
                <?php foreach($evenements_passes as $evt): ?>
                <div class="event-card">
                    <div class="event-header">
                        <div class="event-date">
                            <i class="far fa-calendar"></i>
                            <?= date('d/m/Y', strtotime($evt['date_debut'])) ?>
                        </div>
                        <div class="event-title"><?= htmlspecialchars($evt['titre']) ?></div>
                    </div>
                    <div class="event-body">
                        <div class="event-info">
                            <div class="info-item">
                                <i class="fas fa-history"></i>
                                Événement terminé
                            </div>
                        </div>
                        <div class="event-status status-<?= $evt['presence'] ?>">
                            <i class="fas fa-<?= $evt['presence'] == 'présent' ? 'check-circle' : ($evt['presence'] == 'absent' ? 'times-circle' : 'clock') ?>"></i>
                            <?= ucfirst($evt['presence']) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-history"></i>
                <h3>Aucun historique</h3>
                <p>Vous n'avez participé à aucun événement passé.</p>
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
            
            // Effet de survol sur les cartes d'événements
            document.querySelectorAll('.event-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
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
            
            document.querySelectorAll('.event-card').forEach(card => {
                observer.observe(card);
            });
        });
        
        // Raccourci clavier pour retour
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.location.href = '/parascolaire/DASHBOARD/student_dashboard.php';
            }
        });
    </script>
</body>
</html>