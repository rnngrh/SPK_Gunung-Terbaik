<?php
session_start();

// Jika ingin langsung ke landing page tanpa redirect
if(isset($_SESSION['login']) && $_SESSION['login'] === true) {
    // Redirect berdasarkan role
    $role = $_SESSION['role'] ?? 'admin';
    $dashboard = ($role === 'admin') ? 'admin/dashboard.php' : 'admin/dashboard.php';
    
    exit;
}

// Jika belum login, tampilkan landing page
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPK Gunung - Sistem Pendukung Keputusan Pemilihan Gunung</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #fdf2f8 0%, #f0fdfa 100%);
            min-height: 100vh;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #ec4899 0%, #14b8a6 100%);
        }
    </style>
</head>
<body class="font-sans">
    <div class="min-h-screen flex flex-col">
        <!-- Simple Navigation -->
        <nav class="bg-white shadow py-4 px-6">
            <div class="container mx-auto flex justify-between items-center">
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-lg gradient-bg flex items-center justify-center text-white mr-3">
                        <i class="fas fa-mountain"></i>
                    </div>
                    <span class="text-xl font-bold bg-gradient-to-r from-pink-600 to-teal-600 bg-clip-text text-transparent">SPK Gunung</span>
                </div>
                <div class="flex space-x-4">
                    <a href="pages/auth/login.php" class="bg-gradient-to-r from-pink-500 to-teal-500 hover:opacity-90 text-white font-medium py-2 px-6 rounded-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>Masuk
                    </a>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <main class="flex-grow flex items-center justify-center p-6">
            <div class="text-center max-w-2xl">
                <div class="w-24 h-24 rounded-full gradient-bg flex items-center justify-center text-white mx-auto mb-6">
                    <i class="fas fa-mountain text-3xl"></i>
                </div>
                <h1 class="text-4xl font-bold text-gray-800 mb-4">
                    Sistem Pendukung Keputusan
                    <span class="block bg-gradient-to-r from-pink-600 to-teal-600 bg-clip-text text-transparent">
                        Pemilihan Gunung
                    </span>
                </h1>
                <p class="text-lg text-gray-600 mb-8">
                    Temukan gunung terbaik untuk pendakian Anda dengan metode SAW & AHP.
                    Dapatkan rekomendasinya
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="pages/auth/login.php" 
                       class="gradient-bg hover:opacity-90 text-white font-medium py-3 px-8 rounded-lg text-lg shadow-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>Masuk ke Sistem
                    </a>
                    <a href="pages/auth/register.php" 
                       class="border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium py-3 px-8 rounded-lg text-lg">
                        <i class="fas fa-user-plus mr-2"></i>Daftar Akun Baru
                    </a>
                </div>
                
                <!-- Quick Info -->
                <div class="mt-12 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="p-4 bg-white rounded-lg shadow border border-gray-200">
                        <i class="fas fa-balance-scale text-2xl text-pink-500 mb-2"></i>
                        <h3 class="font-bold text-gray-800">Dual Metode</h3>
                        <p class="text-sm text-gray-600">SAW & AHP</p>
                    </div>
                   
                    <div class="p-4 bg-white rounded-lg shadow border border-gray-200">
                        <i class="fas fa-chart-line text-2xl text-yellow-500 mb-2"></i>
                        <h3 class="font-bold text-gray-800">Perbandingan Rekomendasi</h3>
                        <p class="text-sm text-gray-600">Visual Data</p>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-gray-800 text-white py-6 text-center">
            <p class="text-gray-400">© <?= date('Y') ?> SPK Gunung - Sistem Pendukung Keputusan</p>
            <p class="text-sm text-gray-500 mt-2">Menggunakan Metode SAW & AHP</p>
        </footer>
    </div>

    <script>
        // Auto redirect after 10 seconds if user is idle
        setTimeout(() => {
            if(!sessionStorage.getItem('seenLanding')) {
                sessionStorage.setItem('seenLanding', 'true');
                window.location.href = 'pages/auth/login.php';
            }
        }, 10000);
    </script>
</body>
</html>