<?php
session_start();
require_once __DIR__.'/../../config/database.php';

if (!isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}


$id = (int)($_GET['id'] ?? 0);
$gunung = $conn->query("SELECT * FROM gunung WHERE id_gunung = $id")->fetch_assoc();

if(!$gunung) {
    header('Location: gunung.php');
    exit;
}

// Ambil hasil perhitungan SAW dan AHP
$hasil = $conn->query("SELECT * FROM hasil_perhitungan WHERE id_gunung = $id")->fetch_assoc();

// Ambil semua hasil untuk perbandingan peringkat
$semua_hasil = $conn->query("
    SELECT h.*, g.nama_gunung 
    FROM hasil_perhitungan h 
    JOIN gunung g ON h.id_gunung = g.id_gunung 
    WHERE h.status_saw = 'selesai' OR h.status_ahp = 'selesai'
    ORDER BY COALESCE(h.peringkat_saw, 999) ASC
")->fetch_all(MYSQLI_ASSOC);

// Ambil penilaian untuk gunung ini
$penilaian = $conn->query("
    SELECT k.nama_kriteria, k.tipe_kriteria, p.nilai, k.bobot_saw, k.bobot_ahp
    FROM penilaian p
    JOIN kriteria k ON p.id_kriteria = k.id_kriteria
    WHERE p.id_gunung = $id
    ORDER BY k.id_kriteria
")->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/../../views/header_admin.php';
?>

<style>
.detail-card {
    transition: all 0.3s ease;
}
.detail-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
}
.info-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 12px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 500;
}
.info-badge-benefit {
    background: #d1fae5;
    color: #065f46;
}
.info-badge-cost {
    background: #fee2e2;
    color: #991b1b;
}
</style>

