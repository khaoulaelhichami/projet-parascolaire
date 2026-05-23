<?php
session_start();
require_once "../includes/database.php";

$message = "";
$error = "";

/* ================= INSCRIPTION ================= */
if (isset($_POST['register'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $filiere = trim($_POST['filiere']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);

    if ($check->rowCount() > 0) {
        $error = "Cet email existe déjà";
    } else {
        $sql = "INSERT INTO users (nom, prenom, email, filiere, password, role)
                VALUES (?, ?, ?, ?, ?, 'etudiant')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nom, $prenom, $email, $filiere, $password]);
        $message = "Inscription réussie. Connectez-vous.";
    }
}

/* ================= CONNEXION ================= */
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role='etudiant'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        header("Location: ../DASHBOARD/student_dashboard.php");
        exit();
    } else {
        $error = "Email ou mot de passe incorrect";
    }
}
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Étudiant | ParaScolaire</title>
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
                            200: '#252364ff',
                            300: '#14185aff',
                            400: '#221e47ff',
                            500: '#0f133eff',
                            600: '#1a1633ff',
                            700: '#111039ff',
                            800: '#150a3cff',
                            900: '#1c1733ff',
                        },
                        emerald: {
                            500: '#92d7fcff',
                            600: '#92d7fcff',
                            700: '#92d7fcff',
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
        .login-gradient {
            background: linear-gradient(135deg,  #0871dbff 0%, #0871dbff 100%);
        }
        .login-gradient-bg {
            background: radial-gradient(circle at top right, rgba(223, 116, 16, 0.1), transparent),
                        radial-gradient(circle at bottom left, rgba(233, 132, 7, 0.1), transparent);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }
        .animate-float {
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        .form-transition {
            transition: opacity 0.3s ease, transform 0.3s ease;
        }
        .tab-active {
            background: linear-gradient(to right, #92d7fcff, #92d7fcff);
            color: white;
        }
    </style>
</head>
<body class="font-sans text-slate-900 min-h-screen flex items-center justify-center login-gradient">
    <!-- Animated Background Elements -->
    <div class="fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full h-full login-gradient-bg">
            <div class="absolute top-[-20%] right-[-10%] w-[600px] h-[600px] bg-emerald-200 rounded-full blur-3xl opacity-20 animate-float"></div>
            <div class="absolute bottom-[-20%] left-[-10%] w-[600px] h-[600px] bg-teal-200 rounded-full blur-3xl opacity-20 animate-float" style="animation-delay: 2s;"></div>
        </div>
    </div>

    <!-- Login Container -->
    <div class="w-full max-w-md mx-4">
        <div class="glass rounded-3xl border border-white/30 shadow-2xl overflow-hidden card-hover">
            <!-- Header -->
            <div class="p-8 pb-6 text-center border-b border-slate-100">
                <div class="flex justify-center mb-6">
                    <div class="relative">
                        <div class="w-20 h-20 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-2xl flex items-center justify-center text-white shadow-xl shadow-emerald-200">
                            <i class="fas fa-user-graduate text-3xl"></i>
                        </div>
                        <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-white border-4 border-emerald-500 rounded-full flex items-center justify-center text-emerald-600 text-xs">
                            <i class="fas fa-plus"></i>
                        </div>
                    </div>
                </div>
                <h1 class="text-2xl font-bold text-slate-900 mb-2">Portail Étudiant</h1>
                <p class="text-slate-500 text-sm">Rejoignez la communauté parascolaire</p>
            </div>

            <!-- Messages -->
            <?php if($message): ?>
                <div class="mx-6 mt-6 p-4 bg-emerald-50 border border-emerald-200 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center text-emerald-600">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <span class="text-emerald-700 font-medium"><?= htmlspecialchars($message) ?></span>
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

            <!-- Tabs -->
            <div class="flex mx-6 mt-6 bg-slate-100 p-1 rounded-xl">
                <button id="btnLogin" onclick="showForm('login')" 
                        class="flex-1 py-3 rounded-lg font-semibold text-sm transition-all duration-300 tab-active">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Connexion
                </button>
                <button id="btnRegister" onclick="showForm('register')" 
                        class="flex-1 py-3 rounded-lg font-semibold text-sm text-slate-600 hover:text-slate-900 transition-all duration-300">
                    <i class="fas fa-user-plus mr-2"></i>
                    Inscription
                </button>
            </div>

            <!-- Login Form -->
            <form id="login" method="POST" class="p-8 pt-6 form-transition">
                <!-- Email Field -->
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-envelope text-emerald-500 mr-2"></i>
                        Adresse Email
                    </label>
                    <div class="relative">
                        <input type="email" name="email" placeholder="etudiant@example.com" required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-user-circle"></i>
                        </div>
                    </div>
                </div>

                <!-- Password Field -->
                <div class="mb-8">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-lock text-emerald-500 mr-2"></i>
                        Mot de passe
                    </label>
                    <div class="relative">
                        <input type="password" name="password" placeholder="••••••••" required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-key"></i>
                        </div>
                        <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-emerald-600" onclick="togglePassword('login')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="login"
                        class="w-full py-4 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-bold rounded-xl hover:shadow-xl hover:shadow-emerald-200 transition-all duration-300 transform hover:-translate-y-0.5">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Se connecter
                </button>

                <!-- Forgot Password -->
                <div class="mt-6 text-center">
                    <a href="forgot_password.php" class="inline-flex items-center gap-2 text-sm text-emerald-600 hover:text-emerald-800 font-medium transition-colors">
                        <i class="fas fa-question-circle"></i>
                        Mot de passe oublié ?
                    </a>
                </div>
            </form>

            <!-- Register Form -->
            <form id="register" method="POST" class="p-8 pt-6 form-transition hidden">
                <!-- Name Fields -->
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            <i class="fas fa-user text-emerald-500 mr-2"></i>
                            Nom
                        </label>
                        <input type="text" name="nom" placeholder="Votre nom" required
                               class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            <i class="fas fa-user text-emerald-500 mr-2"></i>
                            Prénom
                        </label>
                        <input type="text" name="prenom" placeholder="Votre prénom" required
                               class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                    </div>
                </div>

                <!-- Email Field -->
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-envelope text-emerald-500 mr-2"></i>
                        Adresse Email
                    </label>
                    <div class="relative">
                        <input type="email" name="email" placeholder="email@example.com" required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-at"></i>
                        </div>
                    </div>
                </div>

                <!-- Filière Field -->
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-graduation-cap text-emerald-500 mr-2"></i>
                        Filière
                    </label>
                    <div class="relative">
                        <input type="text" name="filiere" placeholder="Ex: Informatique, Marketing..." required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-book"></i>
                        </div>
                    </div>
                </div>

                <!-- Password Field -->
                <div class="mb-8">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-lock text-emerald-500 mr-2"></i>
                        Mot de passe
                    </label>
                    <div class="relative">
                        <input type="password" name="password" placeholder="Créez un mot de passe" required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-key"></i>
                        </div>
                        <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-emerald-600" onclick="togglePassword('register')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <p class="text-xs text-slate-500 mt-2">Minimum 8 caractères</p>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="register"
                        class="w-full py-4 bg-gradient-to-r from-emerald-500 to-teal-500 text-white font-bold rounded-xl hover:shadow-xl hover:shadow-emerald-200 transition-all duration-300 transform hover:-translate-y-0.5">
                    <i class="fas fa-user-plus mr-2"></i>
                    Créer mon compte
                </button>

                <!-- Already have account -->
                <div class="mt-6 text-center">
                    <p class="text-sm text-slate-600">
                        Déjà un compte ? 
                        <button type="button" onclick="showForm('login')" class="text-emerald-600 hover:text-emerald-800 font-medium transition-colors">
                            Connectez-vous
                        </button>
                    </p>
                </div>
            </form>

            <!-- Features -->
            <div class="px-8 pb-6">
                <div class="grid grid-cols-3 gap-2 mb-4">
                    <div class="text-center p-3 bg-emerald-50 rounded-lg">
                        <i class="fas fa-users text-emerald-500 text-lg mb-1"></i>
                        <p class="text-xs font-medium text-slate-700">Clubs</p>
                    </div>
                    <div class="text-center p-3 bg-emerald-50 rounded-lg">
                        <i class="fas fa-calendar-check text-emerald-500 text-lg mb-1"></i>
                        <p class="text-xs font-medium text-slate-700">Événements</p>
                    </div>
                    <div class="text-center p-3 bg-emerald-50 rounded-lg">
                        <i class="fas fa-certificate text-emerald-500 text-lg mb-1"></i>
                        <p class="text-xs font-medium text-slate-700">Certificats</p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-8 py-6 bg-slate-50/50 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <a href="../index.php" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-emerald-600 transition-colors">
                        <i class="fas fa-arrow-left"></i>
                        Retour à l'accueil
                    </a>
                    <span class="text-xs text-slate-400">
                        <i class="fas fa-shield-alt mr-1"></i>
                        Données sécurisées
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
            <p class="text-white/70 text-sm">Votre passerelle vers la vie étudiante active</p>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(formType) {
            const passwordInput = document.querySelector(`#${formType} input[name="password"]`);
            const eyeIcon = document.querySelector(`#${formType} button[onclick="togglePassword('${formType}')"] i`);
            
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

        // Show form function
        function showForm(formId) {
            // Hide all forms
            document.querySelectorAll('form').forEach(form => {
                form.classList.add('hidden');
                form.classList.remove('block');
            });
            
            // Show selected form
            document.getElementById(formId).classList.remove('hidden');
            document.getElementById(formId).classList.add('block');
            
            // Update tabs
            document.getElementById('btnLogin').classList.remove('tab-active', 'text-white');
            document.getElementById('btnRegister').classList.remove('tab-active', 'text-white');
            
            if (formId === 'login') {
                document.getElementById('btnLogin').classList.add('tab-active', 'text-white');
                document.getElementById('btnRegister').classList.remove('text-white');
                document.getElementById('btnRegister').classList.add('text-slate-600');
            } else {
                document.getElementById('btnRegister').classList.add('tab-active', 'text-white');
                document.getElementById('btnLogin').classList.remove('text-white');
                document.getElementById('btnLogin').classList.add('text-slate-600');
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
        });
    </script>
</body>
</html>