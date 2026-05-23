<?php
session_start();

// Headers de sécurité
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

// Désactiver l'affichage des erreurs en production
ini_set('display_errors', 0);
error_reporting(0);

require_once "../includes/database.php";

// ===== حماية الصفحة =====
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /parascolaire/CONNEXION/admin_login.php");
    exit();
}

// ===== Compteurs depuis la base de données =====
$stats = [];

try {
    $nb_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $nb_clubs = $pdo->query("SELECT COUNT(*) FROM clubs")->fetchColumn();
    $nb_evenements = $pdo->query("SELECT COUNT(*) FROM evenements")->fetchColumn();
    $new_users_today = $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(date_inscription) = CURDATE()")->fetchColumn();
    $upcoming_events = $pdo->query("SELECT COUNT(*) FROM evenements WHERE date_event >= CURDATE()")->fetchColumn();
    $active_clubs = $pdo->query("SELECT COUNT(*) FROM clubs WHERE status = 'active'")->fetchColumn();
    $new_requests = $pdo->query("SELECT COUNT(*) FROM rapports WHERE status = 'pending'")->fetchColumn();
    
    $stats = [
        'users' => $nb_users,
        'clubs' => $nb_clubs,
        'events' => $nb_evenements,
        'new_users_today' => $new_users_today,
        'upcoming_events' => $upcoming_events,
        'active_clubs' => $active_clubs,
        'new_requests' => $new_requests
    ];
    
} catch (PDOException $e) {
    error_log("Database error in admin dashboard: " . $e->getMessage());
    $stats = array_fill_keys(['users','clubs','events','new_users_today','upcoming_events','active_clubs','new_requests'], 0);
}

$last_login = $_SESSION['last_login'] ?? date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Admin | ParaScolaire</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'] },
                    colors: {
                        primary: '#6366f1',
                        'primary-hover': '#4f46e5',
                        glass: 'rgba(255, 255, 255, 0.12)',
                        'glass-border': 'rgba(255, 255, 255, 0.2)',
                    },
                    backdropBlur: { 'md': '12px' },
                    boxShadow: { 'glass': '0 8px 32px 0 rgba(31, 38, 135, 0.15)' },
                }
            }
        }
    </script>
    <style>
        body {
            background: linear-gradient(135deg, #1d1e55ff 0%, #6e6379ff 100%);
            min-height: 100vh;
        }
        .glass {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
        }
        .card-hover {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        .bg-blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.15;
            animation: float 20s infinite ease-in-out;
        }
        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(100px, -100px) rotate(120deg); }
            66% { transform: translate(-100px, 100px) rotate(240deg); }
        }
        .sidebar-link {
            transition: all 0.3s ease;
        }
        .sidebar-link:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateX(8px);
        }
        .active-link {
            background: rgba(255, 255, 255, 0.2);
            border-left: 4px solid #fff;
        }
    </style>
