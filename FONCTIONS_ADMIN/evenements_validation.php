<?php
session_start();
require_once "../includes/database.php";
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// حماية الصفحة → Admin فقط
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../connexion/admin_login.php");
    exit();
}

// قبول أو رفض الحدث
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($_GET['action'] === 'valider') {
        $stmt = $pdo->prepare("UPDATE evenements SET statut='valide' WHERE id=?");
        $stmt->execute([$id]);
        $_SESSION['message'] = "✅ Événement validé avec succès";
    } elseif ($_GET['action'] === 'refuser') {
        $stmt = $pdo->prepare("UPDATE evenements SET statut='refuse' WHERE id=?");
        $stmt->execute([$id]);
        $_SESSION['message'] = "❌ Événement refusé";
    }
    header("Location: evenements_validation.php");
    exit();
}

// جلب جميع النوادي
$clubs_stmt = $pdo->query("SELECT id, nom FROM clubs ORDER BY nom");
$clubs_list = $clubs_stmt->fetchAll(PDO::FETCH_ASSOC);
$clubs_map = [];
foreach($clubs_list as $c){
    $clubs_map[$c['id']] = $c['nom'];
}

// جلب الأحداث مع الرؤساء
$sql = "
    SELECT e.*, u.nom AS president_nom, u.prenom AS president_prenom,
           c.nom as club_nom
    FROM evenements e
    JOIN users u ON e.id_president = u.id
    LEFT JOIN clubs c ON e.clubs_id = c.id
    ORDER BY e.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$evenements_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

// تنظيم الأحداث حسب النوادي
$clubs_events = [];
foreach ($evenements_raw as $e) {
    if(!empty($e['clubs_id'])) {
        $club_name = $clubs_map[$e['clubs_id']] ?? "Club #" . $e['clubs_id'];
    } else {
        $club_name = "Sans club";
    }
    $clubs_events[$club_name][] = $e;
}

