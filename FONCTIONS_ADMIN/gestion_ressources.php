<?php
// FONCTIONS_ADMIN/gestion_ressources_simple.php
session_start();

// Protection admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../connexion/admin_login.php");
    exit();
}

/* ========== CONNEXION DB ========== */
$pdo = new PDO(
    "mysql:host=localhost;dbname=parascolaire_v2;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

/* ========== LIBÉRER UNE SALLE ========== */
if (isset($_GET['liberer'])) {
    $pdo->prepare(
        "UPDATE ressources
         SET reservee=0
         WHERE id=?"
    )->execute([$_GET['liberer']]);

    $_SESSION['message'] = "✅ Salle libérée avec succès";
    header("Location: gestion_ressources_simple.php");
    exit;
}

/* ========== AJOUTER/MODIFIER UNE SALLE ========== */
if (isset($_POST['add'])) {
    $pdo->prepare(
        "INSERT INTO ressources (nom, type, quantite, budget, reservee)
         VALUES (?, 'Salle', ?, ?, ?)"
    )->execute([
        $_POST['nom'],
        $_POST['quantite'],
        $_POST['budget'],
        isset($_POST['reservee']) ? 1 : 0
    ]);
    $_SESSION['message'] = "✅ Salle ajoutée avec succès";
    header("Location: gestion_ressources_simple.php");
    exit;
}

if (isset($_POST['update'])) {
    $pdo->prepare(
        "UPDATE ressources
         SET nom=?, quantite=?, budget=?, reservee=?
         WHERE id=?"
    )->execute([
        $_POST['nom'],
        $_POST['quantite'],
        $_POST['budget'],
        isset($_POST['reservee']) ? 1 : 0,
        $_POST['id']
    ]);
    $_SESSION['message'] = "✅ Salle mise à jour";
    header("Location: gestion_ressources_simple.php");
    exit;
}

if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM ressources WHERE id=?")
        ->execute([$_GET['delete']]);
    $_SESSION['message'] = "🗑️ Salle supprimée";
    header("Location: gestion_ressources_simple.php");
    exit;
}

/* ========== FETCH DATA ========== */

// Récupérer toutes les salles
$salles = $pdo->query(
    "SELECT * FROM ressources WHERE type='Salle' ORDER BY nom"
)->fetchAll(PDO::FETCH_ASSOC);

// Pour chaque salle réservée, trouver qui l'a réservée
foreach ($salles as &$salle) {
    if ($salle['reservee'] == 1) {
        // Chercher dans les demandes confirmées
        // Vérifier d'abord si la table demandes_salles existe et a les bonnes colonnes
        try {
            $demande = $pdo->prepare(
                "SELECT c.nom AS club_nom
                 FROM demandes_salles d
                 JOIN clubs c ON c.id = d.club_id
                 WHERE d.salle_id = ? AND d.statut = 'Confirmé'
                 LIMIT 1"
            );
            $demande->execute([$salle['id']]);
            $result = $demande->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                $salle['reservee_par'] = $result['club_nom'];
            } else {
                $salle['reservee_par'] = 'Réservée (club inconnu)';
            }
        } catch (Exception $e) {
            // Si la table n'existe pas ou erreur
            $salle['reservee_par'] = 'Réservée';
        }
    } else {
        $salle['reservee_par'] = null;
    }
}

// Statistiques simples
$stats = $pdo->query(
    "SELECT 
        COUNT(*) as total_salles,
        SUM(CASE WHEN reservee=1 THEN 1 ELSE 0 END) as salles_reservees,
        SUM(budget) as total_budget
     FROM ressources
     WHERE type='Salle'"
)->fetch(PDO::FETCH_ASSOC);

// Si la table demandes_salles n'existe pas, créer une variable pour le debug
try {
    $test_table = $pdo->query("SELECT 1 FROM demandes_salles LIMIT 1");
    $table_exists = true;
} catch (Exception $e) {
    $table_exists = false;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🏛️ Gestion des Salles | ParaScolaire</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    * {
        font-family: 'Inter', sans-serif;
    }

    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
        min-height: 100vh;
    }

    .glass-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .stat-card {
        transition: all 0.3s ease;
        border-radius: 16px;
        overflow: hidden;
        position: relative;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
    }

    .salle-card {
        transition: all 0.3s ease;
        border-radius: 16px;
        border: 2px solid transparent;
    }

    .salle-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.875rem;
        font-weight: 600;
    }

    .status-reserve {
        background: linear-gradient(135deg, #ff0844 0%, #ffb199 100%);
        color: white;
    }

    .status-disponible {
        background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%);
        color: white;
    }

    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 1000;
    }

    .modal-content {
        background: white;
        border-radius: 20px;
        padding: 2rem;
        width: 90%;
        max-width: 500px;
        max-height: 90vh;
        overflow-y: auto;
    }

    .floating-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        z-index: 100;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .floating-btn:hover {
        transform: scale(1.1);
        box-shadow: 0 15px 30px rgba(102, 126, 234, 0.6);
    }
