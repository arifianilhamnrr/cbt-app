<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit;
}

$user_id = $_SESSION['user_id'];
$exam_id = $_GET['exam_id'] ?? 0;

// 1. Ambil data ujian & pastikan peserta memang terdaftar di sesi ini
$stmt = $pdo->prepare("
    SELECT e.*, u.nama as host_name 
    FROM exams e 
    JOIN users u ON e.host_id = u.id
    JOIN exam_sessions s ON s.exam_id = e.id
    WHERE e.id = ? AND s.user_id = ?
");
$stmt->execute([$exam_id, $user_id]);
$exam = $stmt->fetch();

if (!$exam) {
    die("<div class='p-10 text-center text-xl font-bold text-slate-700 dark:text-slate-300 font-sans'>Akses Ditolak: Kamu belum terdaftar di ujian ini.</div>");
}

// ---------------------------------------------------------
// [API INTERNAL] Buat ngecek status ujian (Start/Belum)
// ---------------------------------------------------------
if (isset($_GET['ajax']) && $_GET['ajax'] == 'check_status') {
    ob_clean();
    header('Content-Type: application/json');
    echo json_encode(['status' => $exam['status']]);
    exit;
}
?>

<div class="min-h-[80vh] flex flex-col items-center justify-center p-6 animate-in fade-in zoom-in duration-700">

    <div
        class="glass-panel w-full max-w-lg rounded-[3rem] p-10 shadow-2xl text-center relative overflow-hidden transition-colors">

        <div
            class="absolute -top-20 -left-20 w-64 h-64 bg-indigo-500/10 dark:bg-indigo-500/20 rounded-full blur-3xl transition-colors">
        </div>
        <div
            class="absolute -bottom-20 -right-20 w-64 h-64 bg-purple-500/10 dark:bg-purple-500/20 rounded-full blur-3xl transition-colors">
        </div>

        <div class="relative z-10">
            <div class="flex justify-center mb-8">
                <div class="relative w-24 h-24">
                    <div
                        class="absolute inset-0 border-4 border-indigo-100 dark:border-indigo-900/50 rounded-full transition-colors">
                    </div>
                    <div
                        class="absolute inset-0 border-4 border-indigo-600 dark:border-indigo-400 rounded-full border-t-transparent animate-spin transition-colors">
                    </div>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-10 w-10 text-indigo-600 dark:text-indigo-400 animate-pulse transition-colors"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            <h2
                class="text-xs font-black text-indigo-600 dark:text-indigo-400 uppercase tracking-[0.3em] mb-3 transition-colors">
                Ruang Tunggu Peserta</h2>
            <h1
                class="text-3xl font-black text-slate-800 dark:text-slate-100 tracking-tight leading-tight mb-2 transition-colors">
                <?= $exam['judul'] ?></h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-sm transition-colors">Oleh: <span
                    class="text-slate-800 dark:text-slate-200 font-bold transition-colors"><?= $exam['host_name'] ?></span>
            </p>

            <div class="mt-10 grid grid-cols-2 gap-4">
                <div
                    class="bg-white/50 dark:bg-slate-800/50 backdrop-blur-sm p-4 rounded-2xl border border-white dark:border-slate-700/50 transition-colors">
                    <p
                        class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest transition-colors">
                        Durasi</p>
                    <p class="text-lg font-black text-slate-800 dark:text-slate-100 transition-colors">
                        <?= $exam['waktu_menit'] ?> Menit</p>
                </div>
                <div
                    class="bg-white/50 dark:bg-slate-800/50 backdrop-blur-sm p-4 rounded-2xl border border-white dark:border-slate-700/50 transition-colors">
                    <p
                        class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest transition-colors">
                        Toleransi Tab</p>
                    <p class="text-lg font-black text-slate-800 dark:text-slate-100 transition-colors">
                        <?= $exam['batas_pindah_tab'] ?>x</p>
                </div>
            </div>

            <div
                class="mt-10 p-6 bg-indigo-50/50 dark:bg-indigo-900/20 rounded-[2rem] border border-indigo-100/50 dark:border-indigo-800/30 transition-colors">
                <p
                    class="text-slate-600 dark:text-indigo-200 font-medium animate-bounce italic text-sm transition-colors">
                    Mohon bersabar, ujian akan segera dimulai oleh Host...
                </p>
            </div>

            <div
                class="mt-8 pt-8 border-t border-white/50 dark:border-slate-700/50 flex items-center justify-center gap-3 transition-colors">
                <div
                    class="w-8 h-8 bg-slate-800 dark:bg-slate-700 text-white rounded-lg flex items-center justify-center font-bold text-xs uppercase transition-colors">
                    <?= substr($_SESSION['nama'], 0, 1) ?>
                </div>
                <div class="text-left">
                    <p class="text-xs font-bold text-slate-800 dark:text-slate-200 leading-none transition-colors">
                        <?= $_SESSION['nama'] ?></p>
                    <p class="text-[10px] text-slate-500 dark:text-slate-400 font-mono transition-colors">
                        <?= $_SESSION['nim'] ?></p>
                </div>
            </div>
        </div>
    </div>

    <p class="mt-8 text-slate-400 dark:text-slate-500 text-xs font-medium transition-colors">Jangan menutup atau memuat
        ulang halaman ini.</p>
</div>

<script>
    const examId = <?= $exam_id ?>;

    function checkExamStatus() {
        // Ping ke server untuk cek status ujian
        fetch(`index.php?page=waiting_room&exam_id=${examId}&ajax=check_status`)
            .then(response => response.json())
            .then(data => {
                // Jika status sudah berubah jadi 'running', gas pindah ke halaman ujian!
                if (data.status === 'running') {
                    window.location.href = `index.php?page=exam&id=${examId}`;
                }
                // Jika host membatalkan atau menyelesaikan (finished), kembalikan ke home
                else if (data.status === 'finished') {
                    window.location.href = 'index.php?page=home&error=ujian_selesai';
                }
            })
            .catch(err => console.error('Gagal sinkronisasi status:', err));
    }

    // Cek setiap 3 detik sekali
    setInterval(checkExamStatus, 3000);
</script>