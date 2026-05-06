<?php

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit;
}

$host_id = $_SESSION['user_id'];
$exam_id = $_GET['id'] ?? 0;

// Ambil data ujian
$stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ? AND host_id = ?");
$stmt->execute([$exam_id, $host_id]);
$exam = $stmt->fetch();

if (!$exam) {
    die("<div class='p-10 text-center text-xl font-bold text-slate-700 dark:text-slate-300'>Akses Ditolak.</div>");
}

// ---------------------------------------------------------
// [API INTERNAL] AJAX Fetch Daftar Peserta Real-time
// ---------------------------------------------------------
if (isset($_GET['ajax']) && $_GET['ajax'] == 'peserta') {
    $stmt_peserta = $pdo->prepare("
        SELECT u.nama, u.nim, s.status_peserta, s.total_skor 
        FROM exam_sessions s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.exam_id = ?
        ORDER BY s.id DESC
    ");
    $stmt_peserta->execute([$exam_id]);
    $peserta = $stmt_peserta->fetchAll();

    ob_clean(); // Bersihkan HTML yang terlanjur ter-render
    header('Content-Type: application/json');
    echo json_encode($peserta);
    exit;
}

// ---------------------------------------------------------
// PROSES AKSI HOST (Mulai, Akhiri, Ganti PIN)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'start_exam') {
        $stmt_start = $pdo->prepare("UPDATE exams SET status = 'running', started_at = NOW() WHERE id = ?");
        $stmt_start->execute([$exam_id]);
        header("Location: index.php?page=host_room&id=" . $exam_id);
    } elseif ($_POST['action'] === 'finish_exam') {
        $stmt_finish = $pdo->prepare("UPDATE exams SET status = 'finished' WHERE id = ?");
        $stmt_finish->execute([$exam_id]);
        header("Location: index.php?page=leaderboard&id=" . $exam_id);
    } elseif ($_POST['action'] === 'change_pin') {
        $new_pin = (string) mt_rand(100000, 999999);
        $stmt_pin = $pdo->prepare("UPDATE exams SET pin = ? WHERE id = ?");
        $stmt_pin->execute([$new_pin, $exam_id]);
        header("Location: index.php?page=host_room&id=" . $exam_id);
    }
    exit;
}

// Generate URL untuk QR Code
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$domain = $_SERVER['HTTP_HOST'];
$join_url = $protocol . "://" . $domain . "/cbt_app/index.php?page=join&pin=" . $exam['pin']; // Sesuaikan nama folder cbt_app
$qr_api_url = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($join_url);
?>

