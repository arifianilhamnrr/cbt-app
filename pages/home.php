<?php
// Menangkap pesan error dari proses join (jika ada)
$error_msg = '';
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'pin_kosong':
            $error_msg = 'Masukkan PIN ujian dulu, cuy!';
            break;
        case 'pin_tidak_valid':
            $error_msg = 'PIN tidak ditemukan. Coba cek lagi kodenya!';
            break;
        case 'ujian_selesai':
            $error_msg = 'Yah, ujiannya sudah selesai dan ditutup.';
            break;
        default:
            $error_msg = 'Terjadi kesalahan sistem.';
    }
}
?>

<div class="min-h-screen flex flex-col items-center justify-center p-6 relative">
    <div class="text-center mb-10 z-10">
        <h1
            class="text-5xl font-black text-slate-800 dark:text-slate-100 tracking-tighter drop-shadow-sm mb-2 transition-colors">
            CBT<span
                class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-purple-600 dark:from-indigo-400 dark:to-purple-400 transition-colors">Ar</span>
        </h1>
        <p class="text-slate-600 dark:text-slate-400 font-medium transition-colors">Platform Ujian Saya Gabut Jadi Saya Bikin Aja</p>
    </div>

    <div class="glass-panel w-full max-w-md rounded-[2.5rem] p-10 shadow-2xl z-10 text-center transition-colors">
        <?php if ($error_msg): ?>
            <div
                class="bg-red-100/80 dark:bg-red-900/40 border border-red-200 dark:border-red-800/50 text-red-600 dark:text-red-400 px-4 py-3 rounded-2xl mb-6 text-sm font-medium animate-shake transition-colors">
                <?= $error_msg ?>
            </div>
        <?php endif; ?>

        <form action="index.php?page=join" method="POST" class="space-y-6">
            <div>
                <input type="text" name="pin" required maxlength="6" autocomplete="off"
                    class="glass-input w-full px-6 py-5 rounded-2xl text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:ring-4 focus:ring-indigo-500/20 dark:focus:ring-indigo-500/40 text-center text-4xl font-black tracking-[0.5em] uppercase transition-all"
                    placeholder="123456" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);">
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3 font-medium transition-colors">Masukkan 6
                    digit PIN dari Host</p>
            </div>

            <button type="submit"
                class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white font-bold py-4 rounded-2xl transition-all duration-300 transform active:scale-95 shadow-xl shadow-indigo-500/30 dark:shadow-indigo-900/40 text-lg">
                Gabung Ujian
            </button>
        </form>
    </div>

    <div
        class="mt-12 z-10 glass-panel px-8 py-4 rounded-full flex items-center gap-4 text-sm font-medium text-slate-600 dark:text-slate-300 shadow-lg transition-colors">
        <span>Mau buat ujian sendiri?</span>
        <div class="w-px h-4 bg-slate-300 dark:bg-slate-600 transition-colors"></div>
        <a href="index.php?page=login"
            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-bold transition-colors">Masuk</a>
        <span class="text-slate-400 dark:text-slate-500 transition-colors">atau</span>
        <a href="index.php?page=register"
            class="text-purple-600 dark:text-purple-400 hover:text-purple-800 dark:hover:text-purple-300 font-bold transition-colors">Daftar</a>
    </div>
</div>