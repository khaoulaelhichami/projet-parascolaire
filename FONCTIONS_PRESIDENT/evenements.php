<?php
session_start();
require_once "../includes/database.php";

/* حماية الصفحة */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'president') {
    header("Location: ../connexion/president_login.php");
    exit();
}

$president_id = $_SESSION['user_id'];
$error = $success = "";

/* ================= إضافة حدث ================= */
if (isset($_POST['add'])) {
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $date_event = $_POST['date_event'];
    $id_salle = $_POST['id_salle'];

    if ($titre && $date_event && $id_salle) {
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM evenements WHERE date_event = ? AND id_salle = ?");
        $stmt_check->execute([$date_event, $id_salle]);
        if($stmt_check->fetchColumn() > 0){
            $error = "❌ هذه القاعة محجوزة بالفعل في هذا التاريخ.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO evenements (titre, description, date_event, id_salle, id_president, statut) VALUES (?, ?, ?, ?, ?, 'en_attente')");
            $stmt->execute([$titre, $description, $date_event, $id_salle, $president_id]);
            $success = "✅ تم إضافة الحدث بنجاح.";
        }
    } else {
        $error = "❌ جميع الحقول مطلوبة.";
    }
}

/* ================= حذف حدث ================= */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM evenements WHERE id = ? AND id_president = ? AND statut = 'en_attente'");
    if($stmt->execute([$id, $president_id])) {
        $success = "✅ تم حذف الحدث بنجاح.";
    } else {
        $error = "❌ خطأ أثناء حذف الحدث.";
    }
}

/* ================= تعديل حدث ================= */
if (isset($_POST['edit'])) {
    $id = (int)$_POST['id'];
    $id_salle = $_POST['id_salle'];
    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM evenements WHERE date_event = ? AND id_salle = ? AND id != ?");
    $stmt_check->execute([$_POST['date_event'], $id_salle, $id]);
    if($stmt_check->fetchColumn() > 0){
        $error = "❌ هذه القاعة محجوزة بالفعل في هذا التاريخ.";
    } else {
        $stmt = $pdo->prepare("UPDATE evenements SET titre=?, description=?, date_event=?, id_salle=? WHERE id=? AND id_president=? AND statut='en_attente'");
        $stmt->execute([$_POST['titre'], $_POST['description'], $_POST['date_event'], $id_salle, $id, $president_id]);
        $success = "✅ تم تعديل الحدث بنجاح.";
    }
}

/* ================= قبول/رفض المشاركين ================= */
if (isset($_GET['valider'])) {
    $id = (int)$_GET['valider'];
    $stmt = $pdo->prepare("UPDATE participations SET statut='valide' WHERE id=?");
    if ($stmt->execute([$id])) $success = "✅ تم قبول المشاركة.";
    else $error = "❌ خطأ أثناء قبول المشاركة.";
}

if (isset($_GET['refuser'])) {
    $id = (int)$_GET['refuser'];
    $stmt = $pdo->prepare("UPDATE participations SET statut='refuse' WHERE id=?");
    if ($stmt->execute([$id])) $success = "❌ تم رفض المشاركة.";
    else $error = "❌ خطأ أثناء رفض المشاركة.";
}

/* ================= جلب الأحداث ================= */
$stmt = $pdo->prepare("SELECT e.*, s.nom AS nom_salle, s.capacite FROM evenements e LEFT JOIN salles s ON e.id_salle = s.id WHERE e.id_president = ? ORDER BY e.date_event DESC");
$stmt->execute([$president_id]);
$events = $stmt->fetchAll();

/* ================= جلب المشاركين ================= */
$participations = $pdo->prepare("SELECT p.id, u.nom, u.prenom, u.email, e.titre AS evenement, p.date_participation, p.statut FROM participations p JOIN users u ON p.etudiant_id = u.id JOIN evenements e ON p.evenement_id = e.id WHERE e.id_president = ? ORDER BY e.date_event ASC, p.date_participation DESC");
$participations->execute([$president_id]);
$participations = $participations->fetchAll();

/* ================= جلب القاعات ================= */
$salles = $pdo->query("SELECT * FROM salles")->fetchAll();

// حساب الإحصائيات
$total_events = count($events);
$total_participations = count($participations);
$pending_participations = 0;
foreach($participations as $p) {
    if($p['statut'] == 'en_attente') $pending_participations++;
}
?>

