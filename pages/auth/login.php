<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

// Redirect jika sudah login
if(isset($_SESSION['login']) && $_SESSION['login'] === true) {

    if(isset($_SESSION['role'])) {

        if($_SESSION['role'] === 'admin') {
            header('Location: ../admin/dashboard.php');
            exit;
        }

        if($_SESSION['role'] === 'pendaki') {
            header('Location: ../user/dashboard.php');
            exit;
        }
    }

    // kalau session rusak
    session_destroy();
}

$err = '';
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $conn->real_escape_string(trim($_POST['username']));
    $password = $_POST['password'];
    
    // Validasi input
    if(empty($username) || empty($password)) {
        $err = 'Username dan password harus diisi';
    } else {
        // Query ke tabel users (bukan user)
        $q = $conn->query("SELECT * FROM users WHERE username = '$username' OR email = '$username' LIMIT 1");
        
        if($q && $q->num_rows > 0) {
            $u = $q->fetch_assoc();
            
            // Verifikasi password
            if(password_verify($password, $u['password'])) {
                // Set session
                $_SESSION['login'] = true;
                $_SESSION['user_id'] = $u['id_user'];
                $_SESSION['username'] = $u['username'];
                $_SESSION['nama_lengkap'] = $u['nama_lengkap'];
                $_SESSION['email'] = $u['email'];
                $_SESSION['role'] = $u['role'];
                
                $_SESSION['pengalaman'] = $u['pengalaman'];
                
                // Redirect berdasarkan role
                if($u['role'] === 'admin') {
                    header('Location: ../admin/dashboard.php');
                } else {
                    header('Location: ../user/dashboard.php');
                }
                exit;
            } else {
                $err = 'Password salah';
            }
        } else {
            $err = 'Username/email tidak ditemukan';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SPK Gunung</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #fdf2f8 0%, #f0fdfa 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #ec4899 0%, #14b8a6 100%);
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        .input-focus:focus {
            box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.1);
            border-color: #ec4899;
        }
    </style>
</head>
<body class="font-sans">
    <div class="min-h-screen flex items-center justify-center p-4 w-full">
        <div class="card-hover bg-white rounded-2xl shadow-xl overflow-hidden w-full max-w-4xl">
            <div class="md:flex h-full">
                <!-- Left Side - Illustration -->
                <div class="md:w-1/2 bg-gradient-to-br from-pink-500 to-teal-500 p-8 md:p-12 text-white hidden md:flex flex-col">
                    <div class="mb-8">
                        <div class="flex items-center mb-6">
                            <div class="w-12 h-12 rounded-xl bg-white/20 flex items-center justify-center mr-4">
                                <i class="fas fa-mountain text-2xl"></i>
                            </div>
                            <div>
                                <h1 class="text-2xl font-bold">SPK Gunung</h1>
                                <p class="text-white/80">Sistem Pendukung Keputusan</p>
                            </div>
                        </div>
                        <p class="text-lg mb-6">Sistem untuk membantu pemilihan gunung terbaik menggunakan metode SAW dan AHP.</p>
                    </div>
                    
                    <div class="space-y-4 mb-8">
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center mr-3">
                                <i class="fas fa-check text-sm"></i>
                            </div>
                            <span>Metode SAW (Simple Additive Weighting)</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center mr-3">
                                <i class="fas fa-check text-sm"></i>
                            </div>
                            <span>Metode AHP (Analytic Hierarchy Process)</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center mr-3">
                                <i class="fas fa-check text-sm"></i>
                            </div>
                            <span>Perbandingan hasil kedua metode</span>
                        </div>
                       
                    </div>
                    
                    <div class="mt-auto pt-8 border-t border-white/20">
                        <div class="bg-white/10 rounded-lg p-4">
                            <p class="text-white/90 text-sm flex items-center">
                                <i class="fas fa-shield-alt mr-2"></i>
                                Login aman dengan enkripsi password
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Right Side - Login Form -->
                <div class="md:w-1/2 p-8 md:p-12 flex flex-col justify-center">
                    <!-- Logo for mobile -->
                    <div class="mb-8 md:hidden">
                        <div class="flex items-center justify-center mb-6">
                            <div class="w-16 h-16 rounded-xl gradient-bg flex items-center justify-center text-white">
                                <i class="fas fa-mountain text-3xl"></i>
                            </div>
                        </div>
                        <h1 class="text-2xl font-bold text-center text-gray-800">SPK Gunung</h1>
                        <p class="text-center text-gray-600">Sistem Pendukung Keputusan</p>
                    </div>
                    
                    <div class="mb-8">
                        <h2 class="text-2xl font-bold text-gray-800 mb-2">Selamat Datang Kembali</h2>
                        <p class="text-gray-600">Silakan login untuk mengakses sistem.</p>
                    </div>
                    
                    <?php if($err): ?>
                    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg animate-fade-in">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                            <p class="text-red-800"><?= htmlspecialchars($err) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if(isset($_SESSION['success'])): ?>
                    <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg animate-fade-in">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-500 mr-3"></i>
                            <p class="text-green-800"><?= htmlspecialchars($_SESSION['success']) ?></p>
                        </div>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>
                    
                    <form method="post" class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-user mr-2 text-gray-400"></i>
                                Username atau Email
                            </label>
                            <div class="relative">
                                <input name="username" 
                                       placeholder="Masukkan username atau email" 
                                       required 
                                       class="w-full p-3 pl-12 border border-gray-300 rounded-lg input-focus focus:outline-none"
                                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                       autocomplete="username">
                                <div class="absolute left-3 top-3 text-gray-400">
                                    <i class="fas fa-user"></i>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-lock mr-2 text-gray-400"></i>
                                Password
                            </label>
                            <div class="relative">
                                <input name="password" 
                                       type="password" 
                                       placeholder="Masukkan password" 
                                       required 
                                       class="w-full p-3 pl-12 border border-gray-300 rounded-lg input-focus focus:outline-none"
                                       autocomplete="current-password">
                                <div class="absolute left-3 top-3 text-gray-400">
                                    <i class="fas fa-lock"></i>
                                </div>
                                <button type="button" 
                                        onclick="togglePassword(this)" 
                                        class="absolute right-3 top-3 text-gray-400 hover:text-gray-600">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
        
                        
                        <div>
                            <button type="submit" 
                                    class="w-full gradient-bg hover:opacity-90 text-white font-medium py-3 px-4 rounded-lg shadow transition-all text-lg transform hover:-translate-y-0.5">
                                <i class="fas fa-sign-in-alt mr-2"></i>
                                Masuk ke Sistem
                            </button>
                        </div>
                        
                        <div class="text-center pt-4 border-t border-gray-200">
                            <p class="text-sm text-gray-600">
                                Belum punya akun? 
                                <a href="register.php" class="text-teal-600 hover:text-teal-800 font-medium">
                                    Daftar di sini
                                </a>
                            </p>
                        </div>
                    </form>
                    
                   
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle password visibility
        function togglePassword(button) {
            const input = button.parentElement.querySelector('input');
            const icon = button.querySelector('i');
            
            if(input.type === 'password') {
                input.type = 'text';
                icon.className = 'fas fa-eye-slash';
                button.setAttribute('aria-label', 'Sembunyikan password');
            } else {
                input.type = 'password';
                icon.className = 'fas fa-eye';
                button.setAttribute('aria-label', 'Tampilkan password');
            }
        }
        
        // Auto focus on username field
        document.addEventListener('DOMContentLoaded', function() {
            const usernameInput = document.querySelector('input[name="username"]');
            if(usernameInput && !usernameInput.value) {
                usernameInput.focus();
            }
            
            // Add animation class
            document.querySelectorAll('.animate-fade-in').forEach(el => {
                el.style.animation = 'fadeIn 0.5s ease-in-out';
            });
        });
        
        // Add CSS animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(-10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            
            .animate-fade-in {
                animation: fadeIn 0.5s ease-in-out;
            }
            
            .input-focus:focus {
                box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.1);
                border-color: #ec4899;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>