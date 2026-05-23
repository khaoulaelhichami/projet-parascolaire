<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParaScolaire | Plateforme de Gestion des Clubs</title>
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
                            200: '#0f4d02ff',
                            300: '#2f5812ff',
                            400: '#3c104dff',
                            500: '#3f382dff',
                            600: '#49296bff',
                            700: '#2d3d2fff',
                            800: 'rgba(246, 241, 252, 1)',
                            900: '#3c104dff',
                        },
                    }
                }
            }
        }
    </script>
    <style>
        .glass {
            background: #287045ff, transparent;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(229, 56, 17, 0.2);
        }
        .hero-gradient {
            background: radial-gradient(circle at top right, #284b36ff, transparent),
                        radial-gradient(circle at bottom left, #284b36ff, transparent);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-900 overflow-x-hidden">
    <!-- Navigation -->
    <nav class="fixed top-0 w-full z-50 glass border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center gap-2">
                    <div class="w-10 h-10 bg-primary-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-primary-200">
                        <i class="fas fa-graduation-cap text-xl"></i>
                    </div>
                    <span class="text-2xl font-extrabold tracking-tight text-slate-900">Para<span class="text-primary-600">Scolaire</span></span>
                </div>
                <div class="hidden md:flex items-center gap-8">
                    <a href="#roles" class="text-sm font-semibold text-slate-600 hover:text-primary-600 transition-colors">Accès</a>
                    <a href="#" class="text-sm font-semibold text-slate-600 hover:text-primary-600 transition-colors">À propos</a>
                    <a href="CONNEXION/student_login.php" class="px-5 py-2.5 bg-primary-600 text-white rounded-full text-sm font-bold hover:bg-primary-700 transition-all shadow-md shadow-primary-100">Connexion</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="relative pt-32 pb-20 lg:pt-48 lg:pb-32 hero-gradient overflow-hidden">
        <div class="absolute top-0 left-1/2 -translate-x-1/2 w-full h-full -z-10">
            <div class="absolute top-[-10%] right-[-10%] w-[500px] h-[500px] bg-primary-100 rounded-full blur-3xl opacity-50"></div>
            <div class="absolute bottom-[-10%] left-[-10%] w-[500px] h-[500px] bg-blue-50 rounded-full blur-3xl opacity-50"></div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-50 border border-primary-100 text-primary-700 text-xs font-bold mb-6 animate-bounce">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-primary-500"></span>
                </span>
                
            </div>
            <h1 class="text-5xl lg:text-7xl font-black text-slate-900 mb-8 leading-tight">
                Dynamisez votre vie <br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary-600 to-blue-500">Parascolaire</span>
            </h1>
            <p class="text-lg text-slate-600 max-w-2xl mx-auto mb-10 leading-relaxed">
                La plateforme centrale pour gérer vos clubs, organiser des événements mémorables et enrichir votre expérience universitaire au-delà des cours.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="#roles" class="w-full sm:w-auto px-8 py-4 bg-slate-900 text-white rounded-2xl font-bold hover:bg-slate-800 transition-all shadow-xl">Commencer maintenant</a>
                <a href="#" class="w-full sm:w-auto px-8 py-4 bg-white text-slate-900 border border-slate-200 rounded-2xl font-bold hover:bg-slate-50 transition-all">En savoir plus</a>
            </div>
        </div>
    </section>

    <!-- Roles Section -->
    <section id="roles" class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-3xl font-bold text-slate-900 mb-4">Choisissez votre portail</h2>
                <p class="text-slate-500">Accédez à votre espace dédié selon votre rôle dans l'organisation.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Étudiant -->
                <a href="CONNEXION/student_login.php" class="group relative p-8 bg-slate-50 rounded-3xl border border-slate-100 card-hover overflow-hidden">
                    <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                        <i class="fas fa-user-graduate text-8xl"></i>
                    </div>
                    <div class="w-14 h-14 bg-emerald-500 rounded-2xl flex items-center justify-center text-white mb-6 shadow-lg shadow-emerald-100">
                        <i class="fas fa-user-graduate text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-slate-900 mb-3">Étudiant</h3>
                    <p class="text-slate-600 mb-6">Découvrez les clubs, participez aux événements et boostez vos compétences sociales.</p>
                    <div class="flex items-center text-emerald-600 font-bold gap-2">
                        Accéder au portail <i class="fas fa-arrow-right text-sm group-hover:translate-x-2 transition-transform"></i>
                    </div>
                </a>

                <!-- Président -->
                <a href="CONNEXION/president_login.php" class="group relative p-8 bg-slate-50 rounded-3xl border border-slate-100 card-hover overflow-hidden">
                    <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                        <i class="fas fa-user-tie text-8xl"></i>
                    </div>
                    <div class="w-14 h-14 bg-amber-500 rounded-2xl flex items-center justify-center text-white mb-6 shadow-lg shadow-amber-100">
                        <i class="fas fa-user-tie text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-slate-900 mb-3">Président</h3>
                    <p class="text-slate-600 mb-6">Gérez vos membres, planifiez vos activités et communiquez efficacement avec votre club.</p>
                    <div class="flex items-center text-amber-600 font-bold gap-2">
                        Accéder au portail <i class="fas fa-arrow-right text-sm group-hover:translate-x-2 transition-transform"></i>
                    </div>
                </a>

                <!-- Administrateur -->
                <a href="CONNEXION/admin_login.php" class="group relative p-8 bg-slate-50 rounded-3xl border border-slate-100 card-hover overflow-hidden">
                    <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
                        <i class="fas fa-user-shield text-8xl"></i>
                    </div>
                    <div class="w-14 h-14 bg-rose-500 rounded-2xl flex items-center justify-center text-white mb-6 shadow-lg shadow-rose-100">
                        <i class="fas fa-user-shield text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-slate-900 mb-3">Administrateur</h3>
                    <p class="text-slate-600 mb-6">Supervisez l'ensemble de l'écosystème parascolaire et gérez les ressources globales.</p>
                    <div class="flex items-center text-rose-600 font-bold gap-2">
                        Accéder au portail <i class="fas fa-arrow-right text-sm group-hover:translate-x-2 transition-transform"></i>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-12 bg-slate-900 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row justify-between items-center gap-8">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-primary-600 rounded-lg flex items-center justify-center text-white">
                        <i class="fas fa-graduation-cap text-sm"></i>
                    </div>
                    <span class="text-xl font-bold tracking-tight">Para<span class="text-primary-400">Scolaire</span></span>
                </div>
                <p class="text-slate-400 text-sm">© 2024 Gestion Parascolaire. Conçu pour l'excellence universitaire.</p>
                <div class="flex gap-6">
                    <a href="#" class="text-slate-400 hover:text-white transition-colors"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-slate-400 hover:text-white transition-colors"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="text-slate-400 hover:text-white transition-colors"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Smooth reveal animation
        document.addEventListener('DOMContentLoaded', function() {
            const observerOptions = {
                threshold: 0.1
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('opacity-100', 'translate-y-0');
                        entry.target.classList.remove('opacity-0', 'translate-y-10');
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.card-hover').forEach(card => {
                card.classList.add('opacity-0', 'translate-y-10', 'transition-all', 'duration-700');
                observer.observe(card);
            });
        });
    </script>
</body>
</html>