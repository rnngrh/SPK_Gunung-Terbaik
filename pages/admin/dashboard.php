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

include __DIR__ . '/../../views/header_admin.php';

// HITUNG TOTAL DATA
$gunung_count = $conn->query('SELECT COUNT(*) as c FROM gunung')->fetch_assoc()['c'];
$kriteria_count = $conn->query('SELECT COUNT(*) as c FROM kriteria')->fetch_assoc()['c'];


// ============================================
// PROGRESS SAW
// ============================================

// Cek bobot SAW
$saw_bobot_terisi = $conn->query('SELECT COUNT(*) as c FROM kriteria WHERE bobot_saw IS NOT NULL')->fetch_assoc()['c'];
$saw_bobot_total = $kriteria_count;
$saw_bobot_progress = $saw_bobot_total > 0 ? ($saw_bobot_terisi / $saw_bobot_total) * 100 : 0;
$saw_bobot_valid = false;
$total_saw = 0;

if($saw_bobot_terisi == $saw_bobot_total && $saw_bobot_total > 0) {
    $total_saw = $conn->query("SELECT SUM(bobot_saw) as total FROM kriteria")->fetch_assoc()['total'] ?? 0;
    $saw_bobot_valid = abs($total_saw - 1) < 0.001;
}

// Cek penilaian SAW 
$total_penilaian_required = $gunung_count * $kriteria_count;
$penilaian_terisi = $conn->query("SELECT COUNT(*) as c FROM penilaian")->fetch_assoc()['c'];
$saw_penilaian_progress = $total_penilaian_required > 0 ? ($penilaian_terisi / $total_penilaian_required) * 100 : 0;

// Cek status perhitungan SAW
$saw_selesai = $conn->query("SELECT COUNT(*) as c FROM hasil_perhitungan WHERE status_saw = 'selesai'")->fetch_assoc()['c'] > 0;

// PROGRES KESELURUHAN SAW
$saw_step1_done = ($saw_bobot_terisi == $saw_bobot_total && $saw_bobot_valid);
$saw_step2_done = ($penilaian_terisi >= $total_penilaian_required && $total_penilaian_required > 0);
$saw_step3_done = $saw_selesai;

$saw_overall_progress = 0;
if($saw_step1_done) $saw_overall_progress += 33;
if($saw_step2_done) $saw_overall_progress += 33;
if($saw_step3_done) $saw_overall_progress += 34;


// ============================================
// PROGRESS AHP
// ============================================

// Cek perbandingan kriteria AHP
// Karena sekarang menyimpan matriks lengkap (N x N), kita hitung jumlah sel yang seharusnya terisi
$ahp_kriteria_terisi = $conn->query("SELECT COUNT(*) as c FROM perbandingan_kriteria_ahp")->fetch_assoc()['c'];

// Total sel matriks lengkap = N x N
$ahp_kriteria_total_matrix = $kriteria_count * $kriteria_count;

// Atau jika ingin menghitung yang "seharusnya" (minimal data unik):
// Untuk matriks NxN dengan diagonal = 1, jumlah perbandingan unik = N*(N-1)/2 + N
$ahp_kriteria_total = ($kriteria_count * ($kriteria_count - 1) / 2) + $kriteria_count;
// Alternatif: gunakan total matriks penuh
// $ahp_kriteria_total = $ahp_kriteria_total_matrix;

$ahp_kriteria_progress = $ahp_kriteria_total > 0 ? min(100, ($ahp_kriteria_terisi / $ahp_kriteria_total) * 100) : 0;

// Cek perbandingan alternatif AHP
$ahp_alternatif_terisi = $conn->query("SELECT COUNT(*) as c FROM perbandingan_alternatif_ahp")->fetch_assoc()['c'];

// Total perbandingan alternatif per kriteria (segitiga atas + diagonal)
$alt_per_kriteria = ($gunung_count * ($gunung_count - 1) / 2) + $gunung_count;
$ahp_alternatif_total = $kriteria_count * $alt_per_kriteria;
// Alternatif: gunakan total matriks penuh
// $ahp_alternatif_total = $kriteria_count * $gunung_count * $gunung_count;

