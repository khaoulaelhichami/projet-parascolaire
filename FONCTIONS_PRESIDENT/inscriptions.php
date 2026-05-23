<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'president') {
    header("Location: ../connexion/president_login.php");
    exit();
}

// ===== جلب clubs_id ديال الرئيس الحالي =====
$stmt = $pdo->prepare("SELECT clubs_id FROM users WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || empty($user['clubs_id'])) {
    die("❌ خطأ: النادي ديال الرئيس غير معرف. المرجو التواصل مع الإدارة");
}

$clubs_id = $user['clubs_id'];
$success = $error = "";

// ================== VALIDER ==================
if (isset($_GET['valider'])) {
    $id = (int)$_GET['valider'];
    $stmt = $pdo->prepare("UPDATE inscriptions_club SET statut='accepte' WHERE id=? AND club_id=?");
    if ($stmt->execute([$id, $clubs_id])) {
        $insc = $pdo->prepare("SELECT * FROM inscriptions_club WHERE id=? AND club_id=?");
        $insc->execute([$id, $clubs_id]);
        $row = $insc->fetch();
        if ($row) {
            $etudiant_id = $row['etudiant_id'];
            $stmt2 = $pdo->prepare("SELECT * FROM users WHERE id=?");
            $stmt2->execute([$etudiant_id]);
            $user_info = $stmt2->fetch();
            if ($user_info) {
                $check = $pdo->prepare("SELECT * FROM membres WHERE email=?");
                $check->execute([$user_info['email']]);
                if ($check->rowCount() == 0) {
                    $insert = $pdo->prepare("INSERT INTO membres (nom, prenom, email) VALUES (?, ?, ?)");
                    $insert->execute([$user_info['nom'], $user_info['prenom'], $user_info['email']]);
                }
            }
        }
        $success = "✅ Inscription validée et ajoutée aux membres";
    } else {
        $error = "❌ Erreur lors de la validation";
    }
}

// ================== REFUSER ==================
if (isset($_GET['refuser'])) {
    $id = (int)$_GET['refuser'];
    $stmt = $pdo->prepare("UPDATE inscriptions_club SET statut='refuse' WHERE id=? AND club_id=?");
    if ($stmt->execute([$id, $clubs_id])) {
        $success = "✅ Inscription refusée";
    } else {
        $error = "❌ Erreur lors du refus";
    }
}

