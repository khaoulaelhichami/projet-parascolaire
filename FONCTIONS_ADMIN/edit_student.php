<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../connexion/admin_login.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = "";

// جلب بيانات الطالب
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=? AND role='etudiant'");
$stmt->execute([$id]);
$student = $stmt->fetch();

if(!$student){
    header("Location: gestion_users.php");
    exit();
}

// جلب معلومات النادي إذا كان الطالب منضم لنادي
$club_info = null;
if ($student['clubs_id']) {
    $club_stmt = $pdo->prepare("SELECT nom FROM clubs WHERE id = ?");
    $club_stmt->execute([$student['clubs_id']]);
    $club_info = $club_stmt->fetch();
}

if(isset($_POST['modifier'])){
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $filiere = trim($_POST['filiere']);

    $stmt = $pdo->prepare("UPDATE users SET nom=?, prenom=?, email=?, filiere=? WHERE id=? AND role='etudiant'");
    $stmt->execute([$nom, $prenom, $email, $filiere, $id]);
    
    $_SESSION['success_message'] = "✅ Étudiant modifié avec succès";
    header("Location: gestion_users.php");
    exit();
}

// جلب قائمة الأندية
$clubs = $pdo->query("SELECT id, nom FROM clubs ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>✏️ Modifier Étudiant | ParaScolaire</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --primary: #4f46e5;
        --primary-light: #6366f1;
        --secondary: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --dark: #1e293b;
        --light: #f8fafc;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }

    .container {
        width: 100%;
        max-width: 600px;
    }

    .card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .card-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
        padding: 30px;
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
        background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M50 50c0-5.523 4.477-10 10-10s10 4.477 10 10-4.477 10-10 10-10-4.477-10-10zm-30 0c0-5.523 4.477-10 10-10s10 4.477 10 10-4.477 10-10 10-10-4.477-10-10zM0 50c0-5.523 4.477-10 10-10s10 4.477 10 10-4.477 10-10 10-10-4.477-10-10z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }

    .header-content {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .student-avatar {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, var(--secondary) 0%, #059669 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 28px;
        font-weight: bold;
        flex-shrink: 0;
    }

    .header-text h1 {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .header-text p {
        color: rgba(255, 255, 255, 0.9);
        font-size: 14px;
    }

    .student-id {
        background: rgba(255, 255, 255, 0.2);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 13px;
        margin-top: 8px;
        display: inline-block;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .card-body {
        padding: 40px;
    }

    .student-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
        background: var(--light);
        padding: 20px;
        border-radius: 15px;
        border: 2px solid #e2e8f0;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .info-label {
        font-size: 13px;
        color: #64748b;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .info-label i {
        color: var(--primary);
    }

    .info-value {
        font-size: 15px;
        font-weight: 600;
        color: var(--dark);
    }

    .form-group {
        margin-bottom: 25px;
    }

    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--dark);
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-label i {
        color: var(--primary);
        font-size: 16px;
    }

    .form-input {
        width: 100%;
        padding: 15px 20px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        font-size: 15px;
        color: var(--dark);
        transition: all 0.3s ease;
        background: #f8fafc;
    }

    .form-input:focus {
        outline: none;
        border-color: var(--primary);
        background: white;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        transform: translateY(-2px);
    }

    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 15px 25px;
        border: none;
        border-radius: 12px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        width: 100%;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
    }

    .btn-secondary {
        background: var(--light);
        color: #64748b;
        border: 2px solid #e2e8f0;
    }

    .btn-secondary:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
        transform: translateY(-2px);
    }

    .btn-danger {
        background: linear-gradient(135deg, var(--danger) 0%, #dc2626 100%);
        color: white;
        margin-top: 15px;
    }

    .btn-danger:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(239, 68, 68, 0.3);
    }

    .buttons-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-top: 30px;
    }

    @media (max-width: 600px) {
        .container {
            max-width: 100%;
        }
        
        .card-body {
            padding: 30px 20px;
        }
        
        .form-grid {
            grid-template-columns: 1fr;
        }
        
        .buttons-grid {
            grid-template-columns: 1fr;
        }
        
        .header-content {
            flex-direction: column;
            text-align: center;
        }
        
        .student-avatar {
            width: 70px;
            height: 70px;
            font-size: 24px;
        }
        
        .header-text h1 {
            font-size: 20px;
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .card {
        animation: fadeIn 0.5s ease;
    }
</style>
</head>
<body>
    <div class="container">
        <div class="card">
            <!-- Header -->
            <div class="card-header">
                <div class="header-content">
                    <div class="student-avatar">
                        <?= strtoupper(substr($student['prenom'], 0, 1) . substr($student['nom'], 0, 1)) ?>
                    </div>
                    <div class="header-text">
                        <h1>Modifier l'étudiant</h1>
                        <p>Mettez à jour les informations de l'étudiant</p>
                        <div class="student-id">ID: #<?= $student['id'] ?></div>
                    </div>
                </div>
            </div>

            <!-- Body -->
            <div class="card-body">
                <!-- Current Info -->
                <div class="student-info">
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-user"></i>
                            Nom complet
                        </div>
                        <div class="info-value">
                            <?= htmlspecialchars($student['prenom'] . ' ' . $student['nom']) ?>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-envelope"></i>
                            Email actuel
                        </div>
                        <div class="info-value">
                            <?= htmlspecialchars($student['email']) ?>
                        </div>
                    </div>
                    
                    <?php if($club_info): ?>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-users"></i>
                            Club actuel
                        </div>
                        <div class="info-value">
                            <?= htmlspecialchars($club_info['nom']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if($student['filiere']): ?>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-graduation-cap"></i>
                            Filière
                        </div>
                        <div class="info-value">
                            <?= htmlspecialchars($student['filiere']) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Edit Form -->
                <form method="POST" id="editForm">
                    <div class="form-grid">
                        <!-- Prénom -->
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-user"></i>
                                Prénom
                            </label>
                            <input type="text" 
                                   name="prenom" 
                                   value="<?= htmlspecialchars($student['prenom']) ?>" 
                                   required
                                   class="form-input">
                        </div>

                        <!-- Nom -->
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-user"></i>
                                Nom
                            </label>
                            <input type="text" 
                                   name="nom" 
                                   value="<?= htmlspecialchars($student['nom']) ?>" 
                                   required
                                   class="form-input">
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-envelope"></i>
                            Email
                        </label>
                        <input type="email" 
                               name="email" 
                               value="<?= htmlspecialchars($student['email']) ?>" 
                               required
                               class="form-input">
                    </div>

                    <!-- Filière -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-graduation-cap"></i>
                            Filière
                        </label>
                        <input type="text" 
                               name="filiere" 
                               value="<?= htmlspecialchars($student['filiere'] ?? '') ?>" 
                               class="form-input"
                               placeholder="Ex: Informatique, Génie Civil...">
                    </div>

                    <!-- Buttons -->
                    <div class="buttons-grid">
                        <button type="submit" 
                                name="modifier"
                                class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            Enregistrer
                        </button>

                        <a href="gestion_users.php" 
                           class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Annuler
                        </a>
                    </div>
                </form>

                <!-- Danger Zone -->
                <div style="margin-top: 40px; padding-top: 30px; border-top: 2px solid #fee2e2;">
                    <h3 style="color: #dc2626; font-size: 16px; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-exclamation-triangle"></i>
                        Zone dangereuse
                    </h3>
                    <p style="color: #64748b; font-size: 14px; margin-bottom: 15px;">
                        Ces actions sont irréversibles. Soyez certain avant de continuer.
                    </p>
                    <a href="delete_student.php?id=<?= $student['id'] ?>" 
                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet étudiant ? Cette action est irréversible.');"
                       class="btn btn-danger">
                        <i class="fas fa-trash"></i>
                        Supprimer l'étudiant
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animation des inputs
            const inputs = document.querySelectorAll('.form-input');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.style.transform = 'translateY(-3px)';
                    this.style.boxShadow = '0 5px 15px rgba(79, 70, 229, 0.1)';
                });
                
                input.addEventListener('blur', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'none';
                });
                
                // Validation basique
                input.addEventListener('input', function() {
                    if (this.value.trim() !== '') {
                        this.style.borderColor = '#10b981';
                    } else {
                        this.style.borderColor = '#e2e8f0';
                    }
                });
            });

            // Validation du formulaire
            const form = document.getElementById('editForm');
            form.addEventListener('submit', function(e) {
                const email = document.querySelector('input[name="email"]').value.trim();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                
                if (!emailRegex.test(email)) {
                    e.preventDefault();
                    alert('Veuillez entrer une adresse email valide.');
                    return;
                }
                
                if (!confirm('Êtes-vous sûr de vouloir modifier cet étudiant ?')) {
                    e.preventDefault();
                }
            });

            // Effets sur les boutons
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-3px)';
                });
                
                btn.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Raccourci clavier : Ctrl+Enter pour soumettre
            document.addEventListener('keydown', function(e) {
                if (e.ctrlKey && e.key === 'Enter') {
                    document.querySelector('button[name="modifier"]').click();
                }
                
                // Échap pour annuler
                if (e.key === 'Escape') {
                    window.location.href = 'gestion_users.php';
                }
            });
        });
    </script>
</body>
</html>