$ahp_alternatif_progress = $ahp_alternatif_total > 0 ? min(100, ($ahp_alternatif_terisi / $ahp_alternatif_total) * 100) : 0;

// Cek status perhitungan AHP
$ahp_selesai = $conn->query("SELECT COUNT(*) as c FROM hasil_perhitungan WHERE status_ahp = 'selesai'")->fetch_assoc()['c'] > 0;

// PROGRES KESELURUHAN AHP
$ahp_step1_done = ($ahp_kriteria_terisi >= $ahp_kriteria_total && $ahp_kriteria_total > 0);
$ahp_step2_done = ($ahp_alternatif_terisi >= $ahp_alternatif_total && $ahp_alternatif_total > 0);
$ahp_step3_done = $ahp_selesai;

$ahp_overall_progress = 0;
if($ahp_step1_done) $ahp_overall_progress += 33;
if($ahp_step2_done) $ahp_overall_progress += 33;
if($ahp_step3_done) $ahp_overall_progress += 34;


// Debug - Uncomment untuk melihat nilai
/*
echo "<div style='background:#fff; padding:10px; margin:10px; border:1px solid #ccc;'>";
echo "<h3>Debug AHP Progress:</h3>";
echo "Kriteria terisi: $ahp_kriteria_terisi / $ahp_kriteria_total<br>";
echo "Alternatif terisi: $ahp_alternatif_terisi / $ahp_alternatif_total<br>";
echo "Step1 done: " . ($ahp_step1_done ? 'Yes' : 'No') . "<br>";
echo "Step2 done: " . ($ahp_step2_done ? 'Yes' : 'No') . "<br>";
echo "Step3 done: " . ($ahp_step3_done ? 'Yes' : 'No') . "<br>";
echo "Overall: $ahp_overall_progress%<br>";
echo "</div>";
*/

// Ambil 5 gunung terbaru
$recent_gunung = $conn->query('SELECT * FROM gunung ORDER BY id_gunung DESC LIMIT 5')->fetch_all(MYSQLI_ASSOC);

