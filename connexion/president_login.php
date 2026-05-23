<?php
session_start();
require_once "../includes/database.php";

$error = "";

/* ===== CONNEXION PRESIDENT ===== */
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ? AND role = 'president'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        header("Location: ../DASHBOARD/president_dashboard.php");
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
    <title>Président | ParaScolaire</title>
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
                        },
                        amber: {
                            500: '#14ebffff',
                            600: '#1ddcedff',
                            700: '#54f1f1ff',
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
            background: linear-gradient(135deg, #03382aff 0%, #536561ff 100%);
        }
        .login-gradient-bg {
            background: radial-gradient(circle at top right, rgba(245, 158, 11, 0.1), transparent),
                        radial-gradient(circle at bottom left, rgba(217, 119, 6, 0.1), transparent);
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
        .pulse-ring {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(0.95); opacity: 0.7; }
            50% { transform: scale(1); opacity: 1; }
            100% { transform: scale(0.95); opacity: 0.7; }
        }
    </style>
</head>
<body class="font-sans text-slate-900 min-h-screen flex items-center justify-center login-gradient">
    <!-- Animated Background Elements -->
    <div class="fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full h-full login-gradient-bg">
            <div class="absolute top-[-20%] right-[-10%] w-[600px] h-[600px] bg-amber-200 rounded-full blur-3xl opacity-20 animate-float"></div>
            <div class="absolute bottom-[-20%] left-[-10%] w-[600px] h-[600px] bg-orange-200 rounded-full blur-3xl opacity-20 animate-float" style="animation-delay: 2s;"></div>
        </div>
    </div>

    <!-- Login Container -->
    <div class="w-full max-w-md mx-4">
        <div class="glass rounded-3xl border border-white/30 shadow-2xl overflow-hidden card-hover">
            <!-- Header -->
            <div class="p-8 pb-6 text-center border-b border-slate-100">
                <div class="flex justify-center mb-6">
                    <div class="relative">
                        <div class="w-20 h-20 bg-gradient-to-br from-amber-500 to-orange-500 rounded-2xl flex items-center justify-center text-white shadow-xl shadow-amber-200 pulse-ring">
                            <i class="fas fa-user-tie text-3xl"></i>
                        </div>
                        <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-white border-4 border-amber-500 rounded-full flex items-center justify-center text-amber-600 text-xs">
                            <i class="fas fa-crown"></i>
                        </div>
                    </div>
                </div>
                <h1 class="text-2xl font-bold text-slate-900 mb-2">Portail Président</h1>
                <p class="text-slate-500 text-sm">Gérez votre club efficacement</p>
            </div>

            <!-- Error Message -->
            <?php if($error): ?>
                <div class="mx-6 mt-6 p-4 bg-amber-50 border border-amber-200 rounded-xl">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center text-amber-600">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <span class="text-amber-700 font-medium"><?= htmlspecialchars($error) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" class="p-8 pt-6">
                <!-- Email Field -->
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-envelope text-amber-500 mr-2"></i>
                        Adresse Email
                    </label>
                    <div class="relative">
                        <input type="email" name="email" placeholder="president@example.com" required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-user-circle"></i>
                        </div>
                    </div>
                </div>

                <!-- Password Field -->
                <div class="mb-8">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-lock text-amber-500 mr-2"></i>
                        Mot de passe
                    </label>
                    <div class="relative">
                        <input type="password" name="password" placeholder="••••••••" required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-key"></i>
                        </div>
                        <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-amber-600" onclick="togglePassword()">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="login"
                        class="w-full py-4 bg-gradient-to-r from-amber-500 to-orange-500 text-white font-bold rounded-xl hover:shadow-xl hover:shadow-amber-200 transition-all duration-300 transform hover:-translate-y-0.5">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Accéder au tableau de bord
                </button>

                <!-- Forgot Password -->
                <div class="mt-6 text-center">
                    <a href="forgot_password.php" class="inline-flex items-center gap-2 text-sm text-amber-600 hover:text-amber-800 font-medium transition-colors">
                        <i class="fas fa-question-circle"></i>
                        Mot de passe oublié ?
                    </a>
                </div>
            </form>

            <!-- Features -->
            <div class="px-8 pb-6">
                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="flex items-center gap-2 p-3 bg-amber-50 rounded-lg">
                        <div class="w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center text-amber-600">
                            <i class="fas fa-users text-sm"></i>
                        </div>
                        <span class="text-xs font-medium text-slate-700">Gestion membres</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-amber-50 rounded-lg">
                        <div class="w-8 h-8 bg-amber-100 rounded-lg flex items-center justify-center text-amber-600">
                            <i class="fas fa-calendar-alt text-sm"></i>
                        </div>
                        <span class="text-xs font-medium text-slate-700">Événements</span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-8 py-6 bg-slate-50/50 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <a href="../index.php" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-amber-600 transition-colors">
                        <i class="fas fa-arrow-left"></i>
                        Retour à l'accueil
                    </a>
                    <span class="text-xs text-slate-400">
                        <i class="fas fa-star mr-1"></i>
                        Accès privilégié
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
                <span class="text-xl font-bold text-white">Para<span class="text-amber-200">Scolaire</span></span>
            </div>
            <p class="text-white/70 text-sm">Leadership et gestion de clubs universitaires</p>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.querySelector('input[name="password"]');
            const eyeIcon = document.querySelector('button[onclick="togglePassword()"] i');
            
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

            // Add floating animation to features
            const features = document.querySelectorAll('.bg-amber-50');
            features.forEach((feature, index) => {
                feature.style.animationDelay = `${index * 0.2}s`;
                feature.classList.add('animate-float');
            });
        });
    </script>
</body>
</html>
