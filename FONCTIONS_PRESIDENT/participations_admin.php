<?php
session_start();
require_once "../includes/database.php";
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='president') {
    die("Accès refusé");
}

// الموافقة أو الرفض
if(isset($_GET['action'], $_GET['id'])){
    $action = $_GET['action'];
    $id = (int)$_GET['id'];
    if(in_array($action,['valide','refuse'])){
        $stmt = $pdo->prepare("UPDATE participations SET statut=? WHERE id=?");
        $stmt->execute([$action,$id]);
    }
    header("Location: participations_admin.php");
    exit();
}

// جلب المشاركات بانتظار الموافقة
$stmt = $pdo->prepare("
    SELECT p.*, e.titre, u.nom AS etudiant_nom
    FROM participations p
    JOIN evenements e ON p.evenement_id = e.id
    JOIN users u ON p.etudiant_id = u.id
    WHERE e.id_president = ? AND p.statut='en_attente'
    ORDER BY e.date_event ASC, p.date_participation ASC
");
$stmt->execute([$_SESSION['user_id']]);
$participations = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<title>الموافقات على المشاركات</title>
<style>
body{font-family:Arial;padding:20px;background:#f4f6f9;}
table{width:100%;border-collapse:collapse;background:#fff;box-shadow:0 2px 6px rgba(0,0,0,.1);}
th,td{padding:10px;border-bottom:1px solid #ddd;text-align:center;}
button{padding:5px 10px;border:none;border-radius:5px;cursor:pointer;}
.valide{background:#16a34a;color:white;}
.refuse{background:#dc2626;color:white;}
h2{text-align:center;color:#111827;margin-bottom:20px;}
</style>
</head>
<body>

<h2>📋 الموافقات على المشاركات</h2>

<?php if(empty($participations)): ?>
<p style="text-align:center;color:#6b7280">لا توجد مشاركات في الانتظار</p>
<?php else: ?>
<table>
<tr>
<th>ID</th>
<th>الطالب</th>
<th>الحدث</th>
<th>تاريخ التسجيل</th>
<th>الإجراءات</th>
</tr>

<?php foreach($participations as $p): ?>
<tr>
<td><?= $p['id'] ?></td>
<td><?= htmlspecialchars($p['etudiant_nom']) ?></td>
<td><?= htmlspecialchars($p['titre']) ?></td>
<td><?= $p['date_participation'] ?></td>
<td>
<a href="?action=valide&id=<?= $p['id'] ?>"><button class="valide">موافقة ✅</button></a>
<a href="?action=refuse&id=<?= $p['id'] ?>"><button class="refuse">رفض ❌</button></a>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>

</body>
</html>

