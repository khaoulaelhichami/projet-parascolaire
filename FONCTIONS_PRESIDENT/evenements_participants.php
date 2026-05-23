<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'president') {
    header("Location: ../connexion/president_login.php");
    exit();
}

$success = $error = "";

// ================== VALIDER ==================
if (isset($_GET['valider'])) {
    $id = (int)$_GET['valider'];
    $stmt = $pdo->prepare("UPDATE participations SET statut='valide' WHERE id=?");
    if ($stmt->execute([$id])) {
        $success = "✅participation acceptee";
    } else {
        $error = "❌ Erreur lors de l'acceptation de la participation ";
    }
}

// ================== REFUSER ==================
if (isset($_GET['refuser'])) {
    $id = (int)$_GET['refuser'];
    $stmt = $pdo->prepare("UPDATE participations SET statut='refuse' WHERE id=?");
    if ($stmt->execute([$id])) {
        $success = "❌participation refusee";
    } else {
        $error = "❌ Erreur lors de l'acceptation de la participation ";
    }
}

// ================== جلب المشاركين لكل الأحداث ديال الرئيس ==================
$participations = $pdo->prepare("
    SELECT p.id, u.nom, u.prenom, u.email, e.titre AS evenement, p.date_participation, p.statut
    FROM participations p
    JOIN users u ON p.etudiant_id = u.id
    JOIN evenements e ON p.evenement_id = e.id
    WHERE e.id_president = ?
    ORDER BY e.date_event ASC, p.date_participation DESC
");
$participations->execute([$_SESSION['user_id']]);
$participations = $participations->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📋 المشاركين في الأحداث</title>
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
            direction: rtl;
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
            justify-content: right;
        }
        
        .success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border-right: 4px solid #4caf50;
            border-left: none;
        }
        
        .error {
            background-color: #ffebee;
            color: #c62828;
            border-right: 4px solid #f44336;
            border-left: none;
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
            text-align: right;
            color: #ffffff;
            font-weight: 600;
            font-size: 15px;
            border-left: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        th:first-child {
            border-left: none;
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
            text-align: right;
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
        
        .statut-valide {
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
            justify-content: flex-end;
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
            direction: rtl;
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
            border-right: 4px solid #2196f3;
            border-left: none;
            display: flex;
            align-items: center;
            gap: 12px;
            justify-content: right;
        }
        
        .info-box i {
            font-size: 20px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background-color: #fafafa;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .empty-state h3 {
            color: #666;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #888;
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
                flex-direction: column-reverse;
                gap: 15px;
                align-items: stretch;
            }
            
            .back-btn {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Les participants des evenements </h2>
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
                <div>Vous pouvez accepter ou refuser la participation des étudiants à vos événements. Les étudiants seront informés de toute modification concernant leur statut de participation.</div>
            </div>
            
            <?php if(count($participations) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Evenement</th>
                                <th>Date de participation </th>
                                <th>Adresse Email</th>
                                <th>nom</th>
                                <th>prenom</th>
                                <th>statut</th>
                                <th>Procédures</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($participations as $p): ?>
                                <tr>
                                    <td><?= $p['id'] ?></td>
                                    <td><?= htmlspecialchars($p['evenement']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($p['date_participation'])) ?></td>
                                    <td><?= htmlspecialchars($p['email']) ?></td>
                                    <td><?= htmlspecialchars($p['prenom']) ?></td>
                                    <td><?= htmlspecialchars($p['nom']) ?></td>
                                    <td>
                                        <span class="statut statut-<?= $p['statut'] ?>">
                                            <?php 
                                                $statutText = [
                                                    'en_attente' => 'en attente',
                                                    'valide' => 'valide',
                                                    'refuse' => 'refuse'
                                                ];
                                                echo $statutText[$p['statut']] ?? $p['statut'];
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <?php if($p['statut'] == 'en_attente'): ?>
                                                <a class="btn btn-valider" href="?valider=<?= $p['id'] ?>" onclick="return confirm('هل تريد الموافقة على هذه المشاركة؟')">
                                                    ✔ valide
                                                </a>
                                                <a class="btn btn-refuser" href="?refuser=<?= $p['id'] ?>" onclick="return confirm('هل تريد رفض هذه المشاركة؟')">
                                                    ✖refuse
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
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h3>Aucun participant pour le moment.</h3>
                    <p>Aucun étudiant n'est actuellement inscrit à vos événements.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <a href="../DASHBOARD/president_dashboard.php" class="back-btn">
                <span>⬅️</span> Retour au DASHBOARD
            </a>
            <div style="color: #666; font-size: 14px; text-align: left;">
                <strong><?= count($participations) ?></strong> Total des participants 
            </div>
        </div>
    </div>
    
    <script>
        // Confirmation pour les actions
        document.querySelectorAll('.btn-valider, .btn-refuser').forEach(button => {
            button.addEventListener('click', function(e) {
                const action = this.classList.contains('btn-valider') ? 'valider' : 'refuser';
                const message = action === 'valider' 
                    ? 'Souhaitez-vous approuver cette participation  ?' 
                    : 'Souhaitez-vous refuser cette participation ?';
                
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