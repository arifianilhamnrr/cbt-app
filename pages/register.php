<?php
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = trim($_POST['nim'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($nim) && !empty($nama) && !empty($password)) {
        // Cek apakah NIM sudah terdaftar
        $stmt_check = $pdo->prepare("SELECT id FROM users WHERE nim = ?");
        $stmt_check->execute([$nim]);

        if ($stmt_check->rowCount() > 0) {
            $error = 'NIM ini sudah terdaftar, cuy! Silakan langsung login.';
        } else {
            // Hash password untuk keamanan
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert ke database
            $stmt = $pdo->prepare("INSERT INTO users (nim, nama, email, password) VALUES (?, ?, ?, ?)");
            $inserted = $stmt->execute([$nim, $nama, $email, $hashed_password]);

            if ($inserted) {
                $success = 'Akun berhasil dibuat! Silakan login.';
                // Redirect ke halaman login setelah 2 detik
                header("refresh:2;url=index.php?page=login");
            } else {
                $error = 'Waduh, gagal mendaftar. Coba lagi ya.';
            }
        }
    } else {
        $error = 'Pastikan NIM, Nama, dan Password sudah diisi!';
    }
}
?>

<div class="min-h-screen flex items-center justify-center p-6">
    <div class="glass-panel w-full max-w-md rounded-[2.5rem] p-10 shadow-2xl overflow-hidden relative">

        <div class="text-center mb-8">
            <div
                class="w-16 h-16 bg-gradient-to-tr from-pink-500 to-orange-400 rounded-3xl mx-auto mb-4 flex items-center justify-center shadow-lg transform rotate-12">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-white tracking-tight">Daftar Akun Baru</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-medium text-sm">Lengkapi data untuk membuat ruang
                ujianmu</p>
        </div>

        <?php if ($error): ?>
            <div
                class="bg-red-100/50 dark:bg-red-900/50 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-300 px-4 py-3 rounded-2xl mb-6 text-sm text-center backdrop-blur-sm">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div
                class="bg-green-100/50 dark:bg-green-900/50 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-300 px-4 py-3 rounded-2xl mb-6 text-sm text-center backdrop-blur-sm">
                <?= $success ?>
            </div>
        <?php else: ?>

            <form action="" method="POST" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 ml-1 mb-1">NIM Mahasiswa
                        <span class="text-red-500">*</span></label>
                    <input type="text" name="nim" required
                        class="glass-input w-full px-5 py-3 rounded-2xl text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:ring-4 focus:ring-indigo-500/10 text-sm"
                        placeholder="Contoh: 123456789">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 ml-1 mb-1">Nama Lengkap
                        <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" required
                        class="glass-input w-full px-5 py-3 rounded-2xl text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:ring-4 focus:ring-indigo-500/10 text-sm"
                        placeholder="Nama asli kamu">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 ml-1 mb-1">Email <span
                            class="text-slate-400 dark:text-slate-500 font-normal">(Opsional)</span></label>
                    <input type="email" name="email"
                        class="glass-input w-full px-5 py-3 rounded-2xl text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:ring-4 focus:ring-indigo-500/10 text-sm"
                        placeholder="email@contoh.com">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 ml-1 mb-1">Password <span
                            class="text-red-500">*</span></label>
                    <input type="password" name="password" required
                        class="glass-input w-full px-5 py-3 rounded-2xl text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:ring-4 focus:ring-indigo-500/10 text-sm"
                        placeholder="Minimal 6 karakter">
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-700 text-white font-bold py-3.5 rounded-2xl transition-all duration-300 transform active:scale-95 shadow-xl shadow-slate-200 dark:shadow-none text-sm">
                        Daftar Sekarang
                    </button>
                </div>
            </form>

        <?php endif; ?>

        <div class="mt-6 text-center">
            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">
                Sudah punya akun?
                <a href="index.php?page=login"
                    class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 font-bold">Masuk
                    di sini</a>
            </p>
        </div>

    </div>
</div>