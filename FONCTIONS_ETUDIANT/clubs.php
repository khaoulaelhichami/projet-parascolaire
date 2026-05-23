<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/database.php';

// Vérifier si l'utilisateur est étudiant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: ../CONNEXION/student_login.php");
    exit();
}

$etudiant_id = $_SESSION['user_id'];

// Rejoindre un club
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rejoindre_club'])) {
    $club_id = $_POST['club_id'];
    
    // Vérifier si l'étudiant n'est pas déjà membre
    $query_check = "SELECT * FROM membres WHERE email = (SELECT email FROM utilisateurs WHERE id = ?) AND club_id = ?";
    $stmt_check = $conn->prepare($query_check);
    $stmt_check->execute([$etudiant_id, $club_id]);
    
    if ($stmt_check->rowCount() == 0) {
        // Récupérer l'email de l'étudiant
        $query_email = "SELECT email FROM utilisateurs WHERE id = ?";
        $stmt_email = $conn->prepare($query_email);
        $stmt_email->execute([$etudiant_id]);
        $etudiant = $stmt_email->fetch();
        
        // Ajouter comme membre
        $query = "INSERT INTO membres (nom, prenom, email, niveau, club_id, date_inscription) 
                  SELECT nom, prenom, email, niveau, ?, NOW() 
                  FROM utilisateurs WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->execute([$club_id, $etudiant_id]);
        
        $_SESSION['success'] = "Vous avez rejoint le club avec succès!";
    } else {
        $_SESSION['error'] = "Vous êtes déjà membre de ce club!";
    }
}

// Recherche et filtrage
$search = $_GET['search'] ?? '';
$categorie = $_GET['categorie'] ?? '';

$query_clubs = "SELECT c.*, COUNT(m.id) as nb_membres 
                FROM clubs c 
                LEFT JOIN membres m ON c.id = m.club_id
                WHERE c.statut = 'actif'";
                
if (!empty($search)) {
    $query_clubs .= " AND (c.nom LIKE ? OR c.description LIKE ?)";
}
if (!empty($categorie)) {
    $query_clubs .= " AND c.categorie = ?";
}
$query_clubs .= " GROUP BY c.id ORDER BY c.nom";

$stmt_clubs = $conn->prepare($query_clubs);

if (!empty($search) && !empty($categorie)) {
    $search_term = "%$search%";
    $stmt_clubs->execute([$search_term, $search_term, $categorie]);
} elseif (!empty($search)) {
    $search_term = "%$search%";
    $stmt_clubs->execute([$search_term, $search_term]);
} elseif (!empty($categorie)) {
    $stmt_clubs->execute([$categorie]);
} else {
    $stmt_clubs->execute();
}

$clubs = $stmt_clubs->fetchAll();

// Clubs où l'étudiant est déjà membre
$query_mes_clubs = "SELECT c.* FROM clubs c 
                   JOIN membres m ON c.id = m.club_id 
                   WHERE m.email = (SELECT email FROM utilisateurs WHERE id = ?)";
$stmt_mes_clubs = $conn->prepare($query_mes_clubs);
$stmt_mes_clubs->execute([$etudiant_id]);
$mes_clubs = $stmt_mes_clubs->fetchAll();

