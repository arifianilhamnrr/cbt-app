<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit;
}

$user_id = $_SESSION['user_id'];
$exam_id = $_GET['id'] ?? 0;

// 1. Ambil data ujian & pastikan sedang berjalan
$stmt_exam = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$stmt_exam->execute([$exam_id]);
$exam = $stmt_exam->fetch();

if (!$exam || $exam['status'] !== 'running') {
    die("<div class='p-10 text-center text-xl font-bold dark:text-slate-200'>Akses Ditolak: Ujian tidak valid atau belum dimulai oleh Host.</div>");
}

// 2. Ambil sesi peserta
$stmt_session = $pdo->prepare("SELECT * FROM exam_sessions WHERE exam_id = ? AND user_id = ?");
$stmt_session->execute([$exam_id, $user_id]);
$session = $stmt_session->fetch();

if (!$session) {
    die("<div class='p-10 text-center text-xl font-bold dark:text-slate-200'>Akses Ditolak: Kamu tidak terdaftar di ujian ini.</div>");
}

// Jika sudah selesai, tendang ke leaderboard
if ($session['status_peserta'] === 'finished') {
    header("Location: index.php?page=leaderboard&id=" . $exam_id);
    exit;
}

// ---------------------------------------------------------
// [API INTERNAL] AJAX Auto-Save Jawaban
// ---------------------------------------------------------
if (isset($_GET['ajax']) && $_GET['ajax'] == 'save_answer') {
    $q_id = $_POST['question_id'] ?? 0;
    $ans = $_POST['jawaban'] ?? '';

    if ($q_id && $ans) {
        // Cek apakah sudah dijawab sebelumnya (jika iya = update, jika belum = insert)
        $cek = $pdo->prepare("SELECT id FROM answers WHERE session_id = ? AND question_id = ?");
        $cek->execute([$session['id'], $q_id]);
        if ($cek->rowCount() > 0) {
            $pdo->prepare("UPDATE answers SET jawaban_user = ? WHERE session_id = ? AND question_id = ?")
                ->execute([$ans, $session['id'], $q_id]);
        } else {
            $pdo->prepare("INSERT INTO answers (session_id, question_id, jawaban_user) VALUES (?, ?, ?)")
                ->execute([$session['id'], $q_id, $ans]);
        }
    }
    ob_clean();
    echo json_encode(['status' => 'success']);
    exit;
}

// 3. Catat waktu mulai jika belum ada
if (empty($session['waktu_mulai'])) {
    $stmt_update = $pdo->prepare("UPDATE exam_sessions SET waktu_mulai = NOW(), status_peserta = 'running' WHERE id = ?");
    $stmt_update->execute([$session['id']]);
    $session['waktu_mulai'] = date('Y-m-d H:i:s');
}

// 4. Hitung sisa waktu ujian
$start_time = strtotime($session['waktu_mulai']);
$duration_sec = $exam['waktu_menit'] * 60;
$end_time = $start_time + $duration_sec;
$time_left = $end_time - time();

if ($time_left <= 0) {
    header("Location: index.php?page=submit_exam&id=" . $exam_id . "&force=time_out");
    exit;
}

// 5. Tarik Soal & Riwayat Jawaban dari Database
$order_by = ($exam['urutan_soal'] === 'acak') ? 'RAND()' : 'id ASC';
$stmt_q = $pdo->query("SELECT id, isi_soal, opsi FROM questions WHERE exam_id = $exam_id ORDER BY $order_by");
$questions_raw = $stmt_q->fetchAll();

// Tarik data jawaban yang sudah pernah di-save (untuk fitur Resume)
$stmt_ans = $pdo->prepare("SELECT question_id, jawaban_user FROM answers WHERE session_id = ?");
$stmt_ans->execute([$session['id']]);
$existing_answers_db = $stmt_ans->fetchAll(PDO::FETCH_KEY_PAIR) ?: []; // Format: [question_id => 'A']

$questions = [];
foreach ($questions_raw as $q) {
    $questions[] = [
        'id' => $q['id'],
        'text' => $q['isi_soal'],
        'options' => json_decode($q['opsi'], true)
    ];
}
?>

