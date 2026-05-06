<?php
// Pastikan hanya user yang sudah login yang bisa akses
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit;
}

$host_id = $_SESSION['user_id'];
$exam_id = $_GET['id'] ?? 0;

// 1. Ambil data ujian untuk validasi dan form value
$stmt_exam = $pdo->prepare("SELECT * FROM exams WHERE id = ? AND host_id = ?");
$stmt_exam->execute([$exam_id, $host_id]);
$exam = $stmt_exam->fetch();

if (!$exam) {
    die("<div class='p-10 text-center text-xl font-bold text-slate-700 dark:text-slate-300'>Ujian tidak ditemukan atau akses ditolak.</div>");
}

// Proteksi: Jangan boleh edit kalau sudah jalan/selesai
if ($exam['status'] !== 'pending') {
    die("<div class='p-10 text-center space-y-4'>
            <div class='text-4xl'>⚠️</div>
            <h2 class='text-xl font-bold text-slate-800 dark:text-white'>Tidak Dapat Mengedit Ujian</h2>
            <p class='text-slate-500 dark:text-slate-400'>Ujian yang sedang berjalan atau sudah selesai tidak dapat diubah untuk menjaga integritas data jawaban peserta.</p>
            <a href='index.php?page=dashboard' class='inline-block bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-xl mt-4 transition-colors'>Kembali ke Dashboard</a>
         </div>");
}

// 2. Proses jika form di-submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = $_POST['judul'] ?? 'Ujian Tanpa Judul';
    $waktu_menit = $_POST['waktu_menit'] ?? 60;
    $batas_pindah_tab = $_POST['batas_pindah_tab'] ?? 0;
    $urutan_soal = $_POST['urutan_soal'] ?? 'urut';
    $questions = $_POST['questions'] ?? [];

    try {
        $pdo->beginTransaction();

        $stmt_update = $pdo->prepare("UPDATE exams SET judul = ?, waktu_menit = ?, batas_pindah_tab = ?, urutan_soal = ? WHERE id = ?");
        $stmt_update->execute([$judul, $waktu_menit, $batas_pindah_tab, $urutan_soal, $exam_id]);

        $pdo->prepare("DELETE FROM questions WHERE exam_id = ?")->execute([$exam_id]);

        $stmt_question = $pdo->prepare("INSERT INTO questions (exam_id, isi_soal, opsi, jawaban_benar) VALUES (?, ?, ?, ?)");

        foreach ($questions as $q) {
            if (empty($q['text']) || empty($q['options']))
                continue;

            $isi_soal = $q['text'];
            $opsi_json = json_encode($q['options']);
            $jawaban_benar = $q['correct'];

            $stmt_question->execute([$exam_id, $isi_soal, $opsi_json, $jawaban_benar]);
        }

        $pdo->commit();

        header("Location: index.php?page=dashboard");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Gagal memperbarui ujian: " . $e->getMessage();
    }
}

// 3. Ambil soal yang sudah ada untuk ditampilkan di form
$stmt_questions = $pdo->prepare("SELECT * FROM questions WHERE exam_id = ? ORDER BY id ASC");
$stmt_questions->execute([$exam_id]);
$existing_questions = $stmt_questions->fetchAll();
?>

