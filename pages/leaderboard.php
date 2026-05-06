<?php
// Pastikan koneksi database sudah tersedia dari index.php ($pdo)
$exam_id = $_GET['id'] ?? 0;

// Ambil info ujian
$stmt_exam = $pdo->prepare("SELECT judul, status FROM exams WHERE id = ?");
$stmt_exam->execute([$exam_id]);
$exam = $stmt_exam->fetch();

if (!$exam) {
    echo "<div class='flex justify-center items-center h-64'><p class='text-xl font-bold text-slate-500 dark:text-slate-400 transition-colors'>Ujian tidak ditemukan.</p></div>";
    exit;
}

// Ambil data leaderboard (hanya yang sudah selesai)
$stmt_leaderboard = $pdo->prepare("
    SELECT u.nama, u.nim, s.total_skor, s.durasi_detik, s.jumlah_pindah_tab
    FROM exam_sessions s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.exam_id = ? AND s.status_peserta = 'finished'
    ORDER BY s.total_skor DESC, s.durasi_detik ASC
");
$stmt_leaderboard->execute([$exam_id]);
$rankings = $stmt_leaderboard->fetchAll();

// Fungsi helper untuk format detik ke Menit & Detik
function formatDurasi($detik)
{
    $m = floor($detik / 60);
    $s = $detik % 60;
    return ($m > 0 ? "{$m}m " : "") . "{$s}s";
}
?>

<div class="max-w-4xl mx-auto space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">

    <div
        class="glass-panel dark:bg-slate-800/40 px-6 py-6 md:px-8 md:py-6 rounded-[2rem] flex flex-col md:flex-row justify-between items-center gap-4 text-center md:text-left transition-colors border border-white/50 dark:border-slate-700/50">
        <div>
            <h1
                class="text-2xl md:text-3xl font-black text-slate-800 dark:text-slate-100 tracking-tight transition-colors">
                Leaderboard 🏆</h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium mt-1 transition-colors">
                <?= htmlspecialchars($exam['judul']) ?>
                <?php if ($exam['status'] !== 'finished'): ?>
                    <span
                        class="ml-2 inline-block px-2 py-0.5 bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 text-xs rounded-lg animate-pulse transition-colors">Sedang
                        Berlangsung</span>
                <?php endif; ?>
            </p>
        </div>
        <a href="index.php?page=dashboard"
            class="bg-white/60 dark:bg-slate-800/60 hover:bg-white dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold px-6 py-2.5 rounded-xl transition-all shadow-sm border border-slate-200 dark:border-slate-700/50 flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Kembali
        </a>
    </div>

    <div
        class="glass-panel dark:bg-slate-800/40 p-3 md:p-6 rounded-[2.5rem] relative overflow-hidden transition-colors border border-white/50 dark:border-slate-700/50">

        <div
            class="absolute -top-20 -right-20 w-64 h-64 bg-yellow-400/10 dark:bg-yellow-500/5 rounded-full blur-3xl pointer-events-none transition-colors">
        </div>

        <?php if (empty($rankings)): ?>
            <div class="py-20 text-center space-y-3">
                <div class="text-6xl">📭</div>
                <h3 class="text-lg font-bold text-slate-600 dark:text-slate-300 transition-colors">Belum Ada Hasil</h3>
                <p class="text-slate-400 dark:text-slate-500 text-sm transition-colors">Peserta belum ada yang menyelesaikan
                    ujian ini.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4 md:space-y-5 relative z-10">
                <?php
                $rank = 1;
                foreach ($rankings as $row):
                    $isTop1 = $rank === 1;
                    $isTop2 = $rank === 2;
                    $isTop3 = $rank === 3;

                    $bgClass = 'bg-white/50 dark:bg-slate-800/50 border-white/60 dark:border-slate-700/50';
                    $rankBadge = "<span class='text-slate-400 dark:text-slate-500 font-bold text-base md:text-lg transition-colors'>#{$rank}</span>";

                    if ($isTop1) {
                        $bgClass = 'bg-gradient-to-r from-yellow-50 to-amber-50 dark:from-yellow-900/30 dark:to-amber-900/30 border-yellow-200 dark:border-yellow-700/50 shadow-md shadow-yellow-100/50 dark:shadow-none scale-[1.02] transform transition-transform';
                        $rankBadge = "<span class='text-2xl md:text-3xl drop-shadow-md'>🥇</span>";
                    } elseif ($isTop2) {
                        $bgClass = 'bg-gradient-to-r from-slate-50 to-gray-100 dark:from-slate-700/40 dark:to-slate-800/40 border-slate-200 dark:border-slate-600/50 shadow-sm';
                        $rankBadge = "<span class='text-xl md:text-2xl drop-shadow-sm'>🥈</span>";
                    } elseif ($isTop3) {
                        $bgClass = 'bg-gradient-to-r from-orange-50 to-amber-50/30 dark:from-orange-900/20 dark:to-amber-900/20 border-orange-200/50 dark:border-orange-700/40 shadow-sm';
                        $rankBadge = "<span class='text-lg md:text-xl drop-shadow-sm'>🥉</span>";
                    }
                    ?>

                    <div
                        class="<?= $bgClass ?> border p-5 md:p-6 rounded-[2rem] flex flex-col md:flex-row md:items-center gap-4 md:gap-6 hover:shadow-lg transition-all duration-300">

                        <div class="flex items-center gap-3 md:gap-4 w-full md:w-auto">

                            <div class="w-8 md:w-12 text-center flex justify-center items-center shrink-0">
                                <?= $rankBadge ?>
                            </div>

                            <div
                                class="w-10 h-10 md:w-12 md:h-12 rounded-full flex items-center justify-center font-black text-lg md:text-xl shrink-0 transition-colors <?= $isTop1 ? 'bg-yellow-400 dark:bg-yellow-500 text-white shadow-inner' : 'bg-indigo-100 dark:bg-indigo-900/50 text-indigo-500 dark:text-indigo-400' ?>">
                                <?= strtoupper(substr($row['nama'], 0, 1)) ?>
                            </div>

                            <div class="flex-1 md:hidden min-w-0">
                                <h3
                                    class="font-bold text-slate-800 dark:text-slate-100 text-base leading-tight truncate transition-colors">
                                    <?= htmlspecialchars($row['nama']) ?></h3>
                                <p
                                    class="text-slate-500 dark:text-slate-400 text-xs font-mono truncate mt-0.5 transition-colors">
                                    <?= htmlspecialchars($row['nim']) ?></p>
                            </div>

                            <div class="md:hidden text-right shrink-0">
                                <div
                                    class="text-2xl font-black transition-colors <?= $isTop1 ? 'text-amber-500 dark:text-amber-400' : 'text-indigo-600 dark:text-indigo-400' ?>">
                                    <?= $row['total_skor'] ?>
                                </div>
                            </div>
                        </div>

                        <div class="hidden md:block flex-1 min-w-0">
                            <h3 class="font-bold text-slate-800 dark:text-slate-100 text-lg truncate transition-colors">
                                <?= htmlspecialchars($row['nama']) ?></h3>
                            <p
                                class="text-slate-500 dark:text-slate-400 text-sm font-mono tracking-wide truncate transition-colors">
                                <?= htmlspecialchars($row['nim']) ?></p>
                        </div>

                        <div
                            class="flex flex-row justify-between md:justify-end w-full md:w-auto gap-4 md:gap-8 items-center bg-black/5 dark:bg-black/20 md:bg-transparent md:dark:bg-transparent p-4 md:p-0 rounded-2xl md:rounded-none transition-colors mt-2 md:mt-0">

                            <div class="text-left md:text-right">
                                <p
                                    class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider transition-colors">
                                    Waktu</p>
                                <p
                                    class="font-semibold text-slate-700 dark:text-slate-300 font-mono text-xs md:text-sm transition-colors flex items-center gap-1">
                                    ⏱️ <?= formatDurasi($row['durasi_detik']) ?>
                                </p>
                            </div>

                            <div class="text-right">
                                <p
                                    class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider transition-colors">
                                    Pindah Tab</p>
                                <p
                                    class="font-semibold text-slate-700 dark:text-slate-300 text-xs md:text-sm transition-colors">
                                    <?= $row['jumlah_pindah_tab'] > 0 ? "⚠️ {$row['jumlah_pindah_tab']}x" : "✅ Bersih" ?>
                                </p>
                            </div>

                            <div class="hidden md:block text-right min-w-[80px]">
                                <p
                                    class="text-[10px] uppercase font-bold text-slate-400 dark:text-slate-500 tracking-wider transition-colors">
                                    Skor</p>
                                <div
                                    class="text-3xl font-black transition-colors <?= $isTop1 ? 'text-amber-500 dark:text-amber-400 drop-shadow-sm' : 'text-indigo-600 dark:text-indigo-400' ?>">
                                    <?= $row['total_skor'] ?>
                                </div>
                            </div>
                        </div>

                    </div>

                    <?php
                    $rank++;
                endforeach;
                ?>
            </div>
        <?php endif; ?>

    </div>
</div>