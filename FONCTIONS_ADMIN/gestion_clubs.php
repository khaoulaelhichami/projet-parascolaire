<?php
session_start();

/* ================== CONNEXION BD ================== */
$host = 'localhost';
$db = 'parascolaire_v2';
$user = 'root';
$pass = '';
$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die("Erreur connexion : " . $e->getMessage());
}

/* ================== SUPPRESSION CLUB ================== */
if (isset($_GET['delete_id'])) {
    $club_id = $_GET['delete_id'];

    $stmt = $pdo->prepare("
        DELETE p FROM participations p
        JOIN evenements e ON p.evenement_id = e.id
        WHERE e.clubs_id = ?
    ");
    $stmt->execute([$club_id]);

    $stmt = $pdo->prepare("DELETE FROM evenements WHERE clubs_id = ?");
    $stmt->execute([$club_id]);

    $stmt = $pdo->prepare("DELETE FROM users WHERE clubs_id = ?");
    $stmt->execute([$club_id]);

    $stmt = $pdo->prepare("DELETE FROM clubs WHERE id = ?");
    $stmt->execute([$club_id]);

    header("Location: gestion_clubs.php?success=deleted");
    exit;
}

/* ================== AJOUT / MODIFICATION ================== */
if (isset($_POST['submit'])) {
    $club_id = $_POST['club_id'] ?? null;
    $club_nom = trim($_POST['nom']);
    $club_desc = trim($_POST['description']);
    $president_nom = trim($_POST['president_nom']);
    $president_prenom = trim($_POST['president_prenom']);
    $president_email = trim($_POST['president_email']);
    $president_password = !empty($_POST['president_password']) ? password_hash($_POST['president_password'], PASSWORD_DEFAULT) : null;

    if ($club_id) {
        // Modification
        $pdo->prepare("UPDATE clubs SET nom=?, description=? WHERE id=?")
            ->execute([$club_nom, $club_desc, $club_id]);

        $update_user = "UPDATE users SET nom=?, prenom=?, email=?";
        $params = [$president_nom, $president_prenom, $president_email];
        if ($president_password) {
            $update_user .= ", password=?";
            $params[] = $president_password;
        }
        $update_user .= " WHERE role='president' AND clubs_id=?";
        $params[] = $club_id;

        $pdo->prepare($update_user)->execute($params);

        header("Location: gestion_clubs.php?success=updated");
    } else {
        // Ajout
        $pdo->prepare("INSERT INTO clubs (nom, description) VALUES (?, ?)")
            ->execute([$club_nom, $club_desc]);
        $club_id = $pdo->lastInsertId();

        $pdo->prepare("
            INSERT INTO users (nom, prenom, email, password, role, clubs_id, date_inscription, statut)
            VALUES (?, ?, ?, ?, 'president', ?, NOW(), 'actif')
        ")->execute([
            $president_nom,
            $president_prenom,
            $president_email,
            $president_password ?? password_hash('default123', PASSWORD_DEFAULT), // temporaire si vide
            $club_id
        ]);

        $president_id = $pdo->lastInsertId();
        $pdo->prepare("UPDATE clubs SET president_id=? WHERE id=?")
            ->execute([$president_id, $club_id]);

        header("Location: gestion_clubs.php?success=added");
    }
    exit;
}

/* ================== AFFICHAGE ================== */
$clubs = $pdo->query("
    SELECT c.*, u.nom AS president_nom, u.prenom AS president_prenom, u.email AS president_email
    FROM clubs c
    LEFT JOIN users u ON c.president_id = u.id
    ORDER BY c.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$success_msg = '';
if (isset($_GET['success'])) {
    $success_msg = match($_GET['success']) {
        'added' => 'Club ajouté avec succès !',
        'updated' => 'Club modifié avec succès !',
        'deleted' => 'Club supprimé avec succès !',
        default => ''
    };
}
?>

<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Clubs | ParaScolaire Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'] },
                }
            }
        }
    </script>
    <style>
        body {
            background: linear-gradient(135deg, #492f53ff 0%, #615176ff 100%);
            min-height: 100vh;
        }
        .glass {
            background: rgba(2, 11, 68, 0.12);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(106, 7, 227, 0.2);
            box-shadow: 0 8px 32px rgba(234, 12, 49, 0.15);
        }
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 40px rgba(0,0,0,0.2); }
        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.15;
            animation: float 20s infinite ease-in-out;
        }
        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            50% { transform: translate(100px, -100px) rotate(180deg); }
        }
    </style>
