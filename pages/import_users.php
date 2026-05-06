<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit;
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw_text = $_POST['raw_text'] ?? '';
    
    // REGEX SCANNER: Mendeteksi 12 digit NIM (diawali 244) lalu mengambil NAMA sebelum kata Prodi (S1-/51-)
    $pattern = '/(244\d{9})[\s]+([A-Za-z\s\'\.\-]+?)[\s]+(?:S1-|51-|S1\s|51\s)/i';
    
    if (preg_match_all($pattern, $raw_text, $matches)) {
        $berhasil = 0;
        $gagal = 0;
        
        $stmt_check = $pdo->prepare("SELECT id FROM users WHERE nim = ?");
        $stmt_insert = $pdo->prepare("INSERT INTO users (nim, nama, email, password) VALUES (?, ?, ?, ?)");
        
        // Mulai transaksi database biar proses ratusan data hitungannya detik
        $pdo->beginTransaction();
        
        for ($i = 0; $i < count($matches[1]); $i++) {
            $nim = trim($matches[1][$i]);
            $nama = trim(preg_replace('/\s+/', ' ', $matches[2][$i])); // Rapihkan spasi berlebih
            $email = $nim . '@mhs.uinsaizu.ac.id';
            $password = password_hash($nim, PASSWORD_DEFAULT); // Wajib di-hash sesuai standar login kita
            
            $stmt_check->execute([$nim]);
            if ($stmt_check->rowCount() == 0) {
                if ($stmt_insert->execute([$nim, $nama, $email, $password])) {
                    $berhasil++;
                } else {
                    $gagal++;
                }
            } else {
                $gagal++; // Jika NIM sudah ada di database, anggap gagal/dilewati
            }
        }
        
        $pdo->commit();
        $message = "🎉 Scanning Selesai! Berhasil mengimpor $berhasil mahasiswa. ($gagal data diabaikan karena duplikat).";
        $message_type = 'success';
    } else {
        $message = "⚠️ Gagal nge-scan! Pastikan teks yang kamu paste valid dan mengandung NIM serta nama Prodi.";
        $message_type = 'error';
    }
}
?>

<div class="max-w-4xl mx-auto space-y-8 animate-in fade-in slide-in-from-bottom-4 duration-700">
    <div class="glass-panel p-8 rounded-[2rem] shadow-sm relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-indigo-500/10 dark:bg-indigo-500/20 rounded-full blur-3xl -translate-y-1/2 translate-x-1/3"></div>
        <div class="relative z-10">
            <h1 class="text-3xl font-black text-slate-800 dark:text-white tracking-tight mb-2">Scanner Mahasiswa</h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-sm">
                Paste raw text dari PDF kamu ke sini. Sistem akan mencari NIM & Nama, otomatis membuatkan email, dan mengenkripsi password-nya.
            </p>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="<?= $message_type === 'success' ? 'bg-green-100 text-green-700 border-green-200 dark:bg-green-900/50 dark:text-green-300' : 'bg-red-100 text-red-600 border-red-200 dark:bg-red-900/50 dark:text-red-300' ?> px-6 py-4 rounded-2xl border text-sm font-bold shadow-sm">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST" class="space-y-6">
        <div class="glass-panel p-8 rounded-[2rem] shadow-sm">
            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-4 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Paste Teks Data Mahasiswa
            </label>
            <textarea name="raw_text" required rows="10" 
                class="glass-input w-full px-6 py-4 rounded-xl text-slate-800 dark:text-slate-200 text-sm font-mono placeholder-slate-400 focus:ring-4 focus:ring-indigo-500/20 transition-all resize-y" 
                placeholder='Contoh:&#10;1 244110101001 ABDUL ROSYID AMRULLOH 51-Bimbingan dan Konseling Islam A&#10;2 244110101002 AHMAD MAGHFURI S1-Bimbingan dan Konseling Islam A'></textarea>
        </div>

        <button type="submit" onclick="return confirm('Mulai proses scanning dan import massal?')" 
            class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-black text-lg py-5 rounded-[2rem] transition-all duration-300 transform active:scale-95 shadow-xl shadow-indigo-500/30 dark:shadow-none">
            Mulai Scanning & Import
        </button>
    </form>
</div>