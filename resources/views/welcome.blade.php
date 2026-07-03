<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VibEco — Sistem Penilaian Kebersihan Kelas Berbasis AI</title>

    <!-- Google Fonts: Plus Jakarta Sans & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        darkBg: '#020904',
                        darkCard: 'rgba(9, 24, 15, 0.45)',
                        ecoGreen: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                            950: '#052e16',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Custom CSS for Premium Design & Micro-animations -->
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #020904;
            overflow-x: hidden;
        }

        /* Ambient glows */
        .glow-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(150px);
            opacity: 0.12;
            pointer-events: none;
            mix-blend-mode: screen;
        }

        /* Glassmorphism card */
        .glass-card {
            background: rgba(9, 24, 15, 0.5);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(34, 197, 94, 0.15);
            box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.7);
        }

        .glass-card-hover {
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .glass-card-hover:hover {
            transform: translateY(-6px) scale(1.02);
            border-color: rgba(34, 197, 94, 0.4);
            box-shadow: 0 20px 40px -5px rgba(34, 197, 94, 0.15);
            background: rgba(9, 28, 17, 0.65);
        }

        /* Keyframe animations */
        @keyframes float-leaf {
            0% {
                transform: translateY(0px) rotate(0deg) translateX(0px);
                opacity: 0;
            }
            10% {
                opacity: 0.6;
            }
            90% {
                opacity: 0.6;
            }
            100% {
                transform: translateY(-100vh) rotate(360deg) translateX(50px);
                opacity: 0;
            }
        }

        @keyframes scan-line-movement {
            0%, 100% {
                top: 0%;
            }
            50% {
                top: 100%;
            }
        }

        @keyframes pulse-slow {
            0%, 100% {
                opacity: 0.1;
                transform: scale(1);
            }
            50% {
                opacity: 0.2;
                transform: scale(1.15);
            }
        }

        /* Floating Leaves */
        .leaf-particle {
            position: absolute;
            width: 14px;
            height: 14px;
            pointer-events: none;
            background: linear-gradient(135deg, #4ade80, #10b981);
            border-radius: 0 100% 0 100%;
            animation: float-leaf 15s linear infinite;
        }

        .scanner-line {
            height: 3px;
            background: linear-gradient(to right, transparent, #22c55e, transparent);
            box-shadow: 0 0 8px #22c55e, 0 0 16px #4ade80;
            position: absolute;
            width: 100%;
            animation: scan-line-movement 3.5s ease-in-out infinite;
        }

        .pulse-light {
            animation: pulse-slow 8s ease-in-out infinite;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #020904;
        }
        ::-webkit-scrollbar-thumb {
            background: #14532d;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #22c55e;
        }

        /* Timeline and flow animations */
        .flow-line {
            background: linear-gradient(90deg, rgba(34,197,94,0.1) 0%, rgba(34,197,94,0.8) 50%, rgba(34,197,94,0.1) 100%);
            background-size: 200% auto;
            animation: flowGlow 3s linear infinite;
        }

        @keyframes flowGlow {
            0% {
                background-position: 0% 50%;
            }
            100% {
                background-position: -200% 50%;
            }
        }

        /* Scroll Animate Classes */
        .fade-in-element {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1), transform 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .fade-in-element.visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body class="text-slate-100 min-h-screen relative antialiased selection:bg-ecoGreen-500 selection:text-slate-950 font-sans">

    <!-- Leaf Floating Background -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none z-0 opacity-50" id="leaf-container">
        <!-- Leaves will be generated dynamically by JS -->
    </div>

    <!-- Background Ambient Lights -->
    <div class="absolute top-0 left-0 w-full h-[1200px] overflow-hidden pointer-events-none z-0">
        <div class="glow-orb top-[-10%] left-[-10%] w-[60%] h-[50%] bg-emerald-500/10 pulse-light"></div>
        <div class="glow-orb top-[30%] right-[-15%] w-[60%] h-[60%] bg-lime-500/10 pulse-light" style="animation-delay: 3s;"></div>
        <div class="glow-orb top-[70%] left-[10%] w-[50%] h-[50%] bg-teal-500/10 pulse-light" style="animation-delay: 5s;"></div>
    </div>

    <!-- Navigation Header -->
    <header class="sticky top-0 z-50 w-full bg-darkBg/75 backdrop-blur-md border-b border-ecoGreen-950/40">
        <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-ecoGreen-500 to-emerald-300 flex items-center justify-center shadow-lg shadow-ecoGreen-500/20 group-hover:scale-110 transition-transform duration-300">
                    <span class="text-xl font-bold text-slate-950 font-outfit">🌱</span>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-xl font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white via-slate-100 to-ecoGreen-400 font-outfit">VibEco</span>
                        <span class="bg-ecoGreen-500/10 border border-ecoGreen-500/20 text-ecoGreen-400 text-[9px] font-bold px-1.5 py-0.5 rounded">AI</span>
                    </div>
                    <span class="block text-[9px] text-slate-400 font-semibold tracking-wider uppercase leading-none">SMKN 1 Cianjur</span>
                </div>
            </div>

            <nav class="hidden md:flex items-center gap-8">
                <a href="#tentang" class="text-sm text-slate-300 hover:text-ecoGreen-400 transition font-medium">Tentang</a>
                <a href="#fitur" class="text-sm text-slate-300 hover:text-ecoGreen-400 transition font-medium">Fitur Utama</a>
                <a href="#cara-kerja" class="text-sm text-slate-300 hover:text-ecoGreen-400 transition font-medium">Cara Kerja</a>
                <a href="#arsitektur" class="text-sm text-slate-300 hover:text-ecoGreen-400 transition font-medium">Arsitektur</a>
                <a href="#tim" class="text-sm text-slate-300 hover:text-ecoGreen-400 transition font-medium">Tim</a>
            </nav>

            <div class="flex items-center gap-3">
                <a href="{{ Route::has('admin.login') ? route('admin.login') : '/admin/login' }}" class="glass-card hover:bg-ecoGreen-500/10 border border-ecoGreen-500/30 hover:border-ecoGreen-500/50 text-ecoGreen-400 hover:text-white px-4 py-2 rounded-xl text-xs font-semibold transition-all duration-300 flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                    </svg>
                    Portal Admin
                </a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="relative z-10 w-full max-w-7xl mx-auto px-6 space-y-36 pb-24">

        <!-- 1. Hero Section -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center pt-8 lg:pt-16 min-h-[calc(100vh-80px)]">
            <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                <!-- Promo Badge -->
                <div class="inline-flex items-center gap-2 bg-ecoGreen-500/10 border border-ecoGreen-500/20 text-ecoGreen-400 px-4 py-1.5 rounded-full text-xs font-semibold uppercase tracking-wider">
                    <span class="w-2.5 h-2.5 rounded-full bg-ecoGreen-400 animate-ping"></span>
                    Exhibition LKSN 2026 — SMKN 1 Cianjur
                </div>

                <!-- Headline -->
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight font-outfit">
                    Budayakan Kelas Bersih Bersama <span class="bg-clip-text text-transparent bg-gradient-to-r from-ecoGreen-400 via-emerald-300 to-lime-300">VibEco AI</span>
                </h1>

                <!-- Tagline -->
                <p class="text-slate-300 text-lg leading-relaxed font-light">
                    Sistem Penilaian Kebersihan Kelas Berbasis **Artificial Intelligence (AI)** terverifikasi. Mengoptimalkan piket harian menggunakan analisis visual **Gemini Vision API** demi lingkungan belajar sekolah yang lebih sehat dan asri.
                </p>

                <!-- Project Stack Badges -->
                <div class="flex flex-wrap gap-2 justify-center lg:justify-start pt-2">
                    <span class="inline-flex items-center gap-1.5 bg-slate-900 border border-slate-800 text-slate-300 px-3 py-1 rounded-lg text-xs font-medium">
                        <img src="https://img.icons8.com/color/48/flutter.png" class="w-4 h-4" alt="Flutter"> Flutter Mobile
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-slate-900 border border-slate-800 text-slate-300 px-3 py-1 rounded-lg text-xs font-medium">
                        <img src="https://img.icons8.com/fluency/48/laravel.png" class="w-4 h-4" alt="Laravel"> Laravel API
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-slate-900 border border-slate-800 text-slate-300 px-3 py-1 rounded-lg text-xs font-medium">
                        <img src="https://img.icons8.com/color/48/mysql-logo.png" class="w-4 h-4" alt="MySQL"> MySQL Database
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-slate-900 border border-slate-800 text-slate-300 px-3 py-1 rounded-lg text-xs font-medium">
                        <span class="w-2 h-2 rounded-full bg-purple-500"></span> Gemini Vision API
                    </span>
                    <span class="inline-flex items-center gap-1.5 bg-slate-900 border border-slate-800 text-slate-300 px-3 py-1 rounded-lg text-xs font-medium">
                        🛡️ Lisensi Edukasi
                    </span>
                </div>

                <!-- Download Actions -->
                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start pt-4">
                    <a href="https://github.com/putrimaulidiayusuf/vibeco-app-students/releases/download/v1.0.0/vibeco-siswa.apk" class="bg-gradient-to-r from-ecoGreen-500 to-emerald-500 hover:from-ecoGreen-400 hover:to-emerald-400 text-slate-950 font-bold px-8 py-4 rounded-2xl shadow-lg shadow-ecoGreen-500/25 hover:shadow-ecoGreen-500/40 transition-all duration-300 transform hover:-translate-y-1 inline-flex items-center justify-center gap-3">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M17.523 15.3l1.816 3.146a.5.5 0 0 1-.183.682.498.498 0 0 1-.682-.183L16.63 15.75c-1.488.675-3.183 1.05-4.995 1.05-1.812 0-3.508-.375-4.996-1.05l-1.83 3.146a.498.498 0 0 1-.682.183.5.5 0 0 1-.183-.682L6.76 15.3C3.937 13.688 2.03 10.74 2 7.3H22c-.03 3.44-1.937 6.388-4.76 8zm-8.23-7.05a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5zm5.42 0a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5z"/>
                        </svg>
                        <div class="text-left leading-tight">
                            <span class="block text-[9px] uppercase font-semibold text-slate-950/70">Aplikasi Siswa</span>
                            <span class="text-sm font-bold">Unduh APK</span>
                        </div>
                    </a>

                    <a href="https://github.com/putrimaulidiayusuf/vibeco-app-teachers/releases/download/v1.0.0/vibeco-guru.apk" class="glass-card hover:bg-ecoGreen-500/10 border border-ecoGreen-500/20 hover:border-ecoGreen-500/40 text-ecoGreen-400 hover:text-white font-medium px-8 py-4 rounded-2xl transition-all duration-300 transform hover:-translate-y-1 inline-flex items-center justify-center gap-3">
                        <svg class="w-6 h-6 text-ecoGreen-400" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M17.523 15.3l1.816 3.146a.5.5 0 0 1-.183.682.498.498 0 0 1-.682-.183L16.63 15.75c-1.488.675-3.183 1.05-4.995 1.05-1.812 0-3.508-.375-4.996-1.05l-1.83 3.146a.498.498 0 0 1-.682.183.5.5 0 0 1-.183-.682L6.76 15.3C3.937 13.688 2.03 10.74 2 7.3H22c-.03 3.44-1.937 6.388-4.76 8zm-8.23-7.05a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5zm5.42 0a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5z"/>
                        </svg>
                        <div class="text-left leading-tight">
                            <span class="block text-[9px] uppercase font-semibold text-emerald-400/70">Aplikasi Guru</span>
                            <span class="text-sm font-bold">Unduh APK</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Interactive Mockup & Description Card Area -->
            <div class="lg:col-span-5 flex flex-col justify-center items-center gap-6 relative">
                <!-- Outer green glow -->
                <div class="absolute w-72 h-72 rounded-full bg-ecoGreen-500/10 blur-[80px] z-0 animate-pulse-slow"></div>

                <!-- 1 Mockup Container (Responsive Frame) -->
                <div class="relative mx-auto border-slate-800 bg-slate-900 border-[10px] sm:border-[12px] rounded-[2.5rem] sm:rounded-[3rem] h-[500px] sm:h-[580px] w-[240px] sm:w-[270px] shadow-[0_0_40px_rgba(34,197,94,0.15)] border-t-[12px] border-b-[12px] z-10 transition-transform duration-300 hover:scale-[1.01] hover:border-slate-800/80">
                    <!-- Punch Hole / Notch -->
                    <div class="absolute top-2.5 left-1/2 -translate-x-1/2 w-3.5 h-3.5 bg-black rounded-full z-30"></div>
                    
                    <!-- Screen Area -->
                    <div class="rounded-[1.8rem] sm:rounded-[2.4rem] overflow-hidden w-full h-full bg-[#030804] flex flex-col relative border border-slate-850">
                        
                        <!-- AI Scan Sweeping Laser Line -->
                        <div class="scanner-line z-20" id="scanner-bar"></div>

                        <!-- Slides Container -->
                        <div class="relative flex-1 w-full h-full overflow-hidden">
                            <!-- Slide 1: Pelajar -->
                            <div class="mockup-slide absolute inset-0 transition-opacity duration-700 opacity-100 z-10" data-index="0">
                                <img src="{{ asset('images/pelajar.jpeg') }}" class="w-full h-full object-cover object-top" alt="Aplikasi Siswa Pelajar">
                                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 bg-ecoGreen-950/90 backdrop-blur border border-ecoGreen-500/30 text-ecoGreen-400 font-mono text-[9px] font-bold px-2.5 py-1 rounded-full shadow-lg whitespace-nowrap">
                                    👤 APLIKASI PELAJAR
                                </div>
                            </div>
                            <!-- Slide 2: Guru Biasa -->
                            <div class="mockup-slide absolute inset-0 transition-opacity duration-700 opacity-0 z-0" data-index="1">
                                <img src="{{ asset('images/guru_biasa.jpeg') }}" class="w-full h-full object-cover object-top" alt="Aplikasi Guru Umum">
                                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 bg-ecoGreen-950/90 backdrop-blur border border-ecoGreen-500/30 text-ecoGreen-400 font-mono text-[9px] font-bold px-2.5 py-1 rounded-full shadow-lg whitespace-nowrap">
                                    👨‍🏫 APLIKASI GURU UMUM
                                </div>
                            </div>
                            <!-- Slide 3: Guru Wali Kelas -->
                            <div class="mockup-slide absolute inset-0 transition-opacity duration-700 opacity-0 z-0" data-index="2">
                                <img src="{{ asset('images/guru_walikelas.jpeg') }}" class="w-full h-full object-cover object-top" alt="Aplikasi Guru Wali Kelas">
                                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 bg-ecoGreen-950/90 backdrop-blur border border-ecoGreen-500/30 text-ecoGreen-400 font-mono text-[9px] font-bold px-2.5 py-1 rounded-full shadow-lg whitespace-nowrap">
                                    🏫 TAMPILAN WALI KELAS
                                </div>
                            </div>
                            <!-- Slide 4: Guru PLH -->
                            <div class="mockup-slide absolute inset-0 transition-opacity duration-700 opacity-0 z-0" data-index="3">
                                <img src="{{ asset('images/guru_plh.jpeg') }}" class="w-full h-full object-cover object-top" alt="Aplikasi Guru PLH">
                                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 bg-emerald-950/95 backdrop-blur border border-emerald-500/30 text-ecoGreen-400 font-mono text-[9px] font-bold px-2.5 py-1 rounded-full shadow-lg whitespace-nowrap">
                                    🔬 VALIDATOR GURU PLH
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabs Selectors -->
                <div class="flex flex-wrap justify-center gap-1.5 max-w-md mx-auto z-10">
                    <button onclick="setSlide(0)" class="role-tab px-3 py-1.5 rounded-xl text-[11px] font-semibold border transition-all duration-300 flex items-center gap-1 bg-ecoGreen-500/20 text-ecoGreen-400 border-ecoGreen-500/40" id="btn-slide-0">
                        Siswa
                    </button>
                    <button onclick="setSlide(1)" class="role-tab px-3 py-1.5 rounded-xl text-[11px] font-semibold border transition-all duration-300 flex items-center gap-1 bg-slate-900/60 text-slate-400 border-slate-800 hover:border-slate-700 hover:text-white" id="btn-slide-1">
                        Guru Umum
                    </button>
                    <button onclick="setSlide(2)" class="role-tab px-3 py-1.5 rounded-xl text-[11px] font-semibold border transition-all duration-300 flex items-center gap-1 bg-slate-900/60 text-slate-400 border-slate-800 hover:border-slate-700 hover:text-white" id="btn-slide-2">
                        Wali Kelas
                    </button>
                    <button onclick="setSlide(3)" class="role-tab px-3 py-1.5 rounded-xl text-[11px] font-semibold border transition-all duration-300 flex items-center gap-1 bg-slate-900/60 text-slate-400 border-slate-800 hover:border-slate-700 hover:text-white" id="btn-slide-3">
                        Guru PLH
                    </button>
                </div>

                <!-- Dynamic Description Box -->
                <div class="glass-card p-5 rounded-2xl border border-ecoGreen-500/20 w-full max-w-[340px] z-10 transition-all duration-300 transform scale-100" id="role-description-box">
                    <h4 class="text-xs font-bold text-white mb-2 flex items-center gap-2 uppercase tracking-wider" id="role-title">
                        <span class="w-2.5 h-2.5 rounded-full bg-ecoGreen-400"></span>
                        👤 Siswa (Pelajar)
                    </h4>
                    <p class="text-[11px] text-slate-300 leading-relaxed font-light" id="role-desc">
                        Mengambil foto kondisi kelas secara real-time melalui aplikasi mobile. Foto akan dikirim ke backend untuk dianalisis kebersihan sampahnya oleh Gemini AI. Siswa juga menerima panduan rekomendasi tindakan perbaikan serta memantau poin & leaderboard.
                    </p>
                </div>
            </div>
        </section>

        <!-- 2. Tentang Project & Latar Belakang Section -->
        <section id="tentang" class="space-y-16 fade-in-element">
            <div class="text-center space-y-3">
                <span class="text-ecoGreen-400 text-xs font-bold uppercase tracking-widest block font-outfit">Tentang Project</span>
                <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight font-outfit">Solusi AI Penjaga Kebersihan Kelas</h2>
                <div class="w-16 h-1 bg-gradient-to-r from-ecoGreen-500 to-lime-400 mx-auto rounded-full"></div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
                <!-- Info Tentang Project -->
                <div class="lg:col-span-6 glass-card p-8 rounded-3xl flex flex-col justify-between border border-ecoGreen-950">
                    <div class="space-y-4">
                        <div class="w-12 h-12 rounded-2xl bg-ecoGreen-500/10 border border-ecoGreen-500/20 flex items-center justify-center text-ecoGreen-400 text-2xl">🌱</div>
                        <h3 class="text-2xl font-bold text-white font-outfit">Mengenal VibEco</h3>
                        <p class="text-slate-300 text-sm leading-relaxed font-light">
                            **VibEco** (Vibe & Ecology) adalah platform penilaian kebersihan kelas berbasis **Kecerdasan Buatan (AI)** yang dirancang untuk mendukung budaya hidup sehat di lingkungan sekolah.
                        </p>
                        <p class="text-slate-300 text-sm leading-relaxed font-light">
                            Aplikasi ini memanfaatkan kecanggihan **Gemini Vision API** untuk menganalisis kiriman foto kelas siswa, mendeteksi sampah, menilai kebersihan secara objektif, serta mengeluarkan rekomendasi tindakan perbaikan yang jelas.
                        </p>
                    </div>

                    <div class="border-t border-ecoGreen-950/60 pt-4 mt-6 flex items-center gap-3">
                        <span class="text-[11px] text-ecoGreen-400 bg-ecoGreen-500/10 border border-ecoGreen-500/20 px-2.5 py-1 rounded-full font-bold">Human in the Loop</span>
                        <span class="text-xs text-slate-400 font-light">Hasil analisis diverifikasi oleh Guru PLH sebelum dipublikasikan.</span>
                    </div>
                </div>

                <!-- Latar Belakang (Grid Banding) -->
                <div class="lg:col-span-6 space-y-4 flex flex-col justify-between">
                    <div class="bg-red-500/5 border border-red-500/10 p-6 rounded-3xl space-y-4">
                        <h4 class="text-red-400 text-sm font-bold uppercase tracking-wider flex items-center gap-2">
                            ⚠️ Masalah Penilaian Manual
                        </h4>
                        <ul class="space-y-2 text-xs text-slate-300 font-light">
                            <li class="flex items-start gap-2">
                                <span class="text-red-500 font-bold">•</span>
                                <span>**Penilaian Subjektif**: Penilaian kebersihan antar guru/kader sering tidak seragam.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="text-red-500 font-bold">•</span>
                                <span>**Lambat & Manual**: Memerlukan waktu lama untuk berkeliling dan mencatat manual.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="text-red-500 font-bold">•</span>
                                <span>**Minim Feedback**: Siswa tidak tahu detail apa saja yang harus diperbaiki di kelasnya.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="text-red-500 font-bold">•</span>
                                <span>**Budaya Tidak Konsisten**: Motivasi piket harian menurun karena tidak ada sistem apresiasi.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="bg-ecoGreen-500/5 border border-ecoGreen-500/10 p-6 rounded-3xl space-y-4">
                        <h4 class="text-ecoGreen-400 text-sm font-bold uppercase tracking-wider flex items-center gap-2">
                            ✅ Solusi Pintar VibEco
                        </h4>
                        <ul class="space-y-2 text-xs text-slate-300 font-light">
                            <li class="flex items-start gap-2">
                                <span class="text-ecoGreen-400 font-bold">✔</span>
                                <span>**Penilaian Objektif**: Didukung analisis visual AI yang konsisten.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="text-ecoGreen-400 font-bold">✔</span>
                                <span>**Cepat & Terukur**: Foto dikirim dan dianalisis dalam hitungan detik.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="text-ecoGreen-400 font-bold">✔</span>
                                <span>**Rekomendasi Nyata**: Memberikan saran tindakan pembersihan langsung ke kelas.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="text-ecoGreen-400 font-bold">✔</span>
                                <span>**Leaderboard & Poin**: Mengubah piket menjadi kompetisi positif yang seru.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Fitur Utama Section -->
        <section id="fitur" class="space-y-16 fade-in-element">
            <div class="text-center space-y-3">
                <span class="text-ecoGreen-400 text-xs font-bold uppercase tracking-widest block font-outfit">Fitur Unggulan</span>
                <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight font-outfit">Sistem Cerdas Penuh Inovasi</h2>
                <div class="w-16 h-1 bg-gradient-to-r from-ecoGreen-500 to-lime-400 mx-auto rounded-full"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Fitur 1 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4 flex flex-col justify-between border border-ecoGreen-950">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-ecoGreen-500/10 border border-ecoGreen-500/20 flex items-center justify-center text-ecoGreen-400 text-xl">🤖</div>
                        <h3 class="text-lg font-bold text-white font-outfit">Analisis Kebersihan AI</h3>
                        <p class="text-slate-400 text-xs leading-relaxed font-light">
                            Menggunakan **Gemini Vision API** untuk menganalisis objek sampah, tumpukan debu, tata letak meja kursi, hingga area papan tulis secara otomatis dan cepat.
                        </p>
                    </div>
                    <span class="text-[10px] text-ecoGreen-400 font-mono tracking-widest block mt-4">GEMINI VISION</span>
                </div>

                <!-- Fitur 2 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4 flex flex-col justify-between border border-ecoGreen-950">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-ecoGreen-500/10 border border-ecoGreen-500/20 flex items-center justify-center text-ecoGreen-400 text-xl">📋</div>
                        <h3 class="text-lg font-bold text-white font-outfit">Rekomendasi Tindakan</h3>
                        <p class="text-slate-400 text-xs leading-relaxed font-light">
                            AI memberikan umpan balik rinci berupa saran tindakan seperti "Buang sampah plastik di pojok belakang", "Rapikan kursi baris tiga", atau "Sapu lantai depan papan tulis".
                        </p>
                    </div>
                    <span class="text-[10px] text-ecoGreen-400 font-mono tracking-widest block mt-4">ACTIONABLE INSIGHT</span>
                </div>

                <!-- Fitur 3 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4 flex flex-col justify-between border border-ecoGreen-950">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-ecoGreen-500/10 border border-ecoGreen-500/20 flex items-center justify-center text-ecoGreen-400 text-xl">👨‍🏫</div>
                        <h3 class="text-lg font-bold text-white font-outfit">Human in the Loop</h3>
                        <p class="text-slate-400 text-xs leading-relaxed font-light">
                            Validator Guru PLH melakukan pengecekan visual akhir terhadap skor AI untuk memastikan penilaian tetap rasional dan adil sebelum data resmi diterbitkan ke leaderboard.
                        </p>
                    </div>
                    <span class="text-[10px] text-ecoGreen-400 font-mono tracking-widest block mt-4">HUMAN VALIDATION</span>
                </div>

                <!-- Fitur 4 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4 flex flex-col justify-between border border-ecoGreen-950">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-ecoGreen-500/10 border border-ecoGreen-500/20 flex items-center justify-center text-ecoGreen-400 text-xl">🏆</div>
                        <h3 class="text-lg font-bold text-white font-outfit">Leaderboard Dinamis</h3>
                        <p class="text-slate-400 text-xs leading-relaxed font-light">
                            Setiap kelas yang mengumpulkan skor kebersihan yang tervalidasi akan memperoleh poin kebersihan sekolah, memicu kompetisi hijau yang sehat antarkelas.
                        </p>
                    </div>
                    <span class="text-[10px] text-ecoGreen-400 font-mono tracking-widest block mt-4">GAMIFICATION</span>
                </div>

                <!-- Fitur 5 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4 flex flex-col justify-between border border-ecoGreen-950">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-ecoGreen-500/10 border border-ecoGreen-500/20 flex items-center justify-center text-ecoGreen-400 text-xl">📊</div>
                        <h3 class="text-lg font-bold text-white font-outfit">Monitoring Dashboard</h3>
                        <p class="text-slate-400 text-xs leading-relaxed font-light">
                            Sekolah dan pihak manajemen dapat memantau riwayat penilaian harian, perkembangan kebersihan, grafik kepatuhan piket harian secara real-time.
                        </p>
                    </div>
                    <span class="text-[10px] text-ecoGreen-400 font-mono tracking-widest block mt-4">ANALYTICS</span>
                </div>

                <!-- Fitur 6 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4 flex flex-col justify-between border border-ecoGreen-950">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-xl bg-ecoGreen-500/10 border border-ecoGreen-500/20 flex items-center justify-center text-ecoGreen-400 text-xl">🔒</div>
                        <h3 class="text-lg font-bold text-white font-outfit">Responsible & Privacy AI</h3>
                        <p class="text-slate-400 text-xs leading-relaxed font-light">
                            Menghindari pengambilan foto wajah siswa, tidak menyimpan data pribadi, serta memprioritaskan privasi sesuai prinsip AI yang etis dan bertanggung jawab.
                        </p>
                    </div>
                    <span class="text-[10px] text-ecoGreen-400 font-mono tracking-widest block mt-4">RESPONSIBLE AI</span>
                </div>
            </div>
        </section>

        <!-- 4. Cara Kerja Section -->
        <section id="cara-kerja" class="space-y-16 fade-in-element">
            <div class="text-center space-y-3">
                <span class="text-ecoGreen-400 text-xs font-bold uppercase tracking-widest block font-outfit">Alur Sistem</span>
                <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight font-outfit">Bagaimana VibEco Bekerja?</h2>
                <div class="w-16 h-1 bg-gradient-to-r from-ecoGreen-500 to-lime-400 mx-auto rounded-full"></div>
            </div>

            <!-- Steps Progress List -->
            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6 relative">
                <!-- Step 1 -->
                <div class="glass-card p-6 rounded-2xl border border-ecoGreen-950 relative overflow-hidden flex flex-col justify-between min-h-[180px]">
                    <div class="absolute right-3 top-3 text-4xl font-extrabold text-ecoGreen-500/10">01</div>
                    <span class="text-xs text-ecoGreen-400 font-semibold tracking-wider block mb-2">SISWA</span>
                    <h4 class="text-sm font-bold text-white mb-2">Ambil Foto Kelas</h4>
                    <p class="text-[11px] text-slate-400 leading-relaxed font-light">
                        Siswa piket mengambil foto kondisi kelas secara menyeluruh setelah membersihkan kelas menggunakan aplikasi mobile Flutter.
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="glass-card p-6 rounded-2xl border border-ecoGreen-950 relative overflow-hidden flex flex-col justify-between min-h-[180px]">
                    <div class="absolute right-3 top-3 text-4xl font-extrabold text-ecoGreen-500/10">02</div>
                    <span class="text-xs text-ecoGreen-400 font-semibold tracking-wider block mb-2">LARAVEL BACKEND</span>
                    <h4 class="text-sm font-bold text-white mb-2">Kirim & Teruskan</h4>
                    <p class="text-[11px] text-slate-400 leading-relaxed font-light">
                        Laravel backend API menerima berkas foto kelas secara aman dan meneruskannya ke integrasi model kecerdasan buatan.
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="glass-card p-6 rounded-2xl border border-ecoGreen-950 relative overflow-hidden flex flex-col justify-between min-h-[180px]">
                    <div class="absolute right-3 top-3 text-4xl font-extrabold text-ecoGreen-500/10">03</div>
                    <span class="text-xs text-ecoGreen-400 font-semibold tracking-wider block mb-2">GEMINI AI</span>
                    <h4 class="text-sm font-bold text-white mb-2">Analisis Visual & Skor</h4>
                    <p class="text-[11px] text-slate-400 leading-relaxed font-light">
                        Gemini Vision API memindai foto, mengenali keberadaan sampah, debu, ketidakrapian, lalu menghitung estimasi skor kebersihan.
                    </p>
                </div>

                <!-- Step 4 -->
                <div class="glass-card p-6 rounded-2xl border border-ecoGreen-950 relative overflow-hidden flex flex-col justify-between min-h-[180px]">
                    <div class="absolute right-3 top-3 text-4xl font-extrabold text-ecoGreen-500/10">04</div>
                    <span class="text-xs text-ecoGreen-400 font-semibold tracking-wider block mb-2">GURU PLH</span>
                    <h4 class="text-sm font-bold text-white mb-2">Validasi & Leaderboard</h4>
                    <p class="text-[11px] text-slate-400 leading-relaxed font-light">
                        Guru PLH memberikan verifikasi akhir. Jika disetujui, poin kelas bertambah dan leaderboard diperbarui secara otomatis.
                    </p>
                </div>
            </div>
        </section>

        <!-- 5. Arsitektur Sistem Section -->
        <section id="arsitektur" class="space-y-16 fade-in-element">
            <div class="text-center space-y-3">
                <span class="text-ecoGreen-400 text-xs font-bold uppercase tracking-widest block font-outfit">Sistem Infrastruktur</span>
                <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight font-outfit">Arsitektur Data Alir VibEco</h2>
                <div class="w-16 h-1 bg-gradient-to-r from-ecoGreen-500 to-lime-400 mx-auto rounded-full"></div>
            </div>

            <!-- Interactive Diagram Box -->
            <div class="glass-card p-8 rounded-3xl border border-ecoGreen-950 max-w-5xl mx-auto space-y-8">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-center text-center">
                    
                    <!-- Node 1 -->
                    <div class="bg-slate-950/80 p-4 rounded-xl border border-ecoGreen-950 hover:border-ecoGreen-500/30 transition-all duration-300">
                        <div class="text-2xl mb-1">👤</div>
                        <h5 class="text-xs font-bold text-white uppercase tracking-wider">Siswa Piket</h5>
                        <p class="text-[9px] text-slate-400 mt-1">Mengambil foto kondisi ruang kelas.</p>
                    </div>

                    <!-- Connect Line 1 -->
                    <div class="hidden md:flex flex-col items-center justify-center">
                        <div class="h-0.5 w-full flow-line rounded"></div>
                        <span class="text-[8px] text-ecoGreen-400 font-mono mt-1">UPLOAD FOTO</span>
                    </div>

                    <!-- Node 2 -->
                    <div class="bg-slate-950/80 p-4 rounded-xl border border-ecoGreen-950 hover:border-ecoGreen-500/30 transition-all duration-300">
                        <div class="text-2xl mb-1">📱</div>
                        <h5 class="text-xs font-bold text-white uppercase tracking-wider">Flutter Mobile</h5>
                        <p class="text-[9px] text-slate-400 mt-1">Mengirim data multipart form data.</p>
                    </div>

                    <!-- Connect Line 2 -->
                    <div class="hidden md:flex flex-col items-center justify-center">
                        <div class="h-0.5 w-full flow-line rounded"></div>
                        <span class="text-[8px] text-ecoGreen-400 font-mono mt-1">REST API (POST)</span>
                    </div>

                    <!-- Node 3 -->
                    <div class="bg-slate-950/80 p-4 rounded-xl border border-ecoGreen-950 hover:border-ecoGreen-500/30 transition-all duration-300">
                        <div class="text-2xl mb-1">⚙️</div>
                        <h5 class="text-xs font-bold text-white uppercase tracking-wider">Laravel API</h5>
                        <p class="text-[9px] text-slate-400 mt-1">Gateway validasi auth & API router.</p>
                    </div>
                </div>

                <!-- Vertical connector for md screens -->
                <div class="hidden md:flex justify-center items-center h-8">
                    <div class="w-0.5 h-full bg-ecoGreen-500/30"></div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-center text-center">
                    <!-- Node 4 -->
                    <div class="bg-slate-950/80 p-4 rounded-xl border border-ecoGreen-950 hover:border-ecoGreen-500/30 transition-all duration-300">
                        <div class="text-2xl mb-1">🤖</div>
                        <h5 class="text-xs font-bold text-white uppercase tracking-wider">Gemini Vision AI</h5>
                        <p class="text-[9px] text-slate-400 mt-1">Analisis visual & hasilkan rekomendasi.</p>
                    </div>

                    <!-- Connect Line 3 -->
                    <div class="hidden md:flex flex-col items-center justify-center">
                        <div class="h-0.5 w-full flow-line rounded"></div>
                        <span class="text-[8px] text-ecoGreen-400 font-mono mt-1">FEEDBACK SKOR</span>
                    </div>

                    <!-- Node 5 -->
                    <div class="bg-slate-950/80 p-4 rounded-xl border border-ecoGreen-950 hover:border-ecoGreen-500/30 transition-all duration-300">
                        <div class="text-2xl mb-1">👨‍🏫</div>
                        <h5 class="text-xs font-bold text-white uppercase tracking-wider">Guru PLH (HITL)</h5>
                        <p class="text-[9px] text-slate-400 mt-1">Validasi akhir kebenaran laporan.</p>
                    </div>

                    <!-- Connect Line 4 -->
                    <div class="hidden md:flex flex-col items-center justify-center">
                        <div class="h-0.5 w-full flow-line rounded"></div>
                        <span class="text-[8px] text-ecoGreen-400 font-mono mt-1">SQL SAVE & PUSH</span>
                    </div>

                    <!-- Node 6 -->
                    <div class="bg-slate-950/80 p-4 rounded-xl border border-ecoGreen-950 hover:border-ecoGreen-500/30 transition-all duration-300">
                        <div class="text-2xl mb-1">🏆</div>
                        <h5 class="text-xs font-bold text-white uppercase tracking-wider">Leaderboard</h5>
                        <p class="text-[9px] text-slate-400 mt-1">MySQL diperbarui, poin & peringkat tampil.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6. Responsible AI & Impact Section -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch fade-in-element">
            <!-- Responsible AI -->
            <div class="lg:col-span-6 glass-card p-8 rounded-3xl border border-ecoGreen-950 flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-ecoGreen-500/10 border border-ecoGreen-500/20 flex items-center justify-center text-ecoGreen-400 text-xl">🛡️</div>
                    <h3 class="text-2xl font-bold text-white font-outfit">Responsible AI</h3>
                    <p class="text-slate-300 text-xs leading-relaxed font-light">
                        VibEco menerapkan prinsip kecerdasan buatan yang bertanggung jawab untuk melindungi ekosistem sekolah secara etis:
                    </p>
                    <ul class="space-y-2.5 text-xs text-slate-400 font-light">
                        <li class="flex gap-2">
                            <span class="text-ecoGreen-400">✔</span>
                            <span>**Human in the Loop**: Guru PLH memiliki keputusan akhir untuk validasi skor kebersihan.</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="text-ecoGreen-400">✔</span>
                            <span>**Privasi Data**: Sistem dirancang untuk tidak menyimpan wajah siswa maupun identitas sensitif lainnya.</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="text-ecoGreen-400">✔</span>
                            <span>**AI Sebagai Rekomendasi**: Penilaian AI murni sebagai usulan optimasi pembersihan, bukan penentu hukuman.</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Dampak Nyata -->
            <div class="lg:col-span-6 glass-card p-8 rounded-3xl border border-ecoGreen-950 flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-ecoGreen-500/10 border border-ecoGreen-500/20 flex items-center justify-center text-ecoGreen-400 text-xl">🌿</div>
                    <h3 class="text-2xl font-bold text-white font-outfit">Dampak Ekologi & Edukasi</h3>
                    <p class="text-slate-300 text-xs leading-relaxed font-light">
                        Implementasi terpadu VibEco di sekolah memberikan dampak nyata bagi pembentukan karakter peduli lingkungan:
                    </p>
                    <ul class="space-y-2.5 text-xs text-slate-400 font-light">
                        <li class="flex gap-2">
                            <span class="text-ecoGreen-400">🌿</span>
                            <span>**Aksi Iklim Lokal**: Mengurangi produksi sampah kelas tidak terkelola lewat perubahan perilaku harian.</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="text-ecoGreen-400">🌿</span>
                            <span>**Budaya Bersih Berkelanjutan**: Mendorong kesadaran piket harian lewat sistem kompetisi leaderboard gamifikasi.</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="text-ecoGreen-400">🌿</span>
                            <span>**Efisiensi Guru**: Membantu guru mengevaluasi ruang kelas tanpa memakan banyak waktu berkeliling sekolah.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- 7. Tim Pengembang & Kompetisi Section -->
        <section id="tim" class="space-y-16 fade-in-element">
            <div class="text-center space-y-3">
                <span class="text-ecoGreen-400 text-xs font-bold uppercase tracking-widest block font-outfit">Tim Pengembang</span>
                <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight font-outfit">Di Balik VibEco</h2>
                <div class="w-16 h-1 bg-gradient-to-r from-ecoGreen-500 to-lime-400 mx-auto rounded-full"></div>
            </div>

            <!-- Team Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
                <!-- Member 1 -->
                <div class="glass-card p-6 rounded-2xl border border-ecoGreen-950 text-center space-y-3">
                    <div class="w-16 h-16 rounded-full bg-ecoGreen-500/10 border border-ecoGreen-500/30 flex items-center justify-center text-2xl mx-auto font-outfit text-white">A</div>
                    <div>
                        <h4 class="text-sm font-bold text-white">Andhika Noor H.</h4>
                        <span class="text-[10px] text-ecoGreen-400 font-semibold block uppercase">Ketua Tim</span>
                    </div>
                </div>

                <!-- Member 2 -->
                <div class="glass-card p-6 rounded-2xl border border-ecoGreen-950 text-center space-y-3">
                    <div class="w-16 h-16 rounded-full bg-ecoGreen-500/10 border border-ecoGreen-500/30 flex items-center justify-center text-2xl mx-auto font-outfit text-white">R</div>
                    <div>
                        <h4 class="text-sm font-bold text-white">Resna Rahmawati</h4>
                        <span class="text-[10px] text-ecoGreen-400 font-semibold block uppercase">Anggota</span>
                    </div>
                </div>

                <!-- Member 3 -->
                <div class="glass-card p-6 rounded-2xl border border-ecoGreen-950 text-center space-y-3">
                    <div class="w-16 h-16 rounded-full bg-ecoGreen-500/10 border border-ecoGreen-500/30 flex items-center justify-center text-2xl mx-auto font-outfit text-white">B</div>
                    <div>
                        <h4 class="text-sm font-bold text-white">Bama Maulana W.</h4>
                        <span class="text-[10px] text-ecoGreen-400 font-semibold block uppercase">Anggota</span>
                    </div>
                </div>

                <!-- Member 4 -->
                <div class="glass-card p-6 rounded-2xl border border-ecoGreen-950 text-center space-y-3">
                    <div class="w-16 h-16 rounded-full bg-ecoGreen-500/10 border border-ecoGreen-500/30 flex items-center justify-center text-2xl mx-auto font-outfit text-white">P</div>
                    <div>
                        <h4 class="text-sm font-bold text-white">Putri Maulidia Y.</h4>
                        <span class="text-[10px] text-ecoGreen-400 font-semibold block uppercase">Anggota</span>
                    </div>
                </div>

                <!-- Member 5 -->
                <div class="glass-card p-6 rounded-2xl border border-ecoGreen-950 text-center space-y-3">
                    <div class="w-16 h-16 rounded-full bg-ecoGreen-500/10 border border-ecoGreen-500/30 flex items-center justify-center text-2xl mx-auto font-outfit text-white">M</div>
                    <div>
                        <h4 class="text-sm font-bold text-white">M. Arsa Prayata</h4>
                        <span class="text-[10px] text-ecoGreen-400 font-semibold block uppercase">Anggota</span>
                    </div>
                </div>
            </div>

            <!-- Mentor & Competition Info Box -->
            <div class="glass-card p-8 rounded-3xl border border-ecoGreen-950 max-w-4xl mx-auto flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="space-y-2 text-center md:text-left">
                    <span class="text-[10px] text-ecoGreen-400 font-bold uppercase tracking-wider block">Pembimbing</span>
                    <h4 class="text-xl font-bold text-white font-outfit">Fajar Muhammad Sukmawijaya</h4>
                    <span class="text-xs text-slate-400 block">SMKN 1 Cianjur</span>
                </div>

                <div class="border-t md:border-t-0 md:border-l border-ecoGreen-950/60 pt-4 md:pt-0 md:pl-8 flex flex-col items-center md:items-start gap-1">
                    <span class="text-[9px] text-ecoGreen-400 font-bold uppercase tracking-wider">Kompetisi LKSN 2026</span>
                    <span class="text-sm font-semibold text-white">Bidang: Artificial Intelligence (AI) Exhibition</span>
                    <span class="text-xs text-slate-400 font-light">Lomba Kompetensi Siswa Nasional Dikmen 2026</span>
                </div>
            </div>
        </section>

    </main>

    <!-- Footer Section -->
    <footer class="relative border-t border-ecoGreen-950/60 bg-slate-950/80 backdrop-blur-md z-10">
        <div class="max-w-7xl mx-auto px-6 py-12 grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
            
            <!-- Branding -->
            <div class="md:col-span-5 space-y-3 text-center md:text-left">
                <div class="flex items-center justify-center md:justify-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-ecoGreen-500 to-emerald-300 flex items-center justify-center text-slate-950 font-bold text-sm font-outfit">🌱</div>
                    <span class="text-md font-bold text-white tracking-tight font-outfit">VibEco SMKN 1 Cianjur</span>
                </div>
                <p class="text-slate-400 text-xs leading-relaxed max-w-sm mx-auto md:mx-0 font-light">
                    Sistem penilaian kebersihan kelas sekolah terpadu berbasis AI demi memajukan kebersihan lingkungan dan mendukung aksi iklim lokal.
                </p>
            </div>

            <!-- Tautan -->
            <div class="md:col-span-3 text-center md:text-left">
                <h4 class="text-xs font-bold text-slate-300 uppercase tracking-widest mb-3">Tautan Resmi</h4>
                <ul class="space-y-2 text-xs">
                    <li>
                        <a href="https://smkn1cianjur.sch.id" target="_blank" class="text-slate-400 hover:text-ecoGreen-400 transition inline-flex items-center gap-1">
                            SMKN 1 Cianjur
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Login Portal Button -->
            <div class="md:col-span-4 flex justify-center md:justify-end">
                <a href="{{ Route::has('admin.login') ? route('admin.login') : '/admin/login' }}" class="glass-card hover:bg-ecoGreen-500/10 border border-ecoGreen-500/30 hover:border-ecoGreen-500/60 text-ecoGreen-400 hover:text-white px-5 py-2.5 rounded-xl transition-all duration-300 font-semibold text-xs flex items-center gap-2 group">
                    <svg class="w-4 h-4 text-ecoGreen-400 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                    Portal Login Administrator
                </a>
            </div>
            
        </div>

        <!-- Copyright -->
        <div class="border-t border-ecoGreen-950/60 bg-[#010502] py-4 text-center">
            <span class="text-[10px] text-slate-500 font-light">&copy; 2026 VibEco Team - SMKN 1 Cianjur. Hak Cipta Dilindungi Undang-Undang.</span>
        </div>
    </footer>

    <!-- JavaScript Carousel & Animations -->
    <script>
        // Mockup Slideshow Logic
        const slides = document.querySelectorAll('.mockup-slide');
        const tabs = document.querySelectorAll('.role-tab');
        const roleTitle = document.getElementById('role-title');
        const roleDesc = document.getElementById('role-desc');
        const descBox = document.getElementById('role-description-box');

        const roleData = [
            {
                title: "👤 Siswa (Pelajar)",
                desc: "Mengambil foto kondisi kelas secara real-time melalui aplikasi mobile. Foto akan dikirim ke backend untuk dianalisis kebersihan sampahnya oleh Gemini AI. Siswa juga menerima panduan rekomendasi tindakan perbaikan serta memantau poin & leaderboard."
            },
            {
                title: "👨&zwj;🏫 Guru Umum",
                desc: "Guru dapat memantau riwayat kebersihan, grafik statistik kebersihan kelas yang diajarnya atau kelas umum lainnya, serta menerima notifikasi kebersihan secara real-time demi mewujudkan lingkungan sekolah yang sehat."
            },
            {
                title: "🏫 Wali Kelas",
                desc: "Wali Kelas memiliki wewenang khusus untuk memantau performa piket siswa di kelas perwaliannya sendiri. Membantu memberikan motivasi tambahan kepada siswa yang bertugas dan mengevaluasi kedisiplinan piket harian."
            },
            {
                title: "🔬 Guru PLH (Human in the Loop)",
                desc: "Sebagai validator utama sistem. Hasil analisis otomatis dari Gemini AI tidak langsung dipublikasikan. Guru PLH memverifikasi kesesuaian skor dan visual kelas secara digital sebelum data tersebut disetujui, masuk ke database, dan memperbarui poin leaderboard."
            }
        ];

        let currentSlide = 0;
        let slideInterval;

        function showSlide(index) {
            slides.forEach((slide, i) => {
                if (i === index) {
                    slide.classList.remove('opacity-0', 'z-0');
                    slide.classList.add('opacity-100', 'z-10');
                } else {
                    slide.classList.remove('opacity-100', 'z-10');
                    slide.classList.add('opacity-0', 'z-0');
                }
            });

            tabs.forEach((tab, i) => {
                if (i === index) {
                    tab.className = "role-tab px-3 py-1.5 rounded-xl text-[11px] font-semibold border transition-all duration-300 flex items-center gap-1 bg-ecoGreen-500/20 text-ecoGreen-400 border-ecoGreen-500/40 shadow-lg shadow-ecoGreen-500/10";
                } else {
                    tab.className = "role-tab px-3 py-1.5 rounded-xl text-[11px] font-semibold border transition-all duration-300 flex items-center gap-1 bg-slate-900/60 text-slate-400 border-slate-800 hover:border-slate-700 hover:text-white";
                }
            });

            // Transition description text
            descBox.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => {
                roleTitle.innerHTML = roleData[index].title;
                roleDesc.innerHTML = roleData[index].desc;
                descBox.classList.remove('opacity-0', 'translate-y-2');
            }, 200);

            currentSlide = index;
        }

        function setSlide(index) {
            clearInterval(slideInterval);
            showSlide(index);
            startAutoSlide();
        }

        function startAutoSlide() {
            slideInterval = setInterval(() => {
                let next = (currentSlide + 1) % slides.length;
                showSlide(next);
            }, 3000);
        }

        // Generate Floating Leaf Particles
        function generateLeaves() {
            const container = document.getElementById('leaf-container');
            const leafCount = 12;
            for (let i = 0; i < leafCount; i++) {
                const leaf = document.createElement('div');
                leaf.classList.add('leaf-particle');
                
                // Random position & speed
                leaf.style.left = `${Math.random() * 100}vw`;
                leaf.style.top = `${100 + Math.random() * 50}vh`; // Start below screen
                leaf.style.animationDelay = `${Math.random() * 10}s`;
                leaf.style.animationDuration = `${10 + Math.random() * 10}s`;
                
                // Random size
                const size = 8 + Math.random() * 12;
                leaf.style.width = `${size}px`;
                leaf.style.height = `${size}px`;
                
                container.appendChild(leaf);
            }
        }

        // Scroll Animations (Intersection Observer)
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, observerOptions);

        document.addEventListener('DOMContentLoaded', () => {
            startAutoSlide();
            generateLeaves();
            
            // Observe elements for animations
            document.querySelectorAll('.fade-in-element').forEach(el => {
                observer.observe(el);
            });
        });
    </script>
</body>
</html>
