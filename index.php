<?php // AstroRent - entry point ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AstroRent - Car Rental Services</title>
    <link rel="icon" type="image/jpeg" href="assets/img/astrorent-icon.jpeg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="text-zinc-900 bg-zinc-100">

    <!-- NAVBAR (LOGGED IN) -->
    <nav id="navbar" class="hidden sticky top-0 z-40 glass-nav border-b border-zinc-200 px-6 py-3.5">
        <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-4">
            <div class="flex items-center gap-3.5">
                <img src="assets/img/astrorent-logo.jpeg" alt="AstroRent" class="h-10 w-auto rounded-sm shadow-sm object-contain bg-zinc-950">
                <div class="border-l border-zinc-300 pl-3.5">
                    <h1 class="text-xs font-extrabold uppercase tracking-[0.22em] text-zinc-950">AstroRent</h1>
                    <p class="text-[11px] text-zinc-500 font-semibold" id="nav-role-badge">Fleet System</p>
                </div>
            </div>
            <div class="flex items-center gap-2.5">
                <div class="text-right hidden sm:block mr-2">
                    <p class="text-xs font-bold text-zinc-950" id="nav-user-name"></p>
                    <p class="text-[11px] text-zinc-500" id="nav-user-email"></p>
                </div>
                <button onclick="App.openPasswordModal()" class="bg-white hover:bg-zinc-100 text-zinc-900 font-semibold px-3.5 py-2 rounded-sm text-xs border border-zinc-300 transition">
                    <i class="fa-solid fa-key mr-1"></i> Ganti Password
                </button>
                <button onclick="App.logout()" class="bg-zinc-950 hover:bg-zinc-800 text-white font-semibold px-4 py-2 rounded-sm text-xs border border-zinc-950 transition">
                    <i class="fa-solid fa-right-from-bracket mr-1"></i> Keluar
                </button>
            </div>
        </div>
    </nav>

    <!-- PUBLIC DASHBOARD (PORSCHE CONCEPT - SEBELUM LOGIN) -->
    <div id="public-dashboard" class="hidden min-h-screen flex flex-col bg-zinc-100">
        <!-- PUBLIC NAVBAR -->
        <nav class="sticky top-0 z-40 glass-nav border-b border-zinc-200 px-4 sm:px-6 py-3.5">
            <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-4">
                <div class="flex items-center gap-6">
                    <a href="#public-dashboard" class="flex items-center gap-3">
                        <img src="assets/img/astrorent-logo.jpeg" alt="AstroRent" class="h-10 w-auto rounded-sm shadow-sm object-contain bg-zinc-950">
                        <div class="hidden sm:block border-l border-zinc-300 pl-3">
                            <h1 class="text-xs font-extrabold uppercase tracking-[0.25em] text-zinc-950">AstroRent</h1>
                            <p class="text-[10px] uppercase tracking-[0.14em] text-zinc-500 font-semibold">Executive Mobility</p>
                        </div>
                    </a>
                    <div class="hidden md:flex items-center gap-6 text-xs font-bold uppercase tracking-[0.14em] text-zinc-600">
                        <a href="#public-catalog-section" class="hover:text-zinc-950 transition">Models</a>
                        <a href="#public-experience-section" class="hover:text-zinc-950 transition">Services</a>
                        <button type="button" onclick="App.showForgotView()" class="uppercase tracking-[0.14em] hover:text-zinc-950 transition">Reset Sandi</button>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:gap-2.5">
                    <button onclick="App.showForgotView()" class="md:hidden text-xs font-semibold text-zinc-600 hover:text-zinc-950 px-2.5 py-2 transition">
                        Lupa Sandi
                    </button>
                    <button onclick="App.showAuthView('register')" class="bg-white hover:bg-zinc-100 text-zinc-950 font-bold px-4 py-2 rounded-sm text-xs uppercase tracking-wider border border-zinc-300 transition">
                        Daftar
                    </button>
                    <button onclick="App.showAuthView('login')" class="bg-zinc-950 hover:bg-zinc-800 text-white font-bold px-5 py-2 rounded-sm text-xs uppercase tracking-wider transition">
                        Masuk
                    </button>
                </div>
            </div>
        </nav>

        <!-- FULL-BLEED PORSCHE-STYLE INTERACTIVE HERO & HOLOGRAM STAGE -->
        <section class="relative porsche-hero-bg text-white overflow-hidden border-b border-zinc-800">
            <img id="hero-featured-img" src="" alt="" class="hidden hero-kenburns absolute inset-0 w-full h-full object-cover opacity-20 grayscale pointer-events-none select-none">
            <div class="absolute inset-0 bg-gradient-to-r from-zinc-950 via-zinc-950/90 to-zinc-950/70 pointer-events-none"></div>
            <div class="absolute inset-0 holo-grid opacity-30 pointer-events-none"></div>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 py-12 lg:py-20 space-y-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                    <!-- LEFT EDITORIAL COPY & CONTROLS -->
                    <div class="lg:col-span-6 space-y-6">
                        <div class="inline-flex items-center gap-2.5 border border-white/20 bg-white/5 px-3.5 py-1.5 rounded-sm text-[11px] font-bold uppercase tracking-[0.2em] text-zinc-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                            AstroRent Fleet • Interactive Hologram
                        </div>
                        <h2 class="text-4xl sm:text-5xl xl:text-6xl font-extrabold leading-[1.06] tracking-tight text-white">
                            Your Rental Journey Starts Now.
                        </h2>
                        <p class="text-sm sm:text-base text-zinc-300 max-w-xl leading-relaxed">
                            Jelajahi ketersediaan armada secara real-time dengan visual interaktif sebelum masuk. Nikmati pengalaman sewa terstruktur dengan verifikasi KTP &amp; SIM digital serta kontrak resmi.
                        </p>
                        <div class="flex flex-wrap gap-3 pt-1">
                            <a href="#public-catalog-section" class="bg-white hover:bg-zinc-200 text-zinc-950 font-bold px-6 py-3.5 rounded-sm text-xs uppercase tracking-[0.15em] transition inline-flex items-center gap-2">
                                Explore Models <i class="fa-solid fa-arrow-right text-[11px]"></i>
                            </a>
                            <button onclick="App.showAuthView('register')" class="bg-transparent hover:bg-white/10 text-white border border-white/40 font-bold px-6 py-3.5 rounded-sm text-xs uppercase tracking-[0.15em] transition inline-flex items-center gap-2">
                                Buat Kartu Member 15%
                            </button>
                        </div>

                        <!-- HERO UNIT SWITCHER STRIP -->
                        <div class="pt-3 border-t border-white/10 space-y-2.5">
                            <div class="flex items-center justify-between text-[11px] uppercase tracking-[0.18em] text-zinc-400 font-bold">
                                <span>Spotlight Armada Live</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" id="hero-autoplay-btn" onclick="App.toggleHeroAutoplay()" class="px-2 py-0.5 border border-white/20 rounded-sm text-[10px] text-zinc-300 hover:bg-white/10 transition">
                                        <i class="fa-solid fa-pause mr-1"></i> Auto
                                    </button>
                                    <button type="button" onclick="App.stepHeroSpotlight(-1)" class="w-7 h-7 border border-white/20 rounded-sm flex items-center justify-center hover:bg-white hover:text-zinc-950 transition" aria-label="Unit Sebelumnya">
                                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                    </button>
                                    <button type="button" onclick="App.stepHeroSpotlight(1)" class="w-7 h-7 border border-white/20 rounded-sm flex items-center justify-center hover:bg-white hover:text-zinc-950 transition" aria-label="Unit Berikutnya">
                                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                    </button>
                                </div>
                            </div>
                            <div id="hero-spotlight-dots" class="flex flex-wrap gap-1.5"></div>
                        </div>
                    </div>

                    <!-- RIGHT INTERACTIVE 3D HOLOGRAM VEHICLE STAGE -->
                    <div class="lg:col-span-6">
                        <div id="hero-holo-stage" class="porsche-holo-stage relative">
                            <div id="hero-holo-card" class="porsche-holo-card relative bg-zinc-900/90 border border-white/20 rounded-md overflow-hidden shadow-2xl">
                                <!-- Interactive Image Frame with Moving Hologram Foil & Scanline -->
                                <div class="relative h-72 sm:h-80 lg:h-[360px] bg-zinc-950 overflow-hidden">
                                    <img id="hero-holo-img" src="" alt="AstroRent Featured Unit" class="holo-img-motion w-full h-full object-cover">
                                    <div class="absolute inset-0 holo-foil"></div>
                                    <div class="absolute inset-0 holo-grid opacity-45"></div>
                                    <div class="holo-scanline"></div>
                                    <div class="absolute inset-0 bg-gradient-to-t from-zinc-950 via-zinc-950/20 to-zinc-950/50 pointer-events-none"></div>

                                    <!-- Corner HUD Framing Reticles -->
                                    <span class="absolute top-3 left-3 w-4 h-4 border-t-2 border-l-2 border-white/60 pointer-events-none"></span>
                                    <span class="absolute top-3 right-3 w-4 h-4 border-t-2 border-r-2 border-white/60 pointer-events-none"></span>
                                    <span class="absolute bottom-3 left-3 w-4 h-4 border-b-2 border-l-2 border-white/60 pointer-events-none"></span>
                                    <span class="absolute bottom-3 right-3 w-4 h-4 border-b-2 border-r-2 border-white/60 pointer-events-none"></span>

                                    <!-- Top Floating HUD Tags -->
                                    <div class="porsche-holo-layer-pop absolute top-4 left-4 right-4 flex items-center justify-between gap-2 pointer-events-none">
                                        <span id="hero-holo-category" class="bg-zinc-950/85 backdrop-blur border border-white/25 text-white text-[10px] font-bold uppercase tracking-[0.18em] px-2.5 py-1 rounded-sm">FLEET</span>
                                        <div class="flex items-center gap-2">
                                            <span id="hero-holo-angle" class="hidden sm:inline-block bg-zinc-950/80 border border-white/15 text-zinc-300 font-mono text-[10px] px-2 py-1 rounded-sm">3D • 0.0° / 0.0°</span>
                                            <span id="hero-holo-status" class="bg-white text-zinc-950 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm shadow">● READY</span>
                                        </div>
                                    </div>

                                    <!-- Bottom Floating Model Info -->
                                    <div class="porsche-holo-layer-pop absolute bottom-4 left-4 right-4 flex flex-wrap items-end justify-between gap-3">
                                        <div>
                                            <p class="text-[10px] font-mono uppercase tracking-[0.2em] text-zinc-300">Holographic Unit Showcase</p>
                                            <h3 id="hero-holo-title" class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white mt-0.5">Memuat Armada...</h3>
                                            <p id="hero-holo-specs" class="text-xs text-zinc-300 mt-0.5">-</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-[10px] uppercase tracking-wider text-zinc-400">Tarif / Hari</p>
                                            <p id="hero-holo-price" class="text-xl font-extrabold text-white tabular-nums">Rp 0</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bottom Interactive Action Bar on Hologram Card -->
                                <div class="porsche-holo-layer-mid bg-zinc-950/95 border-t border-white/15 px-4 py-3 flex flex-wrap items-center justify-between gap-2.5">
                                    <span class="text-[11px] text-zinc-400 flex items-center gap-1.5">
                                        <i class="fa-solid fa-cube text-zinc-300"></i>
                                        Gerakkan kursor untuk efek hologram 3D
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <button type="button" id="hero-inspect-btn" onclick="App.openHeroInspect()" class="bg-zinc-900 hover:bg-zinc-800 text-white border border-white/25 font-bold px-3.5 py-2 rounded-sm text-[11px] uppercase tracking-wider transition">
                                            <i class="fa-solid fa-maximize mr-1"></i> Preview 3D
                                        </button>
                                        <button type="button" id="hero-rent-btn" onclick="App.rentHeroSpotlight()" class="bg-white hover:bg-zinc-200 text-zinc-950 font-extrabold px-4 py-2 rounded-sm text-[11px] uppercase tracking-wider transition">
                                            Sewa Unit <i class="fa-solid fa-arrow-right ml-1"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ARCHITECTURAL SPEC / TELEMETRY BAR -->
                <div class="grid grid-cols-2 lg:grid-cols-4 border-t border-white/15 pt-8 gap-6">
                    <div class="border-l border-white/20 pl-4">
                        <p class="text-[10px] uppercase tracking-[0.2em] text-zinc-400 font-bold">Total Armada</p>
                        <p class="text-3xl sm:text-4xl font-extrabold text-white mt-1 tabular-nums" id="pub-stat-total">0</p>
                        <p class="text-xs text-zinc-400 mt-1">Unit terinspeksi rutin</p>
                    </div>
                    <div class="border-l border-white/20 pl-4">
                        <p class="text-[10px] uppercase tracking-[0.2em] text-zinc-300 font-bold">Siap Disewa (Ready)</p>
                        <p class="text-3xl sm:text-4xl font-extrabold text-white mt-1 tabular-nums" id="pub-stat-ready">0</p>
                        <p class="text-xs text-zinc-300 mt-1">Tersedia saat ini</p>
                    </div>
                    <div class="border-l border-white/20 pl-4">
                        <p class="text-[10px] uppercase tracking-[0.2em] text-zinc-400 font-bold">Tarif Mulai Dari</p>
                        <p class="text-2xl sm:text-3xl font-extrabold text-white mt-1 tabular-nums" id="pub-stat-minprice">Rp 0</p>
                        <p class="text-xs text-zinc-400 mt-1">Per hari sewa</p>
                    </div>
                    <div class="border-l border-white/20 pl-4">
                        <p class="text-[10px] uppercase tracking-[0.2em] text-zinc-400 font-bold">Perjalanan Selesai</p>
                        <p class="text-3xl sm:text-4xl font-extrabold text-white mt-1 tabular-nums" id="pub-stat-completed">0</p>
                        <p class="text-xs text-zinc-400 mt-1">Transaksi terverifikasi</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- KATALOG ARMADA PUBLIK (MODEL OVERVIEW & FINDER) -->
        <section id="public-catalog-section" class="max-w-7xl mx-auto w-full px-4 sm:px-6 py-14 flex-1 space-y-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-zinc-200 pb-6">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-[0.22em] text-zinc-500">Models &amp; Fleet Overview</span>
                    <h3 class="text-3xl sm:text-4xl font-extrabold text-zinc-950 tracking-tight mt-1">Find your rental vehicle.</h3>
                    <p class="text-xs sm:text-sm text-zinc-500 mt-1.5">Arahkan kursor pada foto mobil untuk melihat efek hologram atau klik Preview 3D untuk estimasi biaya.</p>
                </div>
                <div id="public-category-tabs" class="flex flex-wrap items-center gap-1.5"></div>
            </div>

            <!-- ARCHITECTURAL FINDER BAR -->
            <div class="bg-white border border-zinc-200 rounded-md p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass text-zinc-400 text-xs absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="public-search-input" oninput="App.renderPublicDashboard()" placeholder="Cari nama mobil, transmisi, kapasitas, atau fitur..." class="w-full pl-9 pr-3.5 py-2.5 rounded-sm border border-zinc-300 bg-zinc-50 text-xs sm:text-sm focus:outline-none focus:bg-white focus:border-zinc-950">
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <select id="public-category-filter" onchange="App.renderPublicDashboard()" class="px-3.5 py-2.5 rounded-sm border border-zinc-300 bg-white text-xs sm:text-sm font-semibold text-zinc-800 focus:outline-none focus:border-zinc-950">
                        <option value="all">Semua Kategori</option>
                    </select>
                    <select id="public-status-filter" onchange="App.renderPublicDashboard()" class="px-3.5 py-2.5 rounded-sm border border-zinc-300 bg-white text-xs sm:text-sm font-semibold text-zinc-800 focus:outline-none focus:border-zinc-950">
                        <option value="all">Semua Status</option>
                        <option value="ready">Ready Saja</option>
                        <option value="rented">Sedang Dirental</option>
                    </select>
                    <button type="button" id="public-reset-filter" onclick="App.resetPublicFilters()" class="hidden px-3 py-2.5 rounded-sm border border-zinc-300 bg-zinc-100 hover:bg-zinc-950 hover:text-white text-xs font-bold text-zinc-700 transition">
                        Reset
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between text-xs text-zinc-500">
                <p id="public-result-count" class="font-semibold">Memuat daftar armada...</p>
                <span class="hidden sm:inline-flex items-center gap-1.5 font-mono text-[11px] uppercase tracking-wider text-zinc-400">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Interactive Hover &amp; 3D Preview Ready
                </span>
            </div>

            <div id="public-car-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>
        </section>

        <!-- DISCOVER ASTRORENT EXPERIENCE (INTERACTIVE CARDS) -->
        <section id="public-experience-section" class="bg-white border-t border-zinc-200 py-14 px-4 sm:px-6">
            <div class="max-w-7xl mx-auto space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-[0.22em] text-zinc-500">Discover AstroRent</span>
                        <h3 class="text-2xl sm:text-3xl font-extrabold text-zinc-950 tracking-tight mt-1">Standar Layanan &amp; Proses Sewa</h3>
                    </div>
                    <button onclick="App.showAuthView('register')" class="text-xs font-bold uppercase tracking-wider text-zinc-950 hover:underline inline-flex items-center gap-1.5">
                        Mulai Daftar Member <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <a href="#public-catalog-section" class="group bg-zinc-950 hover:bg-zinc-900 text-white rounded-md p-6 flex flex-col justify-between min-h-[195px] transition border border-zinc-950 hover:-translate-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-mono tracking-widest text-zinc-400">01 / LIVE TELEMETRY</span>
                            <i class="fa-solid fa-arrow-right text-xs text-zinc-400 group-hover:translate-x-1 group-hover:text-white transition"></i>
                        </div>
                        <div class="space-y-2 mt-6">
                            <p class="text-base font-extrabold">Cek Armada Real-Time</p>
                            <p class="text-xs text-zinc-400 leading-relaxed">Pantau status ready, hologram 3D unit, dan estimasi tarif langsung dari database.</p>
                        </div>
                    </a>
                    <button type="button" onclick="App.showAuthView('register')" class="text-left group bg-zinc-100 hover:bg-zinc-950 hover:text-white border border-zinc-200 hover:border-zinc-950 rounded-md p-6 flex flex-col justify-between min-h-[195px] transition hover:-translate-y-1">
                        <div class="flex items-center justify-between w-full">
                            <span class="text-xs font-mono tracking-widest text-zinc-500 group-hover:text-zinc-400">02 / PRIVILEGE</span>
                            <i class="fa-solid fa-arrow-right text-xs text-zinc-400 group-hover:translate-x-1 group-hover:text-white transition"></i>
                        </div>
                        <div class="space-y-2 mt-6">
                            <p class="text-base font-extrabold">Kartu Member &amp; Diskon 15%</p>
                            <p class="text-xs text-zinc-600 group-hover:text-zinc-400 leading-relaxed">Registrasi instan menghasilkan Member ID digital dengan klaim diskon 15% sewa perdana.</p>
                        </div>
                    </button>
                    <button type="button" onclick="App.showAuthView('login')" class="text-left group bg-zinc-100 hover:bg-zinc-950 hover:text-white border border-zinc-200 hover:border-zinc-950 rounded-md p-6 flex flex-col justify-between min-h-[195px] transition hover:-translate-y-1">
                        <div class="flex items-center justify-between w-full">
                            <span class="text-xs font-mono tracking-widest text-zinc-500 group-hover:text-zinc-400">03 / DIGITAL CONTRACT</span>
                            <i class="fa-solid fa-arrow-right text-xs text-zinc-400 group-hover:translate-x-1 group-hover:text-white transition"></i>
                        </div>
                        <div class="space-y-2 mt-6">
                            <p class="text-base font-extrabold">Verifikasi KTP &amp; SIM</p>
                            <p class="text-xs text-zinc-600 group-hover:text-zinc-400 leading-relaxed">Lengkapi identitas satu kali untuk penerbitan Surat Perjanjian Peminjaman Kendaraan.</p>
                        </div>
                    </button>
                    <button type="button" onclick="App.openHeroInspect()" class="text-left group bg-zinc-100 hover:bg-zinc-950 hover:text-white border border-zinc-200 hover:border-zinc-950 rounded-md p-6 flex flex-col justify-between min-h-[195px] transition hover:-translate-y-1">
                        <div class="flex items-center justify-between w-full">
                            <span class="text-xs font-mono tracking-widest text-zinc-500 group-hover:text-zinc-400">04 / 3D SIMULATOR</span>
                            <i class="fa-solid fa-arrow-right text-xs text-zinc-400 group-hover:translate-x-1 group-hover:text-white transition"></i>
                        </div>
                        <div class="space-y-2 mt-6">
                            <p class="text-base font-extrabold">Preview 3D &amp; Estimasi Sewa</p>
                            <p class="text-xs text-zinc-600 group-hover:text-zinc-400 leading-relaxed">Simulasikan durasi sewa 1–14 hari dan cek rincian biaya sebelum melakukan pemesanan.</p>
                        </div>
                    </button>
                </div>
            </div>
        </section>

        <!-- FOOTER PUBLIK -->
        <footer class="bg-zinc-950 text-zinc-400 border-t border-zinc-800 py-8 px-4 sm:px-6 mt-auto">
            <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-4 text-xs">
                <div class="flex items-center gap-3">
                    <span class="text-white font-extrabold uppercase tracking-[0.22em]">AstroRent</span>
                    <span class="text-zinc-600">|</span>
                    <p>Executive Car Rental &amp; Fleet Management System</p>
                </div>
                <div class="flex items-center gap-5 font-semibold">
                    <button onclick="App.showAuthView('login')" class="hover:text-white transition">Masuk Akun</button>
                    <button onclick="App.showAuthView('register')" class="hover:text-white transition">Daftar Member</button>
                    <button onclick="App.showForgotView()" class="hover:text-white transition">Lupa Kata Sandi (OTP Gmail)</button>
                </div>
            </div>
        </footer>
    </div>

    <!-- AUTH VIEW (LOGIN & REGISTRASI) -->
    <section id="auth-view" class="hidden min-h-screen flex items-center justify-center p-4 bg-zinc-950">
        <div class="bg-white w-full max-w-md rounded-lg shadow-2xl p-8 space-y-5 border border-zinc-200">
            <div class="flex items-center justify-between">
                <button type="button" onclick="App.showPublicDashboard()" class="text-xs font-bold text-zinc-500 hover:text-zinc-950 flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Katalog
                </button>
                <span class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-zinc-800 bg-zinc-100 border border-zinc-200 px-2.5 py-1 rounded-sm">AstroRent</span>
            </div>

            <div class="text-center">
                <img src="assets/img/astrorent-logo.jpeg" alt="AstroRent" class="h-20 w-auto mx-auto rounded-md shadow-md object-contain bg-zinc-950">
                <h2 class="sr-only">AstroRent</h2>
                <p class="text-xs text-zinc-500 mt-3" id="auth-subtitle">Masuk atau daftar akun sebelum melakukan penyewaan mobil</p>
            </div>

            <div id="auth-pending-notice" class="hidden bg-zinc-100 border border-zinc-300 text-zinc-800 rounded-md p-3 text-xs font-semibold text-center"></div>

            <div class="grid grid-cols-2 bg-zinc-100 p-1 rounded-md gap-1">
                <button id="tab-login" onclick="App.switchTab('login')" class="py-2 text-xs sm:text-sm font-bold rounded-sm bg-white text-zinc-950 shadow-sm">Masuk</button>
                <button id="tab-register" onclick="App.switchTab('register')" class="py-2 text-xs sm:text-sm font-bold rounded-sm text-zinc-500">Registrasi</button>
            </div>

            <form id="form-login" onsubmit="App.login(event)" class="space-y-4">
                <div>
                    <label class="text-xs font-bold text-zinc-600 block mb-1">Email Akun</label>
                    <input type="email" id="login-email" required placeholder="Email (contoh: nama@gmail.com)" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                </div>
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="text-xs font-bold text-zinc-600">Kata Sandi</label>
                        <button type="button" onclick="App.showForgotView()" class="text-xs font-bold text-zinc-800 hover:underline">Lupa Kata Sandi?</button>
                    </div>
                    <input type="password" id="login-password" required placeholder="Masukkan kata sandi" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                </div>
                <button type="submit" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">Masuk Aplikasi</button>
            </form>

            <form id="form-register" onsubmit="App.register(event)" class="hidden space-y-3.5">
                <input type="text" id="reg-name" required placeholder="Nama Lengkap" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                <input type="tel" id="reg-phone" required placeholder="Nomor WhatsApp" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                <input type="email" id="reg-email" required placeholder="Email Aktif (disarankan Gmail untuk fitur OTP)" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                <input type="password" id="reg-password" required minlength="6" placeholder="Buat Kata Sandi (minimal 6 karakter)" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                <button type="submit" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">Daftar &amp; Buat Kartu Member</button>
            </form>
        </div>
    </section>

    <!-- MENU TERPISAH: LUPA KATA SANDI (OTP GMAIL) -->
    <section id="forgot-view" class="hidden min-h-screen flex items-center justify-center p-4 bg-zinc-950">
        <div class="bg-white w-full max-w-md rounded-lg shadow-2xl p-8 space-y-5 border border-zinc-200">
            <div class="flex items-center justify-between">
                <button type="button" onclick="App.showAuthView('login')" class="text-xs font-bold text-zinc-500 hover:text-zinc-950 flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Login
                </button>
                <button type="button" onclick="App.showPublicDashboard()" class="text-[11px] font-bold text-zinc-600 hover:text-zinc-950 bg-zinc-100 px-2.5 py-1 rounded-sm transition">
                    Katalog
                </button>
            </div>

            <div class="text-center space-y-1">
                <div class="w-12 h-12 rounded-md bg-zinc-100 text-zinc-900 flex items-center justify-center mx-auto mb-2 border border-zinc-300">
                    <i class="fa-solid fa-key text-xl"></i>
                </div>
                <h2 class="text-2xl font-extrabold text-zinc-950">Lupa Kata Sandi</h2>
                <p class="text-xs text-zinc-500">Reset kata sandi akun menggunakan kode OTP ke Gmail terdaftar</p>
            </div>

            <div id="forgot-notice" class="hidden bg-zinc-100 border border-zinc-300 text-zinc-800 rounded-md p-3 text-xs font-semibold text-center"></div>

            <!-- PANEL LUPA SANDI OTP GMAIL -->
            <div id="forgot-panel" class="space-y-4">
                <div class="flex items-center justify-between text-[11px] font-bold bg-zinc-50 border border-zinc-200 rounded-md px-3 py-2">
                    <span id="forgot-step-badge-1" class="text-zinc-950">1. Email Gmail</span>
                    <span class="text-zinc-300">→</span>
                    <span id="forgot-step-badge-2" class="text-zinc-400">2. Kode OTP</span>
                    <span class="text-zinc-300">→</span>
                    <span id="forgot-step-badge-3" class="text-zinc-400">3. Sandi Baru</span>
                </div>

                <div id="forgot-feedback" class="hidden rounded-md p-3 text-xs font-semibold"></div>

                <!-- STEP 1: KIRIM OTP KE GMAIL -->
                <form id="form-forgot-request" onsubmit="App.requestPasswordOtp(event)" class="space-y-3.5">
                    <p class="text-xs text-zinc-600 leading-relaxed">
                        Masukkan alamat <strong>Gmail</strong> yang terdaftar pada akun Anda. Sistem akan mengirimkan kode OTP 6 digit untuk mereset kata sandi.
                    </p>
                    <div>
                        <label class="text-xs font-bold text-zinc-600 block mb-1">Email Terdaftar</label>
                        <input type="email" id="forgot-email" required placeholder="contoh@gmail.com" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                    </div>
                    <button type="submit" id="btn-forgot-send" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">
                        <i class="fa-solid fa-paper-plane mr-1.5"></i> Kirim Kode OTP ke Gmail
                    </button>
                </form>

                <!-- STEP 2: VERIFIKASI OTP 6 DIGIT -->
                <form id="form-forgot-verify" onsubmit="App.verifyPasswordOtp(event)" class="hidden space-y-3.5">
                    <div class="bg-zinc-100 border border-zinc-300 rounded-md p-3 text-xs text-zinc-800">
                        Kode OTP telah dikirim ke <strong id="forgot-target-email" class="font-mono"></strong>. Periksa kotak masuk atau folder Spam Gmail Anda.
                    </div>
                    <div>
                        <label class="text-xs font-bold text-zinc-600 block mb-1">Kode OTP (6 Digit)</label>
                        <input type="text" id="forgot-otp" required maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="000000" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-center font-mono text-xl font-extrabold tracking-[0.4em] focus:outline-none focus:border-zinc-950">
                    </div>
                    <button type="submit" id="btn-forgot-verify" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">
                        <i class="fa-solid fa-shield-check mr-1.5"></i> Verifikasi Kode OTP
                    </button>
                    <div class="flex items-center justify-between text-xs pt-1">
                        <button type="button" onclick="App.resetForgotFlow()" class="text-zinc-500 hover:text-zinc-950 font-semibold">
                            <i class="fa-solid fa-pen mr-1"></i> Ganti Email
                        </button>
                        <button type="button" id="btn-forgot-resend" onclick="App.resendPasswordOtp()" class="text-zinc-950 hover:underline font-bold disabled:text-zinc-400 disabled:no-underline">
                            Kirim Ulang OTP
                        </button>
                    </div>
                </form>

                <!-- STEP 3: BUAT KATA SANDI BARU -->
                <form id="form-forgot-reset" onsubmit="App.resetPasswordWithOtp(event)" class="hidden space-y-3.5">
                    <div class="bg-zinc-100 border border-zinc-300 rounded-md p-3 text-xs text-zinc-900 font-semibold">
                        <i class="fa-solid fa-circle-check mr-1"></i> OTP terverifikasi! Silakan buat kata sandi baru Anda.
                    </div>
                    <div>
                        <label class="text-xs font-bold text-zinc-600 block mb-1">Kata Sandi Baru (Minimal 6 Karakter)</label>
                        <input type="password" id="forgot-new-password" required minlength="6" placeholder="Masukkan kata sandi baru" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-zinc-600 block mb-1">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" id="forgot-confirm-password" required minlength="6" placeholder="Ketik ulang kata sandi baru" class="w-full px-4 py-3 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                    </div>
                    <button type="submit" id="btn-forgot-save" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">
                        <i class="fa-solid fa-key mr-1.5"></i> Simpan Kata Sandi Baru
                    </button>
                </form>
            </div>

            <div class="border-t border-zinc-200 pt-4 text-center text-xs text-zinc-500">
                Sudah ingat kata sandi?
                <button type="button" onclick="App.showAuthView('login')" class="text-zinc-950 font-bold hover:underline ml-1">Masuk di sini</button>
            </div>
        </div>
    </section>

    <!-- USER VIEW -->
    <main id="user-view" class="hidden max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <!-- Pemberitahuan Status Pesanan & Pembayaran -->
        <div id="user-notifications" class="hidden space-y-3"></div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kartu Member Digital -->
            <div class="member-card-bg text-white rounded-lg p-6 shadow-xl flex flex-col justify-between min-h-[210px] border border-zinc-800">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[10px] uppercase tracking-[0.22em] text-zinc-400 font-bold">AstroRent Digital Pass</span>
                        <h3 class="text-xl font-extrabold mt-0.5" id="card-member-name"></h3>
                    </div>
                    <i class="fa-solid fa-crown text-zinc-400 text-xl"></i>
                </div>
                <div class="my-3">
                    <p class="text-[10px] uppercase tracking-widest text-zinc-400">ID Member</p>
                    <p class="font-mono text-lg font-bold tracking-wider" id="card-member-id"></p>
                </div>
                <div class="flex justify-between items-center pt-3 border-t border-white/15">
                    <div>
                        <p class="text-[11px] text-zinc-300">Promo Pengguna Baru (1x Pakai)</p>
                        <p class="text-xs font-bold" id="card-promo-status"></p>
                    </div>
                    <button id="btn-claim-promo" onclick="App.claimPromo()"></button>
                </div>
            </div>

            <!-- Status Sewa User -->
            <div class="lg:col-span-2 bg-white rounded-lg p-6 border border-zinc-200">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-[0.18em] text-zinc-400">Booking Activity</span>
                        <h3 class="font-extrabold text-lg text-zinc-950">Riwayat & Status Penyewaan</h3>
                    </div>
                    <span class="text-xs bg-zinc-100 text-zinc-800 border border-zinc-200 font-bold px-3 py-1 rounded-sm" id="user-active-count"></span>
                </div>
                <div id="user-rentals-list" class="space-y-3 max-h-[260px] overflow-y-auto pr-1"></div>
            </div>
        </div>

        <!-- Kelengkapan Data Diri (KTP & SIM) -->
        <div id="user-docs-card" class="bg-white rounded-lg p-6 border border-zinc-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h3 class="font-extrabold text-base sm:text-lg text-zinc-950">
                        <i class="fa-solid fa-id-card text-zinc-700 mr-1.5"></i> Pelengkapan Data Penyewa (KTP & SIM)
                    </h3>
                    <span id="user-docs-badge" class="text-xs font-extrabold px-3 py-1 rounded-sm"></span>
                </div>
                <p id="user-docs-summary" class="text-xs text-zinc-500 leading-relaxed"></p>
                <div id="user-docs-thumbs" class="hidden flex flex-wrap items-center gap-3 pt-1"></div>
            </div>
            <div class="shrink-0">
                <button id="btn-open-docs" onclick="App.openDocsModal()" class="bg-zinc-950 hover:bg-zinc-800 text-white font-bold text-xs px-5 py-3 rounded-sm uppercase tracking-wider transition">
                    <i class="fa-solid fa-file-circle-check mr-1.5"></i> Lengkapi Data KTP & SIM
                </button>
            </div>
        </div>

        <div class="space-y-4">
            <div class="border-b border-zinc-200 pb-3">
                <span class="text-[11px] font-extrabold uppercase tracking-[0.2em] text-zinc-500">Executive Fleet</span>
                <h2 class="text-2xl font-extrabold text-zinc-950 mt-0.5">Katalog Armada Ready &amp; Terpakai</h2>
            </div>
            <div id="user-car-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>
        </div>
    </main>

    <!-- ADMIN VIEW -->
    <main id="admin-view" class="hidden max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-md border border-zinc-200">
                <p class="text-[11px] uppercase tracking-wider font-bold text-zinc-400">TOTAL ARMADA</p>
                <p class="text-3xl font-extrabold text-zinc-950 mt-1 tabular-nums" id="stat-total">0</p>
            </div>
            <div class="bg-zinc-950 p-5 rounded-md border border-zinc-950 text-white">
                <p class="text-[11px] uppercase tracking-wider font-bold text-zinc-400">UNIT READY</p>
                <p class="text-3xl font-extrabold text-white mt-1 tabular-nums" id="stat-ready">0</p>
            </div>
            <div class="bg-zinc-200/80 p-5 rounded-md border border-zinc-300">
                <p class="text-[11px] uppercase tracking-wider font-bold text-zinc-600">SEDANG DIRENTAL</p>
                <p class="text-3xl font-extrabold text-zinc-800 mt-1 tabular-nums" id="stat-rented">0</p>
            </div>
            <div class="bg-white p-5 rounded-md border border-zinc-300">
                <p class="text-[11px] uppercase tracking-wider font-bold text-zinc-500">PENDAPATAN</p>
                <p class="text-2xl font-extrabold text-zinc-950 mt-1 tabular-nums" id="stat-revenue">Rp 0</p>
            </div>
        </div>

        <!-- Pengaturan Persentase Denda Keterlambatan -->
        <div class="bg-white rounded-md p-5 border border-zinc-200 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-zinc-950">
                    <i class="fa-solid fa-clock-rotate-left text-zinc-700 mr-1.5"></i> Pengaturan Denda Keterlambatan Pengembalian
                </h2>
                <p class="text-xs text-zinc-600 mt-0.5">Jika penyewa mengembalikan mobil melewati batas waktu sewa, denda dihitung otomatis per hari keterlambatan sesuai persentase dari total biaya sewa.</p>
            </div>
            <form onsubmit="App.saveLateFeeSetting(event)" class="flex items-center gap-2">
                <div class="flex items-center bg-zinc-50 border border-zinc-300 rounded-sm px-3 py-2">
                    <input type="number" id="admin-late-fee-percent" min="0" max="1000" step="0.5" value="10" class="w-20 bg-transparent font-extrabold text-sm text-zinc-950 focus:outline-none">
                    <span class="text-xs font-bold text-zinc-500">% / hari</span>
                </div>
                <button type="submit" class="bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 rounded-sm transition">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Denda
                </button>
            </form>
        </div>

        <!-- Pengaturan SMTP Gmail untuk OTP Lupa Sandi -->
        <div class="bg-white rounded-md p-5 border border-zinc-200 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-zinc-950">
                        <i class="fa-solid fa-envelope-circle-check text-zinc-700 mr-1.5"></i> Pengaturan SMTP Gmail (OTP Lupa Sandi)
                    </h2>
                    <p class="text-xs text-zinc-600 mt-0.5">
                        Hubungkan akun Gmail dengan <strong>Google App Password (16 digit)</strong> agar menu Lupa Sandi dapat mengirim kode OTP ke Gmail pengguna secara otomatis.
                    </p>
                </div>
                <span id="admin-smtp-status" class="text-xs font-extrabold px-3 py-1 rounded-sm bg-zinc-200 text-zinc-700">Belum Dikonfigurasi</span>
            </div>
            <form onsubmit="App.saveSmtpSettings(event)" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="text-[11px] font-bold text-zinc-600 block mb-1">Email Gmail Pengirim</label>
                    <input type="email" id="admin-smtp-email" required value="maulanasulthontijan@gmail.com" placeholder="maulanasulthontijan@gmail.com" class="w-full px-3.5 py-2.5 rounded-sm border border-zinc-300 bg-white text-xs sm:text-sm focus:outline-none focus:border-zinc-950">
                </div>
                <div>
                    <label class="text-[11px] font-bold text-zinc-600 block mb-1">Nama Pengirim</label>
                    <input type="text" id="admin-smtp-from-name" required value="AstroRent" placeholder="AstroRent" class="w-full px-3.5 py-2.5 rounded-sm border border-zinc-300 bg-white text-xs sm:text-sm focus:outline-none focus:border-zinc-950">
                </div>
                <div>
                    <label class="text-[11px] font-bold text-zinc-600 block mb-1">Google App Password (16 Digit)</label>
                    <input type="password" id="admin-smtp-app-password" placeholder="xxxx xxxx xxxx xxxx (kosongkan jika tidak diubah)" class="w-full px-3.5 py-2.5 rounded-sm border border-zinc-300 bg-white text-xs sm:text-sm font-mono focus:outline-none focus:border-zinc-950">
                </div>
                <button type="submit" class="bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 rounded-sm transition">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan SMTP
                </button>
            </form>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-zinc-200">
                <p class="text-[11px] text-zinc-600">
                    Tips: Aktifkan <em>2-Step Verification</em> di Akun Google → buat <em>App Password</em> (Mail) → tempelkan 16 digit sandi tersebut di atas.
                </p>
                <div class="flex items-center gap-2">
                    <input type="email" id="admin-smtp-test-email" placeholder="maulanasulthontijan@gmail.com" class="px-3 py-1.5 rounded-sm border border-zinc-300 bg-white text-xs w-48 sm:w-56 focus:outline-none focus:border-zinc-950">
                    <button type="button" onclick="App.testSmtpSettings()" class="bg-zinc-100 hover:bg-zinc-950 text-zinc-950 hover:text-white border border-zinc-300 text-xs font-bold px-3.5 py-1.5 rounded-sm transition">
                        <i class="fa-solid fa-paper-plane mr-1"></i> Tes Kirim OTP
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabel CRUD Armada & Atur Harga -->
        <div class="bg-white rounded-md border border-zinc-200 overflow-hidden">
            <div class="p-6 border-b border-zinc-200 flex flex-wrap justify-between items-center gap-4">
                <div>
                    <h2 class="text-lg font-extrabold text-zinc-950">Manajemen Armada (Tambah, Edit Info, Deskripsi/Foto, Hapus & Harga)</h2>
                    <p class="text-xs text-zinc-500">Perubahan unit, deskripsi, foto, dan harga langsung tersinkronisasi dengan katalog User.</p>
                </div>
                <button onclick="App.openAddCarModal()" class="bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 rounded-sm transition">
                    <i class="fa-solid fa-plus mr-1"></i> Tambah Unit Mobil
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-zinc-50 text-xs uppercase text-zinc-500">
                        <tr>
                            <th class="py-3 px-6">Mobil</th>
                            <th class="py-3 px-6">Deskripsi</th>
                            <th class="py-3 px-6">Status</th>
                            <th class="py-3 px-6">Harga / Hari (Rp)</th>
                            <th class="py-3 px-6 text-right">Aksi CRUD</th>
                        </tr>
                    </thead>
                    <tbody id="admin-cars-table" class="divide-y divide-zinc-100 text-sm"></tbody>
                </table>
            </div>
        </div>

        <!-- Tabel Log Keluar Masuk Otomatis -->
        <div class="bg-white rounded-md border border-zinc-200 overflow-hidden">
            <div class="p-6 border-b border-zinc-200">
                <h2 class="text-lg font-extrabold text-zinc-950">Log Otomatis Keluar - Masuk Armada</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-zinc-50 text-xs uppercase text-zinc-500">
                        <tr>
                            <th class="py-3 px-6">ID</th>
                            <th class="py-3 px-6">Penyewa</th>
                            <th class="py-3 px-6">Unit</th>
                            <th class="py-3 px-6">Waktu Keluar</th>
                            <th class="py-3 px-6">Waktu Masuk</th>
                            <th class="py-3 px-6">Bayar</th>
                            <th class="py-3 px-6 text-right">Kontrol</th>
                        </tr>
                    </thead>
                    <tbody id="admin-logs-table" class="divide-y divide-zinc-100 text-sm"></tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- MODAL CHECKOUT RENTAL -->
    <div id="rental-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/75 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-2xl rounded-lg p-6 space-y-4 max-h-[92vh] overflow-y-auto border border-zinc-200">
            <div class="flex justify-between items-center border-b border-zinc-200 pb-3">
                <h3 class="text-lg font-extrabold text-zinc-950">Konfirmasi Penyewaan & Perjanjian</h3>
                <button onclick="App.closeModal()" class="text-zinc-400 hover:text-zinc-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form onsubmit="App.submitRental(event)" class="space-y-4">
                <input type="hidden" id="modal-car-id">
                <div class="bg-zinc-50 p-4 rounded-md border border-zinc-200 flex justify-between items-center">
                    <div>
                        <p class="text-xs text-zinc-500">Armada</p>
                        <h4 class="font-extrabold text-zinc-950" id="modal-car-name"></h4>
                    </div>
                    <div class="text-right">
                        <p class="text-xs text-zinc-500">Harga/Hari</p>
                        <p class="font-extrabold text-zinc-950" id="modal-car-price"></p>
                    </div>
                </div>
                <p id="modal-car-description" class="hidden text-xs text-zinc-600 bg-zinc-50 px-4 py-2.5 rounded-md border border-zinc-200 leading-relaxed whitespace-pre-line"></p>
                <div id="modal-docs-summary" class="bg-zinc-100 border border-zinc-300 rounded-md p-3.5 flex flex-wrap justify-between items-center gap-2 text-xs"></div>
                <div>
                    <label class="text-xs font-bold text-zinc-600">Durasi Sewa (Hari)</label>
                    <input type="number" id="modal-days" min="1" value="1" oninput="App.calcTotal()" class="w-full px-4 py-2 rounded-sm border border-zinc-300 font-bold focus:outline-none focus:border-zinc-950">
                </div>
                <div class="flex justify-between items-center bg-zinc-100 p-3 rounded-md border border-zinc-300">
                    <label class="text-xs font-bold text-zinc-950 flex items-center gap-2">
                        <input type="checkbox" id="modal-use-promo" onchange="App.calcTotal()" class="accent-zinc-950"> Pakai Diskon Member 15%
                    </label>
                    <span id="modal-promo-badge" class="text-[11px] font-bold px-2 py-0.5 rounded-sm bg-zinc-200 text-zinc-800"></span>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <label class="cursor-pointer"><input type="radio" name="payment_method" value="Cash" checked onchange="App.togglePayment()" class="peer hidden">
                        <div class="border-2 border-zinc-200 peer-checked:border-zinc-950 peer-checked:bg-zinc-100 p-3 rounded-sm text-center text-xs font-bold text-zinc-950">Cash / Tunai</div>
                    </label>
                    <label class="cursor-pointer"><input type="radio" name="payment_method" value="QRIS" onchange="App.togglePayment()" class="peer hidden">
                        <div class="border-2 border-zinc-200 peer-checked:border-zinc-950 peer-checked:bg-zinc-100 p-3 rounded-sm text-center text-xs font-bold text-zinc-950">QRIS</div>
                    </label>
                    <label class="cursor-pointer"><input type="radio" name="payment_method" value="Transfer" onchange="App.togglePayment()" class="peer hidden">
                        <div class="border-2 border-zinc-200 peer-checked:border-zinc-950 peer-checked:bg-zinc-100 p-3 rounded-sm text-center text-xs font-bold text-zinc-950">Transfer Bank</div>
                    </label>
                </div>
                <div id="qris-box" class="hidden text-center bg-zinc-50 p-3 rounded-md border border-zinc-200">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=ASTRORENT-QRIS" class="w-28 h-28 mx-auto">
                    <p class="text-[11px] text-zinc-600 mt-1.5 font-semibold">Scan QRIS lalu unggah bukti pembayaran pada langkah berikutnya.</p>
                </div>
                <div id="transfer-box" class="hidden bg-zinc-50 p-3.5 rounded-md border border-zinc-200 text-xs space-y-1">
                    <p class="font-extrabold text-zinc-950"><i class="fa-solid fa-building-columns text-zinc-700 mr-1"></i> Rekening Transfer AstroRent</p>
                    <p class="text-zinc-600">Bank BCA: <strong class="font-mono text-zinc-950">8830-1122-4455</strong> a.n. PT AstroRent</p>
                    <p class="text-zinc-600">Bank BRI: <strong class="font-mono text-zinc-950">0122-0100-5588-309</strong> a.n. PT AstroRent</p>
                    <p class="text-[11px] text-zinc-700 font-semibold pt-1">Setelah transfer, sistem akan meminta Anda mengunggah bukti pembayaran untuk diverifikasi Admin.</p>
                </div>

                <!-- SURAT PERJANJIAN PEMINJAMAN -->
                <div class="border border-zinc-200 rounded-md overflow-hidden">
                    <div class="bg-zinc-950 text-white px-4 py-2.5 flex justify-between items-center">
                        <span class="text-xs font-extrabold uppercase tracking-wider"><i class="fa-solid fa-file-signature mr-1.5 text-zinc-300"></i> Surat Perjanjian Peminjaman Kendaraan</span>
                        <span class="text-[11px] text-zinc-300">Wajib Disetujui</span>
                    </div>
                    <div id="rental-agreement-preview" class="p-4 bg-zinc-50 text-xs text-zinc-700 space-y-2 max-h-44 overflow-y-auto leading-relaxed"></div>
                    <label class="flex items-start gap-2.5 p-3.5 bg-zinc-100 border-t border-zinc-200 cursor-pointer">
                        <input type="checkbox" id="modal-agree-terms" required class="mt-0.5 rounded border-zinc-400 accent-zinc-950">
                        <span class="text-xs font-bold text-zinc-800">Saya telah membaca, memahami, dan menyetujui seluruh isi Surat Perjanjian Peminjaman Kendaraan di atas dengan data KTP &amp; SIM saya yang sebenar-benarnya.</span>
                    </label>
                </div>

                <div class="flex justify-between items-center border-t border-zinc-200 pt-3">
                    <div>
                        <p class="text-xs text-zinc-500">Total Bayar</p>
                        <p class="text-xs text-zinc-700 font-bold" id="modal-discount-note"></p>
                    </div>
                    <p class="text-2xl font-extrabold text-zinc-950" id="modal-total-price"></p>
                </div>
                <button type="submit" id="btn-submit-rental" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">Setujui Perjanjian &amp; Ajukan Penyewaan</button>
            </form>
        </div>
    </div>

    <!-- MODAL TAMBAH ARMADA MOBIL (ADMIN) -->
    <div id="add-car-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/75 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-lg p-6 space-y-4 max-h-[90vh] overflow-y-auto border border-zinc-200">
            <div class="flex justify-between items-center border-b border-zinc-200 pb-3">
                <h3 class="text-lg font-extrabold text-zinc-950">Tambah Unit Mobil Baru</h3>
                <button onclick="App.closeAddCarModal()" class="text-zinc-400 hover:text-zinc-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form id="form-add-car" onsubmit="App.submitAddCar(event)" class="space-y-3.5">
                <div>
                    <label class="text-xs font-bold text-zinc-600">Nama Mobil</label>
                    <input type="text" id="add-car-name" required placeholder="Contoh: Mitsubishi Xpander" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Kategori</label>
                        <input type="text" id="add-car-category" required placeholder="MPV / SUV / Sedan" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Transmisi</label>
                        <select id="add-car-transmission" class="w-full px-3 py-2.5 rounded-sm border border-zinc-300 text-sm bg-white focus:outline-none focus:border-zinc-950">
                            <option value="Automatic">Automatic</option>
                            <option value="Manual">Manual</option>
                            <option value="Manual / AT">Manual / AT</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Kapasitas</label>
                        <input type="text" id="add-car-seats" required value="7 Kursi" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Harga / Hari (Rp)</label>
                        <input type="number" id="add-car-price" required min="50000" step="25000" placeholder="400000" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm font-bold focus:outline-none focus:border-zinc-950">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-bold text-zinc-600">Deskripsi Mobil</label>
                    <textarea id="add-car-description" rows="3" placeholder="Contoh: Kabin luas, AC dingin, irit BBM, cocok untuk perjalanan keluarga..." class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950"></textarea>
                </div>
                <div>
                    <label class="text-xs font-bold text-zinc-600">Pilih Foto Mobil dari File Explorer (JPG / PNG / WEBP)</label>
                    <input type="file" id="add-car-file" accept="image/png, image/jpeg, image/webp" class="w-full px-3 py-2 rounded-sm border border-zinc-300 text-sm bg-zinc-50 file:mr-3 file:py-1.5 file:px-3 file:rounded-sm file:border-0 file:text-xs file:font-bold file:bg-zinc-950 file:text-white hover:file:bg-zinc-800 cursor-pointer">
                </div>
                <button type="submit" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider mt-2 transition">Simpan Unit ke Katalog</button>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT KETERANGAN & FOTO MOBIL (ADMIN) -->
    <div id="edit-car-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/75 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-lg p-6 space-y-4 max-h-[90vh] overflow-y-auto border border-zinc-200">
            <div class="flex justify-between items-center border-b border-zinc-200 pb-3">
                <h3 class="text-lg font-extrabold text-zinc-950"><i class="fa-solid fa-pen-to-square text-zinc-700 mr-1.5"></i> Edit Keterangan Mobil</h3>
                <button onclick="App.closeEditCarModal()" class="text-zinc-400 hover:text-zinc-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form id="form-edit-car" onsubmit="App.submitEditCar(event)" class="space-y-3.5">
                <input type="hidden" id="edit-car-id">

                <div class="flex items-center gap-3 bg-zinc-50 p-2.5 rounded-md border border-zinc-200">
                    <img id="edit-car-preview" src="" alt="Preview" class="w-20 h-14 object-cover rounded-sm bg-zinc-200">
                    <div class="text-xs text-zinc-500">
                        <p class="font-bold text-zinc-800">Foto Unit Saat Ini</p>
                        <p>Pilih file baru di bawah jika ingin mengganti foto.</p>
                    </div>
                </div>

                <div>
                    <label class="text-xs font-bold text-zinc-600">Nama Mobil</label>
                    <input type="text" id="edit-car-name" required class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm font-semibold focus:outline-none focus:border-zinc-950">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Kategori</label>
                        <input type="text" id="edit-car-category" required class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Transmisi</label>
                        <select id="edit-car-transmission" class="w-full px-3 py-2.5 rounded-sm border border-zinc-300 text-sm bg-white focus:outline-none focus:border-zinc-950">
                            <option value="Automatic">Automatic</option>
                            <option value="Manual">Manual</option>
                            <option value="Manual / AT">Manual / AT</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Kapasitas</label>
                        <input type="text" id="edit-car-seats" required class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Harga / Hari (Rp)</label>
                        <input type="number" id="edit-car-price" required min="50000" step="25000" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm font-bold focus:outline-none focus:border-zinc-950">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-bold text-zinc-600">Deskripsi Mobil</label>
                    <textarea id="edit-car-description" rows="3" placeholder="Tulis deskripsi singkat mengenai fasilitas & keunggulan mobil..." class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950"></textarea>
                </div>
                <div>
                    <label class="text-xs font-bold text-zinc-600">Ganti Foto Mobil (Opsional - File Explorer)</label>
                    <input type="file" id="edit-car-file" accept="image/png, image/jpeg, image/webp" class="w-full px-3 py-2 rounded-sm border border-zinc-300 text-sm bg-zinc-50 file:mr-3 file:py-1.5 file:px-3 file:rounded-sm file:border-0 file:text-xs file:font-bold file:bg-zinc-950 file:text-white hover:file:bg-zinc-800 cursor-pointer">
                </div>
                <button type="submit" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider mt-2 transition">Simpan Perubahan Unit</button>
            </form>
        </div>
    </div>

    <!-- MODAL PELENGKAPAN DATA KTP & SIM (USER) -->
    <div id="kyc-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/75 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-lg p-6 space-y-4 max-h-[92vh] overflow-y-auto border border-zinc-200">
            <div class="flex justify-between items-center border-b border-zinc-200 pb-3">
                <h3 class="text-lg font-extrabold text-zinc-950"><i class="fa-solid fa-id-card text-zinc-700 mr-1.5"></i> Pelengkapan Data KTP &amp; SIM</h3>
                <button onclick="App.closeDocsModal()" class="text-zinc-400 hover:text-zinc-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <p class="text-xs text-zinc-600 bg-zinc-100 border border-zinc-200 rounded-md p-3">
                Data KTP dan SIM wajib dilengkapi sebelum Anda memesan rental mobil dan akan dicantumkan pada Surat Perjanjian Peminjaman Kendaraan.
            </p>
            <form id="form-user-docs" onsubmit="App.submitDocs(event)" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Nomor KTP / NIK (16 Digit)</label>
                        <input type="text" id="doc-no-ktp" required maxlength="16" pattern="\d{16}" placeholder="3271000000000001" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm font-mono focus:outline-none focus:border-zinc-950">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-zinc-600">Nomor SIM (SIM A)</label>
                        <input type="text" id="doc-no-sim" required minlength="6" placeholder="Contoh: 1234-5678-000123" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm font-mono focus:outline-none focus:border-zinc-950">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-bold text-zinc-600">Alamat Lengkap (Sesuai KTP)</label>
                    <textarea id="doc-alamat" required rows="2" placeholder="Jl. Contoh No. 12, Kecamatan, Kota..." class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="bg-zinc-50 p-3 rounded-md border border-zinc-200 space-y-2">
                        <label class="text-xs font-bold text-zinc-800 block">Foto KTP (JPG / PNG / WEBP)</label>
                        <img id="doc-preview-ktp" src="" alt="Preview KTP" class="hidden w-full h-24 object-cover rounded-sm border border-zinc-200 bg-white">
                        <input type="file" id="doc-foto-ktp" accept="image/png, image/jpeg, image/webp" onchange="App.previewDocFile('doc-foto-ktp', 'doc-preview-ktp')" class="w-full text-xs file:mr-2 file:py-1.5 file:px-3 file:rounded-sm file:border-0 file:text-xs file:font-bold file:bg-zinc-950 file:text-white hover:file:bg-zinc-800 cursor-pointer">
                    </div>
                    <div class="bg-zinc-50 p-3 rounded-md border border-zinc-200 space-y-2">
                        <label class="text-xs font-bold text-zinc-800 block">Foto SIM (JPG / PNG / WEBP)</label>
                        <img id="doc-preview-sim" src="" alt="Preview SIM" class="hidden w-full h-24 object-cover rounded-sm border border-zinc-200 bg-white">
                        <input type="file" id="doc-foto-sim" accept="image/png, image/jpeg, image/webp" onchange="App.previewDocFile('doc-foto-sim', 'doc-preview-sim')" class="w-full text-xs file:mr-2 file:py-1.5 file:px-3 file:rounded-sm file:border-0 file:text-xs file:font-bold file:bg-zinc-950 file:text-white hover:file:bg-zinc-800 cursor-pointer">
                    </div>
                </div>
                <button type="submit" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">Simpan Data KTP &amp; SIM</button>
            </form>
        </div>
    </div>

    <!-- MODAL UPLOAD BUKTI PEMBAYARAN (USER) -->
    <div id="payment-proof-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/75 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-lg p-6 space-y-4 max-h-[92vh] overflow-y-auto border border-zinc-200">
            <div class="flex justify-between items-center border-b border-zinc-200 pb-3">
                <h3 class="text-lg font-extrabold text-zinc-950"><i class="fa-solid fa-receipt text-zinc-700 mr-1.5"></i> Upload Bukti Pembayaran</h3>
                <button onclick="App.closePaymentProofModal()" class="text-zinc-400 hover:text-zinc-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <div id="proof-rental-info" class="bg-zinc-50 p-4 rounded-md border border-zinc-200 text-xs space-y-1.5"></div>
            <div id="proof-rejection-box" class="hidden bg-zinc-200 border border-zinc-400 rounded-md p-3.5 text-xs text-zinc-950 space-y-1"></div>
            <div id="proof-payment-guide" class="bg-zinc-100 border border-zinc-200 rounded-md p-3.5 text-xs text-zinc-700"></div>
            <form id="form-payment-proof" onsubmit="App.submitPaymentProof(event)" class="space-y-3.5">
                <input type="hidden" id="proof-rental-id">
                <div class="bg-zinc-50 p-3.5 rounded-md border border-zinc-200 space-y-2">
                    <label class="text-xs font-bold text-zinc-800 block">Pilih Foto Bukti Pembayaran (JPG / PNG / WEBP)</label>
                    <img id="proof-preview-img" src="" alt="Preview Bukti Pembayaran" class="hidden w-full max-h-56 object-contain rounded-sm border border-zinc-200 bg-white">
                    <input type="file" id="proof-file-input" required accept="image/png, image/jpeg, image/webp" onchange="App.previewDocFile('proof-file-input', 'proof-preview-img')" class="w-full text-xs file:mr-2 file:py-1.5 file:px-3 file:rounded-sm file:border-0 file:text-xs file:font-bold file:bg-zinc-950 file:text-white hover:file:bg-zinc-800 cursor-pointer">
                </div>
                <button type="submit" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">Kirim Bukti Pembayaran ke Admin</button>
            </form>
        </div>
    </div>

    <!-- MODAL VERIFIKASI PEMBAYARAN ADMIN (ACC / TOLAK) -->
    <div id="admin-verify-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/75 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-lg p-6 space-y-4 max-h-[92vh] overflow-y-auto border border-zinc-200">
            <div class="flex justify-between items-center border-b border-zinc-200 pb-3">
                <h3 class="text-lg font-extrabold text-zinc-950"><i class="fa-solid fa-magnifying-glass-dollar text-zinc-700 mr-1.5"></i> Verifikasi Pembayaran &amp; Pesanan</h3>
                <button onclick="App.closeAdminVerifyModal()" class="text-zinc-400 hover:text-zinc-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <input type="hidden" id="verify-rental-id">
            <div id="verify-rental-details" class="bg-zinc-50 p-4 rounded-md border border-zinc-200 text-xs space-y-1.5"></div>
            <div id="verify-proof-box" class="bg-zinc-50 p-3.5 rounded-md border border-zinc-200 space-y-2"></div>
            <div class="space-y-2 border-t border-zinc-200 pt-3">
                <label class="text-xs font-bold text-zinc-600 block">Alasan Penolakan (Wajib diisi jika menolak pembayaran)</label>
                <textarea id="verify-reject-reason" rows="2" placeholder="Contoh: Nominal transfer tidak sesuai / bukti pembayaran buram atau tidak valid..." class="w-full px-3.5 py-2 rounded-sm border border-zinc-300 text-xs focus:outline-none focus:border-zinc-950"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3 pt-1">
                <button type="button" onclick="App.submitAdminVerify('reject')" class="bg-white hover:bg-zinc-100 text-zinc-950 border border-zinc-400 font-bold py-2.5 rounded-sm text-xs transition">
                    <i class="fa-solid fa-circle-xmark mr-1"></i> Tolak Pembayaran
                </button>
                <button type="button" onclick="App.submitAdminVerify('approve')" class="bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-2.5 rounded-sm text-xs transition">
                    <i class="fa-solid fa-circle-check mr-1"></i> ACC &amp; Konfirmasi Rental
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI PENGEMBALIAN & DENDA KETERLAMBATAN (ADMIN) -->
    <div id="admin-return-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/75 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-lg p-6 space-y-4 max-h-[92vh] overflow-y-auto border border-zinc-200">
            <div class="flex justify-between items-center border-b border-zinc-200 pb-3">
                <h3 class="text-lg font-extrabold text-zinc-950"><i class="fa-solid fa-car-side text-zinc-700 mr-1.5"></i> Verifikasi Pengembalian &amp; Denda</h3>
                <button onclick="App.closeAdminReturnModal()" class="text-zinc-400 hover:text-zinc-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <input type="hidden" id="return-rental-id">
            <div id="return-rental-details" class="bg-zinc-50 p-4 rounded-md border border-zinc-200 text-xs space-y-1.5"></div>
            <div class="bg-zinc-100 border border-zinc-300 rounded-md p-4 space-y-2.5 text-xs">
                <div class="flex justify-between items-center gap-3">
                    <label class="font-bold text-zinc-950">Persentase Denda Keterlambatan (% / hari)</label>
                    <input type="number" id="return-late-fee-percent" min="0" max="1000" step="0.5" oninput="App.recalcReturnFine()" class="w-24 px-3 py-1.5 rounded-sm border border-zinc-300 bg-white font-extrabold text-right focus:outline-none focus:border-zinc-950">
                </div>
                <div id="return-fine-summary" class="text-zinc-700 leading-relaxed"></div>
            </div>
            <button type="button" onclick="App.confirmAdminReturn()" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">
                <i class="fa-solid fa-check-double mr-1"></i> Konfirmasi Mobil Masuk Garasi
            </button>
        </div>
    </div>

    <!-- MODAL SURAT PERJANJIAN PEMINJAMAN (CETAK / DETAIL) -->
    <div id="agreement-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/75 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-2xl rounded-lg p-6 space-y-4 max-h-[92vh] overflow-y-auto shadow-2xl border border-zinc-200">
            <div class="no-print flex justify-between items-center border-b border-zinc-200 pb-3">
                <h3 class="text-lg font-extrabold text-zinc-950"><i class="fa-solid fa-file-contract text-zinc-700 mr-1.5"></i> Surat Perjanjian Peminjaman Kendaraan</h3>
                <div class="flex items-center gap-2">
                    <button onclick="App.printAgreement()" class="bg-zinc-950 hover:bg-zinc-800 text-white text-xs font-bold px-3.5 py-2 rounded-sm transition">
                        <i class="fa-solid fa-print mr-1"></i> Cetak / Simpan PDF
                    </button>
                    <button onclick="App.closeAgreementModal()" class="text-zinc-400 hover:text-zinc-900 px-1"><i class="fa-solid fa-xmark text-xl"></i></button>
                </div>
            </div>
            <div id="agreement-printable" class="space-y-4 text-xs sm:text-sm text-zinc-800 leading-relaxed"></div>
        </div>
    </div>

    <!-- MODAL PENGATURAN GANTI PASSWORD (ADMIN & USER) -->
    <div id="password-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/75 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-md rounded-lg p-6 space-y-4 border border-zinc-200">
            <div class="flex justify-between items-center border-b border-zinc-200 pb-3">
                <h3 class="text-lg font-extrabold text-zinc-950"><i class="fa-solid fa-shield-halved text-zinc-700 mr-1.5"></i> Pengaturan Password</h3>
                <button onclick="App.closePasswordModal()" class="text-zinc-400 hover:text-zinc-900"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <form id="form-change-password" onsubmit="App.submitChangePassword(event)" class="space-y-3.5">
                <div>
                    <label class="text-xs font-bold text-zinc-600">Password Saat Ini (Lama)</label>
                    <input type="password" id="old-password" required placeholder="Masukkan password lama" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                </div>
                <div>
                    <label class="text-xs font-bold text-zinc-600">Password Baru (Minimal 6 Karakter)</label>
                    <input type="password" id="new-password" required minlength="6" placeholder="Masukkan password baru" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                </div>
                <div>
                    <label class="text-xs font-bold text-zinc-600">Ulangi Password Baru</label>
                    <input type="password" id="confirm-password" required minlength="6" placeholder="Ketik ulang password baru" class="w-full px-4 py-2.5 rounded-sm border border-zinc-300 text-sm focus:outline-none focus:border-zinc-950">
                </div>
                <button type="submit" class="w-full bg-zinc-950 hover:bg-zinc-800 text-white font-bold py-3 rounded-sm text-xs uppercase tracking-wider transition">Simpan Password Baru</button>
                <div class="text-center pt-1">
                    <button type="button" onclick="App.goToForgotFromModal()" class="text-xs font-bold text-zinc-700 hover:text-zinc-950 hover:underline">
                        Lupa password lama? Reset via OTP Gmail
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PREVIEW 3D HOLOGRAM & SIMULATOR BIAYA SEWA (PUBLIK) -->
    <div id="public-preview-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/85 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-zinc-950 text-white w-full max-w-3xl rounded-lg border border-white/15 overflow-hidden shadow-2xl max-h-[92vh] overflow-y-auto">
            <div class="flex justify-between items-center px-6 py-4 border-b border-white/10">
                <div>
                    <span class="text-[10px] font-mono uppercase tracking-[0.22em] text-zinc-400">AstroRent Interactive 3D Showroom</span>
                    <h3 id="preview-car-name" class="text-xl font-extrabold tracking-tight text-white">-</h3>
                </div>
                <button type="button" onclick="App.closePublicPreview()" class="text-zinc-400 hover:text-white transition px-2 py-1">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <div class="p-6 space-y-6">
                <div id="preview-holo-stage" class="porsche-holo-stage">
                    <div id="preview-holo-card" class="porsche-holo-card relative h-64 sm:h-80 rounded-md overflow-hidden border border-white/20 bg-zinc-900">
                        <img id="preview-car-img" src="" alt="" class="holo-img-motion w-full h-full object-cover">
                        <div class="absolute inset-0 holo-foil"></div>
                        <div class="absolute inset-0 holo-grid opacity-40"></div>
                        <div class="holo-scanline"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-zinc-950/85 via-transparent to-zinc-950/35 pointer-events-none"></div>
                        <div class="porsche-holo-layer-pop absolute top-4 left-4 right-4 flex justify-between items-center pointer-events-none">
                            <span id="preview-car-category" class="bg-zinc-950/85 border border-white/25 text-white text-[10px] font-bold uppercase tracking-[0.16em] px-2.5 py-1 rounded-sm">-</span>
                            <span id="preview-car-status" class="bg-white text-zinc-950 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded-sm">-</span>
                        </div>
                        <div class="porsche-holo-layer-pop absolute bottom-4 left-4 right-4 flex flex-wrap items-end justify-between gap-2 pointer-events-none">
                            <p id="preview-car-specs" class="text-xs font-mono text-zinc-200">-</p>
                            <p class="text-[11px] text-zinc-300 font-mono">Gerakkan kursor untuk memiringkan hologram</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="bg-white/5 border border-white/10 rounded-md p-4 space-y-2">
                        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-zinc-400">Deskripsi Armada</p>
                        <p id="preview-car-desc" class="text-xs text-zinc-300 leading-relaxed whitespace-pre-line">-</p>
                        <div class="pt-3 border-t border-white/10 flex justify-between items-baseline">
                            <span class="text-xs text-zinc-400">Tarif Dasar / Hari</span>
                            <span id="preview-car-daily" class="text-base font-extrabold text-white tabular-nums">Rp 0</span>
                        </div>
                    </div>

                    <div class="bg-white/5 border border-white/10 rounded-md p-4 space-y-3">
                        <div class="flex justify-between items-center">
                            <label for="preview-days-slider" class="text-[10px] font-bold uppercase tracking-[0.2em] text-zinc-400">Simulasi Durasi Sewa</label>
                            <span id="preview-days-label" class="text-xs font-extrabold text-white bg-white/10 px-2.5 py-1 rounded-sm">1 Hari</span>
                        </div>
                        <input type="range" id="preview-days-slider" min="1" max="14" value="1" oninput="App.updatePublicPreviewCalc()" class="w-full accent-white cursor-pointer">
                        <div class="space-y-1 text-xs pt-1 border-t border-white/10">
                            <div class="flex justify-between text-zinc-300">
                                <span>Estimasi Harga Normal</span>
                                <span id="preview-total-normal" class="font-bold tabular-nums">Rp 0</span>
                            </div>
                            <div class="flex justify-between text-zinc-200">
                                <span>Jika Klaim Diskon Member 15%</span>
                                <span id="preview-total-member" class="font-extrabold text-white tabular-nums">Rp 0</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-white/10">
                    <button type="button" onclick="App.closePublicPreview()" class="px-5 py-2.5 rounded-sm border border-white/25 text-xs font-bold uppercase tracking-wider text-zinc-300 hover:bg-white/10 transition">Tutup</button>
                    <button type="button" id="preview-rent-btn" onclick="App.rentFromPreview()" class="px-6 py-2.5 rounded-sm bg-white hover:bg-zinc-200 text-zinc-950 text-xs font-extrabold uppercase tracking-wider transition">
                        Lanjut Sewa Unit Ini <i class="fa-solid fa-arrow-right ml-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js?v=3"></script>
</body>

</html>
