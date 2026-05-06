<?php
session_start();
ob_start();
// Abaikan error koneksi jika file database.php belum ada untuk sementara
@include_once 'config/database.php';

$page = $_GET['page'] ?? 'home';

// Daftar semua halaman yang valid
$allowed_pages = [
    'home',
    'login',
    'register',
    'dashboard',
    'create_exam',
    'host_room',
    'waiting_room',
    'exam',
    'leaderboard',
    'join',
    'submit_exam',
    'edit_exam',
    'import_users'
];

if (!in_array($page, $allowed_pages)) {
    $page = 'home';
}

// Halaman publik
$public_pages = ['home', 'login', 'register'];

// Halaman yang butuh login
$protected_pages = [
    'dashboard',
    'create_exam',
    'host_room',
    'waiting_room',
    'exam',
    'leaderboard',
    'join',
    'submit_exam',
    'edit_exam',
    'import_users'
];

// 🔥 AUTH GUARD dengan Logika Redirect PIN
if (in_array($page, $protected_pages) && !isset($_SESSION['user_id'])) {
    $redirect_url = 'index.php?page=' . $page;
    if (isset($_GET['pin'])) {
        $redirect_url .= '&pin=' . $_GET['pin'];
    }

    $_SESSION['redirect_after_login'] = $redirect_url;
    header('Location: index.php?page=login');
    exit;
}

// Halaman tanpa Navbar/Footer (Blank Layout)
$blank_layout_pages = ['login', 'register', 'exam', 'home'];
$action_pages = ['join', 'logout', 'submit_exam'];
if (in_array($page, $action_pages)) {
    include "pages/$page.php";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>CBT AR</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script>
        // Cek local storage sebelum body di-render
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            darkMode: 'class', // Ditambahkan untuk mengaktifkan Dark Mode via class
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    animation: {
                        blob: "blob 7s infinite",
                        shake: "shake 0.4s ease-in-out"
                    },
                    keyframes: {
                        blob: {
                            "0%": { transform: "translate(0px, 0px) scale(1)" },
                            "33%": { transform: "translate(30px, -50px) scale(1.1)" },
                            "66%": { transform: "translate(-20px, 20px) scale(0.9)" },
                            "100%": { transform: "translate(0px, 0px) scale(1)" }
                        },
                        shake: {
                            "0%, 100%": { transform: "translateX(0)" },
                            "25%": { transform: "translateX(-8px)" },
                            "50%": { transform: "translateX(8px)" },
                            "75%": { transform: "translateX(-8px)" }
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Utility Class untuk iOS Glassmorphism (dengan dukungan Dark Mode) */
        .glass-panel {
            background: rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.1);
        }

        .dark .glass-panel {
            background: rgba(15, 23, 42, 0.4);
            /* slate-900 dengan opacity */
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
        }

        .glass-input {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.6);
            transition: all 0.3s ease;
        }

        .dark .glass-input {
            background: rgba(30, 41, 59, 0.5);
            /* slate-800 dengan opacity */
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #f1f5f9;
            /* slate-100 */
        }

        .glass-input:focus {
            background: rgba(255, 255, 255, 0.8);
            border-color: rgba(99, 102, 241, 0.5);
            outline: none;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .dark .glass-input:focus {
            background: rgba(30, 41, 59, 0.8);
            border-color: rgba(129, 140, 248, 0.5);
            /* indigo-400 */
            box-shadow: 0 0 0 4px rgba(129, 140, 248, 0.1);
        }
    </style>
</head>

<body
    class="relative min-h-screen text-slate-800 dark:text-slate-100 antialiased overflow-x-hidden transition-colors duration-300">

    <div class="fixed inset-0 z-[-1] bg-slate-50 dark:bg-slate-900 transition-colors duration-300">
        <div
            class="absolute top-0 -left-4 w-72 h-72 bg-purple-300 dark:bg-purple-900/40 rounded-full mix-blend-multiply dark:mix-blend-screen filter blur-2xl opacity-70 animate-blob">
        </div>
        <div class="absolute top-0 -right-4 w-72 h-72 bg-blue-300 dark:bg-blue-900/40 rounded-full mix-blend-multiply dark:mix-blend-screen filter blur-2xl opacity-70 animate-blob"
            style="animation-delay: 2s;"></div>
        <div class="absolute -bottom-8 left-20 w-72 h-72 bg-pink-300 dark:bg-pink-900/40 rounded-full mix-blend-multiply dark:mix-blend-screen filter blur-2xl opacity-70 animate-blob"
            style="animation-delay: 4s;"></div>
    </div>

    <?php if (in_array($page, $blank_layout_pages)): ?>

        <?php include "pages/$page.php"; ?>

    <?php else: ?>

        <div class="flex flex-col min-h-screen">
            <?php include 'components/header.php'; ?>

            <main class="flex-1 w-full max-w-7xl mx-auto px-4 py-8 z-10">
                <?php include "pages/$page.php"; ?>
            </main>

            <?php include 'components/footer.php'; ?>
        </div>

    <?php endif; ?>

</body>

</html>