<?php
$user_id = $_SESSION['user_id'];

// Ambil semua ujian yang dibuat oleh user ini
$stmt = $pdo->prepare("SELECT * FROM exams WHERE host_id = ? ORDER BY id DESC");
$stmt->execute([$user_id]);
$exams = $stmt->fetchAll();

// Hitung ringkasan
$total_exam = count($exams);
$active_exam = 0;
foreach ($exams as $e)
    if ($e['status'] == 'running')
        $active_exam++;
?>

<div class="space-y-8 animate-in fade-in slide-in-from-bottom-4 duration-700">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div>
            <h1 class="text-3xl font-black text-slate-800 dark:text-slate-100 tracking-tight transition-colors">
                Dashboard Host</h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium transition-colors">Kelola ujian dan pantau hasil
                peserta kamu di sini.</p>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
            <button onclick="openJoinModal()"
                class="inline-flex items-center justify-center gap-2 bg-white/60 dark:bg-slate-800/60 hover:bg-white dark:hover:bg-slate-800 text-indigo-600 dark:text-indigo-400 font-bold px-6 py-3 rounded-2xl transition-all shadow-sm border border-white/50 dark:border-slate-700/50 active:scale-95 backdrop-blur-md">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M3 10a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"
                        clip-rule="evenodd" />
                    <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v12a1 1 0 11-2 0V4a1 1 0 011-1z"
                        clip-rule="evenodd" />
                </svg>
                Gabung Ujian
            </button>

            <a href="index.php?page=create_exam"
                class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white font-bold px-6 py-3 rounded-2xl transition-all shadow-lg shadow-indigo-200 dark:shadow-indigo-900/40 active:scale-95">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd"
                        d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z"
                        clip-rule="evenodd" />
                </svg>
                Buat Ujian Baru
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="glass-panel p-6 rounded-[2rem] flex items-center gap-5 transition-colors">
            <div
                class="w-12 h-12 bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 rounded-2xl flex items-center justify-center shadow-sm transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Total Ujian</p>
                <p class="text-2xl font-black text-slate-800 dark:text-slate-100 transition-colors"><?= $total_exam ?>
                </p>
            </div>
        </div>
        <div
            class="glass-panel p-6 rounded-[2rem] flex items-center gap-5 border-l-4 border-l-green-400 dark:border-l-green-500 transition-colors">
            <div
                class="w-12 h-12 bg-green-100 dark:bg-green-900/40 text-green-600 dark:text-green-400 rounded-2xl flex items-center justify-center shadow-sm transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Sedang Jalan
                </p>
                <p class="text-2xl font-black text-slate-800 dark:text-slate-100 transition-colors"><?= $active_exam ?>
                </p>
            </div>
        </div>
    </div>

    <div class="glass-panel rounded-[2.5rem] overflow-hidden shadow-sm transition-colors">
        <div class="px-8 py-6 flex justify-between items-center border-b border-white/50 dark:border-slate-700/50">
            <h2 class="font-bold text-slate-800 dark:text-slate-100 text-lg transition-colors">Daftar Ujian Kamu</h2>
        </div>

        <div class="p-6 overflow-x-auto">
            <?php if (empty($exams)): ?>
                <div class="py-20 text-center">
                    <div
                        class="bg-white/60 dark:bg-slate-800/60 w-24 h-24 rounded-[2rem] mx-auto mb-5 flex items-center justify-center text-slate-400 dark:text-slate-500 border border-white dark:border-slate-700/50 shadow-sm transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 00-2 2H6a2 2 0 00-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                        </svg>
                    </div>
                    <p class="text-slate-500 dark:text-slate-400 font-medium transition-colors">Belum ada ujian. Mulai buat
                        ujian pertamamu!</p>
                </div>
            <?php else: ?>
                <table class="w-full text-left border-separate border-spacing-y-4">
                    <thead>
                        <tr
                            class="text-slate-400 dark:text-slate-500 text-xs font-bold uppercase tracking-widest transition-colors">
                            <th class="px-8 py-2">Judul Ujian</th>
                            <th class="px-6 py-2">PIN</th>
                            <th class="px-6 py-2">Status</th>
                            <th class="px-8 py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($exams as $exam): ?>
                            <tr class="group relative">
                                <td
                                    class="bg-white/50 dark:bg-slate-800/50 group-hover:bg-white/80 dark:group-hover:bg-slate-800/80 backdrop-blur-md transition-all duration-300 px-8 py-5 first:rounded-l-[2rem] shadow-sm border-y border-l border-white/60 dark:border-slate-700/50 group-hover:shadow-md">
                                    <p class="font-bold text-slate-800 dark:text-slate-100 text-lg mb-0.5 transition-colors">
                                        <?= $exam['judul'] ?></p>
                                    <p
                                        class="text-xs text-slate-500 dark:text-slate-400 font-medium flex items-center gap-1.5 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <?= $exam['waktu_menit'] ?> Menit
                                    </p>
                                </td>
                                <td
                                    class="bg-white/50 dark:bg-slate-800/50 group-hover:bg-white/80 dark:group-hover:bg-slate-800/80 backdrop-blur-md transition-all duration-300 px-6 py-5 border-y border-white/60 dark:border-slate-700/50">
                                    <span
                                        class="bg-slate-800 dark:bg-slate-950 text-white px-4 py-1.5 rounded-xl font-mono font-bold text-sm tracking-[0.2em] shadow-md transition-colors"><?= $exam['pin'] ?></span>
                                </td>
                                <td
                                    class="bg-white/50 dark:bg-slate-800/50 group-hover:bg-white/80 dark:group-hover:bg-slate-800/80 backdrop-blur-md transition-all duration-300 px-6 py-5 border-y border-white/60 dark:border-slate-700/50">
                                    <?php if ($exam['status'] == 'pending'): ?>
                                        <span
                                            class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-bold bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 transition-colors">
                                            <span class="w-2 h-2 rounded-full bg-amber-500"></span> Persiapan
                                        </span>
                                    <?php elseif ($exam['status'] == 'running'): ?>
                                        <span
                                            class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-bold bg-green-100 dark:bg-green-900/40 text-green-600 dark:text-green-400 animate-pulse transition-colors">
                                            <span class="w-2 h-2 rounded-full bg-green-500"></span> Berjalan
                                        </span>
                                    <?php else: ?>
                                        <span
                                            class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-bold bg-slate-200 dark:bg-slate-700/50 text-slate-500 dark:text-slate-400 transition-colors">
                                            <span class="w-2 h-2 rounded-full bg-slate-400 dark:bg-slate-500"></span> Selesai
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td
                                    class="bg-white/50 dark:bg-slate-800/50 group-hover:bg-white/80 dark:group-hover:bg-slate-800/80 backdrop-blur-md transition-all duration-300 px-8 py-5 last:rounded-r-[2rem] shadow-sm border-y border-r border-white/60 dark:border-slate-700/50 text-right group-hover:shadow-md">
                                    <div class="flex justify-end gap-3">
                                        <a href="index.php?page=edit_exam&id=<?= $exam['id'] ?>"
                                            class="p-2.5 bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 rounded-xl hover:bg-amber-500 dark:hover:bg-amber-500 hover:text-white dark:hover:text-white transition-all shadow-sm"
                                            title="Edit Ujian">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20"
                                                fill="currentColor">
                                                <path
                                                    d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z" />
                                            </svg>
                                        </a>

                                        <a href="index.php?page=host_room&id=<?= $exam['id'] ?>"
                                            class="p-2.5 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400 rounded-xl hover:bg-indigo-600 dark:hover:bg-indigo-500 hover:text-white dark:hover:text-white transition-all shadow-sm"
                                            title="Masuk Room">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20"
                                                fill="currentColor">
                                                <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                                                <path fill-rule="evenodd"
                                                    d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z"
                                                    clip-rule="evenodd" />
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="joinModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
    <div id="joinModalBackdrop" onclick="closeJoinModal()"
        class="absolute inset-0 bg-slate-900/30 dark:bg-slate-900/60 backdrop-blur-sm opacity-0 transition-opacity duration-300">
    </div>

    <div id="joinModalContent"
        class="glass-panel w-full max-w-sm rounded-[2.5rem] p-8 shadow-2xl z-10 text-center transform scale-95 opacity-0 transition-all duration-300 relative mx-4 bg-white/70 dark:bg-slate-900/80">

        <button onclick="closeJoinModal()"
            class="absolute top-5 right-5 p-2 text-slate-400 dark:text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 bg-white/50 dark:bg-slate-800/50 hover:bg-white dark:hover:bg-slate-800 rounded-full transition-all shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="mb-6">
            <div
                class="w-16 h-16 bg-gradient-to-tr from-indigo-500 to-purple-500 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg transform -rotate-6">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
            </div>
            <h3 class="text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight transition-colors">Gabung
                Ujian</h3>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-sm mt-1 transition-colors">Masukkan 6 digit
                PIN dari Host</p>
        </div>

        <form action="index.php?page=join" method="POST" class="space-y-6">
            <div>
                <input type="text" name="pin" required maxlength="6" autocomplete="off"
                    class="glass-input w-full px-6 py-4 rounded-2xl text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:ring-4 focus:ring-indigo-500/20 text-center text-3xl font-black tracking-[0.5em] uppercase transition-all bg-white/60 dark:bg-slate-800/60"
                    placeholder="123456" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);">
            </div>

            <button type="submit"
                class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold py-3.5 rounded-2xl transition-all duration-300 transform active:scale-95 shadow-xl shadow-indigo-500/30 dark:shadow-indigo-900/40 text-base">
                Masuk Ruangan
            </button>
        </form>
    </div>
</div>

<script>
    function openJoinModal() {
        const modal = document.getElementById('joinModal');
        const backdrop = document.getElementById('joinModalBackdrop');
        const content = document.getElementById('joinModalContent');

        modal.classList.remove('hidden');
        void modal.offsetWidth;

        backdrop.classList.remove('opacity-0');
        backdrop.classList.add('opacity-100');

        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }

    function closeJoinModal() {
        const modal = document.getElementById('joinModal');
        const backdrop = document.getElementById('joinModalBackdrop');
        const content = document.getElementById('joinModalContent');

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');

        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');

        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }
</script>