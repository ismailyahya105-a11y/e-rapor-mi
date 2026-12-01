<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="RAPORTKU, Sistem E-Rapor Madrasah Ibtidaiyah.">
    <title>{{ config('app.name') }} — Sistem E-Rapor Madrasah Ibtidaiyah</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script>
        (function() {
            try {
                var storedTheme = localStorage.getItem('theme');
                if (storedTheme === 'dark') {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Inter, ui-sans-serif, system-ui, sans-serif; }
        .font-display { font-family: Georgia, Cambria, "Times New Roman", serif; }
        .dot-pattern { background-image: radial-gradient(#0b8a6930 1px, transparent 1px); background-size: 15px 15px; }
        .dark .dot-pattern { background-image: radial-gradient(#34d39925 1px, transparent 1px); }
    </style>
</head>
<body class="antialiased bg-[#fcfffb] text-emerald-950 transition-colors duration-200 dark:bg-[#061915] dark:text-emerald-50">
    <header class="sticky top-0 z-50 border-b border-emerald-950/10 bg-white/90 px-4 py-3.5 backdrop-blur transition-colors duration-200 sm:px-6 md:px-10 dark:border-emerald-800/30 dark:bg-[#061b17]/90">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4">
            <a href="#beranda" class="group flex items-center gap-3 no-underline">
                <img src="{{ asset('images/logo-miis-kotaanyar.png') }}"
                     alt="Logo MI Islamiyah Syafi'iyah Kotaanyar"
                     width="44"
                     height="44"
                     decoding="async"
                     class="size-11 object-contain shrink-0 drop-shadow-xs transition group-hover:scale-105" />
                <span class="leading-tight">
                    <strong class="block text-lg font-black tracking-tight text-emerald-950 dark:text-white">{{ config('app.name') }}</strong>
                    <small class="block text-xs font-semibold text-emerald-900/65 dark:text-emerald-300/80">Sistem E-Rapor MI</small>
                </span>
            </a>
            <div class="flex items-center gap-4 md:gap-7">
                <nav class="hidden items-center gap-7 text-sm font-semibold text-emerald-950 md:flex dark:text-emerald-100" aria-label="Navigasi utama">
                    <a href="#tentang" class="transition hover:text-emerald-700 dark:hover:text-amber-300">Tentang</a>
                    <a href="#fitur" class="transition hover:text-emerald-700 dark:hover:text-amber-300">Fitur</a>
                    <a href="#panduan" class="transition hover:text-emerald-700 dark:hover:text-amber-300">Panduan</a>
                </nav>
                <div class="flex items-center gap-2.5 sm:gap-3">
                    <button type="button"
                            id="theme-toggle"
                            class="inline-flex size-10 items-center justify-center rounded-full border border-emerald-950/15 bg-white text-emerald-900 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:border-emerald-700/50 dark:bg-emerald-900/60 dark:text-amber-300 dark:hover:bg-emerald-800 dark:focus-visible:ring-amber-400 dark:focus-visible:ring-offset-emerald-950"
                            aria-label="Aktifkan mode gelap"
                            title="Aktifkan mode gelap">
                        <!-- Sun Icon (shown in dark mode) -->
                        <svg id="theme-toggle-sun-icon" class="hidden size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <!-- Moon Icon (shown in light mode) -->
                        <svg id="theme-toggle-moon-icon" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                    </button>
                    <a href="{{ route('login') }}" class="rounded-full bg-emerald-800 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-emerald-950/15 transition hover:bg-emerald-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-600 dark:hover:bg-emerald-500 dark:focus-visible:ring-amber-400">Login</a>
                </div>
            </div>
        </div>
    </header>

    <main id="beranda">
        <section class="relative overflow-hidden bg-gradient-to-b from-sky-50 via-emerald-50 to-[#dff4d4] px-5 pt-16 transition-colors duration-200 md:px-10 md:pt-24 dark:from-[#06201a] dark:via-[#092b23] dark:to-[#071f1a]">
            <div class="pointer-events-none absolute inset-x-0 top-0 h-64 dot-pattern opacity-55"></div>
            <div class="relative mx-auto grid max-w-6xl items-center gap-12 pb-28 lg:grid-cols-[1.05fr_.95fr]">
                <div>
                    <p class="mb-4 inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-bold text-emerald-800 shadow-sm dark:border dark:border-emerald-700/40 dark:bg-emerald-900/60 dark:text-emerald-200">
                        <span class="size-2 rounded-full bg-amber-400"></span> Ruang belajar yang lebih terhubung
                    </p>
                    <h1 class="font-display max-w-xl text-4xl font-bold leading-[1.05] tracking-tight text-emerald-950 sm:text-5xl lg:text-6xl dark:text-white">
                        Rapor yang jelas,<br><span class="text-emerald-700 dark:text-emerald-400">untuk tumbuh bersama.</span>
                    </h1>
                    <p class="mt-6 max-w-lg text-base leading-7 text-emerald-950/75 sm:text-lg sm:leading-8 dark:text-emerald-200/80">
                        {{ config('app.name') }} membantu madrasah, wali, dan siswa mengikuti hasil belajar semester dengan sederhana, aman, dan penuh perhatian.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('login') }}" class="rounded-full bg-amber-400 px-6 py-3 font-bold text-emerald-950 shadow-lg shadow-amber-600/20 transition hover:bg-amber-300 dark:bg-amber-400 dark:text-emerald-950 dark:hover:bg-amber-300">Lihat portal rapor</a>
                        <a href="#fitur" class="rounded-full border border-emerald-900/20 bg-white/80 px-6 py-3 font-bold text-emerald-900 transition hover:bg-white dark:border-emerald-600/40 dark:bg-emerald-950/80 dark:text-emerald-200 dark:hover:bg-emerald-900 dark:hover:text-white">Kenali fiturnya</a>
                    </div>
                </div>
                <div class="relative mx-auto w-full max-w-md">
                    <div class="hidden sm:block absolute -inset-7 rounded-[3rem] bg-amber-200/45 blur-2xl dark:bg-emerald-500/15"></div>
                    <div class="relative overflow-hidden rounded-[2.5rem] border-8 border-white bg-[#ffefbd] p-7 shadow-2xl shadow-emerald-950/15 transition-colors duration-200 dark:border-emerald-800/50 dark:bg-[#0c3127] dark:shadow-emerald-950/50">
                        <div class="flex items-center justify-between text-emerald-950 dark:text-emerald-100">
                            <span class="rounded-full bg-white px-3 py-1 text-xs font-bold dark:bg-emerald-800/80 dark:text-amber-300">SEMESTER GANJIL</span>
                        </div>
                        <div class="mt-7 rounded-[2rem] bg-emerald-800 p-6 text-white dark:border dark:border-emerald-700/40 dark:bg-[#06201a]">
                            <p class="text-sm font-medium text-emerald-100">Selamat datang di</p>
                            <p class="mt-1 text-3xl font-black tracking-tight">RAPORTKU</p>
                            <div class="mt-6 grid grid-cols-3 gap-2 text-center text-xs font-semibold">
                                <span class="rounded-xl bg-white/15 p-3 dark:bg-emerald-900/50 dark:text-emerald-200">Nilai</span>
                                <span class="rounded-xl bg-white/15 p-3 dark:bg-emerald-900/50 dark:text-emerald-200">Absensi</span>
                                <span class="rounded-xl bg-white/15 p-3 dark:bg-emerald-900/50 dark:text-emerald-200">Pesan</span>
                            </div>
                        </div>
                        <div class="mt-6 flex items-end justify-between rounded-3xl bg-white p-5 shadow-sm dark:border dark:border-emerald-800/40 dark:bg-[#092921]">
                            <div>
                                <p class="text-xs font-bold text-emerald-700 dark:text-emerald-300">Perjalanan belajarku</p>
                                <p class="mt-1 text-xl font-black text-emerald-950 dark:text-white">Di MI Islamiyah Syafi'iyah</p>
                            </div>
                            <svg class="size-20 text-emerald-500 dark:text-emerald-400" viewBox="0 0 100 100" fill="none">
                                <path d="M10 80C28 58 34 55 48 67C62 31 77 35 90 17" stroke="currentColor" stroke-width="9" stroke-linecap="round"/>
                                <circle cx="90" cy="17" r="7" fill="#f3bd42"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>
            <div class="absolute -bottom-1 left-0 h-16 w-full bg-[#fcfffb] [clip-path:ellipse(70%_55%_at_50%_100%)] transition-colors duration-200 dark:bg-[#061915]"></div>
        </section>

        <section id="tentang" class="px-5 py-16 md:px-10">
            <div class="mx-auto grid max-w-6xl gap-7 md:grid-cols-3">
                <article class="rounded-3xl bg-emerald-800 p-7 text-white shadow-xl shadow-emerald-950/10 transition-colors duration-200 dark:border dark:border-emerald-700/40 dark:bg-[#0b382d]">
                    <span class="text-3xl">☷</span>
                    <h2 class="mt-8 text-xl font-bold">Rapor terpusat</h2>
                    <p class="mt-2 leading-7 text-emerald-50/80">Satu tempat yang rapi untuk catatan hasil belajar dan kehadiran semester.</p>
                </article>
                <article class="rounded-3xl bg-amber-300 p-7 text-emerald-950 shadow-xl shadow-amber-950/10 transition-colors duration-200 dark:bg-amber-400 dark:text-emerald-950">
                    <span class="text-3xl">✎</span>
                    <h2 class="mt-8 text-xl font-bold">Komunikasi dua arah</h2>
                    <p class="mt-2 leading-7 text-emerald-950/80">Wali dapat membaca, memberi tanggapan, dan mengikuti pembaruan dari madrasah.</p>
                </article>
                <article class="rounded-3xl bg-[#cbeac0] p-7 text-emerald-950 shadow-xl shadow-emerald-950/10 transition-colors duration-200 dark:border dark:border-emerald-700/40 dark:bg-[#0c2f25] dark:text-emerald-50">
                    <span class="text-3xl">⌁</span>
                    <h2 class="mt-8 text-xl font-bold dark:text-white">Aman untuk keluarga</h2>
                    <p class="mt-2 leading-7 text-emerald-950/75 dark:text-emerald-200/80">Setiap keluarga hanya melihat data anak yang memang terhubung dengan akunnya.</p>
                </article>
            </div>
        </section>

        <section id="fitur" class="bg-emerald-950 px-5 py-20 text-white transition-colors duration-200 md:px-10 dark:border-y dark:border-emerald-900/60 dark:bg-[#031410]">
            <div class="mx-auto max-w-6xl">
                <div class="max-w-2xl">
                    <p class="font-bold tracking-[.18em] text-amber-300">UNTUK MADRASAH &amp; KELUARGA</p>
                    <h2 class="font-display mt-3 text-4xl font-bold leading-tight md:text-5xl">Semua yang penting, hadir dalam satu perjalanan.</h2>
                </div>
                <div class="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-3xl border border-white/15 bg-white/10 p-6 dark:border-emerald-700/30 dark:bg-emerald-900/20">
                        <b class="text-amber-300">01</b>
                        <h3 class="mt-7 text-xl font-bold">Data siswa</h3>
                        <p class="mt-2 text-sm leading-6 text-white/70 dark:text-emerald-100/75">Profil dan kelas tertata dari awal.</p>
                    </div>
                    <div class="rounded-3xl border border-white/15 bg-white/10 p-6 dark:border-emerald-700/30 dark:bg-emerald-900/20">
                        <b class="text-amber-300">02</b>
                        <h3 class="mt-7 text-xl font-bold">Nilai semester</h3>
                        <p class="mt-2 text-sm leading-6 text-white/70 dark:text-emerald-100/75">Rekap capaian yang mudah dibaca.</p>
                    </div>
                    <div class="rounded-3xl border border-white/15 bg-white/10 p-6 dark:border-emerald-700/30 dark:bg-emerald-900/20">
                        <b class="text-amber-300">03</b>
                        <h3 class="mt-7 text-xl font-bold">Rapor digital</h3>
                        <p class="mt-2 text-sm leading-6 text-white/70 dark:text-emerald-100/75">Riwayat rapor tersimpan dengan aman.</p>
                    </div>
                    <div class="rounded-3xl border border-white/15 bg-white/10 p-6 dark:border-emerald-700/30 dark:bg-emerald-900/20">
                        <b class="text-amber-300">04</b>
                        <h3 class="mt-7 text-xl font-bold">Tanggapan wali</h3>
                        <p class="mt-2 text-sm leading-6 text-white/70 dark:text-emerald-100/75">Komunikasi lebih dekat dan terarah.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="portal" class="bg-[#f5fbef] px-5 py-20 transition-colors duration-200 md:px-10 dark:bg-[#061915]">
            <div class="mx-auto grid max-w-6xl items-center gap-10 rounded-[2.5rem] bg-white p-8 shadow-xl shadow-emerald-950/8 transition-colors duration-200 md:grid-cols-[1.2fr_.8fr] md:p-12 dark:border dark:border-emerald-700/40 dark:bg-[#0a2922] dark:shadow-emerald-950/30">
                <div>
                    <p class="font-bold tracking-[.18em] text-emerald-700 dark:text-amber-300">MULAI DARI SINI</p>
                    <h2 class="font-display mt-3 text-4xl font-bold text-emerald-950 dark:text-white">Portal sesuai peran Anda.</h2>
                    <p class="mt-4 max-w-lg leading-7 text-emerald-950/70 dark:text-emerald-200/80">Masuklah menggunakan akun yang dibuat oleh admin madrasah. Halaman login dan fitur akademik siap melayani kebutuhan madrasah dan keluarga.</p>
                </div>
                <div class="grid gap-3">
                    <a href="{{ route('login') }}" class="rounded-2xl bg-emerald-800 p-5 font-bold text-white transition hover:bg-emerald-950 dark:bg-emerald-700 dark:hover:bg-emerald-600">Saya Admin <span class="float-right">→</span></a>
                    <a href="{{ route('login') }}" class="rounded-2xl bg-amber-300 p-5 font-bold text-emerald-950 transition hover:bg-amber-200 dark:bg-amber-400 dark:hover:bg-amber-300">Saya Wali / Siswa <span class="float-right">→</span></a>
                </div>
            </div>
        </section>

        <section id="panduan" class="px-5 py-16 text-center md:px-10">
            <p class="text-sm font-bold tracking-[.15em] text-emerald-700 dark:text-emerald-400">PANDUAN SINGKAT</p>
            <h2 class="font-display mt-3 text-3xl font-bold text-emerald-950 dark:text-white">Bersiap untuk semester yang lebih tertata.</h2>
            <p class="mx-auto mt-4 max-w-xl leading-7 text-emerald-950/65 dark:text-emerald-200/75">Tampilan awal ini menjadi arah desain untuk portal admin dan wali: hangat, jelas, serta nyaman digunakan di ponsel maupun komputer.</p>
        </section>
    </main>

    <footer class="bg-emerald-950 px-5 py-9 text-center text-sm text-emerald-50/75 transition-colors duration-200 dark:border-t dark:border-emerald-900/60 dark:bg-[#03110d] dark:text-emerald-200/70">
        <strong class="text-white dark:text-emerald-100">{{ config('app.name') }}</strong><span class="mx-2 text-amber-300">✦</span>Sistem E-Rapor Madrasah Ibtidaiyah
    </footer>

    <script>
        (function() {
            var toggleBtn = document.getElementById('theme-toggle');
            var sunIcon = document.getElementById('theme-toggle-sun-icon');
            var moonIcon = document.getElementById('theme-toggle-moon-icon');

            function updateThemeUI(isDark) {
                if (isDark) {
                    document.documentElement.classList.add('dark');
                    if (sunIcon) sunIcon.classList.remove('hidden');
                    if (moonIcon) moonIcon.classList.add('hidden');
                    if (toggleBtn) {
                        toggleBtn.setAttribute('aria-label', 'Aktifkan mode terang');
                        toggleBtn.setAttribute('title', 'Aktifkan mode terang');
                    }
                } else {
                    document.documentElement.classList.remove('dark');
                    if (sunIcon) sunIcon.classList.add('hidden');
                    if (moonIcon) moonIcon.classList.remove('hidden');
                    if (toggleBtn) {
                        toggleBtn.setAttribute('aria-label', 'Aktifkan mode gelap');
                        toggleBtn.setAttribute('title', 'Aktifkan mode gelap');
                    }
                }
            }

            var isCurrentDark = document.documentElement.classList.contains('dark');
            updateThemeUI(isCurrentDark);

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function() {
                    var nowDark = !document.documentElement.classList.contains('dark');
                    try {
                        localStorage.setItem('theme', nowDark ? 'dark' : 'light');
                    } catch (e) {}
                    updateThemeUI(nowDark);
                });
            }
        })();
    </script>
</body>
</html>
