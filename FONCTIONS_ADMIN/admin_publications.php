<?php
session_start();
require_once "../includes/database.php";
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Protection de la page → uniquement admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../connexion/admin_login.php");
    exit();
}

// Valider / Refuser une publication
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($_GET['action'] === 'valider') {
        $stmt = $pdo->prepare("UPDATE publications SET statut='valide' WHERE id=?");
        $stmt->execute([$id]);
        $_SESSION['message'] = "✅ Publication validée avec succès";
    } elseif ($_GET['action'] === 'refuser') {
        $stmt = $pdo->prepare("UPDATE publications SET statut='refuse' WHERE id=?");
        $stmt->execute([$id]);
        $_SESSION['message'] = "❌ Publication refusée";
    }
    header("Location: admin_publications.php");
    exit();
}

// Vérifier la structure de la table publications
try {
    $table_info = $pdo->query("DESCRIBE publications")->fetchAll(PDO::FETCH_ASSOC);
    $columns = array_column($table_info, 'Field');
} catch (PDOException $e) {
    die("Erreur de structure de table: " . $e->getMessage());
}

// Construire la requête dynamiquement selon les colonnes disponibles
$select_fields = "c.id as club_id, c.nom as club_nom, u.nom as president_nom, u.prenom as president_prenom, 
                  p.id as publication_id, p.titre, p.contenu, p.statut";

// Ajouter created_at si la colonne existe
if (in_array('created_at', $columns)) {
    $select_fields .= ", p.created_at";
} else {
    $select_fields .= ", NOW() as created_at"; // Valeur par défaut
}

// Ajouter type_publication si la colonne existe
if (in_array('type_publication', $columns)) {
    $select_fields .= ", p.type_publication";
} else {
    $select_fields .= ", 'annonce' as type_publication"; // Valeur par défaut
}

// Récupérer tous les clubs avec leurs publications et président
$sql = "
    SELECT $select_fields
    FROM clubs c
    LEFT JOIN users u ON c.president_id = u.id
    LEFT JOIN publications p ON p.president_id = u.id
    WHERE p.id IS NOT NULL
    ORDER BY c.nom, p.id DESC
";

try {
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de requête SQL: " . $e->getMessage());
}

// Organiser les données par club
$clubs = [];
$stats = ['total' => 0, 'en_attente' => 0, 'valide' => 0, 'refuse' => 0];

