<?php
session_start();
require_once "../includes/database.php";
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Vérifier que l'utilisateur est un étudiant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: ../connexion/student_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get student info for header
$stmt = $pdo->prepare("SELECT nom, prenom, filiere FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

// Récupérer tous les clubs
$stmt_clubs = $pdo->query("SELECT id, nom FROM clubs ORDER BY nom ASC");
$clubs = $stmt_clubs->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les annonces validées
$query = "
    SELECT p.*, c.nom AS club_nom, u.nom AS president_nom
    FROM inscriptions_club ic
    INNER JOIN clubs c ON ic.club_id = c.id
    INNER JOIN publications p ON p.clubs_id = c.id
    INNER JOIN users u ON p.president_id = u.id
    WHERE ic.etudiant_id = ?
      AND ic.statut = 'accepte'
      AND p.statut = 'valide'
    ORDER BY c.nom ASC, p.id DESC
";
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$publications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organiser les annonces par club
$clubs_publications = [];
foreach ($publications as $p) {
    $club_id = $p['clubs_id'];
    if (!isset($clubs_publications[$club_id])) {
        $clubs_publications[$club_id] = [
            'nom' => $p['club_nom'],
            'publications' => []
        ];
    }
    $clubs_publications[$club_id]['publications'][] = $p;
}

// Calculer les statistiques
$total_annonces = count($publications);
$total_clubs = count($clubs_publications);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>📢 Annonces | ParaScolaire</title>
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
    .stat-icon.clubs { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }
    .stat-icon.presidents { background: linear-gradient(135deg, var(--secondary) 0%, #059669 100%); }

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

    .publications-container {
        padding: 25px;
    }

    /* Publication Cards */
    .publication {
        background: #f8fafc;
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 20px;
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
        border-left: 4px solid var(--primary);
    }

    .publication:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        background: white;
    }

    .pub-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
        flex-wrap: wrap;
        gap: 10px;
    }

    .pub-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pub-title i {
        color: var(--primary);
    }

    .pub-status {
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .status-valide {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
    }

    .pub-content {
        color: #475569;
        line-height: 1.6;
        margin-bottom: 20px;
        font-size: 15px;
        white-space: pre-wrap;
    }

    .pub-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 15px;
        border-top: 1px solid #e2e8f0;
        font-size: 13px;
        color: #64748b;
        flex-wrap: wrap;
        gap: 10px;
    }

    .pub-author {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 500;
    }

    .pub-author i {
        color: var(--primary);
    }

    .pub-date {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pub-date i {
        color: var(--warning);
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
        
        .pub-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .pub-footer {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        
        .club-title {
            font-size: 18px;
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
                        <h1>📢 Annonces des Clubs</h1>
                        <p><?= htmlspecialchars($student['prenom'] . ' ' . $student['nom']) ?> • <?= htmlspecialchars($student['filiere']) ?></p>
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
                    <i class="fas fa-bullhorn"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $total_annonces ?></h3>
                    <p>Annonces validées</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon clubs">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= $total_clubs ?></h3>
                    <p>Clubs actifs</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon presidents">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count(array_unique(array_column($publications, 'president_id'))) ?></h3>
                    <p>Présidents actifs</p>
                </div>
            </div>
        </div>

        <!-- Global Search -->
        <div class="search-container">
            <div class="search-header">
                <i class="fas fa-search"></i>
                <h3>Rechercher dans toutes les annonces</h3>
            </div>
            <input type="text" id="globalSearch" class="search-box" placeholder="Tapez pour rechercher par titre, contenu ou club...">
        </div>

        <!-- Annonces par Club -->
        <?php if(empty($clubs_publications)): ?>
            <div class="empty-state">
                <i class="fas fa-bullhorn"></i>
                <h3>Aucune annonce disponible</h3>
                <p>Il n'y a actuellement aucune annonce validée par les clubs.</p>
            </div>
        <?php else: ?>
            <?php foreach($clubs_publications as $club_id => $club): 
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
                               placeholder="Rechercher dans les annonces de <?= htmlspecialchars($club['nom']) ?>..."
                               data-club="<?= $club_slug ?>">
                    </div>
                    
                    <div class="publications-container">
                        <?php foreach($club['publications'] as $p): ?>
                            <div class="publication" 
                                 data-club="<?= $club_slug ?>"
                                 data-title="<?= htmlspecialchars(strtolower($p['titre'])) ?>"
                                 data-content="<?= htmlspecialchars(strtolower($p['contenu'])) ?>"
                                 data-search="<?= htmlspecialchars(strtolower($p['titre'] . ' ' . $p['contenu'] . ' ' . $club['nom'])) ?>">
                                <div class="pub-header">
                                    <div class="pub-title">
                                        <i class="fas fa-newspaper"></i>
                                        <?= htmlspecialchars($p['titre']) ?>
                                    </div>
                                    <div class="pub-status status-valide">
                                        <i class="fas fa-check-circle"></i>
                                        Validée
                                    </div>
                                </div>
                                
                                <div class="pub-content">
                                    <?= nl2br(htmlspecialchars($p['contenu'])) ?>
                                </div>
                                
                                <div class="pub-footer">
                                    <div class="pub-author">
                                        <i class="fas fa-user-tie"></i>
                                        Président : <?= htmlspecialchars($p['president_nom']) ?>
                                    </div>
                                    <div class="pub-date">
                                        <i class="far fa-calendar-alt"></i>
                                        <?= date('d/m/Y H:i', strtotime($p['created_at'] ?? $p['date_publication'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        // Animation au chargement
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
            
            // Effet de survol sur les publications
            document.querySelectorAll('.publication').forEach(pub => {
                pub.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                pub.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            // Recherche globale
            const globalSearch = document.getElementById('globalSearch');
            const allPublications = document.querySelectorAll('.publication');
            const allClubSections = document.querySelectorAll('.club-section');
            
            globalSearch.addEventListener('input', function() {
                const term = this.value.toLowerCase().trim();
                
                allClubSections.forEach(club => {
                    let clubHasVisiblePub = false;
                    const clubPubs = club.querySelectorAll('.publication');
                    
                    clubPubs.forEach(pub => {
                        const searchData = pub.dataset.search;
                        const isVisible = !term || searchData.includes(term);
                        
                        pub.style.display = isVisible ? 'block' : 'none';
                        if (isVisible) clubHasVisiblePub = true;
                    });
                    
                    // Masquer la section club si aucune publication visible
                    club.style.display = clubHasVisiblePub ? 'block' : 'none';
                    
                    // Animation
                    if (clubHasVisiblePub) {
                        club.style.animation = 'fadeIn 0.3s ease-out';
                    }
                });
                
                // Afficher message si aucun résultat
                const visibleClubs = Array.from(allClubSections).filter(club => 
                    club.style.display !== 'none'
                );
                
                if (term && visibleClubs.length === 0) {
                    showNoResultsMessage(term);
                } else {
                    removeNoResultsMessage();
                }
            });
            
            // Recherche par club
            document.querySelectorAll('.club-search').forEach(input => {
                input.addEventListener('input', function() {
                    const term = this.value.toLowerCase().trim();
                    const clubSlug = this.dataset.club;
                    const clubPubs = document.querySelectorAll(`.publication[data-club="${clubSlug}"]`);
                    
                    clubPubs.forEach(pub => {
                        const title = pub.dataset.title;
                        const content = pub.dataset.content;
                        const isVisible = !term || 
                                         title.includes(term) || 
                                         content.includes(term) ||
                                         title.startsWith(term);
                        
                        pub.style.display = isVisible ? 'block' : 'none';
                        if (isVisible) {
                            pub.style.animation = 'fadeIn 0.3s ease-out';
                        }
                    });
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
            
            document.querySelectorAll('.club-section').forEach(section => {
                observer.observe(section);
            });
            
            // Raccourci clavier pour retour
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.location.href = '/parascolaire/DASHBOARD/student_dashboard.php';
                }
                if (e.ctrlKey && e.key === 'f') {
                    e.preventDefault();
                    globalSearch.focus();
                }
            });
            
            // Fonctions utilitaires
            function showNoResultsMessage(term) {
                removeNoResultsMessage();
                
                const message = document.createElement('div');
                message.className = 'empty-state';
                message.innerHTML = `
                    <i class="fas fa-search"></i>
                    <h3>Aucun résultat trouvé</h3>
                    <p>Aucune annonce ne correspond à "<strong>${term}</strong>"</p>
                `;
                
                document.querySelector('.search-container').after(message);
            }
            
            function removeNoResultsMessage() {
                const existingMsg = document.querySelector('.empty-state');
                if (existingMsg && existingMsg.previousElementSibling?.classList.contains('search-container')) {
                    existingMsg.remove();
                }
            }
            
            // Focus sur la recherche au chargement
            globalSearch.focus();
        });
    </script>
</body>
</html>