</style>
</head>
<body class="text-gray-800">
    <!-- Header -->
    <header class="bg-gradient-to-r from-blue-800 to-blue-600 text-white shadow-lg">
        <div class="container mx-auto px-6 py-6">
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
                <div>
                    <h1 class="text-3xl font-bold mb-2">🏛️ Gestion des Salles</h1>
                    <p class="text-blue-100">Voir et gérer les salles disponibles et réservées</p>
                </div>
                
                <a href="/parascolaire/DASHBOARD/admin_dashboard.php" 
                   class="px-6 py-3 bg-white/20 hover:bg-white/30 rounded-xl transition-all flex items-center justify-center gap-3">
                    <i class="fas fa-arrow-left"></i>
                    Retour au Dashboard
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
        <?php if(isset($_SESSION['message'])): ?>
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-xl">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center text-emerald-600">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <span class="text-emerald-700 font-medium"><?= $_SESSION['message'] ?></span>
                    <?php unset($_SESSION['message']); ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Debug info (optionnel - à enlever en production) -->
        <?php if(!$table_exists): ?>
        <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center text-yellow-600">
                    <i class="fas fa-info-circle"></i>
                </div>
                <div>
                    <span class="text-yellow-700 font-medium">Info:</span>
                    <span class="text-yellow-600">La table 'demandes_salles' n'existe pas ou est vide. Les informations sur les réservations ne peuvent pas être affichées.</span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="stat-card glass-card p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-gray-500 text-sm font-semibold uppercase">Total Salles</h3>
                        <div class="text-3xl font-bold mt-2"><?= $stats['total_salles'] ?></div>
                    </div>
                    <div class="text-blue-500 text-3xl">
                        <i class="fas fa-building"></i>
                    </div>
                </div>
            </div>

            <div class="stat-card glass-card p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-gray-500 text-sm font-semibold uppercase">Salles Réservées</h3>
                        <div class="text-3xl font-bold mt-2"><?= $stats['salles_reservees'] ?></div>
                    </div>
                    <div class="text-red-500 text-3xl">
                        <i class="fas fa-door-closed"></i>
                    </div>
                </div>
            </div>

            <div class="stat-card glass-card p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-gray-500 text-sm font-semibold uppercase">Budget Total</h3>
                        <div class="text-3xl font-bold mt-2"><?= number_format($stats['total_budget'], 2) ?> DH</div>
                    </div>
                    <div class="text-green-500 text-3xl">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Header avec bouton -->
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-3">
                <i class="fas fa-list text-blue-600"></i>
                Liste des Salles
            </h2>
            <button onclick="openModal()"
                    class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl transition-all flex items-center gap-3">
                <i class="fas fa-plus"></i>
                Ajouter une Salle
            </button>
        </div>

        <!-- Liste des Salles -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach($salles as $salle): ?>
            <div class="salle-card glass-card p-6 <?= $salle['reservee'] ? 'border-l-4 border-red-500' : 'border-l-4 border-green-500' ?>">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <div class="flex items-center gap-2 mb-2">
                            <span class="status-badge <?= $salle['reservee'] ? 'status-reserve' : 'status-disponible' ?>">
                                <i class="fas fa-<?= $salle['reservee'] ? 'lock' : 'unlock' ?>"></i>
                                <?= $salle['reservee'] ? 'Réservée' : 'Disponible' ?>
                            </span>
                        </div>
                        <h4 class="text-lg font-bold text-gray-800"><?= htmlspecialchars($salle['nom']) ?></h4>
                    </div>
                    <div class="text-3xl text-gray-300">
                        <i class="fas fa-door-closed"></i>
                    </div>
                </div>
                
                <div class="space-y-3 mb-4">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Capacité:</span>
                        <span class="font-semibold"><?= $salle['quantite'] ?> places</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-600">Budget:</span>
                        <span class="font-semibold text-blue-600"><?= number_format($salle['budget'], 2) ?> DH</span>
                    </div>
                    
                    <?php if($salle['reservee'] && isset($salle['reservee_par'])): ?>
                    <div class="mt-4 p-3 bg-red-50 rounded-lg">
                        <div class="text-sm text-gray-600 mb-1">Réservée par:</div>
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center text-red-600">
                                <i class="fas fa-users"></i>
                            </div>
                            <div>
                                <div class="font-semibold text-red-700"><?= htmlspecialchars($salle['reservee_par']) ?></div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="flex gap-2">
                    <button onclick="openModal('<?= $salle['id'] ?>','<?= addslashes($salle['nom']) ?>','<?= $salle['quantite'] ?>','<?= $salle['budget'] ?>','<?= $salle['reservee'] ?>')"
                            class="flex-1 px-4 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors flex items-center justify-center gap-2">
                        <i class="fas fa-edit"></i>
                        Modifier
                    </button>
                    
                    <?php if($salle['reservee']): ?>
                    <a href="?liberer=<?= $salle['id'] ?>" 
                       onclick="return confirm('Êtes-vous sûr de vouloir libérer cette salle ?')"
                       class="px-4 py-2 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition-colors flex items-center justify-center gap-2">
                        <i class="fas fa-unlock"></i>
                    </a>
                    <?php endif; ?>
                    
                    <a href="?delete=<?= $salle['id'] ?>" 
                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette salle ?')"
                       class="px-4 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors flex items-center justify-center">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if(count($salles) === 0): ?>
            <div class="col-span-3 text-center py-12">
                <div class="w-24 h-24 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-building text-gray-400 text-4xl"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-700 mb-2">Aucune salle disponible</h3>
                <p class="text-gray-500 mb-4">Ajoutez votre première salle pour commencer</p>
                <button onclick="openModal()"
                        class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl transition-all flex items-center gap-3 mx-auto">
                    <i class="fas fa-plus"></i>
                    Ajouter une Salle
                </button>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Floating Button -->
    <button class="floating-btn" onclick="openModal()">
        <i class="fas fa-plus"></i>
    </button>

    <!-- Modal -->
    <div class="modal-overlay" id="modalOverlay" onclick="closeModal()">
        <div class="modal-content" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-800" id="modalTitle">
                    Ajouter une Salle
                </h3>
                <button onclick="closeModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="id" id="res_id">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nom de la salle</label>
                    <input type="text" id="nomInp" name="nom" placeholder="Ex: Salle A1, Amphithéâtre, etc."
                           class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Capacité (places)</label>
                        <input type="number" id="quantiteInp" name="quantite" min="1" value="30"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Budget (DH)</label>
                        <input type="number" id="budgetInp" name="budget" min="0" step="0.01" value="0"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                </div>
                
                <div>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" id="reserveeInp" name="reservee" 
                               class="w-5 h-5 text-blue-600 rounded focus:ring-blue-500">
                        <span class="text-gray-700">Réservée</span>
                    </label>
                    <p class="text-sm text-gray-500 mt-1">Cocher si la salle est déjà réservée</p>
                </div>
                
                <div class="flex gap-3 pt-4">
                    <button id="submitBtn" name="add"
                            class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition-all">
                        Enregistrer
                    </button>
                    <button type="button" onclick="closeModal()"
                            class="px-6 py-3 bg-gray-200 text-gray-700 rounded-xl hover:bg-gray-300 transition-all">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functions
        function openModal(id='', nom='', quantite='', budget='', reservee=false) {
            const modal = document.getElementById('modalOverlay');
            const title = document.getElementById('modalTitle');
            const submitBtn = document.getElementById('submitBtn');
            
            if (id) {
                title.textContent = 'Modifier la Salle';
                submitBtn.name = 'update';
                submitBtn.textContent = 'Mettre à jour';
            } else {
                title.textContent = 'Ajouter une Salle';
                submitBtn.name = 'add';
                submitBtn.textContent = 'Enregistrer';
            }
            
            document.getElementById('res_id').value = id;
            document.getElementById('nomInp').value = nom || '';
            document.getElementById('quantiteInp').value = quantite || 30;
            document.getElementById('budgetInp').value = budget || 0;
            document.getElementById('reserveeInp').checked = reservee == 1 || reservee === true;
            
            modal.style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('modalOverlay').style.display = 'none';
        }

        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>