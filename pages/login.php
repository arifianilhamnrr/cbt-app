<?php
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = $_POST['nim'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!empty($nim) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE nim = ?");
        $stmt->execute([$nim]);
        $user = $stmt->fetch();

        // Verifikasi password (menggunakan password_verify untuk keamanan)
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['nim'] = $user['nim'];

            // Cek jika ada redirect setelah login (misal dari link PIN)
            if (isset($_SESSION['redirect_after_login'])) {
                $location = $_SESSION['redirect_after_login'];
                unset($_SESSION['redirect_after_login']);
                header("Location: $location");
            } else {
                header("Location: index.php?page=dashboard");
            }
            exit;
        } else {
            $error = 'NIM atau Password salah, cuy!';
        }
    } else {
        $error = 'Isi dulu semua bidangnya!';
    }
}
?>

<div class="min-h-screen flex items-center justify-center p-6">
    <div class="glass-panel w-full max-w-md rounded-[2.5rem] p-10 shadow-2xl overflow-hidden relative">

        <div class="text-center mb-10">
            <div
                class="w-20 h-20 bg-gradient-to-tr from-indigo-500 to-purple-500 rounded-3xl mx-auto mb-6 flex items-center justify-center shadow-lg transform -rotate-12">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-white" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A10.003 10.003 0 0112 3c1.737 0 3.36.443 4.787 1.218M17.651 16.547a10.003 10.003 0 01-12.212 0m12.212 0l.054.09A10.003 10.003 0 0111 21.018M7 13.109a1 1 0 010-2.218M17 13.109a1 1 0 010-2.218" />
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-slate-800 dark:text-white tracking-tight">Selamat Datang</h1>
            <p class="text-slate-500 dark:text-slate-400 mt-2 font-medium">Masuk untuk memulai ujian</p>
        </div>

        <?php if ($error): ?>
            <div
                class="bg-red-100/50 dark:bg-red-900/50 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-300 px-4 py-3 rounded-2xl mb-6 text-sm text-center backdrop-blur-sm">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-6">
            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 ml-1 mb-2">NIM
                    Mahasiswa</label>
                <input type="text" name="nim" required
                    class="glass-input w-full px-6 py-4 rounded-2xl text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:ring-4 focus:ring-indigo-500/10"
                    placeholder="Masukkan NIM kamu">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 ml-1 mb-2">Password</label>
                <input type="password" name="password" required
                    class="glass-input w-full px-6 py-4 rounded-2xl text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:ring-4 focus:ring-indigo-500/10"
                    placeholder="••••••••">
            </div>

            <button type="submit"
                class="w-full bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-700 text-white font-bold py-4 rounded-2xl transition-all duration-300 transform active:scale-95 shadow-xl shadow-slate-200 dark:shadow-none">
                Masuk Sekarang
            </button>
        </form>

        <div class="mt-8 text-center">
            <p class="text-sm text-slate-500 dark:text-slate-400 font-medium">
                Belum punya akun?
                <a href="index.php?page=register"
                    class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 font-bold">Daftar
                    Akun</a>
            </p>
        </div>

    </div>
</div>