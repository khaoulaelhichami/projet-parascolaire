<?php
session_start();
require_once "../includes/database.php";

$message = "";
$error = "";

/* ================== Vérification du token ================== */
if (!isset($_GET['token'])) {
    die("<div class='error-container'>Token manquant.</div>");
}

$token = $_GET['token'];

// جلب المستخدم + الدور
$stmt = $pdo->prepare("
    SELECT pr.user_id, u.role, u.email
    FROM password_resets pr
    JOIN users u ON pr.user_id = u.id
    WHERE pr.token = ? AND pr.expires > NOW()
");
$stmt->execute([$token]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("<div class='error-container'>Lien invalide ou expiré.</div>");
}

/* ================== Changement du mot de passe ================== */
if (isset($_POST['reset'])) {
    $pass1 = $_POST['password'];
    $pass2 = $_POST['confirm'];

    if (empty($pass1) || empty($pass2)) {
        $error = "Tous les champs sont obligatoires.";
    } elseif (strlen($pass1) < 8) {
        $error = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($pass1 !== $pass2) {
        $error = "Les mots de passe ne correspondent pas.";
    } else {
        // Hash du mot de passe
        $hash = password_hash($pass1, PASSWORD_DEFAULT);

        // Mise à jour du mot de passe
        $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$hash, $data['user_id']]);

        // Supprimer le token
        $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")
            ->execute([$data['user_id']]);

        // Message de succès
        $message = "Mot de passe modifié avec succès ! Redirection...";
        
        // Redirection après 2 secondes
        echo "<script>
            setTimeout(function() {
                window.location.href = '{$data['role']}_login.php';
            }, 2000);
        </script>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau Mot de passe | ParaScolaire</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .glass {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .reset-gradient {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .reset-gradient-bg {
            background: radial-gradient(circle at top right, rgba(16, 185, 129, 0.1), transparent),
                        radial-gradient(circle at bottom left, rgba(5, 150, 105, 0.1), transparent);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .animate-float {
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .password-strength {
            height: 4px;
            transition: all 0.3s ease;
        }
        .progress-bar {
            width: 0%;
            transition: width 0.5s ease;
        }
        .error-container {
            @apply min-h-screen flex items-center justify-center bg-rose-50 p-4;
        }
    </style>
</head>
<body class="font-sans text-slate-900 min-h-screen flex items-center justify-center reset-gradient">
    <!-- Animated Background Elements -->
    <div class="fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full h-full reset-gradient-bg">
            <div class="absolute top-[-20%] right-[-10%] w-[600px] h-[600px] bg-emerald-200 rounded-full blur-3xl opacity-20 animate-float"></div>
            <div class="absolute bottom-[-20%] left-[-10%] w-[600px] h-[600px] bg-teal-200 rounded-full blur-3xl opacity-20 animate-float" style="animation-delay: 2s;"></div>
        </div>
    </div>

    <!-- Reset Container -->
    <div class="w-full max-w-md mx-4">
        <div class="glass rounded-3xl border border-white/30 shadow-2xl overflow-hidden card-hover">
            <!-- Header -->
            <div class="p-8 pb-6 text-center border-b border-slate-100">
                <div class="flex justify-center mb-6">
                    <div class="relative">
                        <div class="w-20 h-20 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-2xl flex items-center justify-center text-white shadow-xl shadow-emerald-200">
                            <i class="fas fa-lock-open text-3xl"></i>
                        </div>
                        <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-white border-4 border-emerald-500 rounded-full flex items-center justify-center text-emerald-600 text-xs">
                            <i class="fas fa-sync-alt"></i>
                        </div>
                    </div>
                </div>
                <h1 class="text-2xl font-bold text-slate-900 mb-2">Nouveau mot de passe</h1>
                <p class="text-slate-500 text-sm">
                    <?php 
                    $role_text = [
                        'admin' => 'Administrateur',
                        'president' => 'Président',
                        'etudiant' => 'Étudiant'
                    ];
                    echo "Compte " . ($role_text[$data['role']] ?? 'Utilisateur') . " • " . htmlspecialchars($data['email']);
                    ?>
                </p>
            </div>

            <!-- Messages -->
            <?php if($message): ?>
                <div class="mx-6 mt-6 p-4 bg-emerald-50 border border-emerald-200 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center text-emerald-600">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <span class="text-emerald-700 font-medium"><?= htmlspecialchars($message) ?></span>
                            <p class="text-sm text-emerald-600 mt-1">Redirection vers la page de connexion...</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if($error): ?>
                <div class="mx-6 mt-6 p-4 bg-rose-50 border border-rose-200 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-rose-100 rounded-lg flex items-center justify-center text-rose-600">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <span class="text-rose-700 font-medium"><?= htmlspecialchars($error) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Reset Form -->
            <form method="POST" class="p-8" id="resetForm">
                <!-- New Password Field -->
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-key text-emerald-500 mr-2"></i>
                        Nouveau mot de passe
                    </label>
                    <div class="relative">
                        <input type="password" name="password" id="password" placeholder="Minimum 8 caractères" required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all"
                               onkeyup="checkPasswordStrength()">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-lock"></i>
                        </div>
                        <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-emerald-600" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    
                    <!-- Password Strength Meter -->
                    <div class="mt-3">
                        <div class="flex justify-between mb-1">
                            <span class="text-xs text-slate-500">Force du mot de passe</span>
                            <span id="strengthText" class="text-xs font-medium">Faible</span>
                        </div>
                        <div class="h-2 bg-slate-200 rounded-full overflow-hidden">
                            <div id="strengthBar" class="h-full w-0 bg-red-500 transition-all duration-500"></div>
                        </div>
                        <div class="flex justify-between mt-1">
                            <span class="text-xs text-slate-400">8 caractères min</span>
                            <span class="text-xs text-slate-400">Fort</span>
                        </div>
                    </div>
                </div>

                <!-- Confirm Password Field -->
                <div class="mb-8">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-key text-emerald-500 mr-2"></i>
                        Confirmer le mot de passe
                    </label>
                    <div class="relative">
                        <input type="password" name="confirm" id="confirm" placeholder="Répétez le mot de passe" required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all"
                               onkeyup="checkPasswordMatch()">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-redo"></i>
                        </div>
                        <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-emerald-600" onclick="togglePassword('confirm')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="matchMessage" class="mt-2 text-xs flex items-center gap-1"></div>
                </div>

                <!-- Password Requirements -->
                <div class="mb-6 p-4 bg-slate-50 rounded-xl border border-slate-200">
                    <h4 class="font-semibold text-slate-800 text-sm mb-2 flex items-center gap-2">
                        <i class="fas fa-list-check text-emerald-500"></i>
                        Exigences de sécurité
                    </h4>
                    <ul class="text-xs text-slate-600 space-y-1">
                        <li id="reqLength" class="flex items-center gap-2"><i class="fas fa-circle text-xs text-slate-300"></i> Au moins 8 caractères</li>
                        <li id="reqNumber" class="flex items-center gap-2"><i class="fas fa-circle text-xs text-slate-300"></i> Contient un chiffre</li>
                        <li id="reqUpper" class="flex items-center gap-2"><i class="fas fa-circle text-xs text-slate-300"></i> Contient une majuscule</li>
                        <li id="reqSpecial" class="flex items-center gap-2"><i class="fas fa-circle text-xs text-slate-300"></i> Contient un caractère spécial</li>
                    </ul>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="reset" id="submitBtn"
                        class="w-full py-4 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-bold rounded-xl hover:shadow-xl hover:shadow-emerald-200 transition-all duration-300 transform hover:-translate-y-0.5 mb-4 disabled:opacity-50 disabled:cursor-not-allowed"
                        disabled>
                    <i class="fas fa-save mr-2"></i>
                    Réinitialiser le mot de passe
                </button>

                <!-- Security Notice -->
                <div class="text-center">
                    <p class="text-xs text-slate-500">
                        <i class="fas fa-shield-alt mr-1 text-emerald-500"></i>
                        Votre mot de passe sera chiffré de manière sécurisée
                    </p>
                </div>
            </form>

            <!-- Footer -->
            <div class="px-8 py-6 bg-slate-50/50 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <a href="forgot_password.php" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-emerald-600 transition-colors">
                        <i class="fas fa-arrow-left"></i>
                        Demander un nouveau lien
                    </a>
                    <span class="text-xs text-slate-400">
                        <i class="fas fa-user-shield mr-1"></i>
                        Sécurisé
                    </span>
                </div>
            </div>
        </div>

        <!-- Branding Footer -->
        <div class="mt-8 text-center">
            <div class="flex items-center justify-center gap-2 mb-2">
                <div class="w-8 h-8 bg-white/20 backdrop-blur-sm rounded-lg flex items-center justify-center">
                    <i class="fas fa-graduation-cap text-white text-sm"></i>
                </div>
                <span class="text-xl font-bold text-white">Para<span class="text-emerald-200">Scolaire</span></span>
            </div>
            <p class="text-white/70 text-sm">Sécurité et confidentialité garanties</p>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const passwordInput = document.getElementById(fieldId);
            const eyeIcon = passwordInput.parentNode.querySelector('button i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }

        // Check password strength
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            const submitBtn = document.getElementById('submitBtn');
            
            let strength = 0;
            let color = 'bg-red-500';
            let text = 'Faible';
            
            // Check requirements
            const hasLength = password.length >= 8;
            const hasNumber = /\d/.test(password);
            const hasUpper = /[A-Z]/.test(password);
            const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
            
            // Update requirement indicators
            updateRequirement('reqLength', hasLength);
            updateRequirement('reqNumber', hasNumber);
            updateRequirement('reqUpper', hasUpper);
            updateRequirement('reqSpecial', hasSpecial);
            
            // Calculate strength
            if (hasLength) strength += 25;
            if (hasNumber) strength += 25;
            if (hasUpper) strength += 25;
            if (hasSpecial) strength += 25;
            
            // Determine color and text
            if (strength >= 75) {
                color = 'bg-emerald-500';
                text = 'Fort';
            } else if (strength >= 50) {
                color = 'bg-amber-500';
                text = 'Moyen';
            } else if (strength >= 25) {
                color = 'bg-yellow-500';
                text = 'Faible';
            } else {
                color = 'bg-red-500';
                text = 'Très faible';
            }
            
            // Update UI
            strengthBar.className = `h-full transition-all duration-500 ${color}`;
            strengthBar.style.width = `${strength}%`;
            strengthText.textContent = text;
            
            // Check if password meets minimum requirements
            checkFormValidity();
        }
        
        // Update requirement indicator
        function updateRequirement(id, met) {
            const element = document.getElementById(id);
            const icon = element.querySelector('i');
            icon.className = met ? 
                'fas fa-check-circle text-xs text-emerald-500' : 
                'fas fa-circle text-xs text-slate-300';
        }
        
        // Check password match
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm').value;
            const matchMessage = document.getElementById('matchMessage');
            
            if (confirm.length === 0) {
                matchMessage.innerHTML = '';
                return;
            }
            
            if (password === confirm) {
                matchMessage.innerHTML = '<i class="fas fa-check-circle text-emerald-500"></i><span class="text-emerald-600">Les mots de passe correspondent</span>';
            } else {
                matchMessage.innerHTML = '<i class="fas fa-times-circle text-rose-500"></i><span class="text-rose-600">Les mots de passe ne correspondent pas</span>';
            }
            
            checkFormValidity();
        }
        
        // Check overall form validity
        function checkFormValidity() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm').value;
            const submitBtn = document.getElementById('submitBtn');
            
            const isValid = password.length >= 8 && password === confirm;
            
            submitBtn.disabled = !isValid;
            if (isValid) {
                submitBtn.classList.remove('disabled:opacity-50', 'disabled:cursor-not-allowed');
            } else {
                submitBtn.classList.add('disabled:opacity-50', 'disabled:cursor-not-allowed');
            }
        }

        // Add animation on load
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.querySelector('.glass');
            container.style.opacity = '0';
            container.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                container.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0)';
            }, 100);
            
            // Auto focus on password input
            document.getElementById('password').focus();
        });
    </script>
</body>
</html>