// Get student info for header
$query_student = "SELECT nom, prenom, filiere FROM utilisateurs WHERE id = ?";
$stmt_student = $conn->prepare($query_student);
$stmt_student->execute([$etudiant_id]);
$student = $stmt_student->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>👥 Clubs Parascolaires | ParaScolaire</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --primary: #4f46e5;
        --primary-light: #6366f1;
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
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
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

    /* Messages d'alerte */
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

    .alert-danger {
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
    .stat-icon.joined { background: linear-gradient(135deg, var(--secondary) 0%, #059669 100%); }
    .stat-icon.available { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }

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
        background: white;
        border-radius: 20px;
        padding: 30px;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        border: 1px solid #e2e8f0;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e2e8f0;
    }

    .section-title {
        font-size: 22px;
        font-weight: 700;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .section-title i {
        color: var(--primary);
    }

    .count-badge {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 14px;
    }

    /* Formulaires */
    .search-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }

    .form-group {
        position: relative;
    }

    .form-control {
        width: 100%;
        padding: 15px 20px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 14px;
        transition: all 0.3s ease;
        background: #f8fafc;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        background: white;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .btn {
        padding: 15px 30px;
        border: none;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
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

    .btn-outline-primary {
        background: transparent;
        border: 2px solid var(--primary);
        color: var(--primary);
    }

    .btn-outline-primary:hover {
        background: var(--primary);
        color: white;
    }

    .btn-sm {
        padding: 10px 20px;
        font-size: 13px;
    }

    /* Clubs Grid */
    .clubs-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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
        position: relative;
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

    .club-logo {
        width: 60px;
        height: 60px;
        background: white;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 24px;
        margin-bottom: 15px;
    }

    .club-name {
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

    .club-info {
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

    .club-actions {
        display: flex;
        gap: 10px;
        margin-top: 15px;
    }

    /* Table */
    .table-responsive {
        overflow-x: auto;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        background: white;
    }

    .table th {
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        padding: 15px;
        text-align: left;
        font-weight: 600;
        color: var(--dark);
        border-bottom: 2px solid #e2e8f0;
    }

    .table td {
        padding: 15px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .table tr:hover {
        background: #f8fafc;
    }

    .badge {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .badge-category {
        background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
        color: #1e40af;
    }

    .badge-success {
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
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
        
        .search-form {
            grid-template-columns: 1fr;
        }
        
        .table {
            font-size: 14px;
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

    .club-card, .stat-card {
        animation: fadeIn 0.5s ease-out forwards;
        opacity: 0;
    }

    .club-card:nth-child(1) { animation-delay: 0.1s; }
    .club-card:nth-child(2) { animation-delay: 0.2s; }
    .club-card:nth-child(3) { animation-delay: 0.3s; }
    .club-card:nth-child(4) { animation-delay: 0.4s; }
    .club-card:nth-child(5) { animation-delay: 0.5s; }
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
                        <h1>👥 Clubs Parascolaires</h1>
                        <p><?= htmlspecialchars($student['prenom'] . ' ' . $student['nom']) ?> • <?= htmlspecialchars($student['filiere']) ?></p>
                    </div>
                </div>
                
                <a href="/parascolaire/DASHBOARD/student_dashboard.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                    Retour au Dashboard
                </a>
            </div>
        </div>

        <!-- Messages d'alerte -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($clubs) ?></h3>
                    <p>Clubs disponibles</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon joined">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($mes_clubs) ?></h3>
                    <p>Clubs rejoints</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon available">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="stat-content">
                    <h3><?= count($clubs) - count($mes_clubs) ?></h3>
                    <p>Clubs à découvrir</p>
                </div>
            </div>
        </div>

        <!-- Mes clubs -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-star"></i>
                    Mes Clubs
                </h2>
                <span class="count-badge"><?= count($mes_clubs) ?></span>
            </div>
            
            <?php if (count($mes_clubs) > 0): ?>
            <div class="clubs-grid">
                <?php foreach ($mes_clubs as $club): ?>
                <div class="club-card">
                    <div class="club-header">
                        <div class="club-logo">
                            <?php if ($club['logo']): ?>
                            <i class="fas fa-users"></i>
                            <?php else: ?>
                            <i class="fas fa-users"></i>
                            <?php endif; ?>
                        </div>
                        <div class="club-name"><?= htmlspecialchars($club['nom']) ?></div>
                        <div class="club-category">
                            <i class="fas fa-tag"></i> <?= $club['categorie'] ?>
                        </div>
                    </div>
                    <div class="club-body">
                        <div class="club-info">
                            <div class="info-item">
                                <i class="fas fa-align-left"></i>
                                <span><?= htmlspecialchars(substr($club['description'], 0, 100)) ?>...</span>
                            </div>
                            <div class="info-item">
                                <i class="fas fa-user-friends"></i>
                                <span><?= $club['nb_membres'] ?? 0 ?> membres</span>
                            </div>
                        </div>
                        <div class="club-actions">
                            <a href="evenements.php?club=<?= $club['id'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-calendar-alt"></i> Événements
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-user-friends"></i>
                <h3>Aucun club rejoint</h3>
                <p>Vous n'êtes membre d'aucun club pour le moment. Explorez les clubs disponibles ci-dessous !</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recherche et filtres -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-search"></i>
                    Explorer les Clubs
                </h2>
            </div>
            
            <form method="GET" class="search-form">
                <div class="form-group">
                    <input type="text" name="search" placeholder="Rechercher un club..." 
                           value="<?= htmlspecialchars($search) ?>" class="form-control">
                </div>
                <div class="form-group">
                    <select name="categorie" class="form-control">
                        <option value="">Toutes les catégories</option>
                        <option value="sport" <?= $categorie == 'sport' ? 'selected' : '' ?>>Sport</option>
                        <option value="culture" <?= $categorie == 'culture' ? 'selected' : '' ?>>Culture</option>
                        <option value="scientifique" <?= $categorie == 'scientifique' ? 'selected' : '' ?>>Scientifique</option>
                        <option value="artistique" <?= $categorie == 'artistique' ? 'selected' : '' ?>>Artistique</option>
                        <option value="social" <?= $categorie == 'social' ? 'selected' : '' ?>>Social</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Rechercher
                </button>
                <a href="clubs.php" class="btn btn-secondary">
                    <i class="fas fa-redo"></i> Réinitialiser
                </a>
            </form>
        </div>

        <!-- Liste des clubs -->
        <div class="section">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-list-alt"></i>
                    Tous les Clubs
                </h2>
                <span class="count-badge"><?= count($clubs) ?></span>
            </div>
            
            <?php if (count($clubs) > 0): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Description</th>
                            <th>Catégorie</th>
                            <th>Membres</th>
                            <th>Président</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clubs as $club): 
                            $is_member = false;
                            foreach ($mes_clubs as $mon_club) {
                                if ($mon_club['id'] == $club['id']) {
                                    $is_member = true;
                                    break;
                                }
                            }
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($club['nom']) ?></strong>
                            </td>
                            <td><?= htmlspecialchars(substr($club['description'], 0, 150)) ?>...</td>
                            <td>
                                <span class="badge badge-category"><?= $club['categorie'] ?></span>
                            </td>
                            <td><?= $club['nb_membres'] ?> membres</td>
                            <td>
                                <?php
                                $query_president = "SELECT u.nom, u.prenom 
                                                   FROM utilisateurs u 
                                                   JOIN clubs c ON u.id = c.president_id 
                                                   WHERE c.id = ?";
                                $stmt_president = $conn->prepare($query_president);
                                $stmt_president->execute([$club['id']]);
                                $president = $stmt_president->fetch();
                                echo $president ? htmlspecialchars($president['prenom'] . ' ' . $president['nom']) : '-';
                                ?>
                            </td>
                            <td>
                                <?php if ($is_member): ?>
                                <span class="badge badge-success">
                                    <i class="fas fa-check"></i> Déjà membre
                                </span>
                                <?php else: ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="club_id" value="<?= $club['id'] ?>">
                                    <button type="submit" name="rejoindre_club" 
                                            class="btn btn-primary btn-sm"
                                            onclick="return confirm('Rejoindre ce club?')">
                                        <i class="fas fa-plus"></i> Rejoindre
                                    </button>
                                </form>
                                <?php endif; ?>
                                
                                <a href="evenements.php?club=<?= $club['id'] ?>" 
                                   class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye"></i> Voir
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <h3>Aucun club trouvé</h3>
                <p>Aucun club ne correspond à votre recherche. Essayez avec d'autres critères.</p>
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
            
            // Confirmation pour rejoindre un club
            document.querySelectorAll('button[name="rejoindre_club"]').forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Voulez-vous vraiment rejoindre ce club ?')) {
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