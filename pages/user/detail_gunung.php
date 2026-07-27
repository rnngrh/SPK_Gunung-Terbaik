<?php
session_start();
require_once __DIR__.'/../../config/database.php';

// CEK: Jika bukan user, redirect
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pendaki') {
    header('Location: ../auth/login.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$gunung = $conn->query("
    SELECT g.*, 
           h.nilai_saw, h.peringkat_saw, h.nilai_ahp, h.peringkat_ahp
    FROM gunung g
    LEFT JOIN hasil_perhitungan h ON g.id_gunung = h.id_gunung
    WHERE g.id_gunung = $id
")->fetch_assoc();

if(!$gunung) {
    header('Location: ranking.php');
    exit;
}

// 🔄 HAPUS QUERY PENILAIAN KRITERIA (tidak digunakan lagi)
// $nilai_kriteria = $conn->query("...")->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/../../views/header_user.php';
?>

<div class="mb-8">
    <div class="flex items-center">
        <a href="ranking.php" class="text-teal-600 hover:text-teal-800 mr-3 flex items-center">
            <i class="fas fa-arrow-left mr-2"></i> 
        </a>
        <h1 class="text-3xl font-bold text-gray-800">Detail Gunung</h1>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Kolom 1: Foto & Info (Lebih Luas Sekarang) -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-sm border border-cream-200 overflow-hidden">
            <?php if(!empty($gunung['foto'])): ?>
            <div class="h-64 md:h-80 overflow-hidden">
                <img src="<?= htmlspecialchars($gunung['foto']) ?>" 
                     alt="<?= htmlspecialchars($gunung['nama_gunung']) ?>" 
                     class="w-full h-full object-cover">
            </div>
            <?php else: ?>
            <div class="h-64 md:h-80 bg-gradient-to-r from-pink-100 to-teal-100 flex items-center justify-center">
                <i class="fas fa-mountain text-6xl text-white opacity-50"></i>
            </div>
            <?php endif; ?>
            
            <div class="p-6">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($gunung['nama_gunung']) ?></h2>
                        <div class="flex items-center mt-2">
                            <i class="fas fa-map-marker-alt text-gray-400 mr-2"></i>
                            <span class="text-gray-700"><?= htmlspecialchars($gunung['lokasi']) ?></span>
                            <?php if(!empty($gunung['lokasi_detail'])): ?>
                            <span class="mx-2">•</span>
                            <span class="text-gray-600"><?= htmlspecialchars($gunung['lokasi_detail']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-3xl font-bold text-pink-600"><?= number_format($gunung['ketinggian_m']) ?> m</div>
                        <div class="text-sm text-gray-500">Ketinggian</div>
                    </div>
                </div>
                
                <?php if(!empty($gunung['deskripsi'])): ?>
                <div class="mt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-info-circle text-teal-500 mr-2"></i>
                        Deskripsi
                    </h3>
                    <p class="text-gray-700 leading-relaxed"><?= nl2br(htmlspecialchars($gunung['deskripsi'])) ?></p>
                </div>
                <?php endif; ?>
                
                <?php if(!empty($gunung['jalur_populer'])): ?>
                <div class="mt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-route text-pink-500 mr-2"></i>
                        Jalur Pendakian Populer
                    </h3>
                    <p class="text-gray-700"><?= htmlspecialchars($gunung['jalur_populer']) ?></p>
                </div>
                <?php endif; ?>
                
                <?php if(!empty($gunung['fasilitas'])): ?>
                <div class="mt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-utensils text-yellow-500 mr-2"></i>
                        Fasilitas
                    </h3>
                    <p class="text-gray-700"><?= htmlspecialchars($gunung['fasilitas']) ?></p>
                </div>
                <?php endif; ?>
                
                <?php if(!empty($gunung['musim_pendakian'])): ?>
                <div class="mt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-calendar-alt text-blue-500 mr-2"></i>
                        Musim Pendakian Terbaik
                    </h3>
                    <p class="text-gray-700"><?= htmlspecialchars($gunung['musim_pendakian']) ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
       
    </div>
    
    <!-- Kolom 2: Hanya Ranking & Aksi (Lebih Sederhana) -->
    <div class="space-y-6">
        <!-- Card Ranking Utama -->
        <div class="bg-gradient-to-br from-teal-50 to-white rounded-xl border border-teal-200 p-6 shadow-sm">
            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-trophy text-yellow-500 mr-2"></i>
                Hasil Rekomendasi
            </h3>
            
            <div class="space-y-4">
                <!-- SAW Ranking -->
                <div class="p-4 bg-white rounded-lg border border-teal-100">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-indigo-100 flex items-center justify-center mr-3">
                                <i class="fas fa-calculator text-indigo-600"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800">Metode SAW</h4>
                                <p class="text-xs text-gray-500">Simple Additive Weighting</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-2xl font-bold text-indigo-700">#<?= $gunung['peringkat_saw'] ?? '-' ?></div>
                            <div class="text-xs text-gray-500">Peringkat</div>
                        </div>
                    </div>
                    <?php if($gunung['nilai_saw']): ?>
                    <div class="mt-3 text-center">
                        <span class="text-sm text-gray-600">Skor: </span>
                        <span class="text-lg font-bold text-indigo-600"><?= number_format($gunung['nilai_saw'], 3) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- AHP Ranking -->
                <div class="p-4 bg-white rounded-lg border border-yellow-100">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center mr-3">
                                <i class="fas fa-balance-scale text-yellow-600"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800">Metode AHP</h4>
                                <p class="text-xs text-gray-500">Analytic Hierarchy Process</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-2xl font-bold text-yellow-700">#<?= $gunung['peringkat_ahp'] ?? '-' ?></div>
                            <div class="text-xs text-gray-500">Peringkat</div>
                        </div>
                    </div>
                    <?php if($gunung['nilai_ahp']): ?>
                    <div class="mt-3 text-center">
                        <span class="text-sm text-gray-600">Skor: </span>
                        <span class="text-lg font-bold text-yellow-600"><?= number_format($gunung['nilai_ahp'], 3) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if($gunung['peringkat_saw'] && $gunung['peringkat_ahp']): 
                $is_consistent = ($gunung['peringkat_saw'] == $gunung['peringkat_ahp']);
            ?>
            <div class="mt-6 p-4 rounded-lg <?= $is_consistent ? 'bg-green-100 border border-green-200' : 'bg-yellow-100 border border-yellow-200' ?>">
                <div class="flex items-center">
                    <i class="fas <?= $is_consistent ? 'fa-check-circle text-green-600' : 'fa-info-circle text-yellow-600' ?> mr-3 text-lg"></i>
                    <div>
                        <p class="<?= $is_consistent ? 'text-green-800' : 'text-yellow-800' ?> font-medium">
                            <?= $is_consistent ? 'Konsisten di kedua metode' : 'Perbedaan peringkat' ?>
                        </p>
                        <p class="text-sm <?= $is_consistent ? 'text-green-700' : 'text-yellow-700' ?>">
                            <?= $is_consistent ? 
                                'Hasil SAW dan AHP menunjukkan rekomendasi yang sama' : 
                                'Metode SAW dan AHP memberikan peringkat yang berbeda' ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Card Statistik Singkat -->
      
        
        <!-- Card Aksi untuk User -->
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl border border-blue-200 p-6">
            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-compass text-blue-500 mr-2"></i>
                Eksplorasi Lebih Lanjut
            </h3>
            
            <div class="space-y-3">
                <a href="ranking.php" 
                   class="flex items-center justify-between p-3 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-700 transition-all hover:shadow">
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-lg bg-teal-100 flex items-center justify-center mr-3">
                            <i class="fas fa-trophy text-teal-600"></i>
                        </div>
                        <span>Lihat Semua Peringkat</span>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400"></i>
                </a>
                
      
                <a href="dashboard.php" 
                   class="flex items-center justify-between p-3 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-700 transition-all hover:shadow">
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-lg bg-pink-100 flex items-center justify-center mr-3">
                            <i class="fas fa-home text-pink-600"></i>
                        </div>
                        <span>Kembali ke Dashboard</span>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400"></i>
                </a>
            </div>
        </div>
    </div>
</div>



