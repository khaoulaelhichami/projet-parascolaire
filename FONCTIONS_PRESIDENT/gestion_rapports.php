<?php
session_start();
require_once "../includes/database.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../connexion/admin_login.php");
    exit();
}

// الموافقة
if(isset($_GET['accepte'])){
    $id = (int)$_GET['accepte'];
    $pdo->prepare("UPDATE rapports_reservations SET statut='accepte' WHERE id=?")->execute([$id]);
}

// الرفض
if(isset($_GET['refuse'])){
    $id = (int)$_GET['refuse'];
    $pdo->prepare("UPDATE rapports_reservations SET statut='refuse' WHERE id=?")->execute([$id]);
}

// استرجاع كل الملفات
$rapports = $pdo->query("SELECT r.*, u.nom AS president_nom FROM rapports_reservations r JOIN users u ON r.id_president=u.id ORDER BY date_upload DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gestion des rapports / réservations</title>
<style>
body{font-family:Arial; background:#f4f6f9; padding:30px;}
table{width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 5px 15px rgba(0,0,0,.05);}
th, td{padding:15px; text-align:center; border-bottom:1px solid #ddd;}
th{background:#3b82f6; color:white;}
a{padding:6px 10px; text-decoration:none; border-radius:6px; margin:2px;}
a.accepte{background:#10b981; color:white;}
a.refuse{background:#ef4444; color:white;}
tr:hover{background:#f1f5f9;}
</style>
</head>
<body>

<h2>📋Circuit des fichiers téléchargés</h2>

<table>
<tr>
    <th>ID</th>
    <th>Président</th>
    <th>Nom du fichier</th>
    <th>Date de mise en ligne</th>
    <th>Statut</th>
    <th>Procédures</th>
</tr>
<?php foreach($rapports as $r): ?>
<tr>
    <td><?= $r['id'] ?></td>
    <td><?= htmlspecialchars($r['president_nom']) ?></td>
    <td><?= htmlspecialchars($r['nom_fichier']) ?></td>
    <td><?= $r['date_upload'] ?></td>
    <td><?= $r['statut'] ?></td>
    <td>
        <?php if($r['statut']=='en_attente'): ?>
        <a class="accepte" href="?accepte=<?= $r['id'] ?>">✔️ valide</a>
        <a class="refuse" href="?refuse=<?= $r['id'] ?>">❌ non valide </a>
        <?php else: ?> -
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</table>

<p><a href="../DASHBOARD/admin_dashboard.php">⬅️ Retour au DASHBOARD</a></p>

</body>
</html>
