<?php
session_start();
require_once __DIR__.'/../../config/database.php';

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
    $email = $conn->real_escape_string($_POST['email']);
    $pengalaman = $conn->real_escape_string($_POST['pengalaman']);
    
    // Validasi
    if(empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi';
    } elseif($password !== $confirm_password) {
        $error = 'Password tidak cocok';
    } elseif(strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } else {
        // Cek username sudah ada
        $check = $conn->query("SELECT id_user FROM users WHERE username = '$username'");
        if($check->num_rows > 0) {
            $error = 'Username sudah digunakan';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user baru
            $conn->query("INSERT INTO users (username, password, nama_lengkap, email, pengalaman, role) 
                         VALUES ('$username', '$hashed_password', '$nama_lengkap', '$email', '$pengalaman', 'pendaki')");
            
            $success = 'Registrasi berhasil! Silakan login.';
            header('refresh:2;url=login.php');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - SPK Gunung</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-pink-50 to-teal-50 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-8">
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-xl bg-gradient-to-r from-pink-500 to-teal-500 flex items-center justify-center text-white mx-auto mb-4">
                <i class="fas fa-mountain text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">Daftar Akun Baru</h1>
            <p class="text-gray-600">Bergabung untuk menghitung SAW dan AHPi</p>
        </div>
        
        <?php if($error): ?>
        <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                <p class="text-red-800"><?= htmlspecialchars($error) ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if($success): ?>
        <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-green-500 mr-3"></i>
                <p class="text-green-800"><?= htmlspecialchars($success) ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <form method="post" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Username *</label>
                <input type="text" name="username" required 
                       class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"
                       placeholder="Pilih username">
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Password *</label>
                    <input type="password" name="password" required 
                           class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Konfirmasi Password *</label>
                    <input type="password" name="confirm_password" required 
                           class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" 
                       class="w-full p-3 border border-gray-300 rounded-lg"
                       placeholder="Nama lengkap Anda">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                <input type="email" name="email" 
                       class="w-full p-3 border border-gray-300 rounded-lg"
                       placeholder="email@contoh.com">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Pengalaman Mendaki</label>
                <select name="pengalaman" class="w-full p-3 border border-gray-300 rounded-lg">
                    <option value="pemula">Pemula</option>
                    <option value="menengah">Menengah</option>
                    <option value="mahir">Mahir</option>
                </select>
            </div>
            
            <div class="pt-4">
                <button type="submit" 
                        class="w-full bg-gradient-to-r from-pink-500 to-teal-500 hover:opacity-90 text-white font-medium py-3 px-4 rounded-lg shadow transition-all">
                    <i class="fas fa-user-plus mr-2"></i> Daftar Sekarang
                </button>
            </div>
            
            <div class="text-center pt-4 border-t border-gray-200">
                <p class="text-gray-600">Sudah punya akun? 
                    <a href="login.php" class="text-teal-600 hover:text-teal-800 font-medium">Login di sini</a>
                </p>
            </div>
        </form>
    </div>
</body>
</html>