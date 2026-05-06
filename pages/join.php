<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit;
}

$user_id = $_SESSION['user_id'];

// Tangkap PIN
$pin = $_GET['pin'] ?? $_POST['pin'] ?? '';
$pin = trim(preg_replace('/[^0-9]/', '', $pin));

if (empty($pin)) {
    header("Location: index.php?page=home&error=pin_kosong");
    exit;
}

// 1. Cek Ujian
$stmt = $pdo->prepare("SELECT id, status FROM exams WHERE pin = ? LIMIT 1");
$stmt->execute([$pin]);
$exam = $stmt->fetch();

if (!$exam) {
    header("Location: index.php?page=home&error=pin_tidak_valid");
    exit;
}

if ($exam['status'] === 'finished') {
    header("Location: index.php?page=home&error=ujian_selesai");
    exit;
}

$exam_id = $exam['id'];

$stmt_session = $pdo->prepare("SELECT id, status_peserta FROM exam_sessions WHERE exam_id = ? AND user_id = ? LIMIT 1");
$stmt_session->execute([$exam_id, $user_id]);
$session = $stmt_session->fetch();

if ($session) {
    // FIX: Kalau sudah selesai, jangan bolehin join lagi
    if ($session['status_peserta'] === 'finished') {
        header("Location: index.php?page=home&error=sudah_selesai");
        exit;
    }
} else {
    // Jika belum pernah masuk, buatkan sesi baru
    $stmt_insert = $pdo->prepare("INSERT INTO exam_sessions (exam_id, user_id, status_peserta) VALUES (?, ?, 'waiting')");
    $stmt_insert->execute([$exam_id, $user_id]);
}

// 3. Lempar ke Ruang Tunggu
header("Location: index.php?page=waiting_room&exam_id=" . $exam_id);
exit;