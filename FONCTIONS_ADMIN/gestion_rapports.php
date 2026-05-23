<?php
session_start();
require_once "../includes/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../connexion/admin_login.php");
    exit();
}

// Messages de session
$message = '';
if(isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// الموافقة
if(isset($_GET['accepte'])){
    $id = (int)$_GET['accepte'];
    $pdo->prepare("UPDATE rapports_reservations SET statut='accepte' WHERE id=?")->execute([$id]);
    $_SESSION['message'] = "✅ Rapport accepté avec succès";
    header("Location: gestion_rapports.php");
    exit();
}

// الرفض
if(isset($_GET['refuse'])){
    $id = (int)$_GET['refuse'];
    $pdo->prepare("UPDATE rapports_reservations SET statut='refuse' WHERE id=?")->execute([$id]);
    $_SESSION['message'] = "❌ Rapport refusé";
    header("Location: gestion_rapports.php");
    exit();
}

// Vérifier la structure de la table rapports_reservations
try {
    $table_info = $pdo->query("DESCRIBE rapports_reservations")->fetchAll(PDO::FETCH_ASSOC);
    $columns = array_column($table_info, 'Field');
} catch (PDOException $e) {
    die("Erreur de structure de table: " . $e->getMessage());
}

// Construire la requête dynamiquement selon les colonnes disponibles
$select_fields = "r.*, u.nom AS president_nom, u.prenom AS president_prenom";

// Ajouter club_id si la colonne existe
if (in_array('club_id', $columns)) {
    // Si club_id existe, faire la jointure avec clubs
    $select_fields .= ", c.nom AS club_nom";
    $join_clause = "LEFT JOIN clubs c ON r.club_id = c.id";
} else {
    $select_fields .= ", 'Non spécifié' AS club_nom";
    $join_clause = "";
}

// استرجاع كل الملفات avec stats
$sql = "
    SELECT $select_fields
    FROM rapports_reservations r 
    JOIN users u ON r.id_president = u.id 
    $join_clause
    ORDER BY r.date_upload DESC
";

try {
    $rapports = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de requête SQL: " . $e->getMessage());
}

// Calcul des statistiques
$stats = [
    'total' => count($rapports),
    'en_attente' => 0,
    'accepte' => 0,
    'refuse' => 0
];

foreach($rapports as $r) {
    if(isset($stats[$r['statut']])) {
        $stats[$r['statut']]++;
    }
}
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Rapports | ParaScolaire</title>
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
                        },
                        indigo: {
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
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
        .status-accepte {
            background-color: #d1fae5;
            color: #065f46;
        }
        .status-refuse {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .file-type-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
            background-color: #e0e7ff;
            color: #3730a3;
        }
        .animate-slide-in {
            animation: slideIn 0.5s ease-out forwards;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            justify-content: center;
            align-items: center;
            z-index: 1000;
            animation: fadeIn 0.3s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .modal-content {
            background: white;
            width: 90%;
            height: 85%;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgb(0 0 0 / 0.5);
            animation: modalSlideIn 0.4s ease-out;
        }
        @keyframes modalSlideIn {
            from { opacity: 0; transform: translateY(-50px); }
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
                    <h1 class="text-3xl font-bold mb-2">Gestion des Rapports & Fichiers</h1>
                    <p class="text-primary-100">Gérez les rapports et réservations soumis par les présidents</p>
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
                        <div class="text-slate-600 text-sm">Total fichiers</div>
                    </div>
                    <div class="w-12 h-12 bg-primary-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-file-alt text-primary-600 text-xl"></i>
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
                        <div class="text-2xl font-bold text-emerald-600"><?= $stats['accepte'] ?></div>
                        <div class="text-slate-600 text-sm">Acceptés</div>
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
        <?php if($message): ?>
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-xl animate-slide-in">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center text-emerald-600">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <span class="text-emerald-700 font-medium"><?= htmlspecialchars($message) ?></span>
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
                               placeholder="Rechercher par président, club ou nom de fichier..." 
                               class="w-full pl-10 pr-4 py-3 bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                    </div>
                </div>
                
                <div class="flex gap-2">
                    <button onclick="filterFiles('all')" 
                            class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors font-medium">
                        Tous (<?= $stats['total'] ?>)
                    </button>
                    <button onclick="filterFiles('en_attente')" 
                            class="px-4 py-2 bg-amber-100 text-amber-700 rounded-lg hover:bg-amber-200 transition-colors font-medium">
                        En attente (<?= $stats['en_attente'] ?>)
                    </button>
                    <button onclick="filterFiles('accepte')" 
                            class="px-4 py-2 bg-emerald-100 text-emerald-700 rounded-lg hover:bg-emerald-200 transition-colors font-medium">
                        Acceptés (<?= $stats['accepte'] ?>)
                    </button>
                    <button onclick="filterFiles('refuse')" 
                            class="px-4 py-2 bg-rose-100 text-rose-700 rounded-lg hover:bg-rose-200 transition-colors font-medium">
                        Refusés (<?= $stats['refuse'] ?>)
                    </button>
                </div>
            </div>
            
            <div class="text-sm text-slate-600 flex items-center gap-2">
                <i class="fas fa-info-circle text-primary-500"></i>
                Cliquez sur "Voir" pour afficher le fichier dans une fenêtre modale
            </div>
        </div>

        <?php if(empty($rapports)): ?>
            <div class="text-center py-16">
                <div class="w-24 h-24 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-file-alt text-slate-400 text-4xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-slate-700 mb-2">Aucun rapport à gérer</h3>
                <p class="text-slate-500 mb-6">Les présidents n'ont pas encore soumis de rapports</p>
                <a href="../DASHBOARD/admin_dashboard.php" 
                   class="inline-flex items-center gap-2 px-6 py-3 bg-primary-600 text-white rounded-xl hover:bg-primary-700 transition-colors">
                    <i class="fas fa-arrow-left"></i>
                    Retour au tableau de bord
                </a>
            </div>
        <?php else: ?>
            <!-- Files List -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <?php foreach($rapports as $r): 
                    $filepath = '../uploads/' . $r['nom_fichier'];
                    $fileExists = file_exists($filepath);
                    $fileExtension = strtolower(pathinfo($r['nom_fichier'], PATHINFO_EXTENSION));
                    
                    // Déterminer l'icône selon l'extension
                    $fileIcon = match($fileExtension) {
                        'pdf' => 'fa-file-pdf',
                        'doc', 'docx' => 'fa-file-word',
                        'xls', 'xlsx' => 'fa-file-excel',
                        'jpg', 'jpeg', 'png', 'gif' => 'fa-file-image',
                        'zip', 'rar' => 'fa-file-archive',
                        default => 'fa-file-alt'
                    };
                    
                    // Déterminer la couleur selon l'extension
                    $fileColor = match($fileExtension) {
                        'pdf' => 'bg-red-100 text-red-600',
                        'doc', 'docx' => 'bg-blue-100 text-blue-600',
                        'xls', 'xlsx' => 'bg-green-100 text-green-600',
                        'jpg', 'jpeg', 'png', 'gif' => 'bg-purple-100 text-purple-600',
                        'zip', 'rar' => 'bg-yellow-100 text-yellow-600',
                        default => 'bg-gray-100 text-gray-600'
                    };
                    
                    // Vérifier si la colonne description existe
                    $hasDescription = isset($r['description']) && !empty($r['description']);
                ?>
                    <div class="file-card glass rounded-2xl p-6 border border-slate-200 card-hover"
                         data-president="<?= strtolower($r['president_nom'] . ' ' . $r['president_prenom']) ?>"
                         data-club="<?= strtolower($r['club_nom'] ?? '') ?>"
                         data-filename="<?= strtolower($r['nom_fichier']) ?>"
                         data-status="<?= $r['statut'] ?>">
                        
                        <!-- File Header -->
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 <?= $fileColor ?> rounded-xl flex items-center justify-center">
                                    <i class="fas <?= $fileIcon ?> text-lg"></i>
                                </div>
                                <div>
                                    <h3 class="text-lg font-bold text-slate-900 mb-1 truncate max-w-xs"><?= htmlspecialchars($r['nom_fichier']) ?></h3>
                                    <div class="flex items-center gap-2">
                                        <span class="status-badge status-<?= $r['statut'] ?>">
                                            <i class="fas fa-<?= 
                                                $r['statut'] === 'en_attente' ? 'clock' : 
                                                ($r['statut'] === 'accepte' ? 'check-circle' : 'times-circle')
                                            ?>"></i>
                                            <?= ucfirst($r['statut']) ?>
                                        </span>
                                        <span class="text-sm text-slate-500">
                                            <?= isset($r['date_upload']) ? date('d/m/Y H:i', strtotime($r['date_upload'])) : 'Date inconnue' ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if($r['statut'] === 'en_attente'): ?>
                                <div class="flex gap-2">
                                    <a href="?accepte=<?= $r['id'] ?>" 
                                       class="w-10 h-10 bg-emerald-100 hover:bg-emerald-200 rounded-lg flex items-center justify-center text-emerald-700 transition-colors"
                                       title="Accepter le fichier"
                                       onclick="return confirm('Êtes-vous sûr de vouloir accepter ce fichier ?')">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <a href="?refuse=<?= $r['id'] ?>" 
                                       class="w-10 h-10 bg-rose-100 hover:bg-rose-200 rounded-lg flex items-center justify-center text-rose-700 transition-colors"
                                       title="Refuser le fichier"
                                       onclick="return confirm('Êtes-vous sûr de vouloir refuser ce fichier ?')">
                                        <i class="fas fa-times"></i>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- File Details -->
                        <div class="mb-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 bg-primary-50 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-user-tie text-primary-600"></i>
                                    </div>
                                    <div>
                                        <div class="text-sm text-slate-500">Président</div>
                                        <div class="font-medium text-slate-900"><?= htmlspecialchars($r['president_prenom'] . ' ' . $r['president_nom']) ?></div>
                                    </div>
                                </div>
                                
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 bg-indigo-50 rounded-lg flex items-center justify-center">
                                        <i class="fas fa-building text-indigo-600"></i>
                                    </div>
                                    <div>
                                        <div class="text-sm text-slate-500">Club</div>
                                        <div class="font-medium text-slate-900"><?= htmlspecialchars($r['club_nom'] ?? 'Non spécifié') ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if($hasDescription): ?>
                                <div class="mt-4">
                                    <div class="text-sm text-slate-500 mb-1">Description :</div>
                                    <p class="text-slate-700 bg-slate-50 p-3 rounded-lg text-sm"><?= nl2br(htmlspecialchars($r['description'])) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- File Actions -->
                        <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="text-sm text-slate-500">
                                <i class="fas fa-<?= $fileIcon ?> mr-1"></i>
                                <?= strtoupper($fileExtension) ?> • 
                                <?php if($fileExists): ?>
                                    <?= round(filesize($filepath) / 1024, 2) ?> KB
                                <?php else: ?>
                                    <span class="text-rose-600">Fichier manquant</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="flex gap-2">
                                <?php if($fileExists): ?>
                                    <button onclick="openModal('<?= htmlspecialchars($filepath) ?>', '<?= htmlspecialchars($r['nom_fichier']) ?>')" 
                                            class="px-3 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors text-sm font-medium flex items-center gap-2">
                                        <i class="fas fa-eye"></i>
                                        Voir
                                    </button>
                                    <a href="<?= $filepath ?>" 
                                       download
                                       class="px-3 py-2 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition-colors text-sm font-medium flex items-center gap-2">
                                        <i class="fas fa-download"></i>
                                        Télécharger
                                    </a>
                                <?php else: ?>
                                    <span class="px-3 py-2 bg-rose-100 text-rose-700 rounded-lg text-sm font-medium flex items-center gap-2">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Fichier introuvable
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Modal -->
    <div class="modal" id="fileModal" onclick="closeModal()">
        <div class="modal-content" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between bg-primary-700 text-white p-4">
                <h3 id="modalTitle" class="text-lg font-bold truncate"></h3>
                <button onclick="closeModal()" 
                        class="w-10 h-10 bg-white/20 hover:bg-white/30 rounded-lg flex items-center justify-center transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <iframe src="" id="fileFrame" class="flex-1 w-full"></iframe>
            <div class="flex justify-end gap-2 p-4 bg-slate-50">
                <a id="downloadLink" 
                   href="" 
                   download
                   class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors font-medium flex items-center gap-2">
                    <i class="fas fa-download"></i>
                    Télécharger
                </a>
                <button onclick="closeModal()" 
                        class="px-4 py-2 bg-slate-200 text-slate-700 rounded-lg hover:bg-slate-300 transition-colors font-medium">
                    Fermer
                </button>
            </div>
        </div>
    </div>

    <script>
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        const fileCards = document.querySelectorAll('.file-card');

        searchInput.addEventListener('input', function(){
            const term = this.value.toLowerCase().trim();
            
            fileCards.forEach(card => {
                const president = card.dataset.president;
                const club = card.dataset.club;
                const filename = card.dataset.filename;
                
                if (president.includes(term) || club.includes(term) || filename.includes(term)) {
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
        });

        // Filter files by status
        function filterFiles(status) {
            fileCards.forEach(card => {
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

        // Open modal
        function openModal(filePath, fileName) {
            document.getElementById('modalTitle').textContent = fileName;
            document.getElementById('fileFrame').src = filePath;
            document.getElementById('downloadLink').href = filePath;
            document.getElementById('fileModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        // Close modal
        function closeModal() {
            document.getElementById('fileFrame').src = '';
            document.getElementById('fileModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Close modal with ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Animate cards on load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.file-card');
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
    </script>
</body>
</html>