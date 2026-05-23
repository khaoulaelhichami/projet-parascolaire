<?php
session_start();
require_once '../includes/database.php';

// التأكد من تسجيل الدخول وصلاحية المسؤول
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'){
    header("Location: ../connexion/admin_login.php");
    exit();
}

// جلب بيانات المسؤول الحالي
$admin_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT id, nom, prenom, email, password, created_at FROM users WHERE id = ? AND role = 'admin'");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch();

if(!$admin){
    die("المسؤول غير موجود.");
}

// معالجة تغيير كلمة المرور
$message = '';
$message_type = ''; // success, error, info

if(isset($_POST['changer'])){
    $current = $_POST['currentPassword'] ?? '';
    $newPass = $_POST['newPassword'] ?? '';
    $confirmPass = $_POST['confirmPassword'] ?? '';

    if(empty($current) || empty($newPass) || empty($confirmPass)){
        $message = "يرجى ملء جميع الحو.";
        $message_type = 'error';
    } elseif($newPass !== $confirmPass){
        $message = "كلمات المرور الجديدة غير متطابقة.";
        $message_type = 'error';
    } elseif(strlen($newPass) < 8){
        $message = "كلمة المرور يجب أن تحتوي على الأقل 8 أحرف.";
        $message_type = 'error';
    } elseif(!password_verify($current, $admin['password'])){
        // التحقق من كلمة المرور القديمة
        $message = "كلمة المرور الحالية غير صحيحة.";
        $message_type = 'error';
    } else {
        // تشفير كلمة المرور الجديدة وحفظها
        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed, $admin_id]);
        
        $message = "تم تغيير كلمة المرور بنجاح.";
        $message_type = 'success';
        
        // تحديث بيانات الجلسة
        $_SESSION['password_updated'] = true;
    }
}