<div class="h-screen flex flex-col select-none relative z-10" id="main-container">

    <header
        class="bg-white/70 dark:bg-slate-900/60 backdrop-blur-md border-b border-white/50 dark:border-slate-700/50 px-6 py-4 flex justify-between items-center shadow-sm transition-colors duration-300 z-20">
        <div class="flex items-center gap-4">
            <div
                class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center text-white font-bold shadow-sm">
                <?= substr($_SESSION['nama'], 0, 1) ?>
            </div>
            <div>
                <p class="font-bold text-slate-800 dark:text-slate-100 leading-tight transition-colors">
                    <?= $_SESSION['nama'] ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-mono transition-colors">
                    <?= $_SESSION['nim'] ?></p>
            </div>
        </div>

        <div
            class="flex items-center gap-3 bg-red-50 dark:bg-red-900/40 text-red-600 dark:text-red-400 px-5 py-2.5 rounded-2xl border border-red-100 dark:border-red-800/50 shadow-sm transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 animate-pulse" fill="none" viewBox="0 0 24 24"
                stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-black text-xl tracking-wider font-mono" id="timer-display">--:--</span>
        </div>
    </header>

    <main class="flex-1 overflow-y-auto p-4 md:p-8 flex justify-center items-start">
        <div class="glass-panel dark:bg-slate-800/50 w-full max-w-3xl rounded-[2.5rem] p-8 md:p-12 shadow-xl transition-transform duration-300 border border-white/50 dark:border-slate-700/50"
            id="soal-box">

            <div
                class="flex justify-between items-center mb-8 border-b border-white/50 dark:border-slate-700/50 pb-4 transition-colors">
                <span
                    class="text-sm font-bold text-indigo-600 dark:text-indigo-400 tracking-widest uppercase transition-colors"
                    id="q-counter">Soal 1 dari X</span>
                <span
                    class="bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 px-3 py-1 rounded-lg text-xs font-bold transition-colors">CBT
                    AR</span>
            </div>

            <div class="text-xl md:text-2xl font-bold text-slate-800 dark:text-slate-100 leading-relaxed mb-8 transition-colors"
                id="q-text">
                Memuat soal...
            </div>

            <div class="space-y-4" id="q-options">
            </div>

        </div>
    </main>

    <footer
        class="bg-white/70 dark:bg-slate-900/60 backdrop-blur-md border-t border-white/50 dark:border-slate-700/50 px-6 py-5 flex justify-between items-center shadow-sm transition-colors duration-300 z-20">
        <div class="flex-1"></div>

        <button id="btn-next" onclick="nextQuestion()"
            class="px-8 py-3 bg-indigo-600 dark:bg-indigo-500 hover:bg-indigo-700 dark:hover:bg-indigo-600 text-white font-bold rounded-2xl transition-all shadow-lg shadow-indigo-200 dark:shadow-indigo-900/40">
            Selanjutnya &rarr;
        </button>

        <button id="btn-submit" onclick="confirmSubmitAction()"
            class="px-8 py-3 bg-gradient-to-r from-emerald-500 to-green-500 hover:from-emerald-600 hover:to-green-600 text-white font-bold rounded-2xl transition-all shadow-lg shadow-green-200 dark:shadow-green-900/40 hidden">
            Kumpulkan Ujian
        </button>
    </footer>

    <form id="exam-form" action="index.php?page=submit_exam" method="POST" class="hidden">
        <input type="hidden" name="exam_id" value="<?= $exam_id ?>">
        <div id="answers-container"></div>
    </form>
</div>

<div id="alertModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
    <div id="alertModalBackdrop"
        class="absolute inset-0 bg-slate-900/30 dark:bg-slate-900/60 backdrop-blur-sm opacity-0 transition-opacity duration-300">
    </div>
    <div id="alertModalContent"
        class="glass-panel w-full max-w-sm rounded-[2.5rem] p-8 shadow-2xl z-10 text-center transform scale-95 opacity-0 transition-all duration-300 relative mx-4 bg-white/70 dark:bg-slate-900/80">
        <div class="mb-6">
            <div id="alertModalIcon"
                class="w-16 h-16 bg-gradient-to-tr from-amber-500 to-orange-500 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg transform rotate-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <h3 id="alertModalTitle"
                class="text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight transition-colors">
                Peringatan</h3>
            <p id="alertModalText"
                class="text-slate-500 dark:text-slate-400 font-medium text-sm mt-2 transition-colors whitespace-pre-line">
                Pesan error</p>
        </div>
        <button onclick="closeAlertModal()"
            class="w-full bg-slate-800 dark:bg-slate-700 hover:bg-slate-900 dark:hover:bg-slate-600 text-white font-bold py-3.5 rounded-2xl transition-all shadow-lg">Mengerti</button>
    </div>
