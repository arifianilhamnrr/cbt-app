<?php
// Ambil nama dari session (default jika kosong)
$full_name = $_SESSION['nama'] ?? 'User';

// Logika Pemotongan Nama untuk Mobile (Ambil kata pertama saja)
$first_word = explode(' ', trim($full_name))[0];

// Opsional: Jika kata pertamanya saja masih terlalu panjang
$short_name = strlen($first_word) > 8 ? substr($first_word, 0, 8) . '..' : $first_word;
?>

<header class="sticky top-0 z-[60] px-4 md:px-6 py-4 md:py-5">
    <div
        class="max-w-7xl mx-auto flex justify-between items-center glass-panel dark:bg-slate-900/40 dark:border-slate-700/50 px-4 md:px-6 py-2.5 md:py-3 rounded-2xl shadow-sm relative transition-colors duration-300">

        <div class="flex items-center gap-2 md:gap-3">
            <div
                class="w-8 h-8 md:w-10 md:h-10 bg-indigo-600 rounded-xl flex items-center justify-center text-white font-bold shadow-indigo-200 dark:shadow-indigo-900/50 shadow-lg text-sm md:text-base">
                C
            </div>
            <span
                class="font-bold text-slate-800 dark:text-slate-100 tracking-tight text-sm md:text-base transition-colors">
                CBT <span class="text-indigo-600 dark:text-indigo-400">Saintek</span>
            </span>
        </div>

        <nav class="hidden md:flex items-center gap-6">
            <a href="index.php?page=dashboard"
                class="text-sm font-semibold text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                Dashboard
            </a>
            <div class="w-px h-4 bg-slate-300 dark:bg-slate-700"></div>

            <div class="flex items-center gap-3">
                <button onclick="toggleTheme()"
                    class="p-2 text-slate-400 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-amber-400 bg-white/50 dark:bg-slate-800/50 hover:bg-white dark:hover:bg-slate-800 rounded-xl transition-all shadow-sm focus:outline-none border border-transparent dark:border-slate-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 block dark:hidden" viewBox="0 0 20 20"
                        fill="currentColor">
                        <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" />
                    </svg>
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden dark:block" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </button>

                <span class="text-sm font-medium text-slate-500 dark:text-slate-400">
                    Halo, <span
                        class="text-slate-800 dark:text-slate-100 font-bold"><?= htmlspecialchars($full_name) ?></span>
                </span>
                <a href="logout.php"
                    class="bg-red-50 dark:bg-red-500/10 text-red-500 dark:text-red-400 p-2 rounded-xl hover:bg-red-500 hover:text-white dark:hover:bg-red-500 dark:hover:text-white transition-all shadow-sm"
                    title="Logout">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </a>
            </div>
        </nav>

        <div class="flex md:hidden items-center gap-3">
            <button onclick="openSidebar()"
                class="p-2 text-slate-600 dark:text-slate-300 bg-white/50 dark:bg-slate-800/50 hover:bg-white dark:hover:bg-slate-800 rounded-xl transition-all shadow-sm border border-transparent hover:border-white dark:border-slate-700 focus:outline-none">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>
</header>

<div id="mobileBackdrop" onclick="closeSidebar()"
    class="md:hidden fixed inset-0 z-[70] bg-slate-900/20 dark:bg-slate-900/60 backdrop-blur-md opacity-0 pointer-events-none transition-opacity duration-300">
</div>

<div id="mobileSidebar"
    class="md:hidden fixed top-0 right-0 h-full w-64 z-[80] glass-panel bg-white/80 dark:bg-slate-900/90 transform translate-x-full transition-transform duration-300 shadow-2xl flex flex-col border-l border-white/60 dark:border-slate-700/50">

    <div class="flex justify-end p-5">
        <button onclick="closeSidebar()"
            class="p-2 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 bg-white/50 dark:bg-slate-800 hover:bg-white dark:hover:bg-slate-700 rounded-full transition-all shadow-sm focus:outline-none">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="px-6 pb-6 border-b border-slate-200/60 dark:border-slate-700/60 text-center">
        <div
            class="w-16 h-16 bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 rounded-2xl mx-auto flex items-center justify-center text-2xl font-black mb-3 shadow-inner">
            <?= strtoupper(substr($short_name, 0, 1)) ?>
        </div>
        <p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-1">Halo,</p>
        <p class="text-slate-800 dark:text-slate-100 font-black text-xl truncate transition-colors">
            <?= htmlspecialchars($short_name) ?></p>
    </div>

    <div class="flex-1 p-6 flex flex-col gap-3">
        <a href="index.php?page=dashboard"
            class="flex items-center gap-3 px-4 py-3.5 bg-white/60 dark:bg-slate-800/60 hover:bg-white dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold rounded-xl transition-all shadow-sm border border-transparent hover:border-white dark:border-slate-700/50">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-500 dark:text-indigo-400" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            Dashboard
        </a>

        <button onclick="toggleTheme()"
            class="flex items-center justify-between px-4 py-3.5 bg-white/60 dark:bg-slate-800/60 hover:bg-white dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold rounded-xl transition-all shadow-sm border border-transparent hover:border-white dark:border-slate-700/50 w-full">
            <span class="flex items-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-500 block dark:hidden"
                    viewBox="0 0 20 20" fill="currentColor">
                    <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z" />
                </svg>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden dark:block text-amber-400" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <span class="block dark:hidden">Dark Mode</span>
                <span class="hidden dark:block">Light Mode</span>
            </span>
            <div class="w-10 h-6 bg-slate-300 dark:bg-indigo-500 rounded-full relative transition-colors">
                <div
                    class="w-4 h-4 bg-white rounded-full absolute top-1 left-1 dark:translate-x-4 transition-transform shadow-sm">
                </div>
            </div>
        </button>
    </div>

    <div class="p-6">
        <a href="logout.php"
            class="flex items-center justify-center gap-2 bg-gradient-to-r from-red-500 to-rose-500 text-white py-3.5 rounded-xl hover:from-red-600 hover:to-rose-600 transition-all shadow-lg shadow-red-500/30 text-base font-bold w-full transform active:scale-95">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            Logout
        </a>
    </div>
</div>

<script>
    // SCRIPT SIDEBAR
    function openSidebar() {
        const sidebar = document.getElementById('mobileSidebar');
        const backdrop = document.getElementById('mobileBackdrop');
        backdrop.classList.remove('opacity-0', 'pointer-events-none');
        backdrop.classList.add('opacity-100', 'pointer-events-auto');
        sidebar.classList.remove('translate-x-full');
        sidebar.classList.add('translate-x-0');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        const sidebar = document.getElementById('mobileSidebar');
        const backdrop = document.getElementById('mobileBackdrop');
        backdrop.classList.remove('opacity-100', 'pointer-events-auto');
        backdrop.classList.add('opacity-0', 'pointer-events-none');
        sidebar.classList.remove('translate-x-0');
        sidebar.classList.add('translate-x-full');
        document.body.style.overflow = '';
    }

    // SCRIPT DARK MODE TOGGLE
    function toggleTheme() {
        const html = document.documentElement;
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        } else {
            html.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        }
    }
</script>