// معالجة تحديث المعلومات الشخصية
if(isset($_POST['update_profile'])){
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if(empty($nom) || empty($prenom) || empty($email)){
        $message = "يرجى ملء جميع الحقول المطلوبة.";
        $message_type = 'error';
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $message = "البريد الإلكتروني غير صحيح.";
        $message_type = 'error';
    } else {
        // التحقق من البريد الإلكتروني إذا كان مختلفاً
        if($email !== $admin['email']){
            $check_email = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check_email->execute([$email, $admin_id]);
            if($check_email->fetch()){
                $message = "البريد الإلكتروني مستخدم بالفعل.";
                $message_type = 'error';
            } else {
                $update_stmt = $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, email = ? WHERE id = ?");
                $update_stmt->execute([$nom, $prenom, $email, $admin_id]);
                
                $message = "تم تحديث الملف الشخصي بنجاح.";
                $message_type = 'success';
                
                // تحديث بيانات الجلسة
                $_SESSION['nom'] = $nom;
                $_SESSION['prenom'] = $prenom;
                $_SESSION['email'] = $email;
                $admin['nom'] = $nom;
                $admin['prenom'] = $prenom;
                $admin['email'] = $email;
            }
        } else {
            $update_stmt = $pdo->prepare("UPDATE users SET nom = ?, prenom = ? WHERE id = ?");
            $update_stmt->execute([$nom, $prenom, $admin_id]);
            
            $message = "تم تحديث الملف الشخصي بنجاح.";
            $message_type = 'success';
            
            // تحديث بيانات الجلسة
            $_SESSION['nom'] = $nom;
            $_SESSION['prenom'] = $prenom;
            $admin['nom'] = $nom;
            $admin['prenom'] = $prenom;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Administrateur | ParaScolaire</title>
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
                            400: '#4f129aff',
                            500: '#57335cff',
                            600: '#382b4dff',
                            700: '#5a4179ff',
                            800: '#473650ff',
                            900: 'rgba(30, 238, 227, 0.2)',
                        },
                        emerald: {
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                        },
                        amber: {
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                        },
                        rose: {
                            500: '#f43f5e',
                            600: '#e11d48',
                            700: '#be123c',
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
        .page-gradient {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }
        .animate-slide-in {
            animation: slideIn 0.5s ease-out forwards;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .password-strength {
            height: 4px;
            border-radius: 2px;
            transition: all 0.3s ease;
        }
    </style>
</head>
<body class="font-sans text-slate-900 min-h-screen page-gradient">
    <!-- Header -->
    <div class="bg-gradient-to-r from-primary-600 to-primary-800 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold mb-2">Profil Administrateur</h1>
                    <p class="text-primary-100">Gérez vos informations personnelles et votre sécurité</p>
                </div>
                <div class="flex items-center gap-4">
                    <a href="../DASHBOARD/admin_dashboard.php" 
                       class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-lg transition-colors flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i>
                        Tableau de bord
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php if($message): ?>
            <div class="mb-6 p-4 rounded-xl animate-slide-in <?= 
                $message_type === 'success' ? 'bg-emerald-50 border border-emerald-200' : 
                'bg-rose-50 border border-rose-200' ?>">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center <?= 
                        $message_type === 'success' ? 'bg-emerald-100 text-emerald-600' : 
                        'bg-rose-100 text-rose-600' ?>">
                        <i class="fas fa-<?= $message_type === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                    </div>
                    <span class="<?= $message_type === 'success' ? 'text-emerald-700' : 'text-rose-700' ?> font-medium">
                        <?= htmlspecialchars($message) ?>
                    </span>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Sidebar -->
            <div class="lg:col-span-1">
                <div class="glass rounded-2xl p-6 border border-slate-200 sticky top-6">
                    <div class="text-center mb-6">
                        <div class="relative inline-block">
                            <div class="w-24 h-24 bg-gradient-to-br from-primary-500 to-primary-600 rounded-2xl flex items-center justify-center text-white shadow-lg mx-auto mb-4">
                                <i class="fas fa-user-shield text-3xl"></i>
                            </div>
                            <div class="absolute -bottom-2 -right-2 w-8 h-8 bg-emerald-500 rounded-full border-4 border-white flex items-center justify-center">
                                <i class="fas fa-check text-xs text-white"></i>
                            </div>
                        </div>
                        <h2 class="text-xl font-bold text-slate-900"><?= htmlspecialchars($admin['prenom'] . ' ' . $admin['nom']) ?></h2>
                        <p class="text-slate-600 text-sm">Administrateur Principal</p>
                    </div>

                    <nav class="space-y-2">
                        <a href="#" 
                           class="flex items-center gap-3 px-4 py-3 bg-primary-50 text-primary-700 rounded-xl font-medium">
                            <i class="fas fa-user-circle w-5 text-center"></i>
                            <span>Informations personnelles</span>
                        </a>
                        <a href="#password-section" 
                           class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-50 rounded-xl transition-colors">
                            <i class="fas fa-lock w-5 text-center"></i>
                            <span>Sécurité & Mot de passe</span>
                        </a>
                        <a href="#activity-section" 
                           class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-50 rounded-xl transition-colors">
                            <i class="fas fa-history w-5 text-center"></i>
                            <span>Activité récente</span>
                        </a>
                        <a href="../DASHBOARD/admin_dashboard.php" 
                           class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-50 rounded-xl transition-colors">
                            <i class="fas fa-cog w-5 text-center"></i>
                            <span>Paramètres système</span>
                        </a>
                    </nav>

                    <div class="mt-8 pt-6 border-t border-slate-200">
                        <div class="text-sm text-slate-600 space-y-2">
                            <div class="flex items-center gap-2">
                                <i class="fas fa-calendar-alt text-primary-500"></i>
                                <span>Membre depuis : <?= date('d/m/Y', strtotime($admin['created_at'])) ?></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i class="fas fa-shield-alt text-emerald-500"></i>
                                <span>Statut : Actif & Vérifié</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <i class="fas fa-user-check text-amber-500"></i>
                                <span>Rôle : Administrateur</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Area -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Personal Information -->
                <div class="glass rounded-2xl p-6 border border-slate-200 card-hover">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-slate-900">
                            <i class="fas fa-user-circle text-primary-600 mr-2"></i>
                            Informations personnelles
                        </h2>
                        <button type="button" 
                                onclick="toggleEditMode()" 
                                class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors font-medium flex items-center gap-2">
                            <i class="fas fa-edit"></i>
                            Modifier
                        </button>
                    </div>

                    <form id="profileForm" method="POST" action="">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    <i class="fas fa-user text-primary-500 mr-2"></i>
                                    Nom
                                </label>
                                <input type="text" 
                                       name="nom" 
                                       value="<?= htmlspecialchars($admin['nom']) ?>" 
                                       readonly
                                       class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-xl text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all read-only:bg-slate-100 read-only:cursor-not-allowed">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    <i class="fas fa-user text-primary-500 mr-2"></i>
                                    Prénom
                                </label>
                                <input type="text" 
                                       name="prenom" 
                                       value="<?= htmlspecialchars($admin['prenom']) ?>" 
                                       readonly
                                       class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-xl text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all read-only:bg-slate-100 read-only:cursor-not-allowed">
                            </div>
                            
                            <div class="md:col-span-2">
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    <i class="fas fa-envelope text-primary-500 mr-2"></i>
                                    Adresse Email
                                </label>
                                <input type="email" 
                                       name="email" 
                                       value="<?= htmlspecialchars($admin['email']) ?>" 
                                       readonly
                                       class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-xl text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all read-only:bg-slate-100 read-only:cursor-not-allowed">
                            </div>
                        </div>

                        <div class="mt-6 hidden" id="profileActions">
                            <div class="flex justify-end gap-3">
                                <button type="button" 
                                        onclick="cancelEdit()" 
                                        class="px-6 py-3 bg-slate-200 text-slate-700 rounded-xl hover:bg-slate-300 transition-colors font-medium">
                                    Annuler
                                </button>
                                <button type="submit" 
                                        name="update_profile"
                                        class="px-6 py-3 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 transition-colors font-medium flex items-center gap-2">
                                    <i class="fas fa-save"></i>
                                    Enregistrer les modifications
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Password Change -->
                <div id="password-section" class="glass rounded-2xl p-6 border border-slate-200 card-hover">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-slate-900">
                            <i class="fas fa-lock text-primary-600 mr-2"></i>
                            Sécurité & Mot de passe
                        </h2>
                        <div class="text-emerald-600 text-sm font-medium">
                            <i class="fas fa-shield-alt"></i>
                            Sécurisé
                        </div>
                    </div>

                    <form method="POST" action="">
                        <div class="space-y-6">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    <i class="fas fa-key text-primary-500 mr-2"></i>
                                    Mot de passe actuel
                                </label>
                                <div class="relative">
                                    <input type="password" 
                                           name="currentPassword" 
                                           id="currentPassword"
                                           required
                                           class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-300 rounded-xl text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                                    <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    <i class="fas fa-key text-primary-500 mr-2"></i>
                                    Nouveau mot de passe
                                </label>
                                <div class="relative">
                                    <input type="password" 
                                           name="newPassword" 
                                           id="newPassword"
                                           required
                                           onkeyup="checkPasswordStrength()"
                                           class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-300 rounded-xl text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                                    <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <button type="button" 
                                            class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary-600"
                                            onclick="togglePassword('newPassword')">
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
                            
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">
                                    <i class="fas fa-redo text-primary-500 mr-2"></i>
                                    Confirmer le nouveau mot de passe
                                </label>
                                <div class="relative">
                                    <input type="password" 
                                           name="confirmPassword" 
                                           id="confirmPassword"
                                           required
                                           onkeyup="checkPasswordMatch()"
                                           class="w-full px-4 py-3 pl-12 bg-slate-50 border border-slate-300 rounded-xl text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all">
                                    <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400">
                                        <i class="fas fa-redo"></i>
                                    </div>
                                    <button type="button" 
                                            class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary-600"
                                            onclick="togglePassword('confirmPassword')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div id="matchMessage" class="mt-2 text-sm flex items-center gap-2"></div>
                            </div>
                            
                            <!-- Password Requirements -->
                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                                <h4 class="font-semibold text-slate-800 text-sm mb-2 flex items-center gap-2">
                                    <i class="fas fa-list-check text-primary-500"></i>
                                    Exigences de sécurité
                                </h4>
                                <ul class="text-xs text-slate-600 space-y-1">
                                    <li id="reqLength" class="flex items-center gap-2"><i class="fas fa-circle text-xs text-slate-300"></i> Au moins 8 caractères</li>
                                    <li id="reqNumber" class="flex items-center gap-2"><i class="fas fa-circle text-xs text-slate-300"></i> Contient un chiffre</li>
                                    <li id="reqUpper" class="flex items-center gap-2"><i class="fas fa-circle text-xs text-slate-300"></i> Contient une majuscule</li>
                                    <li id="reqSpecial" class="flex items-center gap-2"><i class="fas fa-circle text-xs text-slate-300"></i> Contient un caractère spécial</li>
                                </ul>
                            </div>
                            
                            <div class="pt-4 border-t border-slate-200">
                                <button type="submit" 
                                        name="changer"
                                        id="submitBtn"
                                        class="w-full py-4 bg-gradient-to-r from-primary-600 to-primary-700 text-white font-bold rounded-xl hover:shadow-lg transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed"
                                        disabled>
                                    <i class="fas fa-save mr-2"></i>
                                    Changer le mot de passe
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Recent Activity -->
                <div id="activity-section" class="glass rounded-2xl p-6 border border-slate-200 card-hover">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-xl font-bold text-slate-900">
                            <i class="fas fa-history text-primary-600 mr-2"></i>
                            Activité récente
                        </h2>
                        <div class="text-slate-500 text-sm">
                            <i class="fas fa-sync-alt mr-1"></i>
                            Dernière mise à jour
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 bg-emerald-100 rounded-xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-user-check text-emerald-600"></i>
                            </div>
                            <div>
                                <p class="text-slate-900 font-medium">Connexion réussie</p>
                                <p class="text-slate-600 text-sm">Aujourd'hui à <?= date('H:i') ?></p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-shield-alt text-blue-600"></i>
                            </div>
                            <div>
                                <p class="text-slate-900 font-medium">Session active</p>
                                <p class="text-slate-600 text-sm">Statut de sécurité : Élevé</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 bg-amber-100 rounded-xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-clock text-amber-600"></i>
                            </div>
                            <div>
                                <p class="text-slate-900 font-medium">Dernière modification</p>
                                <p class="text-slate-600 text-sm"><?= 
                                    isset($_SESSION['password_updated']) && $_SESSION['password_updated'] 
                                    ? 'Mot de passe changé récemment' 
                                    : 'Aucun changement récent' 
                                ?></p>
                            </div>
                        </div>
                        
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 bg-primary-100 rounded-xl flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-info-circle text-primary-600"></i>
                            </div>
                            <div>
                                <p class="text-slate-900 font-medium">Informations de compte</p>
                                <p class="text-slate-600 text-sm">Toutes les vérifications sont à jour</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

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
            const password = document.getElementById('newPassword').value;
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            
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
            
            // Check overall form validity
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
            const newPass = document.getElementById('newPassword').value;
            const confirm = document.getElementById('confirmPassword').value;
            const matchMessage = document.getElementById('matchMessage');
            
            if (confirm.length === 0) {
                matchMessage.innerHTML = '';
                return;
            }
            
            if (newPass === confirm) {
                matchMessage.innerHTML = '<i class="fas fa-check-circle text-emerald-500"></i><span class="text-emerald-600">Les mots de passe correspondent</span>';
            } else {
                matchMessage.innerHTML = '<i class="fas fa-times-circle text-rose-500"></i><span class="text-rose-600">Les mots de passe ne correspondent pas</span>';
            }
            
            checkFormValidity();
        }
        
        // Check overall form validity
        function checkFormValidity() {
            const currentPass = document.getElementById('currentPassword').value;
            const newPass = document.getElementById('newPassword').value;
            const confirm = document.getElementById('confirmPassword').value;
            const submitBtn = document.getElementById('submitBtn');
            
            const isValid = currentPass.length >= 1 && 
                           newPass.length >= 8 && 
                           newPass === confirm;
            
            submitBtn.disabled = !isValid;
        }

        // Profile edit mode
        function toggleEditMode() {
            const inputs = document.querySelectorAll('#profileForm input');
            const profileActions = document.getElementById('profileActions');
            
            inputs.forEach(input => {
                input.readOnly = !input.readOnly;
                input.classList.toggle('read-only:bg-slate-100');
                input.classList.toggle('read-only:cursor-not-allowed');
            });
            
            profileActions.classList.toggle('hidden');
        }
        
        function cancelEdit() {
            const inputs = document.querySelectorAll('#profileForm input');
            const profileActions = document.getElementById('profileActions');
            
            inputs.forEach(input => {
                input.readOnly = true;
                input.classList.add('read-only:bg-slate-100');
                input.classList.add('read-only:cursor-not-allowed');
            });
            
            // Reset form values
            document.getElementById('profileForm').reset();
            profileActions.classList.add('hidden');
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Check if there's a success message from password update
            <?php if(isset($_SESSION['password_updated'])): ?>
                // Clear the session flag
                <?php unset($_SESSION['password_updated']); ?>
            <?php endif; ?>

            // Animate cards on load
            const cards = document.querySelectorAll('.card-hover');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100 + (index * 100));
            });
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>