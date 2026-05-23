<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'etudiant') {
    header("Location: ../connexion/student_login.php");
    exit();
}

// Récupérer les informations de l'étudiant
$student_id = $_SESSION['user_id'];
$student_clubs = 0;
$upcoming_events = 0;
$notifications = 0;

try {
    // Compter les clubs où l'étudiant est inscrit
    $stmt_clubs = $pdo->prepare("SELECT COUNT(*) FROM club_members WHERE user_id = ?");
    $stmt_clubs->execute([$student_id]);
    $student_clubs = $stmt_clubs->fetchColumn();
    
    // Compter les événements à venir pour les clubs de l'étudiant
    $stmt_events = $pdo->prepare("
        SELECT COUNT(*) 
        FROM evenements e
        JOIN club_members cm ON e.club_id = cm.club_id
        WHERE cm.user_id = ? AND e.date_event >= CURDATE()
    ");
    $stmt_events->execute([$student_id]);
    $upcoming_events = $stmt_events->fetchColumn();
    
    // Compter les notifications (exemple: nouvelles publications)
    $stmt_notif = $pdo->prepare("
        SELECT COUNT(*) 
        FROM publications p
        JOIN club_members cm ON p.club_id = cm.club_id
        WHERE cm.user_id = ? AND p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmt_notif->execute([$student_id]);
    $notifications = $stmt_notif->fetchColumn();
    
} catch (PDOException $e) {
    error_log("Erreur DB student dashboard: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Étudiant | ParaScolaire</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#96bed2ff',
                            700: '#92d7fcff',
                            800: '#91d9ffff',
                            900: '#6eb6dfff',
                        },
                        emerald: {
                            500: '#3e1abeff',
                            600: '#343fdbff',
                            700: '#1605b3ff',
                        },
                        violet: {
                            500: '#8b5cf6',
                            600: '#7c3aed',
                            700: '#6d28d9',
                        },
                        orange: {
                            500: '#f97316',
                            600: '#ea580c',
                            700: '#c2410c',
                        },
                        cyan: {
                            500: '#06b6d4',
                            600: '#0891b2',
                            700: '#0e7490',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .glass {
            background: rgba(8, 5, 35, 0.9);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .dashboard-gradient {
            background: linear-gradient(135deg, #04273dff 0%, #0871dbff 100%);
        }
        .dashboard-gradient-bg {
            background: radial-gradient(circle at top right, rgba(16, 185, 129, 0.1), transparent),
                        radial-gradient(circle at bottom left, rgba(5, 150, 105, 0.1), transparent);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }
        .animate-float {
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .animate-pulse-slow {
            animation: pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        .notification-badge {
            animation: notification-pulse 2s infinite;
        }
        @keyframes notification-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        .book-float {
            animation: book-float 4s ease-in-out infinite;
        }
        @keyframes book-float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            25% { transform: translateY(-10px) rotate(-2deg); }
            75% { transform: translateY(-5px) rotate(2deg); }
        }
    </style>
</head>
<body class="font-sans text-slate-900 min-h-screen dashboard-gradient">
    <!-- Animated Background -->
    <div class="fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full dashboard-gradient-bg">
            <div class="absolute top-[-10%] right-[-10%] w-[600px] h-[600px] bg-emerald-200 rounded-full blur-3xl opacity-10 animate-float"></div>
            <div class="absolute bottom-[-10%] left-[-10%] w-[600px] h-[600px] bg-teal-200 rounded-full blur-3xl opacity-10 animate-float" style="animation-delay: 2s;"></div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- Sidebar (Mobile First) -->
        <aside class="lg:w-64 p-6 glass border-b lg:border-b-0 lg:border-r border-white/30">
            <div class="flex lg:flex-col items-center lg:items-start gap-4 lg:gap-6">
                <!-- Logo & User -->
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-xl flex items-center justify-center text-white shadow-lg">
                        <i class="fas fa-user-graduate text-xl"></i>
                    </div>
                    <div class="lg:hidden">
                        <h2 class="text-lg font-bold text-white">Étudiant</h2>
                        <p class="text-xs text-white/70">Bienvenue !</p>
                    </div>
                </div>
                
                <!-- Desktop User Info -->
                <div class="hidden lg:block">
                    <div class="bg-white/10 rounded-xl p-4 mb-6">
                        <div class="flex items-center gap-3">
                            <div class="relative">
                                <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-full flex items-center justify-center text-white">
                                    <i class="fas fa-user-graduate text-lg"></i>
                                </div>
                                <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-cyan-500 rounded-full border-2 border-white flex items-center justify-center">
                                    <i class="fas fa-book text-xs text-white"></i>
                                </div>
                            </div>
                            <div>
                                <div class="text-sm font-medium text-white"><?= htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?></div>
                                <div class="text-xs text-white/70">Étudiant</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Navigation -->
                <nav class="flex lg:flex-col gap-2 lg:gap-1 lg:flex-1">
                    <a href="#" class="flex items-center gap-3 px-4 py-3 bg-white/20 rounded-xl text-white font-medium">
                        <i class="fas fa-home w-5 text-center"></i>
                        <span class="hidden lg:inline">Tableau de Bord</span>
                    </a>
                    
                    <a href="../FONCTIONS_ETUDIANT/student_inscription.php" class="flex items-center gap-3 px-4 py-3 text-white/80 hover:bg-white/10 rounded-xl hover:text-white transition-colors">
                        <i class="fas fa-building w-5 text-center"></i>
                        <span class="hidden lg:inline">Inscription Clubs</span>
                        <?php if($student_clubs > 0): ?>
                            <span class="ml-auto bg-emerald-500 text-xs px-2 py-1 rounded-full notification-badge"><?= $student_clubs ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <a href="../FONCTIONS_ETUDIANT/calendrier.php" class="flex items-center gap-3 px-4 py-3 text-white/80 hover:bg-white/10 rounded-xl hover:text-white transition-colors">
                        <i class="fas fa-calendar-alt w-5 text-center"></i>
                        <span class="hidden lg:inline">Calendrier</span>
                        <?php if($upcoming_events > 0): ?>
                            <span class="ml-auto bg-orange-500 text-xs px-2 py-1 rounded-full"><?= $upcoming_events ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <a href="../FONCTIONS_ETUDIANT/evenements_student.php" class="flex items-center gap-3 px-4 py-3 text-white/80 hover:bg-white/10 rounded-xl hover:text-white transition-colors">
                        <i class="fas fa-calendar-check w-5 text-center"></i>
                        <span class="hidden lg:inline">Événements</span>
                    </a>
                    
                    <a href="../FONCTIONS_ETUDIANT/publications.php" class="flex items-center gap-3 px-4 py-3 text-white/80 hover:bg-white/10 rounded-xl hover:text-white transition-colors">
                        <i class="fas fa-newspaper w-5 text-center"></i>
                        <span class="hidden lg:inline">Publications</span>
                        <?php if($notifications > 0): ?>
                            <span class="ml-auto bg-violet-500 text-xs px-2 py-1 rounded-full"><?= $notifications ?></span>
                        <?php endif; ?>
                    </a>
                     <a href="../FONCTIONS_ETUDIANT/profil.php" class="flex items-center gap-3 px-4 py-3 text-white/80 hover:bg-white/10 rounded-xl hover:text-white transition-colors">
                        <i class="fas fa-user-circle w-5 text-center"></i>
                        <span class="hidden lg:inline">Mon Profil</span>
                    </a>
                </nav>
                
                <!-- Bottom Actions -->
                <div class="lg:mt-auto hidden lg:block">
                    <a href="/parascolaire/index.php" class="flex items-center gap-3 px-4 py-3 text-white/80 hover:bg-white/10 rounded-xl hover:text-white transition-colors mb-2">
                        <i class="fas fa-arrow-left w-5 text-center"></i>
                        <span>Retour Accueil</span>
                    </a>
                    <button onclick="window.location.href='../includes/logout.php'" 
                            class="w-full flex items-center justify-center gap-2 px-4 py-3 bg-white/20 text-white rounded-xl hover:bg-white/30 transition-colors border border-white/30 font-medium">
                        <i class="fas fa-sign-out-alt"></i>
                        Déconnexion
                    </button>
                </div>
            </div>
            
            <!-- Mobile Bottom Bar -->
            <div class="lg:hidden mt-6 pt-6 border-t border-white/30">
                <div class="flex justify-between items-center">
                    <a href="/parascolaire/index.php" class="text-white/80 hover:text-white">
                        <i class="fas fa-arrow-left text-xl"></i>
                    </a>
                    <button onclick="window.location.href='../includes/logout.php'" 
                            class="px-4 py-2 bg-white/20 text-white rounded-xl hover:bg-white/30 transition-colors text-sm font-medium">
                        <i class="fas fa-sign-out-alt mr-2"></i>
                        Déco
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 p-6 lg:p-8">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <div class="hidden lg:block">
                                <div class="w-16 h-16 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-2xl flex items-center justify-center text-white shadow-lg book-float">
                                    <i class="fas fa-graduation-cap text-3xl"></i>
                                </div>
                            </div>
                            <div>
                                <h1 class="text-3xl lg:text-4xl font-bold text-white">Bonjour, <span class="text-emerald-300"><?= htmlspecialchars($_SESSION['prenom']) ?></span> !</h1>
                                <p class="text-white/80 mt-2">Explorez la vie parascolaire de votre université</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Desktop Stats -->
                    <div class="hidden lg:flex items-center gap-6">
                        <div class="text-right text-white">
                            <div class="text-sm opacity-80">Clubs actifs</div>
                            <div class="text-2xl font-bold"><?= $student_clubs ?></div>
                        </div>
                        <div class="text-right text-white">
                            <div class="text-sm opacity-80">Événements à venir</div>
                            <div class="text-2xl font-bold"><?= $upcoming_events ?></div>
                        </div>
                        <div class="text-right text-white">
                            <div class="text-sm opacity-80">Nouvelles</div>
                            <div class="text-2xl font-bold"><?= $notifications ?></div>
                        </div>
                    </div>
                </div>

                <!-- Mobile Stats -->
                <div class="lg:hidden grid grid-cols-3 gap-4 mb-6">
                    <div class="glass rounded-2xl p-4 text-center border border-white/30">
                        <div class="text-2xl font-bold text-white"><?= $student_clubs ?></div>
                        <div class="text-white/70 text-sm">Clubs</div>
                    </div>
                    <div class="glass rounded-2xl p-4 text-center border border-white/30">
                        <div class="text-2xl font-bold text-white"><?= $upcoming_events ?></div>
                        <div class="text-white/70 text-sm">Événements</div>
                    </div>
                    <div class="glass rounded-2xl p-4 text-center border border-white/30">
                        <div class="text-2xl font-bold text-white"><?= $notifications ?></div>
                        <div class="text-white/70 text-sm">Nouvelles</div>
                    </div>
                </div>

                <!-- Welcome Message -->
                <div class="glass rounded-2xl p-6 border border-white/30 mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                        <div class="w-16 h-16 bg-gradient-to-br from-cyan-500 to-blue-500 rounded-2xl flex items-center justify-center text-white shadow-lg flex-shrink-0">
                            <i class="fas fa-rocket text-2xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-white mb-2">🚀 Prêt pour l'aventure ?</h2>
                            <p class="text-white/80">Découvrez les clubs, participez aux événements et développez vos compétences. Votre vie étudiante commence ici !</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                <!-- Inscription Clubs -->
                <a href="../FONCTIONS_ETUDIANT/student_inscription.php" 
                   class="group glass rounded-2xl p-6 border border-white/30 hover:border-emerald-400/50 transition-all duration-300 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-2xl flex items-center justify-center text-white shadow-lg">
                            <i class="fas fa-building text-2xl"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-white mb-2">Inscription aux Clubs</h3>
                            <p class="text-white/70 mb-4">Rejoignez les clubs qui vous intéressent et développez vos passions</p>
                            <div class="flex items-center text-emerald-400 font-medium">
                                <span>Explorer</span>
                                <i class="fas fa-arrow-right ml-2 group-hover:translate-x-2 transition-transform"></i>
                            </div>
                        </div>
                    </div>
                </a>

                <!-- Calendrier -->
                <a href="../FONCTIONS_ETUDIANT/calendrier.php" 
                   class="group glass rounded-2xl p-6 border border-white/30 hover:border-emerald-400/50 transition-all duration-300 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-gradient-to-br from-orange-500 to-red-500 rounded-2xl flex items-center justify-center text-white shadow-lg">
                            <i class="fas fa-calendar-alt text-2xl"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-white mb-2">Calendrier</h3>
                            <p class="text-white/70 mb-4">Visualisez tous les événements à venir et planifiez votre participation</p>
                            <div class="flex items-center text-orange-400 font-medium">
                                <span>Planifier</span>
                                <i class="fas fa-arrow-right ml-2 group-hover:translate-x-2 transition-transform"></i>
                            </div>
                        </div>
                    </div>
                </a>

                <!-- Mon Profil -->
                <a href="../FONCTIONS_ETUDIANT/profil.php" 
                   class="group glass rounded-2xl p-6 border border-white/30 hover:border-emerald-400/50 transition-all duration-300 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-gradient-to-br from-cyan-500 to-blue-500 rounded-2xl flex items-center justify-center text-white shadow-lg">
                            <i class="fas fa-user-circle text-2xl"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-white mb-2">Mon Profil</h3>
                            <p class="text-white/70 mb-4">Gérez vos informations personnelles et vos préférences</p>
                            <div class="flex items-center text-cyan-400 font-medium">
                                <span>Personnaliser</span>
                                <i class="fas fa-arrow-right ml-2 group-hover:translate-x-2 transition-transform"></i>
                            </div>
                        </div>
                    </div>
                </a>

                <!-- Événements -->
                <a href="../FONCTIONS_ETUDIANT/evenements_student.php" 
                   class="group glass rounded-2xl p-6 border border-white/30 hover:border-emerald-400/50 transition-all duration-300 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-gradient-to-br from-violet-500 to-purple-500 rounded-2xl flex items-center justify-center text-white shadow-lg">
                            <i class="fas fa-calendar-check text-2xl"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-white mb-2">Événements</h3>
                            <p class="text-white/70 mb-4">Découvrez et participez aux activités passionnantes</p>
                            <div class="flex items-center text-violet-400 font-medium">
                                <span>Participer</span>
                                <i class="fas fa-arrow-right ml-2 group-hover:translate-x-2 transition-transform"></i>
                            </div>
                        </div>
                    </div>
                </a>

                <!-- Publications -->
                <a href="../FONCTIONS_ETUDIANT/publications.php" 
                   class="group glass rounded-2xl p-6 border border-white/30 hover:border-emerald-400/50 transition-all duration-300 card-hover">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 bg-gradient-to-br from-pink-500 to-rose-500 rounded-2xl flex items-center justify-center text-white shadow-lg">
                            <i class="fas fa-newspaper text-2xl"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-white mb-2">Publications</h3>
                            <p class="text-white/70 mb-4">Restez informé des dernières nouvelles et annonces</p>
                            <div class="flex items-center text-pink-400 font-medium">
                                <span>Lire</span>
                                <i class="fas fa-arrow-right ml-2 group-hover:translate-x-2 transition-transform"></i>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Activity & Clubs -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Mes Clubs -->
                <div class="glass rounded-2xl p-6 border border-white/30">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-white">
                            <i class="fas fa-users text-emerald-400 mr-2"></i>
                            Mes Clubs
                        </h2>
                        <div class="text-emerald-400 text-sm font-medium">
                            <?= $student_clubs ?> club<?= $student_clubs > 1 ? 's' : '' ?>
                        </div>
                    </div>
                    
                    <?php if($student_clubs > 0): ?>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between p-3 bg-white/5 rounded-xl">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-emerald-500/20 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-users text-emerald-400"></i>
                                    </div>
                                    <div>
                                        <div class="text-white font-medium">Clubs Actifs</div>
                                        <div class="text-white/60 text-sm"><?= $student_clubs ?> participation<?= $student_clubs > 1 ? 's' : '' ?></div>
                                    </div>
                                </div>
                                <a href="../FONCTIONS_ETUDIANT/student_inscription.php" class="text-emerald-400 hover:text-emerald-300 text-sm">
                                    <i class="fas fa-eye mr-1"></i>
                                    Voir
                                </a>
                            </div>
                            
                            <div class="p-4 bg-emerald-500/10 rounded-xl border border-emerald-500/20">
                                <div class="flex items-center gap-3">
                                    <i class="fas fa-lightbulb text-emerald-400 text-xl"></i>
                                    <div>
                                        <div class="text-white font-medium">Conseil du jour</div>
                                        <div class="text-white/70 text-sm">Participez régulièrement aux activités pour maximiser votre expérience !</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <div class="w-16 h-16 bg-emerald-500/20 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-search text-emerald-400 text-2xl"></i>
                            </div>
                            <p class="text-white/70 mb-4">Vous n'êtes encore membre d'aucun club</p>
                            <a href="../FONCTIONS_ETUDIANT/student_inscription.php" 
                               class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition-colors">
                                <i class="fas fa-search"></i>
                                Découvrir les clubs
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Prochains Événements -->
                <div class="glass rounded-2xl p-6 border border-white/30">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-white">
                            <i class="fas fa-calendar-star text-orange-400 mr-2"></i>
                            Prochains Événements
                        </h2>
                        <div class="text-orange-400 text-sm font-medium">
                            <?= $upcoming_events ?> à venir
                        </div>
                    </div>
                    
                    <?php if($upcoming_events > 0): ?>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between p-3 bg-white/5 rounded-xl">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-orange-500/20 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-calendar-alt text-orange-400"></i>
                                    </div>
                                    <div>
                                        <div class="text-white font-medium">Événements Planifiés</div>
                                        <div class="text-white/60 text-sm"><?= $upcoming_events ?> activité<?= $upcoming_events > 1 ? 's' : '' ?> à venir</div>
                                    </div>
                                </div>
                                <a href="../FONCTIONS_ETUDIANT/calendrier.php" class="text-orange-400 hover:text-orange-300 text-sm">
                                    <i class="fas fa-calendar mr-1"></i>
                                    Calendrier
                                </a>
                            </div>
                            
                            <div class="p-4 bg-orange-500/10 rounded-xl border border-orange-500/20">
                                <div class="flex items-center gap-3">
                                    <i class="fas fa-bell text-orange-400 text-xl"></i>
                                    <div>
                                        <div class="text-white font-medium">Rappel</div>
                                        <div class="text-white/70 text-sm">N'oubliez pas de confirmer votre participation aux événements !</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <div class="w-16 h-16 bg-orange-500/20 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-calendar-plus text-orange-400 text-2xl"></i>
                            </div>
                            <p class="text-white/70 mb-4">Aucun événement à venir pour vos clubs</p>
                            <a href="../FONCTIONS_ETUDIANT/evenements_student.php" 
                               class="inline-flex items-center gap-2 px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 transition-colors">
                                <i class="fas fa-calendar"></i>
                                Voir tous les événements
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Animate cards on load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card-hover');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100 + (index * 100));
            });

            // Update notification badge animation
            const notificationBadges = document.querySelectorAll('.notification-badge');
            notificationBadges.forEach(badge => {
                if (parseInt(badge.textContent) > 0) {
                    badge.style.display = 'flex';
                }
            });

            // Add hover effects to cards
            cards.forEach(card => {
                card.addEventListener('mouseenter', () => {
                    card.style.zIndex = '10';
                });
                
                card.addEventListener('mouseleave', () => {
                    card.style.zIndex = '1';
                });
            });
        });

        // Keyboard shortcuts for students
        document.addEventListener('keydown', function(e) {
            // 1 for clubs
            if (e.key === '1') {
                e.preventDefault();
                window.location.href = '../FONCTIONS_ETUDIANT/student_inscription.php';
            }
            
            // 2 for calendar
            if (e.key === '2') {
                e.preventDefault();
                window.location.href = '../FONCTIONS_ETUDIANT/calendrier.php';
            }
            
            // 3 for profile
            if (e.key === '3') {
                e.preventDefault();
                window.location.href = '../FONCTIONS_ETUDIANT/profil.php';
            }
            
            // 4 for events
            if (e.key === '4') {
                e.preventDefault();
                window.location.href = '../FONCTIONS_ETUDIANT/evenements_student.php';
            }
            
            // 5 for publications
            if (e.key === '5') {
                e.preventDefault();
                window.location.href = '../FONCTIONS_ETUDIANT/publications.php';
            }
            
            // Escape for logout confirmation
            if (e.key === 'Escape') {
                if (confirm('Voulez-vous vous déconnecter ?')) {
                    window.location.href = '../includes/logout.php';
                }
            }
        });

        // Auto-refresh notifications every minute
        setInterval(() => {
            // In a real app, you would fetch new notifications via AJAX
            console.log('Checking for new notifications...');
        }, 60000);
    </script>
</body>
</html>