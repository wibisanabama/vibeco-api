<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SmartClean - SMKN 1 Cianjur</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        darkBg: '#030712',
                        darkCard: 'rgba(15, 23, 42, 0.45)',
                        emerald: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            200: '#a7f3d0',
                            300: '#6ee7b7',
                            400: '#34d399',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            800: '#065f46',
                            900: '#064e3b',
                            950: '#022c22',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Custom CSS for Premium Styling & Animations -->
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #030712;
            overflow-x: hidden;
        }

        /* Glassmorphism Styles */
        .glass-card {
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(16, 185, 129, 0.15);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.5);
        }

        .glass-card-hover {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .glass-card-hover:hover {
            transform: translateY(-6px);
            border-color: rgba(16, 185, 129, 0.45);
            box-shadow: 0 16px 40px 0 rgba(16, 185, 129, 0.2);
            background: rgba(15, 23, 42, 0.65);
        }

        /* CSS Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(24px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
            }
            50% {
                transform: translateY(-12px) rotate(1deg);
            }
        }

        @keyframes float-reverse {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
            }
            50% {
                transform: translateY(12px) rotate(-1deg);
            }
        }

        @keyframes pulse-slow {
            0%, 100% {
                opacity: 0.25;
                transform: scale(1);
            }
            50% {
                opacity: 0.45;
                transform: scale(1.15);
            }
        }

        @keyframes scan {
            0%, 100% {
                top: 0%;
            }
            50% {
                top: 100%;
            }
        }

        .animate-fade-in-up {
            opacity: 0;
            animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .animate-float {
            animation: float 6s ease-in-out infinite;
        }

        .animate-float-reverse {
            animation: float-reverse 7s ease-in-out infinite;
        }

        .animate-pulse-slow {
            animation: pulse-slow 10s ease-in-out infinite;
        }

        .scanner-line {
            height: 2px;
            background: #10b981;
            box-shadow: 0 0 10px #10b981, 0 0 20px #10b981;
            position: absolute;
            width: 100%;
            animation: scan 3s linear infinite;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #030712;
        }
        ::-webkit-scrollbar-thumb {
            background: #065f46;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #10b981;
        }
    </style>
</head>
<body class="text-slate-100 min-h-screen relative antialiased selection:bg-emerald-500 selection:text-slate-950">

    <!-- Background Ambient Lights / Gradients -->
    <div class="absolute top-0 left-0 w-full h-[800px] overflow-hidden pointer-events-none z-0">
        <div class="absolute -top-[20%] -left-[10%] w-[50%] h-[60%] rounded-full bg-emerald-500/10 blur-[130px] animate-pulse-slow"></div>
        <div class="absolute top-[20%] -right-[15%] w-[60%] h-[70%] rounded-full bg-teal-500/10 blur-[150px] animate-pulse-slow" style="animation-delay: 2s;"></div>
    </div>

    <!-- Navigation Header -->
    <header class="relative z-10 w-full max-w-7xl mx-auto px-6 py-6 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-400 flex items-center justify-center shadow-lg shadow-emerald-500/25">
                <svg class="w-6 h-6 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
            </div>
            <div>
                <span class="text-lg font-extrabold tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white via-slate-100 to-emerald-400">SmartClean</span>
                <span class="block text-[10px] text-slate-400 font-semibold tracking-wider uppercase leading-none">SMKN 1 Cianjur</span>
            </div>
        </div>

        <nav class="flex items-center gap-4">
            <a href="#fitur" class="hidden md:inline-block text-sm text-slate-300 hover:text-emerald-400 transition font-medium">Fitur</a>
            <a href="#mockup" class="hidden md:inline-block text-sm text-slate-300 hover:text-emerald-400 transition font-medium">Aplikasi</a>
            <a href="#tentang" class="hidden md:inline-block text-sm text-slate-300 hover:text-emerald-400 transition font-medium">Tentang Kami</a>
            <a href="{{ Route::has('admin.login') ? route('admin.login') : '/admin/login' }}" class="glass-card hover:bg-emerald-500/10 border border-emerald-500/30 hover:border-emerald-500/50 text-emerald-400 hover:text-white px-4 py-2 rounded-xl text-sm font-semibold transition-all duration-300 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                </svg>
                Admin Portal
            </a>
        </nav>
    </header>

    <!-- Main Container -->
    <main class="relative z-10 w-full max-w-7xl mx-auto px-6 space-y-32 pb-24">

        <!-- 1. Hero Section -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center pt-8 lg:pt-16">
            <div class="lg:col-span-7 space-y-6 text-center lg:text-left animate-fade-in-up">
                <!-- Promo Badge -->
                <div class="inline-flex items-center gap-2 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-1.5 rounded-full text-xs font-semibold uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    Pelopor Kebersihan Berbasis AI di SMKN 1 Cianjur
                </div>

                <!-- Headline -->
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight">
                    Piket Sekolah Lebih Cerdas dengan Teknologi <span class="bg-clip-text text-transparent bg-gradient-to-r from-emerald-400 to-teal-300">AI</span>
                </h1>

                <!-- Tagline -->
                <p class="text-slate-300 text-lg max-w-2xl mx-auto lg:mx-0 leading-relaxed font-light">
                    SmartClean adalah ekosistem digital piket kebersihan sekolah berbasis AI di SMKN 1 Cianjur. Membantu siswa, guru, dan admin menjaga kebersihan kelas secara real-time dan terverifikasi.
                </p>

                <!-- Download Actions -->
                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start pt-4">
                    <a href="/downloads/smartclean-siswa.apk" class="bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-bold px-8 py-4 rounded-xl shadow-lg shadow-emerald-500/20 hover:shadow-emerald-500/35 transition-all duration-300 transform hover:-translate-y-0.5 inline-flex items-center justify-center gap-3">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M17.523 15.3l1.816 3.146a.5.5 0 0 1-.183.682.498.498 0 0 1-.682-.183L16.63 15.75c-1.488.675-3.183 1.05-4.995 1.05-1.812 0-3.508-.375-4.996-1.05l-1.83 3.146a.498.498 0 0 1-.682.183.5.5 0 0 1-.183-.682L6.76 15.3C3.937 13.688 2.03 10.74 2 7.3H22c-.03 3.44-1.937 6.388-4.76 8zm-8.23-7.05a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5zm5.42 0a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5z"/>
                        </svg>
                        <div class="text-left leading-tight">
                            <span class="block text-[10px] uppercase font-semibold text-slate-950/70">Aplikasi Siswa</span>
                            <span class="text-sm font-bold">Download APK</span>
                        </div>
                    </a>

                    <a href="/downloads/smartclean-guru.apk" class="glass-card hover:bg-white/10 border border-white/10 hover:border-emerald-500/30 text-white font-medium px-8 py-4 rounded-xl transition-all duration-300 transform hover:-translate-y-0.5 inline-flex items-center justify-center gap-3">
                        <svg class="w-6 h-6 text-emerald-400" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M17.523 15.3l1.816 3.146a.5.5 0 0 1-.183.682.498.498 0 0 1-.682-.183L16.63 15.75c-1.488.675-3.183 1.05-4.995 1.05-1.812 0-3.508-.375-4.996-1.05l-1.83 3.146a.498.498 0 0 1-.682.183.5.5 0 0 1-.183-.682L6.76 15.3C3.937 13.688 2.03 10.74 2 7.3H22c-.03 3.44-1.937 6.388-4.76 8zm-8.23-7.05a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5zm5.42 0a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5z"/>
                        </svg>
                        <div class="text-left leading-tight">
                            <span class="block text-[10px] uppercase font-semibold text-emerald-400/70">Aplikasi Guru</span>
                            <span class="text-sm font-bold">Download APK</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Floating Hero Graphic -->
            <div class="lg:col-span-5 flex justify-center items-center relative pointer-events-none">
                <!-- Glow behind graphic -->
                <div class="absolute w-72 h-72 rounded-full bg-emerald-500/10 blur-[80px] animate-pulse-slow"></div>
                <div class="w-full max-w-[320px] aspect-[4/5] glass-card rounded-3xl p-6 relative flex flex-col justify-between border border-emerald-500/25 animate-float">
                    <div class="flex justify-between items-center">
                        <span class="text-xs text-emerald-400 font-bold tracking-widest uppercase">Ecosystem Overview</span>
                        <span class="w-3.5 h-3.5 rounded-full bg-emerald-400/20 border border-emerald-400/50 flex items-center justify-center">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        </span>
                    </div>

                    <div class="space-y-4 my-8">
                        <div class="flex items-center gap-4 bg-slate-950/60 p-3.5 rounded-xl border border-slate-800">
                            <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-sm font-bold">S</div>
                            <div class="flex-1">
                                <h4 class="text-xs font-bold text-white leading-none">SmartClean Siswa</h4>
                                <span class="text-[9px] text-slate-400">Submission & AI Scanner</span>
                            </div>
                            <span class="text-[10px] text-emerald-400 font-bold bg-emerald-500/10 px-2 py-0.5 rounded-full">Active</span>
                        </div>

                        <div class="flex items-center gap-4 bg-slate-950/60 p-3.5 rounded-xl border border-slate-800">
                            <div class="w-8 h-8 rounded-lg bg-teal-500/20 text-teal-400 flex items-center justify-center text-sm font-bold">G</div>
                            <div class="flex-1">
                                <h4 class="text-xs font-bold text-white leading-none">SmartClean Guru</h4>
                                <span class="text-[9px] text-slate-400">Verification & Schedule</span>
                            </div>
                            <span class="text-[10px] text-emerald-400 font-bold bg-emerald-500/10 px-2 py-0.5 rounded-full">Active</span>
                        </div>

                        <div class="flex items-center gap-4 bg-slate-950/60 p-3.5 rounded-xl border border-slate-800">
                            <div class="w-8 h-8 rounded-lg bg-indigo-500/20 text-indigo-400 flex items-center justify-center text-sm font-bold">A</div>
                            <div class="flex-1">
                                <h4 class="text-xs font-bold text-white leading-none">Admin Panel</h4>
                                <span class="text-[9px] text-slate-400">Dashboard & Settings</span>
                            </div>
                            <span class="text-[10px] text-emerald-400 font-bold bg-emerald-500/10 px-2 py-0.5 rounded-full">Active</span>
                        </div>
                    </div>

                    <div class="text-[10px] text-slate-400 text-center border-t border-slate-800/80 pt-4">
                        Powered by Laravel Backend API
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. Fitur Unggulan Section -->
        <section id="fitur" class="space-y-12">
            <div class="text-center space-y-3">
                <span class="text-emerald-400 text-xs font-bold uppercase tracking-widest">Solusi Modern</span>
                <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight">Fitur Unggulan SmartClean</h2>
                <div class="w-16 h-1 bg-gradient-to-r from-emerald-500 to-teal-400 mx-auto rounded-full"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Feature 1 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h.01M16 20h2M4 4h16v16H4V4z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white">AI Waste Scanner</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">
                        Pindai sampah otomatis menggunakan AI untuk verifikasi jenis sampah dan kebersihan piket kelas secara instan.
                    </p>
                </div>

                <!-- Feature 2 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white">Manajemen Jadwal Piket</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">
                        Penjadwalan otomatis yang adil, transparan, dan mudah dipantau oleh wali kelas maupun guru verifikator kebersihan.
                    </p>
                </div>

                <!-- Feature 3 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white">Leaderboard Real-time</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">
                        Kompetisi kebersihan yang menyenangkan antar kelas secara real-time untuk memotivasi siswa menjaga kebersihan sekolah.
                    </p>
                </div>

                <!-- Feature 4 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white">Verifikasi Guru Instan</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">
                        Proses verifikasi laporan piket langsung melalui aplikasi guru dengan input penilaian digital dan pemberian feedback.
                    </p>
                </div>

                <!-- Feature 5 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white">Asisten AI (Praba AI)</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">
                        Chatbot interaktif untuk menjawab pertanyaan seputar kebersihan, tata cara pengolahan sampah, dan tips daur ulang.
                    </p>
                </div>

                <!-- Feature 6 -->
                <div class="glass-card glass-card-hover p-6 rounded-2xl space-y-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.003 6.003 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white">Notifikasi Kebersihan</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">
                        Siswa mendapatkan notifikasi pengingat jadwal piket kelas dan status verifikasi laporan dari guru secara langsung.
                    </p>
                </div>
            </div>
        </section>

        <!-- 3. Screenshot/Mockup App Section -->
        <section id="mockup" class="space-y-12">
            <div class="text-center space-y-3">
                <span class="text-emerald-400 text-xs font-bold uppercase tracking-widest">Interface Mobile</span>
                <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight">Antarmuka Aplikasi SmartClean</h2>
                <div class="w-16 h-1 bg-gradient-to-r from-emerald-500 to-teal-400 mx-auto rounded-full"></div>
            </div>

            <!-- CSS Smartphones Container -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center max-w-4xl mx-auto">
                
                <!-- Mockup Siswa -->
                <div class="space-y-6 flex flex-col items-center">
                    <span class="bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 px-3 py-1 rounded-full text-xs font-bold uppercase">Aplikasi Siswa</span>
                    
                    <!-- Phone Frame -->
                    <div class="relative mx-auto border-slate-800 bg-slate-900 border-[12px] rounded-[3rem] h-[600px] w-[290px] shadow-[0_0_50px_rgba(0,0,0,0.8)] border-t-[14px] border-b-[14px] animate-float">
                        <!-- Punch Hole -->
                        <div class="absolute top-3 left-1/2 -translate-x-1/2 w-3.5 h-3.5 bg-black rounded-full z-30"></div>
                        
                        <!-- Screen -->
                        <div class="rounded-[2.2rem] overflow-hidden w-full h-full bg-[#070b13] flex flex-col relative text-slate-200 border border-slate-800">
                            
                            <!-- Status bar -->
                            <div class="flex justify-between items-center text-[10px] px-4 pt-1 pb-2 text-slate-400 bg-slate-950/40">
                                <span>08:30</span>
                                <div class="flex items-center gap-1.5">
                                    <svg class="w-3 h-3 text-slate-400" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                                    <span class="font-semibold">LTE</span>
                                </div>
                            </div>

                            <!-- Header -->
                            <div class="flex justify-between items-center px-4 py-3 border-b border-slate-800 bg-slate-950/60">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-[11px] font-bold border border-emerald-500/30">A</div>
                                    <div>
                                        <div class="text-[10px] font-bold text-white leading-none">Ahmad Dani</div>
                                        <span class="text-[8px] text-slate-400">XII RPL 1</span>
                                    </div>
                                </div>
                                <div class="bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 px-2 py-0.5 rounded-full text-[9px] font-semibold flex items-center gap-1">
                                    <span>✨ 350 pts</span>
                                </div>
                            </div>

                            <!-- Main Scrollable Screen Content -->
                            <div class="flex-1 p-3 overflow-y-auto space-y-3">
                                <!-- Piket Card -->
                                <div class="bg-slate-900/60 border border-slate-800/80 rounded-xl p-3 text-[10px] space-y-1">
                                    <div class="flex justify-between items-center mb-1">
                                        <span class="font-bold text-emerald-400">Tugas Piket Hari Ini</span>
                                        <span class="bg-amber-500/20 text-amber-300 border border-amber-500/30 px-1.5 py-0.5 rounded text-[7px] font-semibold">Belum Kirim</span>
                                    </div>
                                    <div class="text-[11px] font-extrabold text-white">Ruang Teori 3</div>
                                    <p class="text-slate-400 text-[9px] leading-tight">Pastikan seluruh ruang kelas bersih dan sampah dipindai dengan AI Scanner sebelum dikirim.</p>
                                </div>

                                <!-- AI Scanner Box -->
                                <div class="relative bg-slate-950/80 border border-emerald-500/20 rounded-xl p-3 flex flex-col items-center justify-center overflow-hidden h-36">
                                    <!-- Sweeping laser line -->
                                    <div class="scanner-line"></div>
                                    
                                    <!-- Viewfinder brackets -->
                                    <div class="absolute top-2 left-2 w-3 h-3 border-t-2 border-l-2 border-emerald-400"></div>
                                    <div class="absolute top-2 right-2 w-3 h-3 border-t-2 border-r-2 border-emerald-400"></div>
                                    <div class="absolute bottom-2 left-2 w-3 h-3 border-b-2 border-l-2 border-emerald-400"></div>
                                    <div class="absolute bottom-2 right-2 w-3 h-3 border-b-2 border-r-2 border-emerald-400"></div>
                                    
                                    <!-- Target icon -->
                                    <svg class="w-10 h-10 text-emerald-500/40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                    
                                    <span class="text-[8px] text-emerald-400 mt-2 font-mono tracking-widest">MEMINDAI OBJEK...</span>
                                    
                                    <!-- Detections tag -->
                                    <div class="absolute bottom-2 bg-emerald-500 text-slate-950 font-bold px-2.5 py-1 rounded text-[8px] shadow-lg animate-bounce">
                                        Sampah Organik: 94% Cocok
                                    </div>
                                </div>

                                <!-- Action Button -->
                                <button class="w-full bg-gradient-to-r from-emerald-500 to-teal-500 text-slate-950 font-bold text-xs py-2.5 rounded-lg shadow-lg shadow-emerald-500/20 text-center">
                                    Kirim Laporan Piket
                                </button>
                            </div>

                            <!-- Bottom Tab Bar -->
                            <div class="flex justify-around items-center border-t border-slate-800 bg-slate-950 py-2 text-[8px] text-slate-400">
                                <div class="flex flex-col items-center text-emerald-400 gap-0.5">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                                    <span>Beranda</span>
                                </div>
                                <div class="flex flex-col items-center gap-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path></svg>
                                    <span>AI Scan</span>
                                </div>
                                <div class="flex flex-col items-center gap-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                                    <span>Peringkat</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mockup Guru -->
                <div class="space-y-6 flex flex-col items-center">
                    <span class="bg-teal-500/10 text-teal-400 border border-teal-500/20 px-3 py-1 rounded-full text-xs font-bold uppercase">Aplikasi Guru</span>
                    
                    <!-- Phone Frame -->
                    <div class="relative mx-auto border-slate-800 bg-slate-900 border-[12px] rounded-[3rem] h-[600px] w-[290px] shadow-[0_0_50px_rgba(0,0,0,0.8)] border-t-[14px] border-b-[14px] animate-float-reverse">
                        <!-- Punch Hole -->
                        <div class="absolute top-3 left-1/2 -translate-x-1/2 w-3.5 h-3.5 bg-black rounded-full z-30"></div>
                        
                        <!-- Screen -->
                        <div class="rounded-[2.2rem] overflow-hidden w-full h-full bg-[#070b13] flex flex-col relative text-slate-200 border border-slate-800">
                            
                            <!-- Status bar -->
                            <div class="flex justify-between items-center text-[10px] px-4 pt-1 pb-2 text-slate-400 bg-slate-950/40">
                                <span>08:32</span>
                                <div class="flex items-center gap-1.5">
                                    <svg class="w-3 h-3 text-slate-400" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
                                    <span class="font-semibold">LTE</span>
                                </div>
                            </div>

                            <!-- Header -->
                            <div class="flex justify-between items-center px-4 py-3 border-b border-slate-800 bg-slate-950/60">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-[11px] font-bold border border-teal-500/30">B</div>
                                    <div>
                                        <div class="text-[10px] font-bold text-white leading-none">Budi Santoso, S.Pd</div>
                                        <span class="text-[8px] text-slate-400">Verifikator Kebersihan</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Main Scrollable Screen Content -->
                            <div class="flex-1 p-3 overflow-y-auto space-y-3">
                                <!-- Overview Card -->
                                <div class="bg-slate-900/60 border border-slate-800/80 rounded-xl p-3 text-[10px] space-y-2">
                                    <span class="text-slate-400 font-bold block">Ringkasan Hari Ini</span>
                                    <div class="grid grid-cols-2 gap-2 text-center">
                                        <div class="bg-slate-950/60 p-2 rounded border border-slate-800">
                                            <div class="text-[13px] font-extrabold text-amber-400">3</div>
                                            <div class="text-[7px] text-slate-400 uppercase tracking-wider">Menunggu</div>
                                        </div>
                                        <div class="bg-slate-950/60 p-2 rounded border border-slate-800">
                                            <div class="text-[13px] font-extrabold text-emerald-400">8</div>
                                            <div class="text-[7px] text-slate-400 uppercase tracking-wider">Terverifikasi</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Section Title -->
                                <div class="text-[8px] font-bold text-slate-400 uppercase tracking-widest">Menunggu Verifikasi</div>

                                <!-- Verification Pending Card -->
                                <div class="bg-slate-900/40 border border-slate-800 rounded-xl p-3 text-[10px] space-y-2.5">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <div class="font-bold text-white text-[11px]">XII RPL 1</div>
                                            <span class="text-[8px] text-slate-400">Laporan: Ruang Teori 3</span>
                                        </div>
                                        <span class="text-[8px] text-slate-500">5 mnt lalu</span>
                                    </div>
                                    
                                    <!-- Photo simulation -->
                                    <div class="relative bg-slate-950 rounded-lg h-20 overflow-hidden flex items-center justify-center border border-slate-800">
                                        <div class="absolute inset-0 bg-cover bg-center opacity-60" style="background-image: url('https://images.unsplash.com/photo-1580582932707-520aed937b7b?auto=format&fit=crop&w=400&q=80')"></div>
                                        <span class="relative z-10 text-[8px] bg-slate-950/80 px-2 py-0.5 rounded text-emerald-400 font-mono border border-emerald-500/20">Skor AI: 96/100 (Bersih)</span>
                                    </div>

                                    <!-- Buttons -->
                                    <div class="grid grid-cols-2 gap-2">
                                        <button class="bg-red-500/15 hover:bg-red-500/25 text-red-400 border border-red-500/20 rounded py-1.5 text-[9px] font-bold transition">Tolak</button>
                                        <button class="bg-emerald-500 hover:bg-emerald-400 text-slate-950 rounded py-1.5 text-[9px] font-bold transition">Setujui</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Tab Bar -->
                            <div class="flex justify-around items-center border-t border-slate-800 bg-slate-950 py-2 text-[8px] text-slate-400">
                                <div class="flex flex-col items-center gap-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                                    <span>Pantau</span>
                                </div>
                                <div class="flex flex-col items-center text-teal-400 gap-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    <span>Verifikasi</span>
                                </div>
                                <div class="flex flex-col items-center gap-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    <span>Jadwal</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- 4. Tentang SmartClean Section -->
        <section id="tentang" class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <!-- Left Info -->
            <div class="lg:col-span-6 space-y-6">
                <span class="text-emerald-400 text-xs font-bold uppercase tracking-widest">Tentang Kami</span>
                <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight">Mentransformasi Kebersihan Lingkungan Sekolah</h2>
                <div class="w-16 h-1 bg-gradient-to-r from-emerald-500 to-teal-400 rounded-full"></div>
                
                <p class="text-slate-300 leading-relaxed font-light text-base">
                    SmartClean merupakan inovasi sistem manajemen kebersihan sekolah berbasis kecerdasan buatan (AI) yang diimplementasikan di SMKN 1 Cianjur. Dikembangkan untuk mentransformasi kegiatan piket tradisional menjadi proses digital yang terintegrasi, transparan, dan interaktif.
                </p>
                <p class="text-slate-300 leading-relaxed font-light text-base">
                    Dengan menyatukan peran siswa melalui aplikasi SmartClean Siswa, guru melalui aplikasi SmartClean Guru, dan manajemen sekolah melalui Admin Panel, kami berkomitmen untuk menciptakan lingkungan belajar yang bersih, sehat, dan nyaman demi mendukung prestasi akademik di SMKN 1 Cianjur.
                </p>
            </div>

            <!-- Right stats card / school badge representation -->
            <div class="lg:col-span-6">
                <div class="glass-card p-8 rounded-3xl grid grid-cols-2 gap-6 relative overflow-hidden border border-emerald-500/25">
                    <!-- Background ambient overlay -->
                    <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-emerald-500/10 blur-[40px] pointer-events-none"></div>
                    
                    <!-- Stat 1 -->
                    <div class="space-y-1">
                        <span class="block text-3xl font-extrabold text-white">1000+</span>
                        <span class="block text-xs font-semibold text-emerald-400 uppercase tracking-wide">Siswa Aktif</span>
                        <p class="text-[11px] text-slate-400 leading-tight">Berpartisipasi aktif dalam kegiatan piket dan menjaga kebersihan kelas.</p>
                    </div>

                    <!-- Stat 2 -->
                    <div class="space-y-1">
                        <span class="block text-3xl font-extrabold text-white">40+</span>
                        <span class="block text-xs font-semibold text-emerald-400 uppercase tracking-wide">Ruang Kelas</span>
                        <p class="text-[11px] text-slate-400 leading-tight">Dipantau secara berkala dan diintegrasikan dalam penjadwalan otomatis.</p>
                    </div>

                    <!-- Stat 3 -->
                    <div class="space-y-1">
                        <span class="block text-3xl font-extrabold text-white">98%</span>
                        <span class="block text-xs font-semibold text-emerald-400 uppercase tracking-wide">Tingkat Kebersihan</span>
                        <p class="text-[11px] text-slate-400 leading-tight">Rata-rata tingkat kebersihan kelas terverifikasi di SMKN 1 Cianjur.</p>
                    </div>

                    <!-- Stat 4 -->
                    <div class="space-y-1">
                        <span class="block text-3xl font-extrabold text-white">AI Scan</span>
                        <span class="block text-xs font-semibold text-emerald-400 uppercase tracking-wide">Verifikasi Akurat</span>
                        <p class="text-[11px] text-slate-400 leading-tight">Didukung model AI canggih untuk mengenali sampah dan mendeteksi debu.</p>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- 5. Footer Section -->
    <footer class="relative border-t border-slate-900 bg-slate-950/60 backdrop-blur-md z-10">
        <div class="max-w-7xl mx-auto px-6 py-12 grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
            
            <!-- Branding -->
            <div class="md:col-span-5 space-y-3 text-center md:text-left">
                <div class="flex items-center justify-center md:justify-start gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-emerald-500 to-teal-400 flex items-center justify-center text-slate-950 font-black text-sm">SC</div>
                    <span class="text-md font-bold text-white tracking-tight">SmartClean SMKN 1 Cianjur</span>
                </div>
                <p class="text-slate-400 text-xs leading-relaxed max-w-sm mx-auto md:mx-0">
                    Ekosistem pengelolaan kebersihan sekolah berbasis kecerdasan buatan demi menciptakan lingkungan belajar yang asri dan berprestasi.
                </p>
            </div>

            <!-- Links -->
            <div class="md:col-span-3 text-center md:text-left">
                <h4 class="text-xs font-bold text-slate-300 uppercase tracking-widest mb-3">Tautan Resmi</h4>
                <ul class="space-y-2 text-xs">
                    <li>
                        <a href="https://smkn1cianjur.sch.id" target="_blank" class="text-slate-400 hover:text-emerald-400 transition inline-flex items-center gap-1">
                            SMKN 1 Cianjur Website
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Admin Login Button -->
            <div class="md:col-span-4 flex justify-center md:justify-end">
                <a href="{{ Route::has('admin.login') ? route('admin.login') : '/admin/login' }}" class="glass-card hover:bg-emerald-500/10 border border-emerald-500/30 hover:border-emerald-500/60 text-emerald-400 hover:text-white px-6 py-3 rounded-xl transition-all duration-300 font-semibold text-xs flex items-center gap-2.5 group">
                    <svg class="w-4 h-4 text-emerald-400 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                    Portal Login Administrator
                </a>
            </div>
            
        </div>

        <!-- Copyright -->
        <div class="border-t border-slate-900 bg-slate-950 py-4 text-center">
            <span class="text-[10px] text-slate-500">&copy; 2026 SmartClean SMKN 1 Cianjur. Hak Cipta Dilindungi Undang-Undang.</span>
        </div>
    </footer>

</body>
</html>