<div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">

    <div
        class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 md:gap-0 bg-white/40 dark:bg-slate-800/40 backdrop-blur-md px-6 md:px-8 py-5 rounded-[2rem] border border-white/50 dark:border-slate-700/50 shadow-sm transition-colors">
        <div class="w-full md:w-auto">
            <h1
                class="text-xl md:text-2xl font-black text-slate-800 dark:text-slate-100 leading-tight transition-colors">
                <?= $exam['judul'] ?></h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-xs md:text-sm mt-1 transition-colors">Durasi:
                <?= $exam['waktu_menit'] ?> Menit •
                Toleransi Tab: <?= $exam['batas_pindah_tab'] ?>x</p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch w-full md:w-auto gap-3 mt-2 md:mt-0">
            <?php if ($exam['status'] === 'pending'): ?>
                <button type="button" onclick="openModal('startModal')"
                    class="w-full sm:w-auto bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white font-bold px-6 py-3 rounded-2xl transition-all shadow-lg shadow-green-500/30 dark:shadow-green-900/40 transform active:scale-95 flex justify-center items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z"
                            clip-rule="evenodd" />
                    </svg>
                    Mulai Ujian
                </button>
            <?php elseif ($exam['status'] === 'running'): ?>
                <span
                    class="inline-flex justify-center items-center gap-2 bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-400 px-5 py-3 rounded-2xl font-bold animate-pulse shadow-sm w-full sm:w-auto text-sm transition-colors">
                    <span class="w-2.5 h-2.5 rounded-full bg-green-500"></span> Sedang Berlangsung
                </span>
                <button type="button" onclick="openModal('finishModal')"
                    class="w-full sm:w-auto bg-red-500 hover:bg-red-600 text-white font-bold px-5 py-3 rounded-2xl transition-all shadow-lg shadow-red-500/30 dark:shadow-red-900/40 transform active:scale-95 flex justify-center items-center gap-2">
                    Akhiri Ujian
                </button>
            <?php else: ?>
                <a href="index.php?page=leaderboard&id=<?= $exam_id ?>"
                    class="w-full sm:w-auto bg-gradient-to-r from-amber-400 to-orange-500 hover:from-amber-500 hover:to-orange-600 text-white font-bold px-6 py-3 rounded-2xl transition-all shadow-lg shadow-orange-500/30 dark:shadow-orange-900/40 transform active:scale-95 flex justify-center items-center gap-2">
                    🏆 Lihat Leaderboard
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-6">
            <div
                class="glass-panel p-8 rounded-[2.5rem] text-center shadow-lg relative overflow-hidden bg-white/40 dark:bg-slate-800/40 backdrop-blur-md border border-white/50 dark:border-slate-700/50 transition-colors">
                <div class="absolute -top-10 -right-10 w-32 h-32 bg-indigo-500/20 rounded-full blur-2xl"></div>

                <h3
                    class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-4 flex justify-between items-center relative z-10 transition-colors">
                    Gunakan Kode PIN
                    <?php if ($exam['status'] === 'pending'): ?>
                        <form action="index.php?page=host_room&id=<?= $exam_id ?>" method="POST" class="inline">
                            <input type="hidden" name="action" value="change_pin">
                            <button type="submit" title="Ganti PIN"
                                class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:rotate-180 transition-all duration-500 p-2 -mr-2 bg-transparent border-none cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            </button>
                        </form>
                    <?php endif; ?>
                </h3>

                <div
                    class="bg-white/80 dark:bg-slate-900/60 border-2 border-indigo-100 dark:border-indigo-900/50 rounded-[2rem] py-6 px-4 mb-6 shadow-inner transition-colors">
                    <span
                        class="text-6xl font-black text-slate-800 dark:text-slate-100 tracking-[0.2em] font-mono transition-colors"><?= $exam['pin'] ?></span>
                </div>

                <div class="flex items-center justify-center gap-3 mb-6">
                    <div class="h-px bg-slate-300 dark:bg-slate-700 flex-1 transition-colors"></div>
                    <span class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase transition-colors">ATAU
                        SCAN QR</span>
                    <div class="h-px bg-slate-300 dark:bg-slate-700 flex-1 transition-colors"></div>
                </div>

                <div
                    class="bg-white p-4 rounded-[2rem] inline-block shadow-sm border border-slate-100 dark:border-slate-700">
                    <img src="<?= $qr_api_url ?>" alt="QR Code Join" class="w-48 h-48 rounded-xl object-contain">
                </div>
            </div>
        </div>

        <div
            class="lg:col-span-2 glass-panel p-8 rounded-[2.5rem] shadow-sm flex flex-col h-full bg-white/40 dark:bg-slate-800/40 backdrop-blur-md border border-white/50 dark:border-slate-700/50 transition-colors">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold text-slate-800 dark:text-slate-100 transition-colors">Peserta Bergabung
                </h3>
                <span id="total-peserta"
                    class="bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 px-4 py-1.5 rounded-xl font-bold text-sm shadow-sm transition-colors">0
                    Orang</span>
            </div>

            <div id="peserta-container"
                class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-4 auto-rows-max overflow-y-auto max-h-[500px] pr-2 custom-scrollbar">
            </div>
        </div>
    </div>
</div>

<div id="startModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
    <div id="startModalBackdrop" onclick="closeModal('startModal')"
        class="absolute inset-0 bg-slate-900/30 dark:bg-slate-900/60 backdrop-blur-sm opacity-0 transition-opacity duration-300">
    </div>

    <div id="startModalContent"
        class="glass-panel w-full max-w-sm rounded-[2.5rem] p-8 shadow-2xl z-10 text-center transform scale-95 opacity-0 transition-all duration-300 relative mx-4 bg-white/70 dark:bg-slate-900/80">
        <button onclick="closeModal('startModal')"
            class="absolute top-5 right-5 p-2 text-slate-400 dark:text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 bg-white/50 dark:bg-slate-800/50 hover:bg-white dark:hover:bg-slate-800 rounded-full transition-all shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="mb-6">
            <div
                class="w-16 h-16 bg-gradient-to-tr from-green-500 to-emerald-500 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg transform rotate-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight transition-colors">Mulai
                Ujian?</h3>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-sm mt-2 transition-colors">Peserta di ruang
                tunggu akan otomatis terhubung ke
                halaman lembar soal.</p>
        </div>

        <form action="" method="POST" class="flex gap-3">
            <input type="hidden" name="action" value="start_exam">
            <button type="button" onclick="closeModal('startModal')"
                class="flex-1 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold py-3.5 rounded-2xl transition-all shadow-sm border border-slate-200 dark:border-slate-700">Batal</button>
            <button type="submit"
                class="flex-1 bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white font-bold py-3.5 rounded-2xl transition-all shadow-lg shadow-green-500/30 dark:shadow-green-900/40">Ya,
                Mulai</button>
        </form>
    </div>
</div>