// Ambil rekomendasi terbaik SAW
$top_saw = $conn->query('
    SELECT g.nama_gunung, g.foto, h.nilai_saw 
    FROM hasil_perhitungan h 
    JOIN gunung g ON h.id_gunung = g.id_gunung 
    WHERE h.peringkat_saw = 1 AND h.status_saw = "selesai" 
    LIMIT 1
')->fetch_assoc();

// Ambil rekomendasi terbaik AHP
$top_ahp = $conn->query('
    SELECT g.nama_gunung, g.foto, h.nilai_ahp 
    FROM hasil_perhitungan h 
    JOIN gunung g ON h.id_gunung = g.id_gunung 
    WHERE h.peringkat_ahp = 1 AND h.status_ahp = "selesai" 
    LIMIT 1
')->fetch_assoc();
?>

<style>
.dashboard-stat-card {
    transition: all 0.3s ease;
}
.dashboard-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
}
.progress-step {
    transition: all 0.3s ease;
}
.progress-step.completed {
    background: #10b981;
    color: white;
}
.progress-step.active {
    background: #f59e0b;
    color: white;
    animation: pulse 1s infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}
</style>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Dashboard SPK Gunung</h1>
    <p class="text-gray-600">Selamat datang, <span class="font-medium text-pink-600"><?= htmlspecialchars($_SESSION['user'] ?? 'Administrator') ?></span>! Kelola data dan lakukan perhitungan rekomendasi gunung terbaik untuk pemula.</p>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Card 1: Jumlah Gunung -->
    <div class="dashboard-stat-card bg-white rounded-xl shadow-sm border border-cream-200 p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm mb-1">Total Gunung</p>
                <p class="text-3xl font-bold text-gray-800"><?= $gunung_count ?></p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-pink-100 to-pink-200 flex items-center justify-center">
                <i class="fas fa-mountain text-2xl text-pink-500"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100">
            <a href="gunung.php" class="text-pink-600 hover:text-pink-700 text-sm font-medium flex items-center">
                Kelola Data <i class="fas fa-arrow-right ml-1 text-xs"></i>
            </a>
        </div>
    </div>
    
    <!-- Card 2: Jumlah Kriteria -->
    <div class="dashboard-stat-card bg-white rounded-xl shadow-sm border border-cream-200 p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm mb-1">Total Kriteria</p>
                <p class="text-3xl font-bold text-gray-800"><?= $kriteria_count ?></p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-teal-100 to-teal-200 flex items-center justify-center">
                <i class="fas fa-list-check text-2xl text-teal-500"></i>
            </div>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100">
            <a href="kriteria.php" class="text-teal-600 hover:text-teal-700 text-sm font-medium flex items-center">
                Lihat Kriteria <i class="fas fa-arrow-right ml-1 text-xs"></i>
            </a>
        </div>
    </div>
    
    <!-- Card 3: Progress SAW -->
    <div class="dashboard-stat-card bg-white rounded-xl shadow-sm border border-cream-200 p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm mb-1">Progress SAW</p>
                <p class="text-3xl font-bold text-gray-800"><?= round($saw_overall_progress) ?>%</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-pink-100 to-pink-200 flex items-center justify-center">
                <i class="fas fa-calculator text-2xl text-pink-500"></i>
            </div>
        </div>
        <div class="mt-3">
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-gradient-to-r from-pink-400 to-pink-600 h-2 rounded-full" style="width: <?= $saw_overall_progress ?>%"></div>
            </div>
            <div class="flex justify-between text-xs text-gray-500 mt-2">
                <span class="<?= $saw_step1_done ? 'text-green-600 font-bold' : '' ?>">① Bobot</span>
                <span class="<?= $saw_step2_done ? 'text-green-600 font-bold' : '' ?>">② Penilaian</span>
                <span class="<?= $saw_step3_done ? 'text-green-600 font-bold' : '' ?>">③ Hasil</span>
            </div>
        </div>
        <div class="mt-3 pt-2">
            <a href="saw.php" class="text-pink-600 hover:text-pink-700 text-sm font-medium flex items-center">
                Lanjutkan SAW <i class="fas fa-arrow-right ml-1 text-xs"></i>
            </a>
        </div>
    </div>
    
    <!-- Card 4: Progress AHP -->
    <div class="dashboard-stat-card bg-white rounded-xl shadow-sm border border-cream-200 p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500 text-sm mb-1">Progress AHP</p>
                <p class="text-3xl font-bold text-gray-800"><?= round($ahp_overall_progress) ?>%</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-100 to-purple-200 flex items-center justify-center">
                <i class="fas fa-chart-bar text-2xl text-indigo-500"></i>
            </div>
        </div>
        <div class="mt-3">
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-gradient-to-r from-indigo-400 to-purple-600 h-2 rounded-full" style="width: <?= $ahp_overall_progress ?>%"></div>
            </div>
            <div class="flex justify-between text-xs text-gray-500 mt-2">
                <span class="<?= $ahp_step1_done ? 'text-green-600 font-bold' : '' ?>">① Kriteria</span>
                <span class="<?= $ahp_step2_done ? 'text-green-600 font-bold' : '' ?>">② Alternatif</span>
                <span class="<?= $ahp_step3_done ? 'text-green-600 font-bold' : '' ?>">③ Hasil</span>
            </div>
        </div>
        <div class="mt-3 pt-2">
            <a href="ahp.php" class="text-indigo-600 hover:text-indigo-700 text-sm font-medium flex items-center">
                Lanjutkan AHP <i class="fas fa-arrow-right ml-1 text-xs"></i>
            </a>
        </div>
    </div>
</div>

<!-- Rekomendasi Terbaik Section -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    <?php if($top_saw): ?>
    <div class="bg-gradient-to-r from-pink-50 to-pink-100 rounded-xl p-5 border border-pink-200">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-xl bg-pink-200 flex items-center justify-center">
                <i class="fas fa-trophy text-3xl text-pink-600"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm text-pink-600 font-medium">Rekomendasi SAW</p>
                <p class="text-xl font-bold text-gray-800"><?= htmlspecialchars($top_saw['nama_gunung']) ?></p>
                <p class="text-sm text-gray-600">Nilai: <?= number_format($top_saw['nilai_saw'] * 100, 2) ?>%</p>
            </div>
            <a href="saw.php?step=4" class="px-3 py-1.5 bg-pink-500 text-white text-sm rounded-lg hover:bg-pink-600 transition">
                Detail
            </a>
        </div>
    </div>
    <?php else: ?>
    <div class="bg-gray-50 rounded-xl p-5 border border-gray-200">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-xl bg-gray-200 flex items-center justify-center">
                <i class="fas fa-calculator text-2xl text-gray-400"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm text-gray-500 font-medium">Rekomendasi SAW</p>
                <p class="text-gray-600">Belum ada hasil perhitungan</p>
            </div>
            <a href="saw.php" class="px-3 py-1.5 bg-pink-500 text-white text-sm rounded-lg hover:bg-pink-600 transition">
                Hitung SAW
            </a>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if($top_ahp): ?>
    <div class="bg-gradient-to-r from-indigo-50 to-purple-50 rounded-xl p-5 border border-indigo-200">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-xl bg-indigo-200 flex items-center justify-center">
                <i class="fas fa-chart-bar text-3xl text-indigo-600"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm text-indigo-600 font-medium">Rekomendasi AHP</p>
                <p class="text-xl font-bold text-gray-800"><?= htmlspecialchars($top_ahp['nama_gunung']) ?></p>
                <p class="text-sm text-gray-600">Nilai: <?= number_format($top_ahp['nilai_ahp'] * 100, 2) ?>%</p>
            </div>
            <a href="ahp.php?step=4" class="px-3 py-1.5 bg-indigo-500 text-white text-sm rounded-lg hover:bg-indigo-600 transition">
                Detail
            </a>
        </div>
    </div>
    <?php else: ?>
    <div class="bg-gray-50 rounded-xl p-5 border border-gray-200">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-xl bg-gray-200 flex items-center justify-center">
                <i class="fas fa-chart-bar text-2xl text-gray-400"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm text-gray-500 font-medium">Rekomendasi AHP</p>
                <p class="text-gray-600">Belum ada hasil perhitungan</p>
            </div>
            <a href="ahp.php" class="px-3 py-1.5 bg-indigo-500 text-white text-sm rounded-lg hover:bg-indigo-600 transition">
                Hitung AHP
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Detail Progress Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Detail Progress SAW -->
    <div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-800 flex items-center">
                <i class="fas fa-calculator text-pink-500 mr-2"></i>
                Detail Progress SAW
            </h3>
            <span class="px-3 py-1 bg-pink-100 text-pink-800 rounded-full text-sm font-medium">
                <?= round($saw_overall_progress) ?>%
            </span>
        </div>
        
        <div class="space-y-4">
            <!-- Step 1: Bobot -->
            <div class="p-3 rounded-lg <?= $saw_step1_done ? 'bg-green-50 border border-green-200' : 'bg-gray-50' ?>">
                <div class="flex justify-between items-center mb-2">
                    <div class="flex items-center">
                        <div class="w-6 h-6 rounded-full <?= $saw_step1_done ? 'bg-green-500 text-white' : 'bg-gray-300' ?> flex items-center justify-center text-xs font-bold mr-2">
                            <?= $saw_step1_done ? '✓' : '1' ?>
                        </div>
                        <span class="font-medium text-gray-700">Step 1: Input Bobot SAW</span>
                    </div>
                    <span class="text-sm"><?= $saw_bobot_terisi ?>/<?= $saw_bobot_total ?> kriteria</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-1.5">
                    <div class="bg-pink-500 h-1.5 rounded-full" style="width: <?= $saw_bobot_progress ?>%"></div>
                </div>
                <?php if(!$saw_step1_done): ?>
                <p class="text-xs text-gray-500 mt-2"><?= $saw_bobot_total - $saw_bobot_terisi ?> kriteria belum memiliki bobot SAW</p>
                <a href="saw.php?step=1" class="text-xs text-pink-600 mt-1 inline-block">Input bobot SAW →</a>
                <?php elseif(!$saw_bobot_valid): ?>
                <p class="text-xs text-yellow-600 mt-2">⚠️ Total bobot harus 1.000! Saat ini: <?= number_format($total_saw, 3) ?></p>
                <a href="saw.php?step=1" class="text-xs text-pink-600 mt-1 inline-block">Perbaiki bobot →</a>
                <?php else: ?>
                <p class="text-xs text-green-600 mt-2">✓ Bobot SAW sudah lengkap dan valid (total = 1.000)</p>
                <?php endif; ?>
            </div>
            
            <!-- Step 2: Penilaian -->
            <div class="p-3 rounded-lg <?= $saw_step2_done ? 'bg-green-50 border border-green-200' : 'bg-gray-50' ?>">
                <div class="flex justify-between items-center mb-2">
                    <div class="flex items-center">
                        <div class="w-6 h-6 rounded-full <?= $saw_step2_done ? 'bg-green-500 text-white' : 'bg-gray-300' ?> flex items-center justify-center text-xs font-bold mr-2">
                            <?= $saw_step2_done ? '✓' : '2' ?>
                        </div>
                        <span class="font-medium text-gray-700">Step 2: Input Penilaian Alternatif</span>
                    </div>
                    <span class="text-sm"><?= $penilaian_terisi ?>/<?= $total_penilaian_required ?> data</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-1.5">
                    <div class="bg-yellow-500 h-1.5 rounded-full" style="width: <?= $saw_penilaian_progress ?>%"></div>
                </div>
                <?php if(!$saw_step2_done): ?>
                <p class="text-xs text-gray-500 mt-2"><?= $total_penilaian_required - $penilaian_terisi ?> penilaian belum diisi</p>
                <a href="saw.php?step=2" class="text-xs text-yellow-600 mt-1 inline-block">Input penilaian →</a>
                <?php else: ?>
                <p class="text-xs text-green-600 mt-2">✓ Semua penilaian sudah lengkap</p>
                <?php endif; ?>
            </div>
            
            <!-- Step 3: Hasil -->
            <div class="p-3 rounded-lg <?= $saw_step3_done ? 'bg-green-50 border border-green-200' : 'bg-gray-50' ?>">
                <div class="flex justify-between items-center mb-2">
                    <div class="flex items-center">
                        <div class="w-6 h-6 rounded-full <?= $saw_step3_done ? 'bg-green-500 text-white' : 'bg-gray-300' ?> flex items-center justify-center text-xs font-bold mr-2">
                            <?= $saw_step3_done ? '✓' : '3' ?>
                        </div>
                        <span class="font-medium text-gray-700">Step 3: Perhitungan SAW</span>
                    </div>
                </div>
                <?php if($saw_step1_done && $saw_step2_done && !$saw_step3_done): ?>
                <a href="saw.php?step=3" class="inline-block mt-2 px-3 py-1 bg-pink-500 text-white text-xs rounded-lg hover:bg-pink-600">Hitung SAW Sekarang →</a>
                <?php elseif($saw_step3_done): ?>
                <p class="text-xs text-green-600 mt-2">✓ Perhitungan SAW sudah selesai! <a href="saw.php?step=4" class="underline">Lihat hasil</a></p>
                <?php else: ?>
                <p class="text-xs text-gray-500 mt-2">Selesaikan Step 1 dan 2 terlebih dahulu</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Detail Progress AHP -->
    <div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-800 flex items-center">
                <i class="fas fa-chart-bar text-indigo-500 mr-2"></i>
                Detail Progress AHP
            </h3>
            <span class="px-3 py-1 bg-indigo-100 text-indigo-800 rounded-full text-sm font-medium">
                <?= round($ahp_overall_progress) ?>%
            </span>
        </div>
        
        <div class="space-y-4">
            <!-- Step 1: Perbandingan Kriteria -->
            <div class="p-3 rounded-lg <?= $ahp_step1_done ? 'bg-green-50 border border-green-200' : 'bg-gray-50' ?>">
                <div class="flex justify-between items-center mb-2">
                    <div class="flex items-center">
                        <div class="w-6 h-6 rounded-full <?= $ahp_step1_done ? 'bg-green-500 text-white' : 'bg-gray-300' ?> flex items-center justify-center text-xs font-bold mr-2">
                            <?= $ahp_step1_done ? '✓' : '1' ?>
                        </div>
                        <span class="font-medium text-gray-700">Step 1: Perbandingan Kriteria</span>
                    </div>
                    <span class="text-sm"><?= $ahp_kriteria_terisi ?>/<?= $ahp_kriteria_total ?> perbandingan</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-1.5">
                    <div class="bg-indigo-500 h-1.5 rounded-full" style="width: <?= $ahp_kriteria_progress ?>%"></div>
                </div>
                <?php if(!$ahp_step1_done): ?>
                <p class="text-xs text-gray-500 mt-2">Data perbandingan kriteria: <?= $ahp_kriteria_terisi ?> dari <?= $ahp_kriteria_total ?> (<?= round($ahp_kriteria_progress) ?>%)</p>
                <a href="ahp.php?step=1" class="text-xs text-indigo-600 mt-1 inline-block">Input perbandingan kriteria →</a>
                <?php else: ?>
                <p class="text-xs text-green-600 mt-2">✓ Perbandingan kriteria sudah lengkap (<?= $ahp_kriteria_terisi ?> data)</p>
                <?php endif; ?>
            </div>
            
            <!-- Step 2: Perbandingan Alternatif -->
            <div class="p-3 rounded-lg <?= $ahp_step2_done ? 'bg-green-50 border border-green-200' : 'bg-gray-50' ?>">
                <div class="flex justify-between items-center mb-2">
                    <div class="flex items-center">
                        <div class="w-6 h-6 rounded-full <?= $ahp_step2_done ? 'bg-green-500 text-white' : 'bg-gray-300' ?> flex items-center justify-center text-xs font-bold mr-2">
                            <?= $ahp_step2_done ? '✓' : '2' ?>
                        </div>
                        <span class="font-medium text-gray-700">Step 2: Perbandingan Alternatif</span>
                    </div>
                    <span class="text-sm"><?= $ahp_alternatif_terisi ?>/<?= $ahp_alternatif_total ?> perbandingan</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-1.5">
                    <div class="bg-purple-500 h-1.5 rounded-full" style="width: <?= $ahp_alternatif_progress ?>%"></div>
                </div>
                <?php if(!$ahp_step2_done): ?>
                <p class="text-xs text-gray-500 mt-2">Data perbandingan alternatif: <?= $ahp_alternatif_terisi ?> dari <?= $ahp_alternatif_total ?> (<?= round($ahp_alternatif_progress) ?>%)</p>
                <a href="ahp.php?step=2" class="text-xs text-purple-600 mt-1 inline-block">Input perbandingan alternatif →</a>
                <?php else: ?>
                <p class="text-xs text-green-600 mt-2">✓ Perbandingan alternatif sudah lengkap (<?= $ahp_alternatif_terisi ?> data)</p>
                <?php endif; ?>
            </div>
            
            <!-- Step 3: Hasil -->
            <div class="p-3 rounded-lg <?= $ahp_step3_done ? 'bg-green-50 border border-green-200' : 'bg-gray-50' ?>">
                <div class="flex justify-between items-center mb-2">
                    <div class="flex items-center">
                        <div class="w-6 h-6 rounded-full <?= $ahp_step3_done ? 'bg-green-500 text-white' : 'bg-gray-300' ?> flex items-center justify-center text-xs font-bold mr-2">
                            <?= $ahp_step3_done ? '✓' : '3' ?>
                        </div>
                        <span class="font-medium text-gray-700">Step 3: Perhitungan AHP</span>
                    </div>
                </div>
                <?php if($ahp_step1_done && $ahp_step2_done && !$ahp_step3_done): ?>
                <a href="ahp.php?step=3" class="inline-block mt-2 px-3 py-1 bg-indigo-500 text-white text-xs rounded-lg hover:bg-indigo-600">Hitung AHP Sekarang →</a>
                <?php elseif($ahp_step3_done): ?>
                <p class="text-xs text-green-600 mt-2">✓ Perhitungan AHP sudah selesai! <a href="ahp.php?step=4" class="underline">Lihat hasil</a></p>
                <?php else: ?>
                <p class="text-xs text-gray-500 mt-2">Selesaikan Step 1 dan 2 terlebih dahulu</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../views/footer.php'; ?>