<!DOCTYPE html>
<html lang="fr" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأحداث | لوحة التحكم</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #253925ff;
            --dark-blue: #035422ff;
            --light-blue: #225c3aff;
            --gold: #65e395ff;
            --light-gold: #f5e8c7;
            --white: #ffffff;
            --light-gray: #f8fafc;
            --medium-gray: #e2e8f0;
            --dark-gray: #64748b;
            --success: #10b981;
            --warning: #356234ff;
            --danger: #ef4444;
            --shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 15px 35px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f0f4ff 0%, #f8fafc 100%);
            color: var(--dark-blue);
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(30, 58, 138, 0.05) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(212, 175, 55, 0.05) 0%, transparent 20%);
            z-index: -1;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding: 20px 0;
            position: relative;
        }

        .header::after {
            content: "";
            position: absolute;
            bottom: 0;
            right: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .header h1 {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header h1 i {
            color: var(--gold);
            background: linear-gradient(45deg, var(--gold), #ffd700);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 36px;
        }

        /* Back Button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, var(--primary-blue), var(--light-blue));
            color: var(--white);
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: var(--shadow);
            border: 2px solid transparent;
        }

        .back-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--gold);
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 20px;
            padding: 25px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border: 1px solid var(--medium-gray);
        }

        .stat-card::before {
            content: "";
            position: absolute;
            top: 0;
            right: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(to bottom, var(--gold), var(--primary-blue));
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card:nth-child(1):hover {
            border-color: var(--light-blue);
        }

        .stat-card:nth-child(2):hover {
            border-color: var(--success);
        }

        .stat-card:nth-child(3):hover {
            border-color: var(--warning);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 28px;
            background: linear-gradient(135deg, var(--light-blue), var(--primary-blue));
            color: var(--white);
        }

        .stat-card:nth-child(2) .stat-icon {
            background: linear-gradient(135deg, var(--success), #0d9c6b);
        }

        .stat-card:nth-child(3) .stat-icon {
            background: linear-gradient(135deg, var(--warning), #d97706);
        }

        .stat-number {
            font-size: 36px;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 16px;
            color: var(--dark-gray);
            font-weight: 500;
        }

        /* Form Card */
        .form-card {
            background: var(--white);
            border-radius: 25px;
            padding: 35px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
            border: 1px solid var(--medium-gray);
            position: relative;
        }

        .form-card::before {
            content: "";
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--gold), var(--primary-blue));
            border-radius: 25px 25px 0 0;
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--primary-blue);
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: 700;
        }

        .section-title i {
            color: var(--gold);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 0;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--primary-blue);
            font-size: 15px;
        }

        label i {
            color: var(--gold);
            margin-left: 8px;
        }

        input, textarea, select {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--medium-gray);
            border-radius: 12px;
            font-size: 16px;
            transition: var(--transition);
            background: var(--light-gray);
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--light-blue);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
        }

        textarea {
            min-height: 150px;
            resize: vertical;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: var(--shadow);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--light-blue));
            color: var(--white);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            background: linear-gradient(135deg, var(--dark-blue), var(--primary-blue));
        }

        .btn-edit {
            background: linear-gradient(135deg, var(--gold), #ffd700);
            color: var(--primary-blue);
        }

        .btn-edit:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            background: linear-gradient(135deg, #c19b2e, var(--gold));
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #fbbf24);
            color: var(--white);
        }

        .btn-warning:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            background: linear-gradient(135deg, #d97706, var(--warning));
        }

        /* Tables */
        .table-container {
            background: var(--white);
            border-radius: 25px;
            padding: 35px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
            border: 1px solid var(--medium-gray);
            overflow: hidden;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .table-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .table-responsive {
            overflow-x: auto;
            border-radius: 15px;
            border: 1px solid var(--medium-gray);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        thead {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
        }

        th {
            padding: 20px;
            text-align: right;
            color: var(--white);
            font-weight: 600;
            font-size: 16px;
            border-left: 1px solid rgba(255, 255, 255, 0.1);
        }

        th:first-child {
            border-left: none;
        }

        tbody tr {
            border-bottom: 1px solid var(--medium-gray);
            transition: var(--transition);
        }

        tbody tr:hover {
            background-color: rgba(59, 130, 246, 0.05);
        }

        td {
            padding: 18px 20px;
            text-align: right;
            color: var(--dark-gray);
        }

        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            text-align: center;
            min-width: 120px;
        }

        .status-en_attente {
            background-color: rgba(245, 158, 11, 0.15);
            color: var(--warning);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }

        .status-accepte, .status-valide {
            background-color: rgba(16, 185, 129, 0.15);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .status-refuse {
            background-color: rgba(239, 68, 68, 0.15);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .action-btn {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: var(--transition);
            border: 2px solid transparent;
        }

        .btn-edit-sm {
            background: rgba(212, 175, 55, 0.15);
            color: var(--primary-blue);
        }

        .btn-edit-sm:hover {
            background: var(--gold);
            color: var(--white);
            border-color: var(--gold);
        }

        .btn-delete-sm {
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger);
        }

        .btn-delete-sm:hover {
            background: var(--danger);
            color: var(--white);
            border-color: var(--danger);
        }

        .btn-accept-sm {
            background: rgba(16, 185, 129, 0.15);
            color: var(--success);
        }

        .btn-accept-sm:hover {
            background: var(--success);
            color: var(--white);
            border-color: var(--success);
        }

        .btn-reject-sm {
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger);
        }

        .btn-reject-sm:hover {
            background: var(--danger);
            color: var(--white);
            border-color: var(--danger);
        }

        /* Alerts */
        .alert {
            padding: 20px 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 15px;
            border-right: 5px solid;
            box-shadow: var(--shadow);
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.05));
            color: var(--success);
            border-color: var(--success);
        }

        .alert-error {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.05));
            color: var(--danger);
            border-color: var(--danger);
        }

        /* No Data */
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: var(--dark-gray);
        }

        .no-data i {
            font-size: 70px;
            margin-bottom: 20px;
            color: var(--medium-gray);
            opacity: 0.7;
        }

        .no-data p {
            font-size: 18px;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 20px;
            }
            
            .stats-container {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 15px;
            }
            
            .header h1 {
                font-size: 26px;
            }
            
            .form-card, .table-container {
                padding: 25px;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 8px;
            }
        }

        /* Floating Elements */
        .floating-icon {
            position: fixed;
            font-size: 24px;
            opacity: 0.1;
            color: var(--gold);
            z-index: -1;
        }

        .floating-icon:nth-child(1) {
            top: 10%;
            right: 5%;
        }

        .floating-icon:nth-child(2) {
            bottom: 20%;
            left: 5%;
        }

        .floating-icon:nth-child(3) {
            top: 30%;
            left: 10%;
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
    </style>
</head>
<body>
    <!-- Floating Decorations -->
    <div class="floating-icon"><i class="fas fa-calendar-star"></i></div>
    <div class="floating-icon"><i class="fas fa-users-crown"></i></div>
    <div class="floating-icon"><i class="fas fa-chart-line"></i></div>

    <div class="container">
        <!-- Header -->
        <div class="header fade-in">
            <h1><i class="fas fa-calendar-alt"></i> Gestion des participants et des evenements </h1>
            <a href="../DASHBOARD/president_dashboard.php" class="back-btn">
                <i class="fas fa-arrow-right"></i> Retour au DASHBOARD
            </a>
        </div>

        <!-- Alerts -->
        <?php if($success): ?>
        <div class="alert alert-success fade-in">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <?php if($error): ?>
        <div class="alert alert-error fade-in">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-container fade-in">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-number"><?php echo $total_events; ?></div>
                <div class="stat-label">Total des evenements </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?php echo $total_participations; ?></div>
                <div class="stat-label">Total des participations</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?php echo $pending_participations; ?></div>
                <div class="stat-label">participation en attente </div>
            </div>
        </div>

        <!-- Add/Edit Event Form -->
        <div class="form-card fade-in">
            <h2 class="section-title"><i class="fas fa-plus-circle"></i> Ajouter/Modifier un evenement</h2>
            <form method="POST" id="eventForm">
                <input type="hidden" name="id" id="event_id">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="titre"><i class="fas fa-heading"></i>Titre de evenements </label>
                        <input type="text" name="titre" id="titre" placeholder="Saisissez le titre de l'événement " required>
                    </div>
                    <div class="form-group">
                        <label for="date_event"><i class="fas fa-calendar-day"></i> date et heure de l'événement</label>
                        <input type="datetime-local" name="date_event" id="date_event" required>
                    </div>
                    <div class="form-group">
                        <label for="salle"><i class="fas fa-door-open"></i> SAlle</label>
                        <select name="id_salle" id="salle" required>
                            <option value="">choisir la salle</option>
                            <?php foreach($salles as $salle): ?>
                                <option value="<?= $salle['id'] ?>"><?= htmlspecialchars($salle['nom']) ?> (<?= $salle['capacite'] ?> مقاعد)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="description"><i class="fas fa-align-left"></i> Description de l'événement</label>
                    <textarea name="description" id="description" placeholder="Veuillez saisir une description détaillée de l'événement."></textarea>
                </div>
                <div class="btn-group">
                    <button type="submit" name="add" id="btn_add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouterl'événement
                    </button>
                    <button type="submit" name="edit" id="btn_edit" class="btn btn-edit" style="display:none;">
                        <i class="fas fa-edit"></i> modifier l'événement
                    </button>
                    <button type="button" onclick="resetForm()" class="btn btn-warning">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </button>
                </div>
            </form>
        </div>

        <!-- Events Table -->
        <div class="table-container fade-in">
            <div class="table-header">
                <h2 class="table-title"><i class="fas fa-calendar-week"></i>liste des evenemets </h2>
                <span class="stat-label">Voir<?php echo $total_events; ?> evenement</span>
            </div>
            
            <?php if(empty($events)): ?>
            <div class="no-data">
                <i class="fas fa-calendar-times"></i>
                <p>Aucun événement n'est actuellement programmé. Commencez par ajouter un nouvel événement.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                            <th>Titre</th>
                            <th>date</th>
                            <th>salle</th>
                            <th>statut</th>
                            <th>Procédures</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($events as $e): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($e['titre']) ?></strong></td>
                            <td><?= $e['date_event'] ?></td>
                            <td><?= htmlspecialchars($e['nom_salle']) ?> <small>(<?= $e['capacite'] ?> sièges)</small></td>
                            <td>
                                <span class="status-badge status-<?= $e['statut'] ?>">
                                    <?php
                                    if ($e['statut'] == 'en_attente') echo "⏳ en attente";
                                    elseif ($e['statut'] == 'valide') echo "✅ valide";
                                    else echo "❌ non valide";
                                    ?>
                                </span>
                            </td>
                            <td>
                                <?php if($e['statut']=='en_attente'): ?>
                                <div class="action-buttons">
                                    <a href="#" onclick="editEvent(<?= $e['id'] ?>,'<?= addslashes($e['titre']) ?>','<?= addslashes($e['description']) ?>','<?= $e['date_event'] ?>',<?= $e['id_salle'] ?>)" class="action-btn btn-edit-sm">
                                        <i class="fas fa-edit"></i> modifier
                                    </a>
                                    <a href="?delete=<?= $e['id'] ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet événement ?')" class="action-btn btn-delete-sm">
                                        <i class="fas fa-trash"></i> supprimer
                                    </a>
                                </div>
                                <?php else: ?>
                                <span class="stat-label">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- Participants Table -->
        <div class="table-container fade-in">
            <div class="table-header">
                <h2 class="table-title"><i class="fas fa-users"></i> les participants des evenements </h2>
                <span class="stat-label">عرض <?php echo $total_participations; ?> participation</span>
            </div>
            
            <?php if(empty($participations)): ?>
            <div class="no-data">
                <i class="fas fa-user-slash"></i>
                <p>Aucun message n'a été publié pour le moment</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>id</th>
                            <th>nom</th>
                            <th>Titre</th>
                            <t>adresse email</th>
                            <h>evenement</th>
                            <th>Date de participation</th>
                            <th>Statut</th>
                            <th>Procédures</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($participations as $p): ?>
                        <tr>
                            <td>#<?= $p['id'] ?></td>
                            <td><?= htmlspecialchars($p['nom']) ?></td>
                            <td><?= htmlspecialchars($p['prenom']) ?></td>
                            <td><?= htmlspecialchars($p['email']) ?></td>
                            <td><?= htmlspecialchars($p['evenement']) ?></td>
                            <td><?= $p['date_participation'] ?></td>
                            <td>
                                <span class="status-badge status-<?= $p['statut'] ?>">
                                    <?= $p['statut'] ?>
                                </span>
                            </td>
                            <td>
                                <?php if($p['statut']=='en_attente'): ?>
                                <div class="action-buttons">
                                    <a class="action-btn btn-accept-sm" href="?valider=<?= $p['id'] ?>" onclick="return confirm('Souhaitez-vous accepter cette participation ?')">
                                        <i class="fas fa-check"></i> accepter
                                    </a>
                                    <a class="action-btn btn-reject-sm" href="?refuser=<?= $p['id'] ?>" onclick="return confirm('Souhaitez-vous refuser cette participation ?')">
                                        <i class="fas fa-times"></i> refuser
                                    </a>
                                </div>
                                <?php else: ?>
                                <span class="stat-label">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function editEvent(id, titre, description, date_event, id_salle){
            document.getElementById('event_id').value = id;
            document.getElementById('titre').value = titre;
            document.getElementById('description').value = description;
            document.getElementById('date_event').value = date_event.replace(' ', 'T');
            document.getElementById('salle').value = id_salle;
            document.getElementById('btn_add').style.display = 'none';
            document.getElementById('btn_edit').style.display = 'flex';
            
            // Scroll to form
            document.querySelector('.form-card').scrollIntoView({ behavior: 'smooth' });
        }
        
        function resetForm(){
            document.getElementById('eventForm').reset();
            document.getElementById('event_id').value = '';
            document.getElementById('btn_add').style.display = 'flex';
            document.getElementById('btn_edit').style.display = 'none';
        }
        
        // Add fade-in animation to elements as they appear
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.fade-in');
            elements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>