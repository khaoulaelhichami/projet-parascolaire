<?php
// FONCTIONS_ADMIN/statistiques.php
session_start();
require_once "../includes/database.php";
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Protection de la page → uniquement admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../connexion/admin_login.php");
    exit();
}

/* =======================
   RÉCUPÉRATION DES CLUBS
======================= */
$clubs = $pdo->query("SELECT id, nom FROM clubs")
             ->fetchAll(PDO::FETCH_ASSOC);

/* =======================
   ÉTUDIANTS PAR CLUB
======================= */
$etudiants_par_club = [];

$stmt = $pdo->query("
    SELECT 
        c.nom AS club_nom,
        COUNT(u.id) AS nb_etudiants
    FROM clubs c
    LEFT JOIN users u ON u.clubs_id = c.id
    GROUP BY c.id, c.nom
");

foreach ($stmt as $row) {
    $etudiants_par_club[$row['club_nom']] = (int)$row['nb_etudiants'];
}

/* =======================
   TOTAL ÉTUDIANTS
======================= */
$total_etudiants = array_sum($etudiants_par_club);

/* =======================
   RESSOURCES
======================= */
$ressources = $pdo->query("
    SELECT
        SUM(LOWER(TRIM(type))='salle') AS total_salles,
        SUM(LOWER(TRIM(type))='salle' AND reservee=1) AS reservees_salles,
        SUM(LOWER(TRIM(type))='matériel') AS total_materiel
    FROM ressources
")->fetch(PDO::FETCH_ASSOC);

$total_salles     = $ressources['total_salles'] ?? 0;
$reservees_salles = $ressources['reservees_salles'] ?? 0;
$total_materiel   = $ressources['total_materiel'] ?? 0;

/* =======================
   ÉVÉNEMENTS PAR CLUB
======================= */
$evenements_par_club = [];

$stmt = $pdo->query("
    SELECT 
        c.nom AS club_nom,
        COUNT(e.id) AS nb_evenements
    FROM clubs c
    LEFT JOIN evenements e ON e.clubs_id = c.id
    GROUP BY c.id, c.nom
");

foreach ($stmt as $row) {
    $evenements_par_club[$row['club_nom']] = (int)$row['nb_evenements'];
}

/* =======================
   STATISTIQUES
======================= */
$total_clubs = count($clubs);

/* Club avec le plus d'étudiants */
$club_max_etudiants = 'Aucun';
$max_etudiants = 0;

if (!empty($etudiants_par_club)) {
    $max_etudiants = max($etudiants_par_club);
    $club_max_etudiants = array_search($max_etudiants, $etudiants_par_club);
}

/* Club avec le plus d'événements */
$club_max_evenements = 'Aucun';
$max_evenements = 0;

if (!empty($evenements_par_club)) {
    $max_evenements = max($evenements_par_club);
    $club_max_evenements = array_search($max_evenements, $evenements_par_club);
}

/* Club le plus actif */
$most_active_score = 0;
$most_active_club  = 'Aucun';

foreach ($clubs as $c) {
    $name  = $c['nom'];
    $score = ($etudiants_par_club[$name] ?? 0) + ($evenements_par_club[$name] ?? 0);

    if ($score > $most_active_score) {
        $most_active_score = $score;
        $most_active_club  = $name;
    }
}

/* =======================
   STATISTIQUES AVANCÉES
======================= */
// Pourcentages
$pct_salles_reservees = $total_salles > 0 ? round(($reservees_salles / $total_salles) * 100, 1) : 0;
$pct_materiel = $total_etudiants > 0 ? round(($total_materiel / $total_etudiants) * 100, 1) : 0;

// Statistiques par mois (exemple)
$current_month = date('m');
$events_this_month = $pdo->query("
    SELECT COUNT(*) as count FROM evenements 
    WHERE MONTH(date_debut) = $current_month
")->fetch(PDO::FETCH_ASSOC)['count'];

// Top 5 clubs par activité
arsort($evenements_par_club);
$top_clubs_events = array_slice($evenements_par_club, 0, 5, true);

arsort($etudiants_par_club);
$top_clubs_students = array_slice($etudiants_par_club, 0, 5, true);

// Préparation des données pour les graphiques
$club_names = array_keys($etudiants_par_club);
$students_data = array_values($etudiants_par_club);
$events_data = [];
foreach ($club_names as $club) {
    $events_data[] = $evenements_par_club[$club] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📊 Dashboard Statistiques | ParaScolaire</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #0ba360 0%, #3cba92 100%);
            --warning-gradient: linear-gradient(135deg, #f6d365 0%, #fda085 100%);
            --info-gradient: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            min-height: 100vh;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        .gradient-header {
            background: linear-gradient(135deg,#6e6379ff 0%, #6e6379ff 100%);
            position: relative;
            overflow: hidden;
        }

        .gradient-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.03' fill-rule='evenodd'/%3E%3C/svg%3E");
        }

        .stat-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 16px;
            overflow: hidden;
            position: relative;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .stat-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            margin-bottom: 1rem;
        }

        .chart-container {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background: #e5e7eb;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .progress-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 1s ease-in-out;
        }

        .ranking-badge {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
            font-size: 0.875rem;
        }

        .ranking-1 { background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); }
        .ranking-2 { background: linear-gradient(135deg, #C0C0C0 0%, #A0A0A0 100%); }
        .ranking-3 { background: linear-gradient(135deg, #CD7F32 0%, #A0522D 100%); }
        .ranking-other { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }

        .animate-slide-up {
            animation: slideUp 0.5s ease-out;
        }

        .animate-fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(30px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .filter-btn {
            padding: 0.5rem 1.25rem;
            border-radius: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            background: #f3f4f6;
        }

        .filter-btn.active {
            background: var(--primary-gradient);
            color: white;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .filter-btn:hover:not(.active) {
            border-color: #6e6379ff;
            color: #6e6379ff;
        }

        .floating-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-gradient);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
            z-index: 1000;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .floating-btn:hover {
            transform: scale(1.1) rotate(90deg);
            box-shadow: 0 15px 30px rgba(102, 126, 234, 0.6);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9) 0%, rgba(248, 249, 252, 0.9) 100%);
            border-radius: 20px;
            border: 2px dashed #6e6379ff;
        }

        .empty-state-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: #667eea;
        }
    </style>
</head>
<body class="text-gray-800">
    <!-- Header -->
    <header class="gradient-header text-white shadow-xl">
        <div class="container mx-auto px-6 py-8 relative">
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
                <div>
                    <h1 class="text-3xl md:text-4xl font-bold mb-2">📊 Tableau de Bord Statistiques</h1>
                    <p class="text-gray-300 text-lg">Analyse complète des activités parascolaires</p>
                    <div class="flex items-center gap-4 mt-4">
                        <div class="flex items-center gap-2 text-gray-300">
                            <i class="fas fa-chart-line"></i>
                            <span>Données en temps réel - Dernière mise à jour: <?= date('d/m/Y H:i') ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="../DASHBOARD/admin_dashboard.php" 
                       class="px-6 py-3 bg-white/10 hover:bg-white/20 backdrop-blur-sm rounded-xl transition-all flex items-center justify-center gap-3 group border border-white/20">
                        <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i>
                        Retour au Dashboard
                    </a>
                    
                    <button onclick="printDashboard()"
                            class="px-6 py-3 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 rounded-xl transition-all flex items-center justify-center gap-3">
                        <i class="fas fa-print"></i>
                        Imprimer le Rapport
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
        <!-- Stats Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 animate-slide-up">
            <!-- Total Clubs -->
            <div class="stat-card glass-card p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="stat-icon" style="background: var(--primary-gradient);">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3 class="text-gray-500 text-sm font-semibold uppercase tracking-wider">Total Clubs</h3>
                        <div class="text-3xl font-bold mt-2"><?= $total_clubs ?></div>
                        <div class="text-green-600 text-sm mt-1 flex items-center gap-1">
                            <i class="fas fa-arrow-up"></i>
                            <span>Actifs</span>
                        </div>
                    </div>
                    <div class="text-gray-400 text-4xl opacity-20">
                        <i class="fas fa-building"></i>
                    </div>
                </div>
            </div>

            <!-- Total Étudiants -->
            <div class="stat-card glass-card p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="stat-icon" style="background: var(--secondary-gradient);">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h3 class="text-gray-500 text-sm font-semibold uppercase tracking-wider">Total Étudiants</h3>
                        <div class="text-3xl font-bold mt-2"><?= $total_etudiants ?></div>
                        <div class="text-blue-600 text-sm mt-1 flex items-center gap-1">
                            <i class="fas fa-user-plus"></i>
                            <span>Inscrits</span>
                        </div>
                    </div>
                    <div class="text-gray-400 text-4xl opacity-20">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>

            <!-- Salles -->
            <div class="stat-card glass-card p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="stat-icon" style="background: var(--success-gradient);">
                            <i class="fas fa-door-open"></i>
                        </div>
                        <h3 class="text-gray-500 text-sm font-semibold uppercase tracking-wider">Salles</h3>
                        <div class="text-3xl font-bold mt-2"><?= $total_salles ?></div>
                        <div class="flex items-center justify-between mt-2">
                            <span class="text-sm text-gray-600">Réservées: <?= $reservees_salles ?></span>
                            <span class="text-sm font-semibold text-blue-600"><?= $pct_salles_reservees ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $pct_salles_reservees ?>%; background: var(--warning-gradient);"></div>
                        </div>
                    </div>
                    <div class="text-gray-400 text-4xl opacity-20">
                        <i class="fas fa-building"></i>
                    </div>
                </div>
            </div>

            <!-- Matériel -->
            <div class="stat-card glass-card p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="stat-icon" style="background: var(--warning-gradient);">
                            <i class="fas fa-laptop"></i>
                        </div>
                        <h3 class="text-gray-500 text-sm font-semibold uppercase tracking-wider">Matériel</h3>
                        <div class="text-3xl font-bold mt-2"><?= $total_materiel ?></div>
                        <div class="text-sm text-gray-600 mt-2">
                            <i class="fas fa-chart-pie mr-1"></i>
                            Ratio: <?= $pct_materiel ?>% par étudiant
                        </div>
                    </div>
                    <div class="text-gray-400 text-4xl opacity-20">
                        <i class="fas fa-tools"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Étudiants par Club -->
            <div class="chart-container">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-user-graduate text-blue-600"></i>
                        Répartition des Étudiants par Club
                    </h3>
                    <div class="flex gap-2">
                        <button class="filter-btn active" onclick="filterChart('students', 'all')">Tous</button>
                        <button class="filter-btn" onclick="filterChart('students', 'top5')">Top 5</button>
                    </div>
                </div>
                <div class="h-72">
                    <canvas id="studentsChart"></canvas>
                </div>
            </div>

            <!-- Événements par Club -->
            <div class="chart-container">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-calendar-alt text-purple-600"></i>
                        Événements par Club
                    </h3>
                    <div class="flex gap-2">
                        <button class="filter-btn active" onclick="filterChart('events', 'all')">Tous</button>
                        <button class="filter-btn" onclick="filterChart('events', 'top5')">Top 5</button>
                    </div>
                </div>
                <div class="h-72">
                    <canvas id="eventsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Rankings -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Top Clubs par Étudiants -->
            <div class="glass-card p-6">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl flex items-center justify-center text-white">
                        <i class="fas fa-crown"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800">Top Clubs - Membres</h3>
                </div>
                
                <div class="space-y-4">
                    <?php $rank = 1; ?>
                    <?php foreach($top_clubs_students as $club => $count): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl hover:bg-gray-100 transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="ranking-badge ranking-<?= $rank ?>">
                                    <?= $rank ?>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-gray-800"><?= htmlspecialchars($club) ?></h4>
                                    <p class="text-sm text-gray-600">Club le plus populaire</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-2xl font-bold text-gray-800"><?= $count ?></div>
                                <div class="text-sm text-gray-600">étudiants</div>
                            </div>
                        </div>
                        <?php $rank++; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Top Clubs par Événements -->
            <div class="glass-card p-6">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 bg-gradient-to-r from-purple-500 to-pink-500 rounded-xl flex items-center justify-center text-white">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800">Top Clubs - Activité</h3>
                </div>
                
                <div class="space-y-4">
                    <?php $rank = 1; ?>
                    <?php foreach($top_clubs_events as $club => $count): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl hover:bg-gray-100 transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="ranking-badge ranking-<?= $rank ?>">
                                    <?= $rank ?>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-gray-800"><?= htmlspecialchars($club) ?></h4>
                                    <p class="text-sm text-gray-600">Club le plus actif</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-2xl font-bold text-gray-800"><?= $count ?></div>
                                <div class="text-sm text-gray-600">événements</div>
                            </div>
                        </div>
                        <?php $rank++; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Detailed Tables -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Tableau Étudiants par Club -->
            <div class="glass-card overflow-hidden">
                <div class="bg-gradient-to-r from-blue-600 to-blue-800 p-6">
                    <h3 class="text-xl font-bold text-white flex items-center gap-3">
                        <i class="fas fa-table"></i>
                        Détail par Club - Étudiants
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="py-3 px-6 text-left text-sm font-semibold text-gray-700">Club</th>
                                <th class="py-3 px-6 text-left text-sm font-semibold text-gray-700">Étudiants</th>
                                <th class="py-3 px-6 text-left text-sm font-semibold text-gray-700">Pourcentage</th>
                                <th class="py-3 px-6 text-left text-sm font-semibold text-gray-700">Progression</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach($etudiants_par_club as $club => $nb): 
                                $percentage = $total_etudiants > 0 ? round(($nb / $total_etudiants) * 100, 1) : 0;
                            ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600">
                                            <i class="fas fa-users"></i>
                                        </div>
                                        <span class="font-medium text-gray-800"><?= htmlspecialchars($club) ?></span>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="font-bold text-gray-800"><?= $nb ?></span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="text-blue-600 font-semibold"><?= $percentage ?>%</span>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="w-32">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?= min($percentage, 100) ?>%; background: var(--primary-gradient);"></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tableau Événements par Club -->
            <div class="glass-card overflow-hidden">
                <div class="bg-gradient-to-r from-purple-600 to-purple-800 p-6">
                    <h3 class="text-xl font-bold text-white flex items-center gap-3">
                        <i class="fas fa-calendar"></i>
                        Détail par Club - Événements
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="py-3 px-6 text-left text-sm font-semibold text-gray-700">Club</th>
                                <th class="py-3 px-6 text-left text-sm font-semibold text-gray-700">Événements</th>
                                <th class="py-3 px-6 text-left text-sm font-semibold text-gray-700">Statut</th>
                                <th class="py-3 px-6 text-left text-sm font-semibold text-gray-700">Activité</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php 
                            $total_evenements = array_sum($evenements_par_club);
                            foreach($evenements_par_club as $club => $nb): 
                                $activity_level = '';
                                $color = '';
                                
                                if ($total_evenements > 0) {
                                    $percentage = round(($nb / $total_evenements) * 100, 1);
                                    
                                    if ($percentage >= 30) {
                                        $activity_level = 'Élevée';
                                        $color = 'text-green-600';
                                    } elseif ($percentage >= 15) {
                                        $activity_level = 'Moyenne';
                                        $color = 'text-yellow-600';
                                    } else {
                                        $activity_level = 'Faible';
                                        $color = 'text-red-600';
                                    }
                                }
                            ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center text-purple-600">
                                            <i class="fas fa-calendar-alt"></i>
                                        </div>
                                        <span class="font-medium text-gray-800"><?= htmlspecialchars($club) ?></span>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="font-bold text-gray-800"><?= $nb ?></span>
                                </td>
                                <td class="py-4 px-6">
                                    <?php if($nb > 0): ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                            Actif
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">
                                            Inactif
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="font-semibold <?= $color ?>"><?= $activity_level ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Highlights -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="glass-card p-6">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-gradient-to-r from-green-500 to-teal-500 rounded-xl flex items-center justify-center text-white">
                        <i class="fas fa-user-friends text-2xl"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-800">Club Populaire</h4>
                        <p class="text-sm text-gray-600">Le plus d'étudiants</p>
                        <div class="text-2xl font-bold text-gray-800 mt-1"><?= htmlspecialchars($club_max_etudiants) ?></div>
                        <div class="text-sm text-gray-600"><?= $max_etudiants ?> membres</div>
                    </div>
                </div>
            </div>

            <div class="glass-card p-6">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-gradient-to-r from-purple-500 to-pink-500 rounded-xl flex items-center justify-center text-white">
                        <i class="fas fa-calendar-star text-2xl"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-800">Club Événementiel</h4>
                        <p class="text-sm text-gray-600">Le plus d'événements</p>
                        <div class="text-2xl font-bold text-gray-800 mt-1"><?= htmlspecialchars($club_max_evenements) ?></div>
                        <div class="text-sm text-gray-600"><?= $max_evenements ?> événements</div>
                    </div>
                </div>
            </div>

            <div class="glass-card p-6">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-gradient-to-r from-orange-500 to-red-500 rounded-xl flex items-center justify-center text-white">
                        <i class="fas fa-bolt text-2xl"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-800">Club le plus Actif</h4>
                        <p class="text-sm text-gray-600">Score d'activité</p>
                        <div class="text-2xl font-bold text-gray-800 mt-1"><?= htmlspecialchars($most_active_club) ?></div>
                        <div class="text-sm text-gray-600">Score: <?= $most_active_score ?></div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Floating Button -->
    <button class="floating-btn" onclick="scrollToTop()">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script>
        // Chart.js Configuration
        const clubNames = <?= json_encode($club_names) ?>;
        const studentsData = <?= json_encode($students_data) ?>;
        const eventsData = <?= json_encode($events_data) ?>;

        // Colors for charts
        const chartColors = {
            primary: 'rgba(102, 126, 234, 0.8)',
            secondary: 'rgba(245, 101, 101, 0.8)',
            success: 'rgba(11, 163, 96, 0.8)',
            warning: 'rgba(245, 158, 11, 0.8)',
            background: 'rgba(232, 235, 103, 0.2)'
        };

        // Students Chart
        const studentsCtx = document.getElementById('studentsChart').getContext('2d');
        const studentsChart = new Chart(studentsCtx, {
            type: 'bar',
            data: {
                labels: clubNames,
                datasets: [{
                    label: 'Étudiants',
                    data: studentsData,
                    backgroundColor: clubNames.map((_, i) => 
                        i === studentsData.indexOf(Math.max(...studentsData)) 
                            ? chartColors.warning 
                            : chartColors.primary
                    ),
                    borderColor: clubNames.map((_, i) => 
                        i === studentsData.indexOf(Math.max(...studentsData)) 
                            ? 'rgba(245, 158, 11, 1)' 
                            : 'rgba(102, 126, 234, 1)'
                    ),
                    borderWidth: 1,
                    borderRadius: 8,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: { size: 14 },
                        bodyFont: { size: 14 },
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            },
                            maxRotation: 45
                        }
                    }
                }
            }
        });

        // Events Chart
        const eventsCtx = document.getElementById('eventsChart').getContext('2d');
        const eventsChart = new Chart(eventsCtx, {
            type: 'line',
            data: {
                labels: clubNames,
                datasets: [{
                    label: 'Événements',
                    data: eventsData,
                    borderColor: chartColors.secondary,
                    backgroundColor: chartColors.background,
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: clubNames.map((_, i) => 
                        i === eventsData.indexOf(Math.max(...eventsData)) 
                            ? chartColors.warning 
                            : chartColors.secondary
                    ),
                    pointBorderColor: 'white',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleFont: { size: 14 },
                        bodyFont: { size: 14 },
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            },
                            maxRotation: 45
                        }
                    }
                }
            }
        });

        // Filter Charts
        function filterChart(chartType, filter) {
            if (filter === 'top5') {
                const sortedIndices = chartType === 'students' 
                    ? [...studentsData].map((_, i) => i).sort((a, b) => studentsData[b] - studentsData[a]).slice(0, 5)
                    : [...eventsData].map((_, i) => i).sort((a, b) => eventsData[b] - eventsData[a]).slice(0, 5);
                
                const filteredLabels = sortedIndices.map(i => clubNames[i]);
                const filteredData = sortedIndices.map(i => chartType === 'students' ? studentsData[i] : eventsData[i]);
                
                if (chartType === 'students') {
                    studentsChart.data.labels = filteredLabels;
                    studentsChart.data.datasets[0].data = filteredData;
                    studentsChart.data.datasets[0].backgroundColor = filteredData.map((_, i) => 
                        i === 0 ? chartColors.warning : chartColors.primary
                    );
                    studentsChart.update();
                } else {
                    eventsChart.data.labels = filteredLabels;
                    eventsChart.data.datasets[0].data = filteredData;
                    eventsChart.update();
                }
            } else {
                if (chartType === 'students') {
                    studentsChart.data.labels = clubNames;
                    studentsChart.data.datasets[0].data = studentsData;
                    studentsChart.data.datasets[0].backgroundColor = clubNames.map((_, i) => 
                        i === studentsData.indexOf(Math.max(...studentsData)) 
                            ? chartColors.warning 
                            : chartColors.primary
                    );
                    studentsChart.update();
                } else {
                    eventsChart.data.labels = clubNames;
                    eventsChart.data.datasets[0].data = eventsData;
                    eventsChart.update();
                }
            }
        }

        // Utility Functions
        function scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function printDashboard() {
            window.print();
        }

        // Animate progress bars on load
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.progress-fill').forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0%';
                setTimeout(() => {
                    bar.style.width = width;
                }, 500);
            });
        });

        // Update button states
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
            });
        });
    </script>
</body>
</html>