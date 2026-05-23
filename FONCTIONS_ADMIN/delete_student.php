<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../connexion/admin_login.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Vérifier si l'étudiant existe et récupérer ses infos
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=? AND role='etudiant'");
$stmt->execute([$id]);
$student = $stmt->fetch();

if(!$student){
    header("Location: gestion_users.php");
    exit();
}

// Supprimer l'étudiant
if(isset($_POST['confirmer'])) {
    // أولاً نمحي جميع التسجيلات ديال الطالب ف inscriptions_club
    $pdo->prepare("DELETE FROM inscriptions_club WHERE etudiant_id=?")->execute([$id]);
    
    // دابا نمحي الطالب من جدول users
    $pdo->prepare("DELETE FROM users WHERE id=? AND role='etudiant'")->execute([$id]);
    
    $_SESSION['success_message'] = "✅ Étudiant supprimé avec succès";
    header("Location: gestion_users.php");
    exit();
}

// Annuler la suppression
if(isset($_POST['annuler'])) {
    header("Location: gestion_users.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🗑️ Supprimer Étudiant | ParaScolaire</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --danger: #ef4444;
        --danger-light: #f87171;
        --warning: #f59e0b;
        --success: #10b981;
        --dark: #1e293b;
        --light: #f8fafc;
        --gray: #64748b;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }

    .container {
        width: 100%;
        max-width: 500px;
    }

    .warning-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 20px 40px rgba(239, 68, 68, 0.15);
        overflow: hidden;
        border: 3px solid var(--danger);
        animation: pulse 2s infinite;
    }

    .card-header {
        background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%);
        color: white;
        padding: 30px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .card-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M40 0c22.091 0 40 17.909 40 40S62.091 80 40 80 0 62.091 0 40 17.909 0 40 0zm0 10c-16.542 0-30 13.458-30 30s13.458 30 30 30 30-13.458 30-30-13.458-30-30-30zm-5 45l5-25 5 25-10 0zm0 10v10h10V65h-10z' fill='%23ffffff' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E");
    }

    .header-content {
        position: relative;
        z-index: 1;
    }

    .warning-icon {
        font-size: 60px;
        margin-bottom: 20px;
        display: block;
        animation: shake 0.5s ease-in-out infinite alternate;
    }

    .card-header h1 {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .card-header p {
        color: rgba(255, 255, 255, 0.9);
        font-size: 15px;
        line-height: 1.5;
    }

    .card-body {
        padding: 40px;
    }

    .student-info {
        background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
        border: 2px solid #f59e0b;
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 30px;
        text-align: center;
    }

    .student-avatar {
        width: 70px;
        height: 70px;
        background: linear-gradient(135deg, var(--danger) 0%, var(--danger-light) 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
        font-weight: bold;
        margin: 0 auto 15px;
    }

    .student-name {
        font-size: 20px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 5px;
    }

    .student-details {
        display: flex;
        justify-content: center;
        gap: 20px;
        flex-wrap: wrap;
        margin-top: 15px;
    }

    .detail-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
    }

    .detail-label {
        font-size: 12px;
        color: #64748b;
        font-weight: 500;
    }

    .detail-value {
        font-size: 14px;
        font-weight: 600;
        color: var(--dark);
    }

    .warning-message {
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        border: 2px solid #fca5a5;
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 30px;
    }

    .warning-title {
        font-size: 18px;
        font-weight: 700;
        color: var(--danger);
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .warning-list {
        list-style: none;
        padding-left: 10px;
    }

    .warning-list li {
        padding: 8px 0;
        color: #7f1d1d;
        font-size: 14px;
        display: flex;
        align-items: flex-start;
        gap: 10px;
    }

    .warning-list li i {
        color: var(--danger);
        font-size: 16px;
        margin-top: 2px;
    }

    .buttons-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-top: 30px;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 16px 25px;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        width: 100%;
    }

    .btn-danger {
        background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%);
        color: white;
    }

    .btn-danger:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(239, 68, 68, 0.3);
        background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
    }

    .btn-secondary {
        background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
        color: white;
    }

    .btn-secondary:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(107, 114, 128, 0.3);
        background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
    }

    .footer-note {
        text-align: center;
        margin-top: 25px;
        color: #64748b;
        font-size: 13px;
        padding: 15px;
        border-top: 1px solid #e2e8f0;
    }

    @keyframes pulse {
        0%, 100% {
            box-shadow: 0 20px 40px rgba(239, 68, 68, 0.15);
        }
        50% {
            box-shadow: 0 20px 40px rgba(239, 68, 68, 0.25);
        }
    }

    @keyframes shake {
        from {
            transform: rotate(-5deg);
        }
        to {
            transform: rotate(5deg);
        }
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .warning-card {
        animation: slideIn 0.5s ease;
    }

    @media (max-width: 600px) {
        .container {
            max-width: 100%;
        }
        
        .card-body {
            padding: 30px 20px;
        }
        
        .buttons-grid {
            grid-template-columns: 1fr;
        }
        
        .card-header {
            padding: 25px 20px;
        }
        
        .card-header h1 {
            font-size: 24px;
        }
        
        .warning-icon {
            font-size: 50px;
        }
    }
</style>
</head>
<body>
    <div class="container">
        <div class="warning-card">
            <!-- Header -->
            <div class="card-header">
                <div class="header-content">
                    <i class="fas fa-exclamation-triangle warning-icon"></i>
                    <h1>Supprimer un Étudiant</h1>
                    <p>Cette action est irréversible. Veuillez confirmer avec prudence.</p>
                </div>
            </div>

            <!-- Body -->
            <div class="card-body">
                <!-- Student Information -->
                <div class="student-info">
                    <div class="student-avatar">
                        <?= strtoupper(substr($student['prenom'], 0, 1) . substr($student['nom'], 0, 1)) ?>
                    </div>
                    <div class="student-name">
                        <?= htmlspecialchars($student['prenom'] . ' ' . $student['nom']) ?>
                    </div>
                    <div class="student-details">
                        <div class="detail-item">
                            <div class="detail-label">ID Étudiant</div>
                            <div class="detail-value">#<?= $student['id'] ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Email</div>
                            <div class="detail-value"><?= htmlspecialchars($student['email']) ?></div>
                        </div>
                        <?php if($student['filiere']): ?>
                        <div class="detail-item">
                            <div class="detail-label">Filière</div>
                            <div class="detail-value"><?= htmlspecialchars($student['filiere']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Warning Message -->
                <div class="warning-message">
                    <div class="warning-title">
                        <i class="fas fa-radiation"></i>
                        Attention ! Cette action va supprimer :
                    </div>
                    <ul class="warning-list">
                        <li>
                            <i class="fas fa-user-times"></i>
                            L'étudiant du système
                        </li>
                        <li>
                            <i class="fas fa-clipboard-list"></i>
                            Toutes ses inscriptions aux clubs
                        </li>
                        <li>
                            <i class="fas fa-history"></i>
                            Toutes ses données et historique
                        </li>
                        <li>
                            <i class="fas fa-undo"></i>
                            Cette action est irréversible
                        </li>
                    </ul>
                </div>

                <!-- Confirmation Form -->
                <form method="POST">
                    <div class="buttons-grid">
                        <button type="submit" 
                                name="confirmer"
                                class="btn btn-danger"
                                onclick="return confirmFinal()">
                            <i class="fas fa-trash"></i>
                            Confirmer la suppression
                        </button>

                        <button type="submit" 
                                name="annuler"
                                class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Annuler et retourner
                        </button>
                    </div>
                </form>

                <!-- Footer Note -->
                <div class="footer-note">
                    <i class="fas fa-shield-alt"></i>
                    Action sécurisée • Requiert confirmation explicite
                </div>
            </div>
        </div>
    </div>

    <script>
        function confirmFinal() {
            const studentName = "<?= addslashes($student['prenom'] . ' ' . $student['nom']) ?>";
            const message = `Êtes-vous ABSOLUMENT SÛR de vouloir supprimer "${studentName}" ?\n\nCette action est IRREVERSIBLE et supprimera toutes les données de cet étudiant.`;
            
            return confirm(message);
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Effets sur les boutons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });
                
                btn.addEventListener('mouseleave', function() {
                    if (!this.classList.contains('hover')) {
                        this.style.transform = 'translateY(0)';
                    }
                });
            });

            // Raccourci clavier : Échap pour annuler
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.location.href = 'gestion_users.php';
                }
                
                // Bloquer F5 pour éviter les rechargements accidentels
                if (e.key === 'F5') {
                    e.preventDefault();
                    alert('Veuillez confirmer ou annuler la suppression avant de recharger.');
                }
            });

            // Empêcher le retour en arrière
            history.pushState(null, null, location.href);
            window.onpopstate = function(event) {
                history.go(1);
            };

            // Animation d'entrée pour les éléments
            const elements = document.querySelectorAll('.student-info, .warning-message');
            elements.forEach((el, index) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                
                setTimeout(() => {
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, 300 + (index * 200));
            });
        });
    </script>
</body>
</html>