</div>

<div id="confirmModal" class="fixed inset-0 z-[100] flex items-center justify-center hidden">
    <div id="confirmModalBackdrop" onclick="closeConfirmModal(false)"
        class="absolute inset-0 bg-slate-900/30 dark:bg-slate-900/60 backdrop-blur-sm opacity-0 transition-opacity duration-300">
    </div>
    <div id="confirmModalContent"
        class="glass-panel w-full max-w-sm rounded-[2.5rem] p-8 shadow-2xl z-10 text-center transform scale-95 opacity-0 transition-all duration-300 relative mx-4 bg-white/70 dark:bg-slate-900/80">
        <div class="mb-6">
            <div
                class="w-16 h-16 bg-gradient-to-tr from-green-500 to-emerald-500 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg transform -rotate-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 id="confirmModalTitle"
                class="text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight transition-colors">
                Konfirmasi</h3>
            <p id="confirmModalText"
                class="text-slate-500 dark:text-slate-400 font-medium text-sm mt-2 transition-colors">Teks konfirmasi.
            </p>
        </div>
        <div class="flex gap-3">
            <button onclick="closeConfirmModal(false)"
                class="flex-1 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-bold py-3.5 rounded-2xl transition-all shadow-sm border border-slate-200 dark:border-slate-700">Batal</button>
            <button onclick="closeConfirmModal(true)"
                class="flex-1 bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 text-white font-bold py-3.5 rounded-2xl transition-all shadow-lg shadow-green-500/30 dark:shadow-green-900/40">Kumpulkan</button>
        </div>
    </div>
</div>