foreach($rows as $row){
    $cid = $row['club_id'];
    if(!isset($clubs[$cid])){
        $clubs[$cid] = [
            'nom' => $row['club_nom'],
            'president' => $row['president_nom'].' '.$row['president_prenom'],
            'publications' => []
        ];
    }
    if($row['publication_id']){
        $publication = [
            'id' => $row['publication_id'],
            'titre' => $row['titre'],
            'contenu' => $row['contenu'],
            'statut' => $row['statut'],
            'created_at' => $row['created_at'] ?? date('Y-m-d H:i:s'),
            'type' => $row['type_publication'] ?? 'annonce'
        ];
        
        $clubs[$cid]['publications'][] = $publication;
        
        // Statistiques
        $stats['total']++;
        if(isset($stats[$row['statut']])) {
            $stats[$row['statut']]++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Publications | ParaScolaire</title>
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
                            500: '#320946ff',
                            600: '#381547ff',
                            700: '#3e2b50ff',
                            800: '#4b275eff',
                            900: '#463451ff',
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
                        violet: {
                            500: '#8b5cf6',
                            600: '#7c3aed',
                            700: '#6d28d9',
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
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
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
        .type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
            background-color: #e0f2fe;
            color: #40244fff;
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
                    <h1 class="text-3xl font-bold mb-2">Gestion des Publications</h1>
                    <p class="text-primary-100">Validez et gérez les publications des clubs</p>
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
                        <div class="text-slate-600 text-sm">Total publications</div>
                    </div>
                    <div class="w-12 h-12 bg-primary-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-newspaper text-primary-600 text-xl"></i>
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
                        <div class="text-slate-600 text-sm">Validées</div>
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
                        <div class="text-slate-600 text-sm">Refusées</div>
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

        <!-- Search & Filters -->
        <div class="mb-8 glass rounded-2xl p-6 border border-slate-200">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
                <div class="flex-1">
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-slate-400"></i>
                        </div>
                        <input type="text" 
                               id="searchInput" 
                               placeholder="Rechercher par club, président ou titre..." 
                               class="w-full pl-10 pr-4 py-3 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                    </div>
                </div>
                
                <div class="flex gap-2">
                    <button onclick="filterPublications('all')" 
                            class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors font-medium">
                        Tous (<?= $stats['total'] ?>)
                    </button>
                    <button onclick="filterPublications('en_attente')" 
                            class="px-4 py-2 bg-amber-100 text-amber-700 rounded-lg hover:bg-amber-200 transition-colors font-medium">
                        En attente (<?= $stats['en_attente'] ?>)
                    </button>
                    <button onclick="filterPublications('valide')" 
                            class="px-4 py-2 bg-emerald-100 text-emerald-700 rounded-lg hover:bg-emerald-200 transition-colors font-medium">
                        Validées (<?= $stats['valide'] ?>)
                    </button>
                </div>
            </div>
            
            <div class="text-sm text-slate-600 flex items-center gap-2">
                <i class="fas fa-info-circle text-primary-500"></i>
                Cliquez sur une publication pour voir plus de détails
            </div>
        </div>

        <?php if(empty($clubs)): ?>
            <div class="text-center py-16">
                <div class="w-24 h-24 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-newspaper text-slate-400 text-4xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-slate-700 mb-2">Aucune publication à gérer</h3>
                <p class="text-slate-500 mb-6">Les présidents n'ont pas encore créé de publications</p>
                <a href="../DASHBOARD/admin_dashboard.php" 
                   class="inline-flex items-center gap-2 px-6 py-3 bg-primary-600 text-white rounded-xl hover:bg-primary-700 transition-colors">
                    <i class="fas fa-arrow-left"></i>
                    Retour au tableau de bord
                </a>
            </div>
        <?php else: ?>
            <!-- Clubs List -->
            <div class="space-y-8">
                <?php foreach($clubs as $club_id => $club): ?>
                    <div class="club-section" data-club="<?= strtolower($club['nom']) ?>" 
                         data-president="<?= strtolower($club['president']) ?>">
                        <!-- Club Header -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-4">
                                <div class="w-14 h-14 bg-gradient-to-br from-primary-500 to-primary-600 rounded-2xl flex items-center justify-center text-white shadow-lg">
                                    <i class="fas fa-building text-2xl"></i>
                                </div>
                                <div>
                                    <h2 class="text-2xl font-bold text-slate-800"><?= htmlspecialchars($club['nom']) ?></h2>
                                    <p class="text-slate-600">
                                        <i class="fas fa-user-tie text-primary-500 mr-1"></i>
                                        Président : <?= htmlspecialchars($club['president']) ?>
                                    </p>
                                </div>
                            </div>
                            <div class="text-slate-500">
                                <span class="font-medium"><?= count($club['publications']) ?></span> publication<?= count($club['publications']) > 1 ? 's' : '' ?>
                            </div>
                        </div>

                        <!-- Publications Grid -->
                        <?php if(!empty($club['publications'])): ?>
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                                <?php foreach($club['publications'] as $pub): 
                                    $created_date = isset($pub['created_at']) && $pub['created_at'] !== 'NOW()' 
                                        ? date('d/m/Y', strtotime($pub['created_at'])) 
                                        : date('d/m/Y');
                                ?>
                                    <div class="publication-card glass rounded-2xl p-6 border border-slate-200 card-hover"
                                         data-title="<?= strtolower(htmlspecialchars($pub['titre'])) ?>"
                                         data-status="<?= $pub['statut'] ?>"
                                         onclick="togglePublicationDetails(<?= $pub['id'] ?>)">
                                        
                                        <!-- Publication Header -->
                                        <div class="flex items-start justify-between mb-4">
                                            <div class="flex-1">
                                                <div class="flex items-center gap-2 mb-2">
                                                    <h3 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($pub['titre']) ?></h3>
                                                    <span class="type-badge">
                                                        <?= match($pub['type'] ?? 'annonce') {
                                                            'annonce' => '📢 Annonce',
                                                            'evenement' => '🎯 Événement',
                                                            'rapport' => '📋 Rapport',
                                                            default => '📄 Publication'
                                                        } ?>
                                                    </span>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <span class="status-badge status-<?= $pub['statut'] ?>">
                                                        <i class="fas fa-<?= 
                                                            $pub['statut'] === 'en_attente' ? 'clock' : 
                                                            ($pub['statut'] === 'valide' ? 'check-circle' : 'times-circle')
                                                        ?>"></i>
                                                        <?= ucfirst($pub['statut']) ?>
                                                    </span>
                                                    <span class="text-sm text-slate-500">
                                                        <i class="far fa-clock mr-1"></i>
                                                        <?= $created_date ?>
                                                    </span>
                                                </div>
                                            </div>
                                            
                                            <?php if($pub['statut'] === 'en_attente'): ?>
                                                <div class="flex gap-2">
                                                    <a href="?action=valider&id=<?= $pub['id'] ?>" 
                                                       class="w-10 h-10 bg-emerald-100 hover:bg-emerald-200 rounded-lg flex items-center justify-center text-emerald-700 transition-colors"
                                                       title="Valider la publication"
                                                       onclick="event.stopPropagation()">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    <a href="?action=refuser&id=<?= $pub['id'] ?>" 
                                                       class="w-10 h-10 bg-rose-100 hover:bg-rose-200 rounded-lg flex items-center justify-center text-rose-700 transition-colors"
                                                       title="Refuser la publication"
                                                       onclick="event.stopPropagation(); return confirm('Êtes-vous sûr de vouloir refuser cette publication ?');">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Publication Content Preview -->
                                        <div class="mb-4">
                                            <div class="text-slate-600 line-clamp-3">
                                                <?= nl2br(htmlspecialchars(substr($pub['contenu'], 0, 200))) . (strlen($pub['contenu']) > 200 ? '...' : '') ?>
                                            </div>
                                        </div>

                                        <!-- Actions -->
                                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                            <div class="text-sm text-slate-500">
                                                <i class="fas fa-file-alt mr-1"></i>
                                                <?= strlen($pub['contenu']) ?> caractères
                                            </div>
                                            <button class="text-primary-600 hover:text-primary-700 text-sm font-medium flex items-center gap-1">
                                                <i class="fas fa-chevron-down"></i>
                                                Voir plus
                                            </button>
                                        </div>

                                        <!-- Full Content (Hidden by default) -->
                                        <div id="pub-details-<?= $pub['id'] ?>" class="hidden pt-4 border-t border-slate-100">
                                            <div class="mb-4">
                                                <h4 class="font-semibold text-slate-700 mb-2">Contenu complet :</h4>
                                                <div class="text-slate-600 bg-slate-50 p-4 rounded-lg">
                                                    <?= nl2br(htmlspecialchars($pub['contenu'])) ?>
                                                </div>
                                            </div>
                                            <?php if($pub['statut'] === 'en_attente'): ?>
                                                <div class="flex justify-end gap-2">
                                                    <a href="?action=valider&id=<?= $pub['id'] ?>" 
                                                       class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors flex items-center gap-2"
                                                       onclick="event.stopPropagation()">
                                                        <i class="fas fa-check"></i>
                                                        Valider
                                                    </a>
                                                    <a href="?action=refuser&id=<?= $pub['id'] ?>" 
                                                       class="px-4 py-2 bg-rose-600 text-white rounded-lg hover:bg-rose-700 transition-colors flex items-center gap-2"
                                                       onclick="event.stopPropagation(); return confirm('Êtes-vous sûr de vouloir refuser cette publication ?');">
                                                        <i class="fas fa-times"></i>
                                                        Refuser
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8 bg-slate-50 rounded-xl border border-slate-200">
                                <i class="fas fa-newspaper text-slate-400 text-3xl mb-3"></i>
                                <p class="text-slate-600">Aucune publication pour ce club</p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        const clubSections = document.querySelectorAll('.club-section');
        const publicationCards = document.querySelectorAll('.publication-card');

        searchInput.addEventListener('input', function(){
            const term = this.value.toLowerCase().trim();
            
            clubSections.forEach(section => {
                const clubName = section.dataset.club;
                const presidentName = section.dataset.president;
                let sectionVisible = false;
                
                // Check if club or president matches
                if (clubName.includes(term) || presidentName.includes(term)) {
                    section.style.display = 'block';
                    sectionVisible = true;
                } else {
                    section.style.display = 'none';
                }
                
                // Check publications within visible sections
                const publications = section.querySelectorAll('.publication-card');
                publications.forEach(card => {
                    const title = card.dataset.title;
                    const content = card.querySelector('.text-slate-600').textContent.toLowerCase();
                    
                    if (title.includes(term) || content.includes(term)) {
                        card.style.display = 'block';
                        if (!sectionVisible) {
                            section.style.display = 'block';
                            sectionVisible = true;
                        }
                    } else {
                        card.style.display = sectionVisible ? 'none' : 'none';
                    }
                });
            });
        });

        // Filter publications by status
        function filterPublications(status) {
            publicationCards.forEach(card => {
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
        }

        // Toggle publication details
        function togglePublicationDetails(pubId) {
            const detailsDiv = document.getElementById(`pub-details-${pubId}`);
            const isHidden = detailsDiv.classList.contains('hidden');
            
            // Close all other open details
            document.querySelectorAll('[id^="pub-details-"]').forEach(div => {
                if (div.id !== `pub-details-${pubId}`) {
                    div.classList.add('hidden');
                    div.previousElementSibling.querySelector('button').innerHTML = 
                        '<i class="fas fa-chevron-down"></i> Voir plus';
                }
            });
            
            // Toggle current
            if (isHidden) {
                detailsDiv.classList.remove('hidden');
                detailsDiv.previousElementSibling.querySelector('button').innerHTML = 
                    '<i class="fas fa-chevron-up"></i> Voir moins';
            } else {
                detailsDiv.classList.add('hidden');
                detailsDiv.previousElementSibling.querySelector('button').innerHTML = 
                    '<i class="fas fa-chevron-down"></i> Voir plus';
            }
        }

        // Animate cards on load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.publication-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100 + (index * 100));
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + F to focus search
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                searchInput.focus();
            }
            
            // Escape to clear search
            if (e.key === 'Escape' && searchInput.value) {
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
                searchInput.blur();
            }
        });
    </script>
</body>
</html>