<?php
session_start();
require_once "../includes/database.php";

$message = "";
$error = "";

if (isset($_POST['send_link'])) {
    $email = trim($_POST['email']);

    if (empty($email)) {
        $error = "Veuillez entrer votre adresse email.";
    } else {
        // نجيب المستخدم + الدور
        $stmt = $pdo->prepare("SELECT id, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = "Cette adresse email n'est pas enregistrée.";
        } else {
            // نحذف أي token قديم
            $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")
                ->execute([$user['id']]);

            // إنشاء token جديد
            $token = bin2hex(random_bytes(32));
            $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

            $insert = $pdo->prepare("
                INSERT INTO password_resets (user_id, token, expires)
                VALUES (?, ?, ?)
            ");
            $insert->execute([$user['id'], $token, $expires]);

            // نحفظ الدور فـ session باش نستعمله من بعد
            $_SESSION['reset_role'] = $user['role'];

            // رابط إعادة التعيين
            $link = "http://localhost/parascolaire/connexion/reset_password.php?token=$token";

            $message = "Un lien de réinitialisation a été envoyé à votre email.";
            
            // في الواقع، هنا ترسل الإيميل، لكن للتجربة نعرض الرابط
            $debug_link = "<div class='mt-4 p-4 bg-blue-50 rounded-lg border border-blue-200'>
                            <p class='text-sm text-blue-700 font-medium mb-2'>🔗 Lien de test (développement) :</p>
                            <a href='$link' class='text-sm text-primary-600 break-all hover:underline'>$link</a>
                          </div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialisation | ParaScolaire</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .reset-gradient-bg {
            background: radial-gradient(circle at top right, rgba(102, 126, 234, 0.1), transparent),
                        radial-gradient(circle at bottom left, rgba(118, 75, 162, 0.1), transparent);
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
        .animate-pulse-slow {
            animation: pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
    </style>
</head>
<body class="font-sans text-slate-900 min-h-screen flex items-center justify-center reset-gradient">
    <!-- Animated Background Elements -->
    <div class="fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full h-full reset-gradient-bg">
            <div class="absolute top-[-20%] right-[-10%] w-[600px] h-[600px] bg-purple-200 rounded-full blur-3xl opacity-20 animate-float"></div>
            <div class="absolute bottom-[-20%] left-[-10%] w-[600px] h-[600px] bg-indigo-200 rounded-full blur-3xl opacity-20 animate-float" style="animation-delay: 2s;"></div>
        </div>
    </div>

    <!-- Reset Container -->
    <div class="w-full max-w-md mx-4">
        <div class="glass rounded-3xl border border-white/30 shadow-2xl overflow-hidden card-hover">
            <!-- Header -->
            <div class="p-8 pb-6 text-center border-b border-slate-100">
                <div class="flex justify-center mb-6">
                    <div class="relative">
                        <div class="w-20 h-20 bg-gradient-to-br from-primary-600 to-purple-600 rounded-2xl flex items-center justify-center text-white shadow-xl shadow-primary-200 animate-pulse-slow">
                            <i class="fas fa-key text-3xl"></i>
                        </div>
                        <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-white border-4 border-primary-500 rounded-full flex items-center justify-center text-primary-600 text-xs">
                            <i class="fas fa-question"></i>
                        </div>
                    </div>
                </div>
                <h1 class="text-2xl font-bold text-slate-900 mb-2">Mot de passe oublié ?</h1>
                <p class="text-slate-500 text-sm">Entrez votre email pour recevoir un lien de réinitialisation</p>
            </div>

            <!-- Messages -->
            <?php if($message): ?>
                <div class="mx-6 mt-6">
                    <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center text-emerald-600">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div>
                                <span class="text-emerald-700 font-medium"><?= htmlspecialchars($message) ?></span>
                                <p class="text-sm text-emerald-600 mt-1">Vérifiez votre boîte de réception.</p>
                            </div>
                        </div>
                    </div>
                    <?php if(isset($debug_link)) echo $debug_link; ?>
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
            <form method="POST" class="p-8">
                <!-- Email Field -->
                <div class="mb-8">
                    <label class="block text-sm font-semibold text-slate-700 mb-2">
                        <i class="fas fa-envelope text-primary-500 mr-2"></i>
                        Adresse Email
                    </label>
                    <div class="relative">
                        <input type="email" name="email" placeholder="vous@example.com" required
                               class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fas fa-at"></i>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 mt-2">Nous vous enverrons un lien sécurisé de réinitialisation</p>
                </div>

                <!-- Submit Button -->
                <button type="submit" name="send_link"
                        class="w-full py-4 bg-gradient-to-r from-primary-600 to-purple-600 text-white font-bold rounded-xl hover:shadow-xl hover:shadow-primary-200 transition-all duration-300 transform hover:-translate-y-0.5 mb-6">
                    <i class="fas fa-paper-plane mr-2"></i>
                    Envoyer le lien
                </button>

                <!-- Security Info -->
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 bg-primary-100 rounded-lg flex items-center justify-center text-primary-600 flex-shrink-0">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold text-slate-800 text-sm mb-1">🔒 Sécurité garantie</h4>
                            <p class="text-xs text-slate-600">
                                Le lien expire après <span class="font-bold">1 heure</span>.
                                Ne partagez jamais ce lien avec quelqu'un d'autre.
                            </p>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Footer -->
            <div class="px-8 py-6 bg-slate-50/50 border-t border-slate-100">
                <div class="flex items-center justify-between">
                    <?php 
                    // تحديد صفحة العودة حسب الدور إذا كان موجوداً
                    $return_page = 'student_login.php';
                    if(isset($_SESSION['reset_role'])) {
                        $role = $_SESSION['reset_role'];
                        $return_page = $role . '_login.php';
                    }
                    ?>
                    <a href="<?= $return_page ?>" class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-primary-600 transition-colors">
                        <i class="fas fa-arrow-left"></i>
                        Retour à la connexion
                    </a>
                    <span class="text-xs text-slate-400">
                        <i class="fas fa-clock mr-1"></i>
                        Valide 1h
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
                <span class="text-xl font-bold text-white">Para<span class="text-primary-200">Scolaire</span></span>
            </div>
            <p class="text-white/70 text-sm">Support technique disponible 24/7</p>
        </div>
    </div>

    <script>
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

            // Auto focus on email input
            const emailInput = document.querySelector('input[name="email"]');
            if(emailInput && !<?= $message ? 'true' : 'false' ?>) {
                emailInput.focus();
            }
        });
    </script>
</body>
</html>