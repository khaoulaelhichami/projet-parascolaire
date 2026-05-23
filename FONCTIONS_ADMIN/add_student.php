<?php
session_start();
require_once "../includes/database.php";

// فقط Admin يمكنه الدخول
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../connexion/admin_login.php");
    exit();
}

// الحصول على club_id من GET
$club_id = isset($_GET['club_id']) ? (int)$_GET['club_id'] : 0;

$message = "";

// Obtenir le nom du club si spécifié
$club_nom = "";
if ($club_id > 0) {
    $stmt = $pdo->prepare("SELECT nom FROM clubs WHERE id = ?");
    $stmt->execute([$club_id]);
    $club = $stmt->fetch();
    if ($club) {
        $club_nom = $club['nom'];
    }
}

if(isset($_POST['ajouter'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $filiere = trim($_POST['filiere']);

    // تحقق من أن الطالب مازال ما موجودش
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=? AND role='etudiant'");
    $stmt->execute([$email]);

    if($stmt->rowCount() > 0){
        $message = "Ce étudiant existe déjà !";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, role, clubs_id, filiere) VALUES (?, ?, ?, 'etudiant', ?, ?)");
        $stmt->execute([$nom, $prenom, $email, $club_id, $filiere]);
        header("Location: gestion_users.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>➕ Ajouter Étudiant | ParaScolaire</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --primary: #4f46e5;
        --primary-light: #6366f1;
        --secondary: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --dark: #1e293b;
        --light: #f8fafc;
        --gray: #64748b;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Inter', sans-serif;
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
        max-width: 500px;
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
        text-align: center;
        position: relative;
    }

    .card-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 0h80v80H0V0zm20 20v40h40V20H20zm20 35a15 15 0 1 1 0-30 15 15 0 0 1 0 30z' fill='%23ffffff' fill-opacity='0.05' fill-rule='evenodd'/%3E%3C/svg%3E");
    }

    .header-content {
        position: relative;
        z-index: 1;
    }

    .card-header i {
        font-size: 48px;
        margin-bottom: 20px;
        display: block;
        color: rgba(255, 255, 255, 0.9);
    }

    .card-header h1 {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .card-header p {
        color: rgba(255, 255, 255, 0.9);
        font-size: 15px;
    }

    .club-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.2);
        padding: 8px 16px;
        border-radius: 50px;
        margin-top: 15px;
        font-size: 14px;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .card-body {
        padding: 40px;
    }

    .alert {
        padding: 15px;
        border-radius: 12px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
        border: 2px solid #fca5a5;
        color: #dc2626;
        animation: slideDown 0.3s ease;
    }

    .alert i {
        font-size: 20px;
    }

    .form-group {
        margin-bottom: 25px;
        position: relative;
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

    .form-input::placeholder {
        color: #94a3b8;
    }

    .btn {
        display: block;
        width: 100%;
        padding: 17px;
        border: none;
        border-radius: 12px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        text-align: center;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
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
        color: var(--gray);
        border: 2px solid #e2e8f0;
        margin-top: 15px;
    }

    .btn-secondary:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
        transform: translateY(-2px);
    }

    .info-note {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        border: 2px solid #bae6fd;
        border-radius: 12px;
        padding: 20px;
        margin-top: 30px;
        color: #0369a1;
    }

    .info-note h3 {
        font-size: 15px;
        font-weight: 600;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-note p {
        font-size: 14px;
        line-height: 1.5;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }

    .card {
        animation: fadeIn 0.5s ease;
    }

    @media (max-width: 600px) {
        .card-body {
            padding: 30px 20px;
        }
        
        .card-header {
            padding: 25px 20px;
        }
        
        .card-header h1 {
            font-size: 24px;
        }
    }
</style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <div class="header-content">
                    <i class="fas fa-user-plus"></i>
                    <h1>Ajouter un Étudiant</h1>
                    <p>Remplissez les informations de l'étudiant</p>
                    
                    <?php if($club_id > 0 && $club_nom): ?>
                    <div class="club-badge">
                        <i class="fas fa-users"></i>
                        Club: <?= htmlspecialchars($club_nom) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-body">
                <?php if($message): ?>
                <div class="alert">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?= htmlspecialchars($message) ?></span>
                </div>
                <?php endif; ?>

                <form method="POST" id="addStudentForm">
                    <!-- Prénom -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-user"></i>
                            Prénom
                        </label>
                        <input type="text" 
                               name="prenom" 
                               placeholder="Entrez le prénom"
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
                               placeholder="Entrez le nom de famille"
                               required
                               class="form-input">
                    </div>

                    <!-- Email -->
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-envelope"></i>
                            Email
                        </label>
                        <input type="email" 
                               name="email" 
                               placeholder="exemple@email.com"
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
                               placeholder="Ex: Informatique, Génie Civil..."
                               required
                               class="form-input">
                    </div>

                    <!-- Club ID (hidden) -->
                    <input type="hidden" name="club_id" value="<?= $club_id ?>">

                    <!-- Submit Button -->
                    <button type="submit" 
                            name="ajouter"
                            class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Ajouter l'étudiant
                    </button>

                    <!-- Back Button -->
                    <a href="gestion_users.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Retour à la liste
                    </a>
                </form>

                <div class="info-note">
                    <h3><i class="fas fa-info-circle"></i> Informations importantes</h3>
                    <p>L'email servira d'identifiant de connexion pour l'étudiant. Un mot de passe par défaut sera généré automatiquement.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Animation pour les inputs
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('.form-input');
            
            inputs.forEach(input => {
                // Effet de focus
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'translateY(-5px)';
                    this.parentElement.style.transition = 'transform 0.3s ease';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'translateY(0)';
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

            // Confirmation avant soumission
            const form = document.getElementById('addStudentForm');
            form.addEventListener('submit', function(e) {
                const prenom = document.querySelector('input[name="prenom"]').value.trim();
                const nom = document.querySelector('input[name="nom"]').value.trim();
                const email = document.querySelector('input[name="email"]').value.trim();
                
                if (!prenom || !nom || !email) {
                    e.preventDefault();
                    alert('Veuillez remplir tous les champs obligatoires.');
                    return;
                }
                
                if (!confirm('Êtes-vous sûr de vouloir créer cet étudiant ?')) {
                    e.preventDefault();
                }
            });

            // Raccourci clavier : Ctrl+Enter pour soumettre
            document.addEventListener('keydown', function(e) {
                if (e.ctrlKey && e.key === 'Enter') {
                    document.querySelector('button[name="ajouter"]').click();
                }
            });

            // Effet sur le bouton principal
            const submitBtn = document.querySelector('.btn-primary');
            submitBtn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-3px)';
            });
            
            submitBtn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Validation email simple
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
    </script>
</body>
</html>