<?php
// submit_exam.php - Mesin Penilai Otomatis
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit;
}

$user_id = $_SESSION['user_id'];
$exam_id = $_POST['exam_id'] ?? 0;
$jawaban_peserta = $_POST['jawaban'] ?? []; // Datanya dikirim dari JS exam.php
$tab_switches = $_POST['tab_switches'] ?? 0;

// 1. Ambil data sesi peserta
$stmt_session = $pdo->prepare("SELECT id, status_peserta, waktu_mulai FROM exam_sessions WHERE exam_id = ? AND user_id = ? LIMIT 1");
$stmt_session->execute([$exam_id, $user_id]);
$session = $stmt_session->fetch();

// Cegah submit ulang kalau sudah selesai
if (!$session || $session['status_peserta'] === 'finished') {
    header("Location: index.php?page=leaderboard&id=" . $exam_id);
    exit;
}

$session_id = $session['id'];
$waktu_mulai = strtotime($session['waktu_mulai']);
$waktu_selesai = time();
$durasi_detik = $waktu_selesai - $waktu_mulai;

// 2. Tarik Kunci Jawaban Asli dari tabel `questions`
$stmt_keys = $pdo->prepare("SELECT id, jawaban_benar FROM questions WHERE exam_id = ?");
$stmt_keys->execute([$exam_id]);
$kunci_jawaban = $stmt_keys->fetchAll(PDO::FETCH_KEY_PAIR); // Menghasilkan array [id_soal => 'C']

$total_soal = count($kunci_jawaban);
$jumlah_benar = 0;

try {
    $pdo->beginTransaction();

    // 3. Simpan pilihan user ke tabel `answers` (Log Jawaban)
    $stmt_log = $pdo->prepare("INSERT INTO answers (session_id, question_id, jawaban_user) VALUES (?, ?, ?)");

    foreach ($jawaban_peserta as $q_id => $pilihan) {
        // Simpan log pilihan
        $stmt_log->execute([$session_id, $q_id, $pilihan]);

        // Cek apakah pilihannya sama dengan kunci di database
        if (isset($kunci_jawaban[$q_id]) && $kunci_jawaban[$q_id] === $pilihan) {
            $jumlah_benar++;
        }
    }

    // 4. Hitung Skor (Rumus Skala 100 yang kita bahas: (Benar/Total) * 100)
    $skor_akhir = ($total_soal > 0) ? round(($jumlah_benar / $total_soal) * 100) : 0;

    // 5. UPDATE Tabel `exam_sessions` (Skor & Status Selesai)
    $stmt_update = $pdo->prepare("
        UPDATE exam_sessions 
        SET waktu_selesai = NOW(), 
            durasi_detik = ?, 
            jumlah_pindah_tab = ?, 
            total_skor = ?, 
            status_peserta = 'finished' 
        WHERE id = ?
    ");
    $stmt_update->execute([$durasi_detik, $tab_switches, $skor_akhir, $session_id]);

    $pdo->commit();

    // Berhasil! Langsung lempar ke Leaderboard
    header("Location: index.php?page=leaderboard&id=" . $exam_id);
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    die("Waduh, gagal simpan nilai: " . $e->getMessage());
}