// ================== LISTER LES INSCRIPTIONS ==================
$inscriptions_stmt = $pdo->prepare("
    SELECT ic.id, u.nom, u.prenom, u.email, c.nom AS club_nom, ic.date_inscription, ic.statut
    FROM inscriptions_club ic
    JOIN users u ON ic.etudiant_id = u.id
    JOIN clubs c ON ic.club_id = c.id
    WHERE ic.club_id=?
    ORDER BY ic.date_inscription DESC
");
$inscriptions_stmt->execute([$clubs_id]);
$inscriptions = $inscriptions_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Valider / Refuser les inscriptions</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            border: 1px solid #eaeaea;
        }
        
        .header {
            background-color: #253925;
            color: #ffffff;
            padding: 25px 30px;
            border-bottom: 4px solid #3a5a3a;
        }
        
        .header h2 {
            font-size: 24px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .header h2:before {
            content: "📋";
            font-size: 28px;
        }
        
        .content {
            padding: 30px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }
        
        .error {
            background-color: #ffebee;
            color: #c62828;
            border-left: 4px solid #f44336;
        }
        
        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        
        thead {
            background-color: #253925;
        }
        
        th {
            padding: 18px 15px;
            text-align: left;
            color: #ffffff;
            font-weight: 600;
            font-size: 15px;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        th:last-child {
            border-right: none;
        }
        
        tbody tr {
            border-bottom: 1px solid #f0f0f0;
            transition: background-color 0.2s;
        }
        
        tbody tr:hover {
            background-color: #f9f9f9;
        }
        
        tbody tr:nth-child(even) {
            background-color: #fafafa;
        }
        
        tbody tr:nth-child(even):hover {
            background-color: #f5f5f5;
        }
        
        td {
            padding: 16px 15px;
            color: #444;
            font-size: 14.5px;
        }
        
        .statut {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            display: inline-block;
        }
        
        .statut-en_attente {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .statut-accepte {
            background-color: #d4edda;
            color: #155724;
        }
        
        .statut-refuse {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .actions {
            display: flex;
            gap: 8px;
        }
        
        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            cursor: pointer;
            border: none;
            text-align: center;
        }
        
        .btn-valider {
            background-color: #4caf50;
            color: white;
        }
        
        .btn-valider:hover {
            background-color: #3d8b40;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(76, 175, 80, 0.2);
        }
        
        .btn-refuser {
            background-color: #f44336;
            color: white;
        }
        
        .btn-refuser:hover {
            background-color: #d32f2f;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(244, 67, 54, 0.2);
        }
        
        .btn-disabled {
            color: #999;
            background-color: #f5f5f5;
            cursor: default;
        }
        
        .btn-disabled:hover {
            transform: none;
            box-shadow: none;
        }
        
        .footer {
            padding: 25px 30px;
            border-top: 1px solid #eaeaea;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #fafafa;
        }
        
        .back-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background-color: #253925;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .back-btn:hover {
            background-color: #3a5a3a;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 57, 37, 0.2);
        }
        
        .info-box {
            background-color: #e8f4f8;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 25px;
            border-left: 4px solid #2196f3;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .info-box i {
            font-size: 20px;
        }
        
        @media (max-width: 768px) {
            .container {
                border-radius: 8px;
            }
            
            .header, .content, .footer {
                padding: 20px;
            }
            
            .header h2 {
                font-size: 20px;
            }
            
            .actions {
                flex-direction: column;
                gap: 6px;
            }
            
            .btn {
                padding: 7px 12px;
                font-size: 12.5px;
            }
            
            .footer {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Valider / Refuser les inscriptions</h2>
        </div>
        
        <div class="content">
            <?php if($success): ?>
                <div class="alert success">
                    <span>✅</span> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert error">
                    <span>❌</span> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="info-box">
                <span>ℹ️</span>
                <div>Vous pouvez valider ou refuser les inscriptions en attente pour votre club. Une fois validée, l'étudiant sera automatiquement ajouté à la liste des membres.</div>
            </div>
            
            <?php if(count($inscriptions) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Prénom</th>
                                <th>Email</th>
                                <th>Club</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($inscriptions as $insc): ?>
                                <tr>
                                    <td><?= $insc['id'] ?></td>
                                    <td><?= htmlspecialchars($insc['nom'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($insc['prenom'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($insc['email'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($insc['club_nom'] ?? '') ?></td>
                                    <td><?= date('d/m/Y', strtotime($insc['date_inscription'])) ?></td>
                                    <td>
                                        <span class="statut statut-<?= $insc['statut'] ?>">
                                            <?php 
                                                $statutText = [
                                                    'en_attente' => 'En attente',
                                                    'accepte' => 'Accepté',
                                                    'refuse' => 'Refusé'
                                                ];
                                                echo $statutText[$insc['statut']] ?? $insc['statut'];
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <?php if($insc['statut'] == 'en_attente'): ?>
                                                <a class="btn btn-valider" href="?valider=<?= $insc['id'] ?>" onclick="return confirm('Êtes-vous sûr de vouloir valider cette inscription ?')">
                                                    Valider
                                                </a>
                                                <a class="btn btn-refuser" href="?refuser=<?= $insc['id'] ?>" onclick="return confirm('Êtes-vous sûr de vouloir refuser cette inscription ?')">
                                                    Refuser
                                                </a>
                                            <?php else: ?>
                                                <span class="btn btn-disabled">Traité</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px 20px; background-color: #fafafa; border-radius: 8px;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📭</div>
                    <h3 style="color: #666; margin-bottom: 10px;">Aucune inscription trouvée</h3>
                    <p style="color: #888;">Il n'y a actuellement aucune inscription à traiter pour votre club.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <a href="../DASHBOARD/president_dashboard.php" class="back-btn">
                <span>⬅️</span> Retour au Dashboard
            </a>
            <div style="color: #666; font-size: 14px;">
                <strong><?= count($inscriptions) ?></strong> inscription(s) au total
            </div>
        </div>
    </div>
    
    <script>
        // Confirmation pour les actions
        document.querySelectorAll('.btn-valider, .btn-refuser').forEach(button => {
            button.addEventListener('click', function(e) {
                const action = this.classList.contains('btn-valider') ? 'valider' : 'refuser';
                const message = action === 'valider' 
                    ? 'Êtes-vous sûr de vouloir valider cette inscription ?' 
                    : 'Êtes-vous sûr de vouloir refuser cette inscription ?';
                
                if (!confirm(message)) {
                    e.preventDefault();
                }
            });
        });
        
        // Animation pour les alertes
        document.querySelectorAll('.alert').forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '1';
                alert.style.transform = 'translateY(0)';
            }, 100);
            
            // Auto-hide success messages after 5 seconds
            if (alert.classList.contains('success')) {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        if (alert.parentNode) alert.parentNode.removeChild(alert);
                    }, 500);
                }, 5000);
            }
        });
    </script>
</body>
</html>