<div class="max-w-4xl mx-auto space-y-8 animate-in fade-in slide-in-from-bottom-4 duration-700">

    <div class="flex items-center gap-4">
        <a href="index.php?page=dashboard"
            class="bg-white/60 dark:bg-slate-800/60 p-3 rounded-2xl hover:bg-white dark:hover:bg-slate-700 transition-all shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-slate-600 dark:text-slate-300" fill="none"
                viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
        </a>
        <div
            class="glass-panel px-8 py-5 rounded-[2rem] shadow-sm flex-1 relative overflow-hidden flex justify-between items-center">
            <div
                class="absolute top-0 right-0 w-64 h-64 bg-amber-500/10 dark:bg-amber-500/20 rounded-full blur-3xl -translate-y-1/2 translate-x-1/3">
            </div>
            <div class="relative z-10">
                <h1 class="text-2xl font-black text-slate-800 dark:text-white tracking-tight">Edit Ujian</h1>
                <p class="text-slate-500 dark:text-slate-400 font-medium text-sm">Ubah pengaturan atau perbarui
                    soal-soal ujian ini.</p>
            </div>
            <div
                class="relative z-10 bg-slate-800 dark:bg-slate-900 text-white px-4 py-2 rounded-xl border border-slate-700">
                <span class="text-xs uppercase tracking-widest opacity-70">PIN: </span>
                <span class="font-mono font-bold"><?= $exam['pin'] ?></span>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div
            class="bg-red-100 dark:bg-red-900/50 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-300 px-4 py-3 rounded-2xl text-sm font-medium animate-shake">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST" id="form-ujian" class="space-y-8">

        <div class="glass-panel p-8 rounded-[2rem] shadow-sm">
            <h2 class="text-xl font-bold text-slate-800 dark:text-white mb-6 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-indigo-500" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Pengaturan Dasar
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="col-span-1 md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Judul Ujian <span
                            class="text-red-500">*</span></label>
                    <input type="text" name="judul" required value="<?= htmlspecialchars($exam['judul']) ?>"
                        class="glass-input w-full px-5 py-3 rounded-xl text-slate-800 dark:text-white dark:placeholder-slate-500">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Waktu Ujian
                        (Menit) <span class="text-red-500">*</span></label>
                    <input type="number" name="waktu_menit" required min="1" value="<?= $exam['waktu_menit'] ?>"
                        class="glass-input w-full px-5 py-3 rounded-xl text-slate-800 dark:text-white">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Toleransi Pindah
                        Tab <span class="text-red-500">*</span></label>
                    <input type="number" name="batas_pindah_tab" required min="0"
                        value="<?= $exam['batas_pindah_tab'] ?>"
                        class="glass-input w-full px-5 py-3 rounded-xl text-slate-800 dark:text-white">
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Isi 0 jika ingin sangat ketat.</p>
                </div>

                <div class="col-span-1 md:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Urutan Soal di
                        Peserta</label>
                    <div class="flex gap-4">
                        <label
                            class="flex items-center gap-2 cursor-pointer bg-white/50 dark:bg-slate-800/50 px-4 py-3 rounded-xl border border-white dark:border-slate-700 flex-1 hover:bg-white dark:hover:bg-slate-700 transition-colors">
                            <input type="radio" name="urutan_soal" value="urut" <?= $exam['urutan_soal'] === 'urut' ? 'checked' : '' ?> class="w-4 h-4 text-indigo-600 bg-transparent">
                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Sesuai Urutan
                                Host</span>
                        </label>
                        <label
                            class="flex items-center gap-2 cursor-pointer bg-white/50 dark:bg-slate-800/50 px-4 py-3 rounded-xl border border-white dark:border-slate-700 flex-1 hover:bg-white dark:hover:bg-slate-700 transition-colors">
                            <input type="radio" name="urutan_soal" value="acak" <?= $exam['urutan_soal'] === 'acak' ? 'checked' : '' ?> class="w-4 h-4 text-indigo-600 bg-transparent">
                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Acak (Random) per
                                Peserta</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="glass-panel p-8 rounded-[2rem] shadow-sm">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-slate-800 dark:text-white flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-purple-500" fill="none"
                        viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    Bank Soal
                </h2>
                <button type="button" onclick="tambahSoal()"
                    class="bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-300 hover:bg-indigo-600 dark:hover:bg-indigo-600 hover:text-white px-4 py-2 rounded-xl text-sm font-bold transition-colors">
                    + Tambah Soal
                </button>
            </div>

            <div id="soal-container" class="space-y-6">
                <?php foreach ($existing_questions as $index => $q): ?>
                    <?php $opsi = json_decode($q['opsi'], true); ?>
                    <div
                        class="soal-item bg-white/40 dark:bg-slate-800/40 p-6 rounded-2xl border border-white dark:border-slate-700 relative animate-in fade-in">
                        <?php if ($index > 0): ?>
                            <button type="button" onclick="this.closest('.soal-item').remove()"
                                class="absolute top-4 right-4 text-red-400 hover:text-red-600 bg-red-50 dark:bg-red-900/30 hover:bg-red-100 dark:hover:bg-red-900/60 p-2 rounded-xl transition-colors">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                            </button>
                            <div class="absolute top-4 right-16 text-slate-400 dark:text-slate-500 font-black text-xl">
                                #<?= $index + 1 ?></div>
                        <?php else: ?>
                            <div class="absolute top-4 right-4 text-slate-400 dark:text-slate-500 font-black text-xl">#1</div>
                        <?php endif; ?>

                        <div class="space-y-4">
                            <div>
                                <label
                                    class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Pertanyaan</label>
                                <textarea name="questions[<?= $index ?>][text]" required rows="2"
                                    class="glass-input w-full px-4 py-3 rounded-xl text-slate-800 dark:text-white text-sm resize-none"><?= htmlspecialchars($q['isi_soal']) ?></textarea>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="bg-slate-800 dark:bg-slate-900 text-white w-8 h-8 flex items-center justify-center rounded-lg font-bold border border-slate-700"><?= $letter ?></span>
                                        <input type="text" name="questions[<?= $index ?>][options][<?= $letter ?>]" required
                                            value="<?= htmlspecialchars($opsi[$letter] ?? '') ?>"
                                            class="glass-input w-full px-4 py-2 rounded-xl text-sm">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="pt-2">
                                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Jawaban
                                    Benar</label>
                                <select name="questions[<?= $index ?>][correct]"
                                    class="glass-input px-4 py-2 rounded-xl text-slate-800 dark:text-white font-bold bg-white/50 dark:bg-slate-800/50 w-full md:w-auto">
                                    <option value="A" <?= $q['jawaban_benar'] === 'A' ? 'selected' : '' ?>
                                        class="dark:bg-slate-800">Opsi A</option>
                                    <option value="B" <?= $q['jawaban_benar'] === 'B' ? 'selected' : '' ?>
                                        class="dark:bg-slate-800">Opsi B</option>
                                    <option value="C" <?= $q['jawaban_benar'] === 'C' ? 'selected' : '' ?>
                                        class="dark:bg-slate-800">Opsi C</option>
                                    <option value="D" <?= $q['jawaban_benar'] === 'D' ? 'selected' : '' ?>
                                        class="dark:bg-slate-800">Opsi D</option>
                                </select>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pt-4">
            <button type="submit"
                class="w-full bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-black text-lg py-5 rounded-[2rem] transition-all duration-300 transform active:scale-95 shadow-xl shadow-amber-500/30 dark:shadow-none">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<script>
    let soalCount = <?= count($existing_questions) ?>;

    function tambahSoal() {
        const container = document.getElementById('soal-container');
        const index = soalCount;

        const soalHTML = `
            <div class="soal-item bg-white/40 dark:bg-slate-800/40 p-6 rounded-2xl border border-white dark:border-slate-700 relative animate-in fade-in slide-in-from-top-4">
                <button type="button" onclick="this.closest('.soal-item').remove()" class="absolute top-4 right-4 text-red-400 hover:text-red-600 bg-red-50 dark:bg-red-900/30 hover:bg-red-100 dark:hover:bg-red-900/60 p-2 rounded-xl transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div class="absolute top-4 right-16 text-slate-400 dark:text-slate-500 font-black text-xl">#${index + 1}</div>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Pertanyaan</label>
                        <textarea name="questions[${index}][text]" required rows="2" class="glass-input w-full px-4 py-3 rounded-xl text-slate-800 dark:text-white text-sm resize-none"></textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="flex items-center gap-3">
                            <span class="bg-slate-800 dark:bg-slate-900 text-white w-8 h-8 flex items-center justify-center rounded-lg font-bold border border-slate-700">A</span>
                            <input type="text" name="questions[${index}][options][A]" required class="glass-input w-full px-4 py-2 rounded-xl text-sm">
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="bg-slate-800 dark:bg-slate-900 text-white w-8 h-8 flex items-center justify-center rounded-lg font-bold border border-slate-700">B</span>
                            <input type="text" name="questions[${index}][options][B]" required class="glass-input w-full px-4 py-2 rounded-xl text-sm">
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="bg-slate-800 dark:bg-slate-900 text-white w-8 h-8 flex items-center justify-center rounded-lg font-bold border border-slate-700">C</span>
                            <input type="text" name="questions[${index}][options][C]" required class="glass-input w-full px-4 py-2 rounded-xl text-sm">
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="bg-slate-800 dark:bg-slate-900 text-white w-8 h-8 flex items-center justify-center rounded-lg font-bold border border-slate-700">D</span>
                            <input type="text" name="questions[${index}][options][D]" required class="glass-input w-full px-4 py-2 rounded-xl text-sm">
                        </div>
                    </div>
                    <div class="pt-2">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Jawaban Benar</label>
                        <select name="questions[${index}][correct]" class="glass-input px-4 py-2 rounded-xl text-slate-800 dark:text-white font-bold bg-white/50 dark:bg-slate-800/50 w-full md:w-auto">
                            <option value="A" class="dark:bg-slate-800">Opsi A</option>
                            <option value="B" class="dark:bg-slate-800">Opsi B</option>
                            <option value="C" class="dark:bg-slate-800">Opsi C</option>
                            <option value="D" class="dark:bg-slate-800">Opsi D</option>
                        </select>
                    </div>
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', soalHTML);
        soalCount++;
    }
</script>