</head>
<body class="text-white min-h-screen">
    <!-- Animated Background Blobs -->
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
        <div class="bg-blob w-96 h-96 bg-indigo-400 top-0 left-0" style="animation-delay: 0s;"></div>
        <div class="bg-blob w-80 h-80 bg-purple-400 bottom-0 right-0" style="animation-delay: 7s;"></div>
        <div class="bg-blob w-72 h-72 bg-pink-400 top-1/2 left-1/2" style="animation-delay: 14s;"></div>
    </div>

    <!-- Sidebar -->
    <aside class="fixed inset-y-0 left-0 w-72 glass z-50 transform transition-transform duration-300 lg:translate-x-0 -translate-x-full" id="sidebar">
        <div class="flex flex-col h-full">
            <!-- Logo -->
            <div class="p-8 border-b border-white/20">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-gradient-to-br from-primary to-primary-hover rounded-2xl flex items-center justify-center shadow-xl">
                        <i class="fas fa-graduation-cap text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold">Para<span class="text-indigo-300">Scolaire</span></h1>
                        <p class="text-sm opacity-80">Admin Dashboard</p>
                    </div>
                </div>
            </div>

            <!-- Profile -->
            <div class="p-6 border-b border-white/20">
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="w-14 h-14 bg-gradient-to-br from-pink-500 to-rose-500 rounded-2xl flex items-center justify-center text-2xl font-bold shadow-xl">
                            <?= strtoupper(substr($_SESSION['prenom'] ?? 'A', 0, 1)) ?>
                        </div>
                        <div class="absolute bottom-0 right-0 w-5 h-5 bg-emerald-500 rounded-full border-4 border-glass"></div>
                    </div>
                    <div>
                        <h3 class="font-semibold text-lg"><?= htmlspecialchars($_SESSION['prenom'] ?? 'Admin') ?> <?= htmlspecialchars($_SESSION['nom'] ?? '') ?></h3>
                        <p class="text-sm opacity-80">Administrateur</p>
                    </div>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 p-4 space-y-2 overflow-y-auto">
                <a href="#" class="sidebar-link active-link flex items-center gap-4 px-5 py-4 rounded-2xl font-medium">
                    <i class="fas fa-home w-6 text-center"></i>
                    <span>Tableau de Bord</span>
                </a>
                <a href="/parascolaire/FONCTIONS_ADMIN/gestion_users.php" class="sidebar-link flex items-center gap-4 px-5 py-4 rounded-2xl">
                    <i class="fas fa-users w-6 text-center"></i>
                    <span>Gestion Utilisateurs</span>
                    <?php if($stats['new_users_today'] > 0): ?>
                        <span class="ml-auto bg-emerald-500 text-xs px-3 py-1 rounded-full">+<?= $stats['new_users_today'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="/parascolaire/FONCTIONS_ADMIN/gestion_clubs.php" class="sidebar-link flex items-center gap-4 px-5 py-4 rounded-2xl">
                    <i class="fas fa-building w-6 text-center"></i>
                    <span>Gestion Clubs</span>
                    <span class="ml-auto bg-amber-500 text-xs px-3 py-1 rounded-full"><?= $stats['active_clubs'] ?></span>
                </a>
                <a href="/parascolaire/FONCTIONS_ADMIN/evenements_validation.php" class="sidebar-link flex items-center gap-4 px-5 py-4 rounded-2xl">
                    <i class="fas fa-calendar-check w-6 text-center"></i>
                    <span>Validation Événements</span>
                    <?php if($stats['upcoming_events'] > 0): ?>
                        <span class="ml-auto bg-violet-500 text-xs px-3 py-1 rounded-full"><?= $stats['upcoming_events'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="/parascolaire/FONCTIONS_ADMIN/gestion_rapports.php" class="sidebar-link flex items-center gap-4 px-5 py-4 rounded-2xl">
                    <i class="fas fa-file-alt w-6 text-center"></i>
                    <span>Gestion Demandes</span>
                    <?php if($stats['new_requests'] > 0): ?>
                        <span class="ml-auto bg-rose-500 text-xs px-3 py-1 rounded-full"><?= $stats['new_requests'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="/parascolaire/FONCTIONS_ADMIN/statistiques.php" class="sidebar-link flex items-center gap-4 px-5 py-4 rounded-2xl">
                    <i class="fas fa-chart-bar w-6 text-center"></i>
                    <span>Statistiques</span>
                </a>
                <a href="/parascolaire/FONCTIONS_ADMIN/admin_publications.php" class="sidebar-link flex items-center gap-4 px-5 py-4 rounded-2xl">
                    <i class="fas fa-newspaper w-6 text-center"></i>
                    <span>Annonces</span>
                </a>
                
                <a href="../FONCTIONS_ADMIN/backup.php" class="sidebar-link flex items-center gap-4 px-5 py-4 rounded-2xl">
                    <i class="fas fa-database w-6 text-center"></i>
                    <span>Sauvegarde</span>
                </a>
                <a href="/parascolaire/FONCTIONS_ADMIN/profil.php" class="sidebar-link flex items-center gap-4 px-5 py-4 rounded-2xl">
                    <i class="fas fa-cog w-6 text-center"></i>
                    <span> Parametres </span>
                </a>
            </nav>

            <!-- Logout -->-
            <div class="p-6 border-t border-white/20 space-y-3">
                <a href="/parascolaire/index.php" class="flex items-center gap-4 px-5 py-3 rounded-2xl opacity-80 hover:opacity-100 hover:bg-white/10 transition-all">
                    <i class="fas fa-arrow-left w-6 text-center"></i>
                    <span>Retour Accueil</span>
                </a>
                <button onclick="window.location.href='/parascolaire/includes/logout.php'" class="w-full flex items-center justify-center gap-3 px-5 py-4 bg-rose-500/80 hover:bg-rose-500 rounded-2xl font-semibold transition-all">
                    <i class="fas fa-sign-out-alt"></i>
                    Déconnexion
                </button>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="lg:ml-72 min-h-screen">
        <div class="p-6 lg:p-10">
            <!-- Mobile Menu Button -->
            <button onclick="document.getElementById('sidebar').classList.toggle('-translate-x-full')" class="lg:hidden fixed top-6 left-6 z-50 p-3 bg-white/10 backdrop-blur-md rounded-2xl">
                <i class="fas fa-bars text-xl"></i>
            </button>

            <!-- Header -->
            <div class="mb-10">
                <h1 class="text-4xl lg:text-5xl font-bold mb-3">
                    Bienvenue, <span class="text-indigo-300"><?= htmlspecialchars($_SESSION['prenom'] ?? 'Admin') ?></span> 👋
                </h1>
                <p class="text-white/80 text-lg">Voici un aperçu complet de votre plateforme parascolaire</p>
            </div>

            <!-- Stats Cards -->
           

            <!-- Quick Actions + Activity -->
            <div class="grid lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 glass rounded-3xl p-8">
                    <h2 class="text-2xl font-bold mb-8 flex items-center gap-3">
                        <i class="fas fa-bolt text-amber-400"></i>
                        Actions Rapides
                    </h2>
                    <div class="grid grid-cols-2 lg:grid-cols-3 gap-6">
                        <a href="/parascolaire/FONCTIONS_ADMIN/gestion_users.php" class="p-6 bg-white/5 rounded-2xl hover:bg-white/10 transition-all text-center">
                            <div class="w-14 h-14 bg-gradient-to-br from-indigo-500 to-primary mx-auto mb-4 rounded-2xl flex items-center justify-center">
                                <i class="fas fa-user-plus text-2xl"></i>
                            </div>
                            <p class="font-semibold">Ajouter Utilisateur</p>
                        </a>
                        <a href="/parascolaire/FONCTIONS_ADMIN/gestion_clubs.php" class="p-6 bg-white/5 rounded-2xl hover:bg-white/10 transition-all text-center">
                            <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-orange-500 mx-auto mb-4 rounded-2xl flex items-center justify-center">
                                <i class="fas fa-plus-circle text-2xl"></i>
                            </div>
                            <p class="font-semibold">Créer Club</p>
                        </a>
                        <a href="/parascolaire/FONCTIONS_ADMIN/evenements_validation.php" class="p-6 bg-white/5 rounded-2xl hover:bg-white/10 transition-all text-center">
                            <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-teal-500 mx-auto mb-4 rounded-2xl flex items-center justify-center">
                                <i class="fas fa-calendar-plus text-2xl"></i>
                            </div>
                            <p class="font-semibold">Valider Événement</p>
                        </a>
                        <a href="/parascolaire/FONCTIONS_ADMIN/gestion_rapports.php" class="p-6 bg-white/5 rounded-2xl hover:bg-white/10 transition-all text-center">
                            <div class="w-14 h-14 bg-gradient-to-br from-rose-500 to-pink-500 mx-auto mb-4 rounded-2xl flex items-center justify-center">
                                <i class="fas fa-tasks text-2xl"></i>
                            </div>
                            <p class="font-semibold">Traiter Demandes</p>
                        </a>
                        <a href="/parascolaire/FONCTIONS_ADMIN/admin_publications.php" class="p-6 bg-white/5 rounded-2xl hover:bg-white/10 transition-all text-center">
                            <div class="w-14 h-14 bg-gradient-to-br from-violet-500 to-purple-500 mx-auto mb-4 rounded-2xl flex items-center justify-center">
                                <i class="fas fa-bullhorn text-2xl"></i>
                            </div>
                            <p class="font-semibold">Publier Annonce</p>
                        </a>
                        <a href="../FONCTIONS_ADMIN/backup.php" class="p-6 bg-white/5 rounded-2xl hover:bg-white/10 transition-all text-center">
                            <div class="w-14 h-14 bg-gradient-to-br from-slate-500 to-gray-600 mx-auto mb-4 rounded-2xl flex items-center justify-center">
                                <i class="fas fa-download text-2xl"></i>
                            </div>
                            <p class="font-semibold">Sauvegarde</p>
                        </a>
                    </div>
                </div>

                <div class="glass rounded-3xl p-8">
                    <h2 class="text-2xl font-bold mb-8 flex items-center gap-3">
                        <i class="fas fa-history text-indigo-300"></i>
                        Activité Récente
                    </h2>
                    <div class="space-y-6">
                        <div class="flex gap-4">
                            <div class="w-12 h-12 bg-primary/20 rounded-2xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-sign-in-alt text-primary"></i>
                            </div>
                            <div>
                                <p class="font-medium">Dernière connexion</p>
                                <p class="text-white/70 text-sm"><?= date('d/m/Y à H:i', strtotime($last_login)) ?></p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="w-12 h-12 bg-emerald-500/20 rounded-2xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-user-plus text-emerald-400"></i>
                            </div>
                            <div>
                                <p class="font-medium">Nouveaux membres</p>
                                <p class="text-white/70 text-sm">+<?= $stats['new_users_today'] ?> aujourd'hui</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="w-12 h-12 bg-violet-500/20 rounded-2xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-calendar-check text-violet-400"></i>
                            </div>
                            <div>
                                <p class="font-medium">Événements proches</p>
                                <p class="text-white/70 text-sm"><?= $stats['upcoming_events'] ?> prévus</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="w-12 h-12 bg-rose-500/20 rounded-2xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-bell text-rose-400"></i>
                            </div>
                            <div>
                                <p class="font-medium">Notifications</p>
                                <p class="text-white/70 text-sm"><?= $stats['new_requests'] ?> en attente</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Counter animation
        document.querySelectorAll('[data-count]').forEach(el => {
            const target = parseInt(el.getAttribute('data-count'));
            let current = 0;
            const inc = target / 60;
            const timer = setInterval(() => {
                current += inc;
                if (current >= target) {
                    el.textContent = target.toLocaleString();
                    clearInterval(timer);
                } else {
                    el.textContent = Math.floor(current).toLocaleString();
                }
            }, 30);
        });

        // Mobile sidebar overlay click
        document.addEventListener('click', (e) => {
            const sidebar = document.getElementById('sidebar');
            if (window.innerWidth < 1024 && !sidebar.contains(e.target) && !e.target.closest('button')) {
                sidebar.classList.add('-translate-x-full');
            }
        });
    </script>
</body>
</html>