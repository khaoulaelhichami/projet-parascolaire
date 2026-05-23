<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../connexion/admin_login.php");
    exit();
}

/* Clubs */
$clubs = $pdo->query("
    SELECT c.id AS club_id, c.nom AS club_nom,
           u.id AS president_id, u.nom AS president_nom, u.prenom AS president_prenom
    FROM clubs c
    LEFT JOIN users u ON c.president_id = u.id
    ORDER BY c.nom
")->fetchAll(PDO::FETCH_ASSOC);

/* Étudiants */
$etudiants = $pdo->query("
    SELECT id AS etudiant_id, nom, prenom, email, filiere, clubs_id
    FROM users
    WHERE role = 'etudiant'
    ORDER BY nom, prenom
")->fetchAll(PDO::FETCH_ASSOC);

/* Filières */
$filieres = array_unique(array_column($etudiants, 'filiere'));
sort($filieres);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>👥 Gestion des Membres | ParaScolaire</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        min-height: 100vh;
        padding: 30px;
        color: #2d3748;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
    }

    /* Header */
    .header {
        background: linear-gradient(135deg, #2c2231ff 0%, #68528fff 100%);
        color: white;
        padding: 30px;
        border-radius: 20px;
        margin-bottom: 40px;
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
        background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M50 50c0-5.523 4.477-10 10-10s10 4.477 10 10-4.477 10-10 10-10-4.477-10-10zm-30 0c0-5.523 4.477-10 10-10s10 4.477 10 10-4.477 10-10 10-10-4.477-10-10zM0 50c0-5.523 4.477-10 10-10s10 4.477 10 10-4.477 10-10 10-10-4.477-10-10z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }

    .header-content {
        position: relative;
        z-index: 2;
    }

    .header h1 {
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .header p {
        color: rgba(255, 255, 255, 0.9);
        font-size: 16px;
        margin-bottom: 25px;
        max-width: 600px;
    }

    .stats {
        display: flex;
        gap: 25px;
        flex-wrap: wrap;
    }

    .stat-card {
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
        padding: 20px;
        border-radius: 15px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        min-width: 180px;
    }

    .stat-number {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .stat-label {
        font-size: 14px;
        opacity: 0.9;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Club Card */
    .club-container {
        background: white;
        border-radius: 20px;
        padding: 0;
        margin-bottom: 35px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        border: 1px solid #e2e8f0;
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .club-container:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
    }

    .club-header {
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        padding: 25px 30px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .club-info {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .club-icon {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
    }

    .club-title {
        font-size: 24px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 5px;
    }

    .president-info {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #64748b;
        font-size: 14px;
    }

    .president-badge {
        background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
        color: white;
        padding: 6px 15px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .members-count {
        background: white;
        padding: 10px 20px;
        border-radius: 15px;
        border: 2px solid #362f38ff;
        font-weight: 700;
        color: #3b3150ff;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Controls */
    .controls {
        background: #f8fafc;
        padding: 20px 30px;
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        align-items: center;
        border-bottom: 1px solid #e2e8f0;
    }

    .btn-add {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        padding: 12px 25px;
        border-radius: 12px;
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .btn-add:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
    }

    .search-box {
        flex: 1;
        min-width: 300px;
        position: relative;
    }

    .search-input {
        width: 100%;
        padding: 14px 20px 14px 50px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 15px;
        transition: all 0.3s ease;
        background: white;
    }

    .search-input:focus {
        outline: none;
        border-color: #332b39ff;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .search-icon {
        position: absolute;
        left: 20px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 18px;
    }

    .filter-select {
        padding: 14px 20px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 15px;
        background: white;
        color: #334155;
        min-width: 200px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .filter-select:focus {
        outline: none;
        border-color: #2e203cff;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    /* Table */
    .table-container {
        padding: 0;
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    thead {
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    }

    th {
        padding: 18px 20px;
        text-align: left;
        font-weight: 600;
        color: #475569;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e2e8f0;
        white-space: nowrap;
    }

    tbody tr {
        transition: background 0.2s ease;
        border-bottom: 1px solid #f1f5f9;
    }

    tbody tr:hover {
        background: #f8fafc;
    }

    td {
        padding: 18px 20px;
        color: #475569;
        font-size: 14px;
        white-space: nowrap;
    }

    .student-id {
        font-family: 'Courier New', monospace;
        color: #64748b;
        font-weight: 600;
    }

    .student-name {
        font-weight: 600;
        color: #1e293b;
    }

    .student-email {
        color: #3a2d42ff;
        text-decoration: none;
    }

    .student-email:hover {
        text-decoration: underline;
    }

    .filiere-badge {
        display: inline-block;
        padding: 6px 15px;
        background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
        color: #0369a1;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
        border: 1px solid #bae6fd;
    }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 10px;
    }

    .btn-action {
        padding: 10px 16px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }

    .btn-edit {
        background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
        color: white;
    }

    .btn-edit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(245, 158, 11, 0.2);
    }

    .btn-delete {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
    }

    .btn-delete:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(239, 68, 68, 0.2);
    }

    /* Empty State */
    .empty-state {
        padding: 60px 30px;
        text-align: center;
        color: #94a3b8;
        display: none;
    }

    .empty-state-icon {
        font-size: 48px;
        margin-bottom: 20px;
        color: #cbd5e1;
    }

    .empty-state h3 {
        font-size: 18px;
        font-weight: 600;
        margin-bottom: 10px;
        color: #64748b;
    }

    .empty-state p {
        font-size: 14px;
        color: #94a3b8;
        max-width: 400px;
        margin: 0 auto 20px;
    }

    /* Footer */
    .footer {
        text-align: center;
        margin-top: 50px;
        padding: 20px;
        color: #64748b;
        font-size: 14px;
    }

    .back-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 14px 28px;
        background: linear-gradient(135deg, #3d274aff 0%, #533c7aff 100%);
        color: white;
        text-decoration: none;
        border-radius: 15px;
        font-weight: 600;
        transition: all 0.3s ease;
        margin-top: 20px;
    }

    .back-btn:hover {
        transform: translateX(-5px);
        box-shadow: 0 10px 25px rgba(55, 53, 81, 0.3);
    }

    /* Responsive */
    @media (max-width: 768px) {
        body {
            padding: 15px;
        }
        
        .header {
            padding: 25px 20px;
        }
        
        .header h1 {
            font-size: 24px;
        }
        
        .stats {
            flex-direction: column;
            gap: 15px;
        }
        
        .stat-card {
            min-width: 100%;
        }
        
        .club-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 15px;
        }
        
        .controls {
            flex-direction: column;
            align-items: stretch;
        }
        
        .search-box, .filter-select {
            min-width: 100%;
        }
        
        th, td {
            padding: 12px 10px;
            font-size: 13px;
        }
        
        .action-buttons {
            flex-direction: column;
            gap: 8px;
        }
        
        .btn-action {
            justify-content: center;
        }
    }

    /* Animations */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .club-container {
        animation: fadeInUp 0.5s ease-out forwards;
        opacity: 0;
    }

    .club-container:nth-child(1) { animation-delay: 0.1s; }
    .club-container:nth-child(2) { animation-delay: 0.2s; }
    .club-container:nth-child(3) { animation-delay: 0.3s; }
    .club-container:nth-child(4) { animation-delay: 0.4s; }
    .club-container:nth-child(5) { animation-delay: 0.5s; }
</style>
</head>

<body>

<div class="container">
    
    <!-- Header -->
    <div class="header">
        <div class="header-content">
            <h1><i class="fas fa-users-cog"></i> Gestion des Membres par Club</h1>
            <p>Visualisez et gérez les étudiants affiliés à chaque club</p>
            
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?= count($clubs) ?></div>
                    <div class="stat-label">
                        <i class="fas fa-school"></i>
                        Clubs
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= count($etudiants) ?></div>
                    <div class="stat-label">
                        <i class="fas fa-user-graduate"></i>
                        Étudiants
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?= count($filieres) ?></div>
                    <div class="stat-label">
                        <i class="fas fa-list-ol"></i>
                        Filières
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Clubs List -->
    <?php foreach ($clubs as $club): 
        $club_etudiants = array_filter($etudiants, function($e) use ($club) {
            return $e['clubs_id'] == $club['club_id'];
        });
        $etudiant_count = count($club_etudiants);
    ?>
    
    <div class="club-container" id="club-<?= $club['club_id'] ?>">
        <!-- Club Header -->
        <div class="club-header">
            <div class="club-info">
                <div class="club-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <div class="club-title"><?= htmlspecialchars($club['club_nom']) ?></div>
                    <div class="president-info">
                        <span class="president-badge">
                            <i class="fas fa-crown"></i>
                            Président
                        </span>
                        <?= $club['president_id']
                            ? htmlspecialchars($club['president_nom']." ".$club['president_prenom'])
                            : "Non assigné" ?>
                    </div>
                </div>
            </div>
            
            <div class="members-count">
                <i class="fas fa-user-graduate"></i>
                <?= $etudiant_count ?> membre<?= $etudiant_count > 1 ? 's' : '' ?>
            </div>
        </div>

        <!-- Controls -->
        <div class="controls">
            <a href="add_student.php?club_id=<?= $club['club_id'] ?>" 
               class="btn-add">
                <i class="fas fa-plus"></i>
                Ajouter un étudiant
            </a>
            
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" 
                       class="search-input"
                       data-club-id="<?= $club['club_id'] ?>"
                       placeholder="Rechercher par nom, prénom ou email...">
            </div>
            
            <select class="filter-select filiere-filter" data-club-id="<?= $club['club_id'] ?>">
                <option value="">Toutes les filières</option>
                <?php foreach ($filieres as $f): ?>
                    <?php if ($f): ?>
                        <option value="<?= strtolower($f) ?>">
                            <?= htmlspecialchars($f) ?>
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Students Table -->
        <div class="table-container">
            <?php if ($etudiant_count == 0): ?>
                <div class="empty-state" style="display: block;">
                    <div class="empty-state-icon">
                        <i class="fas fa-user-slash"></i>
                    </div>
                    <h3>Aucun étudiant dans ce club</h3>
                    <p>Commencez par ajouter des étudiants à ce club</p>
                    <a href="add_student.php?club_id=<?= $club['club_id'] ?>" class="btn-add">
                        <i class="fas fa-plus"></i>
                        Ajouter un étudiant
                    </a>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom & Prénom</th>
                            <th>Email</th>
                            <th>Filière</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($club_etudiants as $e): ?>
                        <tr class="student-row"
                            data-student-name="<?= strtolower($e['nom'].' '.$e['prenom']) ?>"
                            data-student-email="<?= strtolower($e['email']) ?>"
                            data-student-filiere="<?= strtolower($e['filiere']) ?>">
                            
                            <td class="student-id">#<?= $e['etudiant_id'] ?></td>
                            <td class="student-name">
                                <?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?>
                            </td>
                            <td>
                                <a href="mailto:<?= htmlspecialchars($e['email']) ?>" 
                                   class="student-email">
                                   <i class="fas fa-envelope"></i>
                                   <?= htmlspecialchars($e['email']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="filiere-badge">
                                    <?= htmlspecialchars($e['filiere']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit_student.php?id=<?= $e['etudiant_id'] ?>" 
                                       class="btn-action btn-edit">
                                        <i class="fas fa-edit"></i>
                                        Modifier
                                    </a>
                                    <a href="delete_student.php?id=<?= $e['etudiant_id'] ?>" 
                                       class="btn-action btn-delete"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet étudiant ? Cette action est irréversible.')">
                                        <i class="fas fa-trash"></i>
                                        Supprimer
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3>Aucun étudiant trouvé</h3>
                    <p>Aucun étudiant ne correspond à vos critères de recherche</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php endforeach; ?>

    <!-- Footer -->
    <div class="footer">
        <a href="/parascolaire/DASHBOARD/admin_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Retour au Dashboard
        </a>
        <p style="margin-top: 20px;">
            <i class="fas fa-shield-alt"></i>
            Système de gestion sécurisé • <?= date('Y') ?>
        </p>
    </div>
</div>

<script>
// Filtrage des étudiants
function filterStudents() {
    document.querySelectorAll('.club-container').forEach(container => {
        const searchInput = container.querySelector('.search-input');
        const filiereSelect = container.querySelector('.filiere-filter');
        
        if (!searchInput || !filiereSelect) return;
        
        const search = searchInput.value.toLowerCase().trim();
        const filiere = filiereSelect.value.toLowerCase();
        const rows = container.querySelectorAll('.student-row');
        const emptyState = container.querySelector('.empty-state');
        
        let visible = 0;
        
        rows.forEach(row => {
            const name = row.dataset.studentName || '';
            const email = row.dataset.studentEmail || '';
            const fil = row.dataset.studentFiliere || '';
            
            const matchSearch = name.includes(search) || email.includes(search);
            const matchFiliere = filiere === "" || fil === filiere;
            
            if (matchSearch && matchFiliere) {
                row.style.display = "";
                visible++;
            } else {
                row.style.display = "none";
            }
        });
        
        // Afficher/cacher le message d'état vide
        if (emptyState && rows.length > 0) {
            if (visible === 0) {
                emptyState.style.display = "block";
            } else {
                emptyState.style.display = "none";
            }
        }
    });
}

// Initialisation des événements
document.addEventListener('DOMContentLoaded', function() {
    // Filtrage
    document.querySelectorAll('.search-input, .filiere-filter')
        .forEach(el => el.addEventListener('input', filterStudents));
    
    // Effets de focus
    document.querySelectorAll('.search-input, .filter-select').forEach(input => {
        input.addEventListener('focus', function() {
            this.style.boxShadow = '0 0 0 3px rgba(79, 70, 229, 0.1)';
        });
        
        input.addEventListener('blur', function() {
            this.style.boxShadow = '';
        });
    });
    
    // Effet sur les boutons d'action
    document.querySelectorAll('.btn-action').forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-3px)';
        });
        
        btn.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});

// Raccourci clavier : Échap pour effacer la recherche
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.search-input').forEach(input => {
            input.value = '';
            filterStudents();
            input.blur();
        });
    }
});
</script>

</body>
</html>