<script>
    // --- SISTEM MODAL POPUP DINAMIS ---
    let alertCallback = null;
    let confirmCallback = null;

    function openDynamicModal(modalId) {
        const modal = document.getElementById(modalId);
        const backdrop = document.getElementById(modalId + 'Backdrop');
        const content = document.getElementById(modalId + 'Content');
        modal.classList.remove('hidden');
        void modal.offsetWidth;
        backdrop.classList.remove('opacity-0'); backdrop.classList.add('opacity-100');
        content.classList.remove('scale-95', 'opacity-0'); content.classList.add('scale-100', 'opacity-100');
    }

    function closeDynamicModal(modalId) {
        const modal = document.getElementById(modalId);
        const backdrop = document.getElementById(modalId + 'Backdrop');
        const content = document.getElementById(modalId + 'Content');
        backdrop.classList.remove('opacity-100'); backdrop.classList.add('opacity-0');
        content.classList.remove('scale-100', 'opacity-100'); content.classList.add('scale-95', 'opacity-0');
        setTimeout(() => { modal.classList.add('hidden'); }, 300);
    }

    function customAlert(title, message, type = 'warning', callback = null) {
        alertCallback = callback;
        document.getElementById('alertModalTitle').innerText = title;
        document.getElementById('alertModalText').innerText = message;

        const icon = document.getElementById('alertModalIcon');
        if (type === 'danger') {
            icon.className = "w-16 h-16 bg-gradient-to-tr from-red-500 to-rose-500 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg transform rotate-3";
        } else {
            icon.className = "w-16 h-16 bg-gradient-to-tr from-amber-500 to-orange-500 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg transform rotate-3";
        }
        openDynamicModal('alertModal');
    }

    function closeAlertModal() {
        closeDynamicModal('alertModal');
        if (alertCallback) { setTimeout(alertCallback, 300); }
    }

    function customConfirm(title, message, callback) {
        confirmCallback = callback;
        document.getElementById('confirmModalTitle').innerText = title;
        document.getElementById('confirmModalText').innerText = message;
        openDynamicModal('confirmModal');
    }

    function closeConfirmModal(proceed) {
        closeDynamicModal('confirmModal');
        if (proceed && confirmCallback) { setTimeout(confirmCallback, 300); }
    }

    // --- 1. DATA UJIAN & VARIABEL GLOBAL ---
    const examId = <?= $exam_id ?>;
    const questions = <?= json_encode($questions) ?>;
    const totalQuestions = questions.length;

    // Inisiasi dari DB (Resume Jawaban)
    const existingAnswers = <?= json_encode(empty($existing_answers_db) ? new stdClass() : $existing_answers_db) ?>;
    let answers = { ...existingAnswers };

    // Cari indeks soal yang belum dijawab (Jika semua dijawab, diam di soal terakhir)
    let startIndex = 0;
    for (let i = 0; i < totalQuestions; i++) {
        if (!answers[questions[i].id]) {
            startIndex = i;
            break;
        }
        if (i === totalQuestions - 1) {
            startIndex = i;
        }
    }
    let currentIndex = startIndex;

    // Inisiasi dari LocalStorage (Resume Pelanggaran)
    const cheatKey = `cbt_cheat_count_${examId}`;
    const maxTabSwitches = <?= $exam['batas_pindah_tab'] ?>;
    let currentTabSwitches = parseInt(localStorage.getItem(cheatKey)) || 0;

    let timeLeft = <?= $time_left ?>;

    const qCounter = document.getElementById('q-counter');
    const qText = document.getElementById('q-text');
    const qOptions = document.getElementById('q-options');
    const btnNext = document.getElementById('btn-next');
    const btnSubmit = document.getElementById('btn-submit');
    const soalBox = document.getElementById('soal-box');

    // --- 2. LOGIKA RENDER & SIMPAN (AJAX) ---
    function renderQuestion() {
        const q = questions[currentIndex];
        qCounter.innerText = `Soal ${currentIndex + 1} dari ${totalQuestions}`;
        qText.innerText = q.text;

        let optionsHTML = '';
        const answeredOption = answers[q.id];

        for (const [key, val] of Object.entries(q.options)) {
            const isSelected = answeredOption === key;
            const bgClass = isSelected
                ? 'bg-indigo-600 dark:bg-indigo-500 border-indigo-600 dark:border-indigo-500 text-white shadow-md'
                : 'bg-white/60 dark:bg-slate-800/60 border-white dark:border-slate-700/50 hover:border-indigo-300 dark:hover:border-indigo-500/50 text-slate-700 dark:text-slate-200 hover:bg-white dark:hover:bg-slate-800';
            const iconColor = isSelected
                ? 'bg-white text-indigo-600 dark:text-indigo-500'
                : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300';

            optionsHTML += `
                <button onclick="selectOption(${q.id}, '${key}')" class="w-full text-left p-4 rounded-2xl border-2 transition-all flex items-center gap-4 group ${bgClass}">
                    <span class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-sm ${iconColor} transition-colors">
                        ${key}
                    </span>
                    <span class="font-medium text-lg flex-1">${val}</span>
                </button>
            `;
        }
        qOptions.innerHTML = optionsHTML;

        if (currentIndex === totalQuestions - 1) {
            btnNext.style.display = 'none';
            btnSubmit.style.display = 'block';
        } else {
            btnNext.style.display = 'block';
            btnSubmit.style.display = 'none';
        }
    }

    function selectOption(qId, selectedKey) {
        answers[qId] = selectedKey;
        renderQuestion();
    }

    // Tembak jawaban ke server diam-diam
    function saveAnswerAJAX(qId, ans) {
        const formData = new FormData();
        formData.append('question_id', qId);
        formData.append('jawaban', ans);
        fetch(`index.php?page=exam&id=${examId}&ajax=save_answer`, {
            method: 'POST',
            body: formData
        }).catch(err => console.error('Gagal sinkron:', err));
    }

    function nextQuestion() {
        const currentQId = questions[currentIndex].id;
        if (!answers[currentQId]) {
            customAlert("Opss!", "Harap pilih salah satu jawaban terlebih dahulu untuk lanjut.", "warning");
            return;
        }

        // Auto Save saat klik Next
        saveAnswerAJAX(currentQId, answers[currentQId]);

        if (currentIndex < totalQuestions - 1) {
            currentIndex++;
            renderQuestion();
        }
    }

    // --- 3. LOGIKA TIMER MUNDUR ---
    function formatTime(seconds) {
        const m = Math.floor(seconds / 60).toString().padStart(2, '0');
        const s = (seconds % 60).toString().padStart(2, '0');
        return `${m}:${s}`;
    }

    const timerInterval = setInterval(() => {
        timeLeft--;
        document.getElementById('timer-display').innerText = formatTime(timeLeft);

        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            customAlert("Waktu Habis!", "Waktu ujian telah selesai. Jawaban kamu akan otomatis dikumpulkan.", "danger", function () {
                executeSubmitExam('timeout');
            });
        }
    }, 1000);

    // --- 4. LOGIKA SUBMIT UJIAN ---
    function confirmSubmitAction() {
        const currentQId = questions[currentIndex].id;
        if (!answers[currentQId]) {
            customAlert("Opss!", "Pilih jawaban untuk soal terakhir ini terlebih dahulu sebelum mengumpulkan.", "warning");
            return;
        }

        customConfirm("Kumpulkan Ujian?", "Apakah kamu yakin ingin menyelesaikan ujian ini? Setelah dikumpulkan, kamu tidak bisa mengubah jawaban.",
            function () {
                // Save jawaban terakhir sebelum dikumpulkan
                saveAnswerAJAX(currentQId, answers[currentQId]);
                executeSubmitExam('manual');
            }
        );
    }

    function executeSubmitExam(reason = 'manual') {
        // Bersihkan cache kecurangan setelah submit agar tidak nyangkut di ujian lain
        localStorage.removeItem(cheatKey);

        const form = document.getElementById('exam-form');
        const container = document.getElementById('answers-container');

        for (const [qId, ans] of Object.entries(answers)) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `jawaban[${qId}]`;
            input.value = ans;
            container.appendChild(input);
        }

        const tabInput = document.createElement('input');
        tabInput.type = 'hidden';
        tabInput.name = 'tab_switches';
        tabInput.value = currentTabSwitches;
        container.appendChild(tabInput);

        form.submit();
    }

    // --- 5. LOGIKA ANTI-CHEAT ---
    function triggerShake() {
        soalBox.classList.remove('animate-shake');
        void soalBox.offsetWidth;
        soalBox.classList.add('animate-shake');
        soalBox.style.borderColor = 'rgba(239, 68, 68, 0.5)';
        soalBox.style.borderWidth = '2px';
        setTimeout(() => {
            soalBox.style.borderColor = '';
            soalBox.style.borderWidth = '';
        }, 400);
    }

    document.addEventListener('contextmenu', e => { e.preventDefault(); triggerShake(); });
    document.addEventListener('copy', e => { e.preventDefault(); triggerShake(); });
    document.addEventListener('cut', e => { e.preventDefault(); triggerShake(); });
    document.addEventListener('paste', e => { e.preventDefault(); triggerShake(); });
    document.addEventListener('keydown', e => {
        if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J' || e.key === 'C')) || (e.ctrlKey && e.key === 'U')) {
            e.preventDefault();
            triggerShake();
        }
    });

    document.addEventListener("visibilitychange", () => {
        if (document.hidden) {
            currentTabSwitches++;
            // Update storage
            localStorage.setItem(cheatKey, currentTabSwitches);

            if (currentTabSwitches > maxTabSwitches) {
                customAlert("PELANGGARAN KETAT!", "Kamu telah melewati batas toleransi pindah tab. Sistem menyelesaikan ujianmu secara otomatis.", "danger", function () {
                    executeSubmitExam('violation');
                });
            } else {
                customAlert("PERINGATAN KECURANGAN", `Peringatan: ${currentTabSwitches} / ${maxTabSwitches}\nSistem mendeteksi kamu mengecilkan browser atau membuka tab lain. Jika batas terlewati, ujian otomatis ditutup!`, "warning");
            }
        }
    });

    // Mulai!
    renderQuestion();
    document.getElementById('timer-display').innerText = formatTime(timeLeft);
</script>