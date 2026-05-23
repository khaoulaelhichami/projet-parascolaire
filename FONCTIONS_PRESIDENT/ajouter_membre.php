<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'president') {
    header("Location: ../connexion/president_login.php");
    exit();
}

if(isset($_GET['valider'])) {
    $id = (int)$_GET['valider'];
    $pdo->prepare("UPDATE inscriptions_club SET statut='accepte' WHERE id=?")->execute([$id]);
}

if(isset($_GET['refuser'])) {
    $id = (int)$_GET['refuser'];
    $pdo->prepare("UPDATE inscriptions_club SET statut='refuse' WHERE id=?")->execute([$id]);
}

$inscriptions = $pdo->query("
    SELECT ic.id, ic.statut, ic.date_inscription, u.nom, u.prenom, u.email, c.nom AS club
    FROM inscriptions_club ic
    INNER JOIN users u ON ic.etudiant_id = u.id
    INNER JOIN clubs c ON ic.club_id = c.id
    ORDER BY ic.date_inscription DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gestion des inscriptions</title>
<style>
body{font-family:Arial;background:#f4f6f9;padding:30px;}
table{width:100%;border-collapse:collapse;}
th,td{padding:10px;border-bottom:1px solid #ddd;text-align:center;}
a{padding:5px 10px;background:#3b82f6;color:#fff;border-radius:5px;text-decoration:none;margin:2px;display:inline-block;}
a.refuser{background:#dc2626;}
</style>
</head>
<body>
<h2>👥 Gestion des inscriptions</h2>
<table>
<tr>
<th>ID</th>
<th>Nom</th>
<th>Prénom</th>
<th>Email</th>
<th>Club</th>
<th>Statut</th>
<th>Actions</th>
</tr>
<?php foreach($inscriptions as $i): ?>
<tr>
<td><?= $i['id'] ?></td>
<td><?= htmlspecialchars($i['nom']) ?></td>
<td><?= htmlspecialchars($i['prenom']) ?></td>
<td><?= htmlspecialchars($i['email']) ?></td>
<td><?= htmlspecialchars($i['club']) ?></td>
<td><?= htmlspecialchars($i['statut']) ?></td>
<td>
<?php if($i['statut']=='en_attente'): ?>
<a href="?valider=<?= $i['id'] ?>">✅ Valider</a>
<a href="?refuser=<?= $i['id'] ?>" class="refuser">❌ Refuser</a>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>