<div class="mb-6">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div class="flex items-center">
           
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Detail Gunung</h1>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Kolom Kiri: Foto & Info Utama -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Card Foto & Info -->
        <div class="bg-white rounded-xl shadow-sm border border-cream-200 overflow-hidden detail-card">
            <?php if(!empty($gunung['foto'])): ?>
            <div class="h-64 md:h-80 overflow-hidden bg-gray-100">
                <img src="<?= htmlspecialchars($gunung['foto']) ?>" 
                     alt="<?= htmlspecialchars($gunung['nama_gunung']) ?>" 
                     class="w-full h-full object-cover transition-transform hover:scale-105 duration-500"
                     onerror="this.src='https://via.placeholder.com/800x400/cccccc/969696?text=Gunung'">
            </div>
            <?php else: ?>
            <div class="h-64 md:h-80 bg-gradient-to-r from-pink-100 to-teal-100 flex items-center justify-center">
                <i class="fas fa-mountain text-6xl text-gray-400"></i>
            </div>
            <?php endif; ?>
            
            <div class="p-6">
                <div class="flex flex-wrap justify-between items-start gap-4 mb-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($gunung['nama_gunung']) ?></h2>
                        <div class="flex items-center mt-2 text-gray-600">
                            <i class="fas fa-map-marker-alt text-pink-500 mr-2"></i>
                            <span><?= htmlspecialchars($gunung['lokasi']) ?></span>
                            <?php if(!empty($gunung['lokasi_detail'])): ?>
                            <span class="mx-2">•</span>
                            <span><?= htmlspecialchars($gunung['lokasi_detail']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-3xl font-bold text-pink-600"><?= number_format($gunung['ketinggian_m'] ?: $gunung['ketinggian']) ?> <span class="text-base text-gray-500">m</span></div>
                        <div class="text-sm text-gray-500">Ketinggian</div>
                    </div>
                </div>
                
                <?php if(!empty($gunung['deskripsi'])): ?>
                <div class="mt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-align-left text-teal-500 mr-2"></i>
                        Deskripsi
                    </h3>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-gray-700 leading-relaxed"><?= nl2br(htmlspecialchars($gunung['deskripsi'])) ?></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if(!empty($gunung['jalur_populer'])): ?>
                <div class="mt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-route text-teal-500 mr-2"></i>
                        Jalur Pendakian Populer
                    </h3>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-gray-700"><?= htmlspecialchars($gunung['jalur_populer']) ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
       
    </div>
    
    <!-- Kolom Kanan: Skor & Statistik -->
    <div class="space-y-6">
        <!-- Card Skor Hasil Perhitungan -->
        <div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 detail-card">
            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-chart-line text-indigo-500 mr-2"></i>
                Hasil Perhitungan
            </h3>
            
            <?php if($hasil && ($hasil['nilai_saw'] || $hasil['nilai_ahp'])): ?>
            <div class="space-y-4">
                <!-- Nilai SAW -->
                <div class="bg-gradient-to-r from-pink-50 to-pink-100 rounded-lg p-4">
                    <div class="flex justify-between items-center mb-2">
                        <div class="flex items-center">
                            <i class="fas fa-calculator text-pink-500 mr-2"></i>
                            <span class="font-medium text-gray-700">Metode SAW</span>
                        </div>
                        <span class="text-2xl font-bold text-pink-600"><?= number_format($hasil['nilai_saw'] * 100, 2) ?>%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2 mb-2">
                        <div class="bg-pink-500 h-2 rounded-full" style="width: <?= $hasil['nilai_saw'] * 100 ?>%"></div>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Peringkat</span>
                        <span class="font-bold text-pink-600">#<?= $hasil['peringkat_saw'] ?? '-' ?></span>
                    </div>
                    <a href="saw_detail.php?id=<?= $id ?>" class="block text-center mt-3 text-pink-600 hover:text-pink-700 text-sm font-medium">
                        <i class="fas fa-chart-line mr-1"></i> Lihat Detail Perhitungan SAW
                    </a>
                </div>
                
                <!-- Nilai AHP -->
                <div class="bg-gradient-to-r from-indigo-50 to-purple-50 rounded-lg p-4">
                    <div class="flex justify-between items-center mb-2">
                        <div class="flex items-center">
                            <i class="fas fa-chart-bar text-indigo-500 mr-2"></i>
                            <span class="font-medium text-gray-700">Metode AHP</span>
                        </div>
                        <span class="text-2xl font-bold text-indigo-600"><?= number_format($hasil['nilai_ahp'] * 100, 2) ?>%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2 mb-2">
                        <div class="bg-indigo-500 h-2 rounded-full" style="width: <?= $hasil['nilai_ahp'] * 100 ?>%"></div>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Peringkat</span>
                        <span class="font-bold text-indigo-600">#<?= $hasil['peringkat_ahp'] ?? '-' ?></span>
                    </div>
                    <a href="ahp_detail.php?id=<?= $id ?>" class="block text-center mt-3 text-indigo-600 hover:text-indigo-700 text-sm font-medium">
                        <i class="fas fa-chart-line mr-1"></i> Lihat Detail Perhitungan AHP
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center py-6">
                <i class="fas fa-chart-line text-gray-300 text-4xl mb-3"></i>
                <p class="text-gray-500">Belum ada hasil perhitungan untuk gunung ini.</p>
                <p class="text-sm text-gray-400 mt-1">Silakan lakukan perhitungan SAW atau AHP terlebih dahulu.</p>
                <div class="mt-4 flex justify-center gap-3">
                    <a href="saw.php" class="text-pink-600 hover:text-pink-700 text-sm">
                        <i class="fas fa-calculator mr-1"></i> Hitung SAW
                    </a>
                    <span class="text-gray-300">|</span>
                    <a href="ahp.php" class="text-indigo-600 hover:text-indigo-700 text-sm">
                        <i class="fas fa-chart-bar mr-1"></i> Hitung AHP
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Card Perbandingan Peringkat -->
        <?php if(!empty($semua_hasil)): ?>
        <div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 detail-card">
            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-ranking-star text-yellow-500 mr-2"></i>
                Perbandingan Peringkat
            </h3>
            <div class="space-y-3 max-h-80 overflow-y-auto pr-2">
                <?php foreach($semua_hasil as $index => $h): 
                    $is_current = ($h['id_gunung'] == $id);
                    $saw_rank = $h['peringkat_saw'] ?? '-';
                    $ahp_rank = $h['peringkat_ahp'] ?? '-';
                ?>
                <a href="detail_gunung.php?id=<?= $h['id_gunung'] ?>" class="block <?= $is_current ? 'bg-gradient-to-r from-pink-50 to-teal-50' : 'hover:bg-gray-50' ?> rounded-lg p-3 transition-all">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <span class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold mr-3">
                                <?= $index + 1 ?>
                            </span>
                            <span class="font-medium <?= $is_current ? 'text-pink-600' : 'text-gray-700' ?>">
                                <?= htmlspecialchars($h['nama_gunung']) ?>
                            </span>
                            <?php if($is_current): ?>
                            <span class="ml-2 text-xs bg-pink-100 text-pink-600 px-2 py-0.5 rounded-full">Saat ini</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex gap-3 text-sm">
                            <span class="text-pink-600">SAW: #<?= $saw_rank ?></span>
                            <span class="text-indigo-600">AHP: #<?= $ahp_rank ?></span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <div class="mt-4 pt-3 border-t border-gray-100">
                <a href="hasil_rekomendasi.php" class="text-teal-600 hover:text-teal-700 text-sm flex items-center justify-center">
                    <i class="fas fa-chart-line mr-1"></i> Lihat Semua Peringkat
                    <i class="fas fa-arrow-right ml-1 text-xs"></i>
                </a>
            </div>
        </div>
        <?php endif; ?>
        
       
        
        
    </div>
</div>

<?php include __DIR__ . '/../../views/footer.php'; ?>