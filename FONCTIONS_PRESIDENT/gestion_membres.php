<?php
session_start();
require_once "../includes/database.php";

// تحقق واش الرئيس متصل
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'president') {
    header("Location: ../connexion/president_login.php");
    exit();
}

// إضافة عضو جديد
if (isset($_POST['ajouter'])) {
    $etudiant_id = $_POST['etudiant_id'];
    $club_id = $_POST['club_id'];

    // تأكد بلي العضو مازال ما مسجلش
    $check = $pdo->prepare("SELECT * FROM inscriptions_club WHERE etudiant_id = ? AND club_id = ?");
    $check->execute([$etudiant_id, $club_id]);

    if ($check->rowCount() > 0) {
        $message = "هذا الطالب مسجل بالفعل في هذا النادي.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO inscriptions_club (etudiant_id, club_id, statut, date_inscription)
                               VALUES (?, ?, 'en_attente', NOW())");
        $stmt->execute([$etudiant_id, $club_id]);
        $message = "تم تسجيل الطالب بنجاح!";
    }
}

// جلب قائمة الطلاب
$students = $pdo->query("SELECT id, nom, prenom, email FROM users WHERE role='etudiant'")->fetchAll();

// جلب قائمة الأندية للرئيس
$clubs = $pdo->prepare("SELECT * FROM clubs WHERE president_id = ?");
$clubs->execute([$_SESSION['user_id']]);
$clubs = $clubs->fetchAll();

?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gestion des Membres</title>
<style>
body{font-family:Arial;background:#f4f6f9;padding:30px;}
.container{background:white;padding:20px;border-radius:10px;max-width:600px;margin:auto;box-shadow:0 0 10px rgba(0,0,0,.1);}
button{padding:10px 15px;background:#667eea;color:white;border:none;border-radius:5px;cursor:pointer;}
select,input{padding:8px;width:100%;margin-bottom:10px;border-radius:5px;border:1px solid #ccc;}
.msg{color:green;}
</style>
</head>
<body>
<div class="container">
<h2>Ajouter un membre</h2>

<?php if(isset($message)) echo "<p class='msg'>$message</p>"; ?>

<form method="POST">
    <label>Choisir un étudiant:</label>
    <select name="etudiant_id" required>
        <option value="">-- Sélectionner --</option>
        <?php foreach($students as $s): ?>
            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nom'] . " " . $s['prenom'] . " (" . $s['email'] . ")") ?></option>
        <?php endforeach; ?>
    </select>

    <label>Choisir un club:</label>
    <select name="club_id" required>
        <option value="">-- Sélectionner --</option>
        <?php foreach($clubs as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" name="ajouter">Ajouter</button>
</form>
</div>
</body>
</html>
