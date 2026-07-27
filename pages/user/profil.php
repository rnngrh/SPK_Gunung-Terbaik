<?php
session_start();
require_once __DIR__.'/../../config/database.php';

// Redirect jika belum login
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pendaki') {
    header('Location: ../auth/login.php');
    exit;
}

// Ambil data user
$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id_user = $user_id")->fetch_assoc();



include __DIR__ . '/../../views/header_user.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Profil Saya</h1>
    <p class="text-gray-600">Kelola informasi akun dan lihat aktivitas Anda</p>
</div>

<!-- Tampilkan pesan sukses/error -->
<?php if(isset($_SESSION['success'])): ?>
<div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg flex items-center">
    <i class="fas fa-check-circle text-green-500 mr-3 text-xl"></i>
    <div>
        <p class="text-green-800 font-medium"><?= $_SESSION['success'] ?></p>
    </div>
    <button onclick="this.parentElement.remove()" class="ml-auto text-green-600 hover:text-green-800">
        <i class="fas fa-times"></i>
    </button>
</div>
<?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if(isset($_SESSION['error'])): ?>
<div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg flex items-center">
    <i class="fas fa-exclamation-circle text-red-500 mr-3 text-xl"></i>
    <div>
        <p class="text-red-800 font-medium"><?= $_SESSION['error'] ?></p>
    </div>
    <button onclick="this.parentElement.remove()" class="ml-auto text-red-600 hover:text-red-800">
        <i class="fas fa-times"></i>
    </button>
</div>
<?php unset($_SESSION['error']); ?>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Sidebar Profil -->
    <div class=""></div>
    <div class="lg:col-span-1">
        <!-- Card Profil -->
        <div class="card-hover bg-white rounded-xl shadow-sm border border-cream-200 p-6 mb-6">
            <div class="text-center">
                <!-- Avatar -->
                <div class="relative inline-block mb-4">
                    <div class="w-32 h-32 rounded-full overflow-hidden border-4 border-white shadow-lg mx-auto">
                        
                        <div class="w-full h-full gradient-bg flex items-center justify-center text-white">
                            <span class="text-4xl font-bold">
                                <?= strtoupper(substr($user['nama_lengkap'] ?: $user['username'], 0, 1)) ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Info User -->
                <h2 class="text-2xl font-bold text-gray-800 mb-1">
                    <?= htmlspecialchars($user['nama_lengkap'] ?: $user['username']) ?>
                </h2>
                <p class="text-gray-600 mb-2">@<?= htmlspecialchars($user['username']) ?></p>
                
                <!-- Level Badge -->
                <div class="inline-flex items-center px-4 py-2 rounded-full mb-4 <?= 
                    $user['pengalaman'] == 'pemula' ? 'bg-blue-100 text-blue-800' : 
                    ($user['pengalaman'] == 'menengah' ? 'bg-green-100 text-green-800' : 
                    'bg-purple-100 text-purple-800') ?>">
                    <span class="font-medium"><?= ucfirst($user['pengalaman']) ?></span>
                </div>
                
                <!-- Info Tambahan -->
                <div class="space-y-2 mt-4 text-left">
                    <div class="flex items-center">
                        <i class="fas fa-envelope text-gray-400 w-6"></i>
                        <span class="text-gray-600"><?= htmlspecialchars($user['email']) ?></span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-calendar-alt text-gray-400 w-6"></i>
                        <span class="text-gray-600">Bergabung: <?= date('d M Y', strtotime($user['created_at'])) ?></span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-id-badge text-gray-400 w-6"></i>
                        <span class="text-gray-600">User ID: #<?= $user['id_user'] ?></span>
                    </div>
                </div>
            </div>
        </div>
      
    </div>
    <div class=""></div>
    
</div>


<!-- ============================================
JAVASCRIPT
============================================ -->
<script>


// Fungsi untuk modal hapus akun
function openDeleteModal() {
    document.getElementById('deleteModal').classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
    document.getElementById('deleteConfirm').value = '';
    document.getElementById('deleteButton').disabled = true;
}



// Tutup modal dengan ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAvatarModal();
        closeDeleteModal();
    }
});

// Tutup modal saat klik di luar
document.getElementById('avatarModal').addEventListener('click', function(e) {
    if (e.target === this) closeAvatarModal();
});

document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});
</script>