<div id="finishModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
    <div id="finishModalBackdrop" onclick="closeModal('finishModal')"
        class="absolute inset-0 bg-slate-900/30 dark:bg-slate-900/60 backdrop-blur-sm opacity-0 transition-opacity duration-300">
    </div>

    <div id="finishModalContent"
        class="glass-panel w-full max-w-sm rounded-[2.5rem] p-8 shadow-2xl z-10 text-center transform scale-95 opacity-0 transition-all duration-300 relative mx-4 bg-white/70 dark:bg-slate-900/80">
        <button onclick="closeModal('finishModal')"
            class="absolute top-5 right-5 p-2 text-slate-400 dark:text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 bg-white/50 dark:bg-slate-800/50 hover:bg-white dark:hover:bg-slate-800 rounded-full transition-all shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="mb-6">
            <div
                class="w-16 h-16 bg-gradient-to-tr from-red-500 to-rose-500 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg transform -rotate-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <h3 class="text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight transition-colors">Akhiri
                Ujian?</h3>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-sm mt-2 transition-colors">Ini akan memaksa
                semua peserta untuk mengumpulkan jawaban
                mereka saat ini juga.</p>
        </div>

        <form action="" method="POST" class="flex gap-3">
            <input type="hidden" name="action" value="finish_exam">
            <button type="button" onclick="closeModal('finishModal')"
                class="flex-1 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold py-3.5 rounded-2xl transition-all shadow-sm border border-slate-200 dark:border-slate-700">Batal</button>
            <button type="submit"
                class="flex-1 bg-gradient-to-r from-red-500 to-rose-600 hover:from-red-600 hover:to-rose-700 text-white font-bold py-3.5 rounded-2xl transition-all shadow-lg shadow-red-500/30 dark:shadow-red-900/40">Ya,
                Akhiri</button>
        </form>
    </div>
</div>

<script>
    // FUNGSI UNTUK MENGELOLA MODAL DENGAN DINAMIS
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        const backdrop = document.getElementById(modalId + 'Backdrop');
        const content = document.getElementById(modalId + 'Content');

        modal.classList.remove('hidden');
        void modal.offsetWidth; // Trigger reflow untuk animasi

        backdrop.classList.remove('opacity-0');
        backdrop.classList.add('opacity-100');

        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        const backdrop = document.getElementById(modalId + 'Backdrop');
        const content = document.getElementById(modalId + 'Content');

        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0');

        content.classList.remove('scale-100', 'opacity-100');
        content.classList.add('scale-95', 'opacity-0');

        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    // AJAX FETCH PESERTA
    const examId = <?= $exam_id ?>;
    const container = document.getElementById('peserta-container');
    const totalBadge = document.getElementById('total-peserta');

    function fetchPeserta() {
        fetch(`index.php?page=host_room&id=${examId}&ajax=peserta`)
            .then(response => response.json())
            .then(data => {
                totalBadge.innerText = `${data.length} Orang`;
                if (data.length === 0) {
                    container.innerHTML = `<div class="col-span-full flex flex-col items-center justify-center py-20 text-slate-400 dark:text-slate-500">Belum ada peserta.</div>`;
                    return;
                }

                let html = '';
                data.forEach(p => {
                    // Update pewarnaan badge dinamis untuk support dark mode
                    let statusColor = p.status_peserta === 'waiting' ? 'bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400' :
                        (p.status_peserta === 'running' ? 'bg-green-100 dark:bg-green-900/40 text-green-600 dark:text-green-400' : 'bg-slate-200 dark:bg-slate-700/50 text-slate-600 dark:text-slate-300');
                    let statusText = p.status_peserta === 'waiting' ? 'Menunggu' :
                        (p.status_peserta === 'running' ? 'Mengerjakan' : `Skor: ${p.total_skor}`);

                    html += `
                        <div class="bg-white/60 dark:bg-slate-800/60 border border-white dark:border-slate-700/50 p-4 rounded-2xl flex items-center gap-4 shadow-sm hover:shadow-md transition-all duration-300">
                            <div class="w-10 h-10 bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 rounded-xl flex items-center justify-center font-bold text-lg">
                                ${p.nama.charAt(0).toUpperCase()}
                            </div>
                            <div class="flex-1 overflow-hidden">
                                <p class="font-bold text-slate-800 dark:text-slate-100 truncate text-sm transition-colors">${p.nama}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 font-mono transition-colors">${p.nim}</p>
                            </div>
                            <span class="${statusColor} text-[10px] font-bold px-2 py-1 rounded-lg uppercase tracking-wider whitespace-nowrap transition-colors">
                                ${statusText}
                            </span>
                        </div>
                    `;
                });
                container.innerHTML = html;
            });
    }
    fetchPeserta();
    setInterval(fetchPeserta, 2000);
</script>

<style>
    /* Modifikasi glass-panel lokal agar menyesuaikan Dark Mode global */
    .glass-panel {
        background: rgba(255, 255, 255, 0.4);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid rgba(255, 255, 255, 0.5);
    }

    .dark .glass-panel {
        background: rgba(15, 23, 42, 0.4);
        /* slate-900 */
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    /* Modifikasi Scrollbar untuk mode terang & gelap */
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.3);
        border-radius: 10px;
    }

    .dark .custom-scrollbar::-webkit-scrollbar-track {
        background: rgba(15, 23, 42, 0.3);
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: rgba(99, 102, 241, 0.3);
        border-radius: 10px;
    }

    .dark .custom-scrollbar::-webkit-scrollbar-thumb {
        background: rgba(99, 102, 241, 0.5);
        /* Lebih tegas sedikit di mode gelap */
    }
</style>