// جلب المشاركين لكل حدث
function getParticipants($pdo, $event_id) {
    $stmt = $pdo->prepare("
        SELECT u.nom, u.prenom, p.statut
        FROM participations p
        JOIN users u ON p.etudiant_id = u.id
        WHERE p.evenement_id = ?
    ");
    $stmt->execute([$event_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Compter les événements par statut
$stats = [
    'total' => count($evenements_raw),
    'en_attente' => 0,
    'valide' => 0,
    'refuse' => 0
];

foreach ($evenements_raw as $event) {
    $stats[$event['statut']]++;
}
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation Événements | ParaScolaire</title>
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
                            300: '#21034aff',
                            400: '#6e6379ff',
                            500: '#6e6379ff',
                            600: '#6e6379ff',
                            700: '#6e6379ff',
                            800: '#6e6379ff',
                            900: '#6e6379ff',
                        },
                        emerald: {
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                        },
                        amber: {
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                        },
                        rose: {
                            500: '#f43f5e',
                            600: '#e11d48',
                            700: '#be123c',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .glass {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .page-gradient {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-en_attente {
            background-color: #fef3c7;
            color: #92400e;
        }
        .status-valide {
            background-color: #d1fae5;
            color: #065f46;
        }
        .status-refuse {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .animate-slide-in {
            animation: slideIn 0.5s ease-out forwards;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="font-sans text-slate-900 min-h-screen page-gradient">
    <!-- Header -->
    <div class="bg-gradient-to-r from-primary-600 to-primary-800 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold mb-2">Validation des Événements</h1>
                    <p class="text-primary-100">Gérez et validez les événements proposés par les présidents</p>
                </div>
                <div class="flex items-center gap-4">
                    <a href="../DASHBOARD/admin_dashboard.php" 
                       class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg transition-colors flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i>
                        Tableau de bord
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Bar -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
            <div class="glass rounded-xl p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-slate-800"><?= $stats['total'] ?></div>
                        <div class="text-slate-600 text-sm">Total événements</div>
                    </div>
                    <div class="w-12 h-12 bg-primary-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar-alt text-primary-600 text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass rounded-xl p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-amber-600"><?= $stats['en_attente'] ?></div>
                        <div class="text-slate-600 text-sm">En attente</div>
                    </div>
                    <div class="w-12 h-12 bg-amber-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-amber-600 text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass rounded-xl p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-emerald-600"><?= $stats['valide'] ?></div>
                        <div class="text-slate-600 text-sm">Validés</div>
                    </div>
                    <div class="w-12 h-12 bg-emerald-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-emerald-600 text-xl"></i>
                    </div>
                </div>
            </div>
            
            <div class="glass rounded-xl p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-2xl font-bold text-rose-600"><?= $stats['refuse'] ?></div>
                        <div class="text-slate-600 text-sm">Refusés</div>
                    </div>
                    <div class="w-12 h-12 bg-rose-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-times-circle text-rose-600 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <?php if(isset($_SESSION['message'])): ?>
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-xl animate-slide-in">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center text-emerald-600">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <span class="text-emerald-700 font-medium"><?= $_SESSION['message'] ?></span>
                    <?php unset($_SESSION['message']); ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if(empty($clubs_events)): ?>
            <div class="text-center py-16">
                <div class="w-24 h-24 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-calendar-times text-slate-400 text-4xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-slate-700 mb-2">Aucun événement à valider</h3>
                <p class="text-slate-500 mb-6">Les présidents n'ont pas encore créé d'événements</p>
                <a href="../DASHBOARD/admin_dashboard.php" 
                   class="inline-flex items-center gap-2 px-6 py-3 bg-primary-600 text-white rounded-xl hover:bg-primary-700 transition-colors">
                    <i class="fas fa-arrow-left"></i>
                    Retour au tableau de bord
                </a>
            </div>
        <?php else: ?>
            <!-- Filter Tabs -->
            <div class="mb-8">
                <div class="flex space-x-1 bg-slate-100 p-1 rounded-xl">
                    <button onclick="filterEvents('all')" 
                            class="flex-1 py-3 rounded-lg font-semibold text-sm bg-white text-slate-900 transition-all duration-300">
                        <i class="fas fa-layer-group mr-2"></i>
                        Tous (<?= $stats['total'] ?>)
                    </button>
                    <button onclick="filterEvents('en_attente')" 
                            class="flex-1 py-3 rounded-lg font-semibold text-sm text-slate-600 hover:text-slate-900 transition-all duration-300">
                        <i class="fas fa-clock mr-2"></i>
                        En attente (<?= $stats['en_attente'] ?>)
                    </button>
                    <button onclick="filterEvents('valide')" 
                            class="flex-1 py-3 rounded-lg font-semibold text-sm text-slate-600 hover:text-slate-900 transition-all duration-300">
                        <i class="fas fa-check-circle mr-2"></i>
                        Validés (<?= $stats['valide'] ?>)
                    </button>
                    <button onclick="filterEvents('refuse')" 
                            class="flex-1 py-3 rounded-lg font-semibold text-sm text-slate-600 hover:text-slate-900 transition-all duration-300">
                        <i class="fas fa-times-circle mr-2"></i>
                        Refusés (<?= $stats['refuse'] ?>)
                    </button>
                </div>
            </div>

            <!-- Events by Club -->
            <?php foreach($clubs_events as $club => $events): ?>
                <div class="mb-10">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-gradient-to-br from-primary-500 to-primary-600 rounded-xl flex items-center justify-center text-white">
                            <i class="fas fa-building"></i>
                        </div>
                        <h2 class="text-2xl font-bold text-slate-800"><?= htmlspecialchars($club) ?></h2>
                        <span class="text-slate-500">(<?= count($events) ?> événement<?= count($events) > 1 ? 's' : '' ?>)</span>
                    </div>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <?php foreach($events as $e): 
                            $participants = getParticipants($pdo, $e['id']);
                        ?>
                            <div class="glass rounded-2xl p-6 border border-slate-200 card-hover event-card" 
                                 data-status="<?= $e['statut'] ?>">
                                <!-- Event Header -->
                                <div class="flex items-start justify-between mb-4">
                                    <div>
                                        <h3 class="text-xl font-bold text-slate-900 mb-2"><?= htmlspecialchars($e['titre']) ?></h3>
                                        <div class="flex items-center gap-2">
                                            <span class="status-badge status-<?= $e['statut'] ?>">
                                                <i class="fas fa-<?= 
                                                    $e['statut'] === 'en_attente' ? 'clock' : 
                                                    ($e['statut'] === 'valide' ? 'check-circle' : 'times-circle')
                                                ?> mr-1"></i>
                                                <?= ucfirst($e['statut']) ?>
                                            </span>
                                            <span class="text-sm text-slate-500">
                                                <i class="far fa-user mr-1"></i>
                                                <?= htmlspecialchars($e['president_prenom'] . ' ' . $e['president_nom']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php if($e['statut'] === 'en_attente'): ?>
                                        <div class="flex gap-2">
                                            <a href="?action=valider&id=<?= $e['id'] ?>" 
                                               class="w-10 h-10 bg-emerald-100 hover:bg-emerald-200 rounded-lg flex items-center justify-center text-emerald-700 transition-colors"
                                               title="Valider l'événement">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="?action=refuser&id=<?= $e['id'] ?>" 
                                               class="w-10 h-10 bg-rose-100 hover:bg-rose-200 rounded-lg flex items-center justify-center text-rose-700 transition-colors"
                                               title="Refuser l'événement">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Event Details -->
                                <div class="mb-4">
                                    <p class="text-slate-600 mb-4"><?= nl2br(htmlspecialchars($e['description'])) ?></p>
                                    
                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 bg-primary-50 rounded-lg flex items-center justify-center">
                                                <i class="fas fa-calendar-day text-primary-600"></i>
                                            </div>
                                            <div>
                                                <div class="text-sm text-slate-500">Date</div>
                                                <div class="font-medium text-slate-900"><?= htmlspecialchars($e['date_event']) ?></div>
                                            </div>
                                        </div>
                                        
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 bg-primary-50 rounded-lg flex items-center justify-center">
                                                <i class="fas fa-map-marker-alt text-primary-600"></i>
                                            </div>
                                            <div>
                                                <div class="text-sm text-slate-500">Lieu</div>
                                                <div class="font-medium text-slate-900"><?= htmlspecialchars($e['lieu']) ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Participants (for validated events) -->
                                <?php if($e['statut'] === 'valide' && !empty($participants)): ?>
                                    <div class="pt-4 border-t border-slate-100">
                                        <div class="flex items-center justify-between mb-3">
                                            <h4 class="font-semibold text-slate-700">
                                                <i class="fas fa-users mr-2"></i>
                                                Participants (<?= count($participants) ?>)
                                            </h4>
                                        </div>
                                        
                                        <div class="max-h-40 overflow-y-auto pr-2">
                                            <?php foreach($participants as $p): ?>
                                                <div class="flex items-center justify-between py-2 border-b border-slate-50 last:border-0">
                                                    <div class="flex items-center gap-2">
                                                        <div class="w-8 h-8 bg-emerald-50 rounded-full flex items-center justify-center">
                                                            <i class="fas fa-user text-emerald-600 text-sm"></i>
                                                        </div>
                                                        <span class="text-slate-700"><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></span>
                                                    </div>
                                                    <span class="text-xs px-2 py-1 rounded-full <?= 
                                                        $p['statut'] === 'present' ? 'bg-emerald-100 text-emerald-800' : 
                                                        ($p['statut'] === 'absent' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-800')
                                                    ?>">
                                                        <?= ucfirst($p['statut']) ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php elseif($e['statut'] === 'valide'): ?>
                                    <div class="pt-4 border-t border-slate-100">
                                        <div class="text-center py-3 text-slate-500">
                                            <i class="fas fa-user-slash text-2xl mb-2"></i>
                                            <p>Aucun participant pour le moment</p>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Event Footer -->
                                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                    <div class="text-sm text-slate-500">
                                        <i class="far fa-clock mr-1"></i>
                                        Créé le <?= date('d/m/Y', strtotime($e['created_at'])) ?>
                                    </div>
                                    <?php if($e['statut'] === 'en_attente'): ?>
                                        <div class="text-sm text-amber-600 font-medium">
                                            <i class="fas fa-exclamation-circle mr-1"></i>
                                            Nécessite votre attention
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <script>
        // Filter events by status
        function filterEvents(status) {
            const eventCards = document.querySelectorAll('.event-card');
            const tabs = document.querySelectorAll('.flex.space-x-1 button');
            
            // Update active tab
            tabs.forEach(tab => {
                tab.classList.remove('bg-white', 'text-slate-900');
                tab.classList.add('text-slate-600', 'hover:text-slate-900');
            });
            
            eventCards.forEach(card => {
                if (status === 'all' || card.dataset.status === status) {
                    card.style.display = 'block';
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, 10);
                } else {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                    setTimeout(() => {
                        card.style.display = 'none';
                    }, 300);
                }
            });
            
            // Mark active tab
            const activeTab = Array.from(tabs).find(tab => 
                tab.textContent.includes(status.charAt(0).toUpperCase() + status.slice(1)) || 
                (status === 'all' && tab.textContent.includes('Tous'))
            );
            if (activeTab) {
                activeTab.classList.add('bg-white', 'text-slate-900');
                activeTab.classList.remove('text-slate-600', 'hover:text-slate-900');
            }
        }

        // Confirmation for actions
        document.addEventListener('DOMContentLoaded', function() {
            const actionLinks = document.querySelectorAll('a[href*="action="]');
            actionLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    if (this.href.includes('action=refuser')) {
                        if (!confirm('Êtes-vous sûr de vouloir refuser cet événement ?')) {
                            e.preventDefault();
                        }
                    }
                });
            });

            // Animate cards on load
            const cards = document.querySelectorAll('.event-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100 + (index * 100));
            });

            // Auto-refresh every 30 seconds for new events
            setInterval(() => {
                const pendingCount = document.querySelectorAll('.status-badge.status-en_attente').length;
                if (pendingCount > 0) {
                    console.log('Vérification des nouveaux événements...');
                }
            }, 30000);
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + F for filter
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.querySelector('input[type="search"]')?.focus();
            }
            
            // Escape to clear filter
            if (e.key === 'Escape') {
                filterEvents('all');
            }
        });
    </script>
</body>
</html>