</head>
<body class="text-white">

    <!-- Background Blobs -->
    <div class="fixed inset-0 -z-10 overflow-hidden pointer-events-none">
        <div class="blob w-96 h-96 bg-indigo-400 top-10 left-10"></div>
        <div class="blob w-80 h-80 bg-purple-500 bottom-10 right-10" style="animation-delay: 8s;"></div>
    </div>

    <div class="container mx-auto p-6 max-w-7xl">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-6 mb-10">
            <div>
                <h1 class="text-4xl font-bold mb-2">Gestion des Clubs</h1>
                <p class="opacity-90">Administrez tous les clubs parascolaires de l'université</p>
            </div>
            <a href="../DASHBOARD/admin_dashboard.php" class="px-6 py-3 bg-white/20 hover:bg-white/30 rounded-xl border border-white/30 transition-all flex items-center gap-3">
                <i class="fas fa-arrow-left"></i>
                Retour au Dashboard
            </a>
        </div>

        <!-- Success Message -->
        <?php if ($success_msg): ?>
            <div class="glass rounded-xl p-5 mb-8 border-l-4 border-emerald-400 flex items-center gap-4">
                <i class="fas fa-check-circle text-emerald-400 text-2xl"></i>
                <span class="font-medium"><?= $success_msg ?></span>
            </div>
        <?php endif; ?>

        <!-- Add Button -->
        <div class="mb-8 text-right">
            <button onclick="openModal()" class="px-8 py-4 bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 rounded-xl font-semibold shadow-lg transition-all flex items-center gap-3 mx-auto sm:mx-0">
                <i class="fas fa-plus"></i>
                Ajouter un Nouveau Club
            </button>
        </div>

        <!-- Clubs Table -->
        <div class="glass rounded-3xl overflow-hidden card-hover">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-white/10">
                        <tr>
                            <th class="px-8 py-5 text-left">ID</th>
                            <th class="px-8 py-5 text-left">Nom du Club</th>
                            <th class="px-8 py-5 text-left">Description</th>
                            <th class="px-8 py-5 text-left">Président</th>
                            <th class="px-8 py-5 text-left">Email</th>
                            <th class="px-8 py-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        <?php foreach ($clubs as $c): ?>
                        <tr class="hover:bg-white/5 transition-colors">
                            <td class="px-8 py-6 font-medium">#<?= $c['id'] ?></td>
                            <td class="px-8 py-6 font-semibold"><?= htmlspecialchars($c['nom']) ?></td>
                            <td class="px-8 py-6 max-w-md truncate"><?= htmlspecialchars($c['description'] ?: '<em>Aucune description</em>') ?></td>
                            <td class="px-8 py-6">
                                <?= htmlspecialchars($c['president_prenom'] . ' ' . $c['president_nom']) ?: '<span class="text-rose-400">Non assigné</span>' ?>
                            </td>
                            <td class="px-8 py-6"><?= htmlspecialchars($c['president_email'] ?: '-') ?></td>
                            <td class="px-8 py-6 text-center">
                                <button onclick="openModal(<?= $c['id'] ?>, <?= json_encode(htmlspecialchars($c['nom'])) ?>, <?= json_encode(htmlspecialchars($c['description'])) ?>, <?= json_encode(htmlspecialchars($c['president_nom'] ?? '')) ?>, <?= json_encode(htmlspecialchars($c['president_prenom'] ?? '')) ?>, <?= json_encode(htmlspecialchars($c['president_email'] ?? '')) ?>)" 
                                        class="px-4 py-2 bg-amber-500/80 hover:bg-amber-600 rounded-lg mr-2 transition-all">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="confirmDelete(<?= $c['id'] ?>)" 
                                        class="px-4 py-2 bg-rose-500/80 hover:bg-rose-600 rounded-lg transition-all">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($clubs)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-12 text-white/60">
                                <i class="fas fa-inbox text-4xl mb-4 block"></i>
                                Aucun club trouvé pour le moment.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div id="modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="glass rounded-3xl w-full max-w-2xl p-8 shadow-2xl">
            <div class="flex justify-between items-center mb-8">
                <h3 class="text-2xl font-bold" id="modalTitle">Ajouter un Club</h3>
                <button onclick="closeModal()" class="text-white/70 hover:text-white text-2xl">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form method="POST" class="space-y-6">
                <input type="hidden" name="club_id" id="club_id">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium mb-2">Nom du Club</label>
                        <input type="text" name="nom" id="nom" required class="w-full px-5 py-3 bg-white/10 border border-white/30 rounded-xl focus:outline-none focus:border-indigo-400 transition-all" placeholder="Ex: Club Informatique">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-2">Description</label>
                        <textarea name="description" id="description" rows="3" required class="w-full px-5 py-3 bg-white/10 border border-white/30 rounded-xl focus:outline-none focus:border-indigo-400 transition-all resize-none" placeholder="Décrivez les objectifs et activités du club..."></textarea>
                    </div>
                </div>

                <hr class="border-white/20">

                <h4 class="text-xl font-semibold mb-4">Informations du Président</h4>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium mb-2">Nom</label>
                        <input type="text" name="president_nom" id="president_nom" required class="w-full px-5 py-3 bg-white/10 border border-white/30 rounded-xl focus:outline-none focus:border-indigo-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Prénom</label>
                        <input type="text" name="president_prenom" id="president_prenom" required class="w-full px-5 py-3 bg-white/10 border border-white/30 rounded-xl focus:outline-none focus:border-indigo-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Email</label>
                        <input type="email" name="president_email" id="president_email" required class="w-full px-5 py-3 bg-white/10 border border-white/30 rounded-xl focus:outline-none focus:border-indigo-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Mot de passe <span class="text-xs opacity-70">(laisser vide pour garder l'ancien)</span></label>
                        <input type="password" name="president_password" id="president_password" class="w-full px-5 py-3 bg-white/10 border border-white/30 rounded-xl focus:outline-none focus:border-indigo-400" placeholder="••••••••">
                    </div>
                </div>

                <div class="flex justify-end gap-4 mt-8">
                    <button type="button" onclick="closeModal()" class="px-6 py-3 bg-white/10 hover:bg-white/20 rounded-xl transition-all">
                        Annuler
                    </button>
                    <button type="submit" name="submit" class="px-8 py-3 bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700 rounded-xl font-semibold transition-all flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id = '', nom = '', desc = '', pnom = '', pprenom = '', pemail = '') {
            document.getElementById('modal').classList.remove('hidden');
            document.getElementById('club_id').value = id;
            document.getElementById('nom').value = nom;
            document.getElementById('description').value = desc;
            document.getElementById('president_nom').value = pnom;
            document.getElementById('president_prenom').value = pprenom;
            document.getElementById('president_email').value = pemail;
            document.getElementById('president_password').value = '';
            document.getElementById('modalTitle').textContent = id ? 'Modifier le Club' : 'Ajouter un Nouveau Club';
        }

        function closeModal() {
            document.getElementById('modal').classList.add('hidden');
        }

        function confirmDelete(id) {
            if (confirm("⚠️ Êtes-vous sûr de vouloir supprimer ce club ?\n\nTous les événements, participations et membres associés seront définitivement supprimés !")) {
                window.location.href = `gestion_clubs.php?delete_id=${id}`;
            }
        }

        // Fermer modal en cliquant dehors
        document.getElementById('modal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>