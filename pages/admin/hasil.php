<?php
session_start(); 
require_once __DIR__.'/../../config/database.php';
include __DIR__ . '/../../views/header_admin.php';

if (!isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}


// Get results with ranking dan foto
$res = $conn->query('
    SELECT h.*, g.nama_gunung, g.lokasi, g.foto, g.id_gunung
    FROM hasil_perhitungan h 
    JOIN gunung g ON h.id_gunung = g.id_gunung 
    ORDER BY COALESCE(h.peringkat_saw, 999) ASC, COALESCE(h.peringkat_ahp, 999) ASC
');

// Prepare data for chart
$labels = [];
$saw_scores = [];
$ahp_scores = [];
$saw_values = [];
$ahp_values = [];
$gunung_data = [];

while($row = $res->fetch_assoc()) {
    $gunung_data[] = $row;
    $labels[] = htmlspecialchars($row['nama_gunung']);
    $saw_scores[] = $row['peringkat_saw'] ? (int)$row['peringkat_saw'] : null;
    $ahp_scores[] = $row['peringkat_ahp'] ? (int)$row['peringkat_ahp'] : null;
    $saw_values[] = $row['nilai_saw'] ? (float)$row['nilai_saw'] : null;
    $ahp_values[] = $row['nilai_ahp'] ? (float)$row['nilai_ahp'] : null;
}

// Reset pointer for table
$res->data_seek(0);

// Get top recommendations with foto
$top_saw = $conn->query('
    SELECT g.nama_gunung, g.foto, g.lokasi, h.nilai_saw 
    FROM hasil_perhitungan h 
    JOIN gunung g ON h.id_gunung = g.id_gunung 
    WHERE h.peringkat_saw = 1 LIMIT 1
')->fetch_assoc();

$top_ahp = $conn->query('
    SELECT g.nama_gunung, g.foto, g.lokasi, h.nilai_ahp 
    FROM hasil_perhitungan h 
    JOIN gunung g ON h.id_gunung = g.id_gunung 
    WHERE h.peringkat_ahp = 1 LIMIT 1
')->fetch_assoc();

$consistent = $conn->query('
    SELECT COUNT(*) as c FROM hasil_perhitungan 
    WHERE peringkat_saw = peringkat_ahp AND peringkat_saw IS NOT NULL AND peringkat_ahp IS NOT NULL
')->fetch_assoc()['c'];

$total = $conn->query('
    SELECT COUNT(*) as c FROM hasil_perhitungan 
    WHERE peringkat_saw IS NOT NULL OR peringkat_ahp IS NOT NULL
')->fetch_assoc()['c'];

// Cek status perhitungan
$saw_selesai = $conn->query("SELECT COUNT(*) as c FROM hasil_perhitungan WHERE status_saw = 'selesai'")->fetch_assoc()['c'] > 0;
$ahp_selesai = $conn->query("SELECT COUNT(*) as c FROM hasil_perhitungan WHERE status_ahp = 'selesai'")->fetch_assoc()['c'] > 0;


?>

<style>
.recommendation-card {
    transition: all 0.3s ease;
}
.recommendation-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
}
.rank-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 9999px;
    font-weight: bold;
}
.rank-1 { background: #fbbf24; color: #78350f; }
.rank-2 { background: #e5e7eb; color: #374151; }
.rank-3 { background: #fed7aa; color: #9b3412; }
.chart-container {
    position: relative;
    height: 400px;
}
.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 12px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 500;
}
.status-selesai { background: #d1fae5; color: #065f46; }
.status-belum { background: #fed7aa; color: #9b3412; }
</style>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Rekomendasi Gunung Terbaik Untuk Pemula</h1>
    <p class="text-gray-600">Hasil rekomendasi berdasarkan perbandingan metode SAW dan AHP.</p>
</div>

<!-- Status Perhitungan Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-sm border border-cream-200 p-5 recommendation-card">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-gradient-to-r from-pink-100 to-pink-200 flex items-center justify-center mr-4">
                    <i class="fas fa-calculator text-pink-500 text-xl"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-800">Metode SAW</h3>
                    <p class="text-sm text-gray-500">Simple Additive Weighting</p>
                </div>
            </div>
            <span class="status-badge <?= $saw_selesai ? 'status-selesai' : 'status-belum' ?>">
                <i class="fas <?= $saw_selesai ? 'fa-check-circle mr-1' : 'fa-clock mr-1' ?>"></i>
                <?= $saw_selesai ? 'Perhitungan Selesai' : 'Belum Dihitung' ?>
            </span>
        </div>
        <?php if(!$saw_selesai): ?>
        <div class="mt-4 pt-3 border-t border-gray-100">
            <a href="saw.php" class="text-pink-600 hover:text-pink-800 text-sm font-medium flex items-center">
                <i class="fas fa-play-circle mr-2"></i> Mulai Perhitungan SAW
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-cream-200 p-5 recommendation-card">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <div class="w-12 h-12 rounded-lg bg-gradient-to-r from-indigo-100 to-purple-200 flex items-center justify-center mr-4">
                    <i class="fas fa-chart-bar text-indigo-500 text-xl"></i>
                </div>
                <div>
                    <h3 class="font-bold text-gray-800">Metode AHP</h3>
                    <p class="text-sm text-gray-500">Analytic Hierarchy Process</p>
                </div>
            </div>
            <span class="status-badge <?= $ahp_selesai ? 'status-selesai' : 'status-belum' ?>">
                <i class="fas <?= $ahp_selesai ? 'fa-check-circle mr-1' : 'fa-clock mr-1' ?>"></i>
                <?= $ahp_selesai ? 'Perhitungan Selesai' : 'Belum Dihitung' ?>
            </span>
        </div>
        <?php if(!$ahp_selesai): ?>
        <div class="mt-4 pt-3 border-t border-gray-100">
            <a href="ahp.php" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium flex items-center">
                <i class="fas fa-play-circle mr-2"></i> Mulai Perhitungan AHP
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Rekomendasi Terbaik (Hero Section) -->
<?php if($saw_selesai || $ahp_selesai): ?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    <?php if($saw_selesai && $top_saw): ?>
    <div class="bg-gradient-to-br from-pink-50 to-pink-100 rounded-2xl p-6 border border-pink-200 recommendation-card">
        <div class="flex items-start justify-between">
            <div>
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 rounded-full bg-pink-200 flex items-center justify-center mr-3">
                        <i class="fas fa-calculator text-pink-600"></i>
                    </div>
                    <span class="text-sm font-medium text-pink-600 bg-pink-200 px-2 py-1 rounded-full">Metode SAW</span>
                </div>
                <h2 class="text-2xl font-bold text-gray-800 mb-1"><?= htmlspecialchars($top_saw['nama_gunung']) ?></h2>
                <p class="text-gray-600 text-sm mb-3"><i class="fas fa-map-marker-alt mr-1"></i> <?= htmlspecialchars($top_saw['lokasi']) ?></p>
                <div class="flex items-center mb-4">
                    <div class="text-3xl font-bold text-pink-600"><?= number_format($top_saw['nilai_saw'], 2) ?></div>
                    <span class="text-gray-500 ml-1"></span>
                    <span class="ml-3 text-sm text-gray-500">Nilai Akhir</span>
                </div>
                <a href="saw.php" class="inline-flex items-center bg-pink-500 text-white px-4 py-2 rounded-lg hover:bg-pink-600 transition-all">
                    <i class="fas fa-chart-line mr-2"></i> Lihat Detail SAW
                </a>
            </div>
            <div class="w-24 h-24 rounded-2xl overflow-hidden shadow-lg">
                <?php if(!empty($top_saw['foto'])): ?>
                <img src="<?= htmlspecialchars($top_saw['foto']) ?>" class="w-full h-full object-cover" onerror="this.src='https://via.placeholder.com/100?text=Gunung'">
                <?php else: ?>
                <div class="w-full h-full bg-pink-200 flex items-center justify-center">
                    <i class="fas fa-mountain text-4xl text-pink-400"></i>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-pink-200">
            <div class="flex items-center text-sm text-pink-700">
                <i class="fas fa-trophy mr-2"></i>
                <span>Rekomendasi Terbaik berdasarkan metode SAW</span>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if($ahp_selesai && $top_ahp): ?>
    <div class="bg-gradient-to-br from-indigo-50 to-purple-100 rounded-2xl p-6 border border-indigo-200 recommendation-card">
        <div class="flex items-start justify-between">
            <div>
                <div class="flex items-center mb-3">
                    <div class="w-10 h-10 rounded-full bg-indigo-200 flex items-center justify-center mr-3">
                        <i class="fas fa-chart-bar text-indigo-600"></i>
                    </div>
                    <span class="text-sm font-medium text-indigo-600 bg-indigo-200 px-2 py-1 rounded-full">Metode AHP</span>
                </div>
                <h2 class="text-2xl font-bold text-gray-800 mb-1"><?= htmlspecialchars($top_ahp['nama_gunung']) ?></h2>
                <p class="text-gray-600 text-sm mb-3"><i class="fas fa-map-marker-alt mr-1"></i> <?= htmlspecialchars($top_ahp['lokasi']) ?></p>
                <div class="flex items-center mb-4">
                    <div class="text-3xl font-bold text-indigo-600"><?= number_format($top_ahp['nilai_ahp'] , 2) ?></div>
                    <span class="text-gray-500 ml-1"></span>
                    <span class="ml-3 text-sm text-gray-500">Nilai Akhir</span>
                </div>
                <a href="ahp.php" class="inline-flex items-center bg-indigo-500 text-white px-4 py-2 rounded-lg hover:bg-indigo-600 transition-all">
                    <i class="fas fa-chart-line mr-2"></i> Lihat Detail AHP
                </a>
            </div>
            <div class="w-24 h-24 rounded-2xl overflow-hidden shadow-lg">
                <?php if(!empty($top_ahp['foto'])): ?>
                <img src="<?= htmlspecialchars($top_ahp['foto']) ?>" class="w-full h-full object-cover" onerror="this.src='https://via.placeholder.com/100?text=Gunung'">
                <?php else: ?>
                <div class="w-full h-full bg-indigo-200 flex items-center justify-center">
                    <i class="fas fa-mountain text-4xl text-indigo-400"></i>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-indigo-200">
            <div class="flex items-center text-sm text-indigo-700">
                <i class="fas fa-trophy mr-2"></i>
                <span>Rekomendasi Terbaik berdasarkan metode AHP</span>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Chart Section -->
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 mb-8 recommendation-card">
    <div class="flex flex-wrap justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-gray-800 flex items-center">
            <i class="fas fa-chart-line text-teal-500 mr-3"></i>
            Perbandingan Hasil SAW vs AHP
        </h3>
        <div class="flex items-center space-x-4">
            <div class="flex items-center">
                <div class="w-4 h-4 bg-gradient-to-r from-pink-500 to-pink-600 rounded mr-2"></div>
                <span class="text-sm text-gray-700">Nilai SAW</span>
            </div>
            <div class="flex items-center">
                <div class="w-4 h-4 bg-gradient-to-r from-indigo-500 to-purple-600 rounded mr-2"></div>
                <span class="text-sm text-gray-700">Nilai AHP</span>
            </div>
        </div>
    </div>
    
    <div class="chart-container">
        <canvas id="comparisonChart"></canvas>
    </div>
    
    <div class="mt-6 flex justify-center space-x-4">
        <button onclick="updateChartType('bar')" class="px-4 py-2 bg-indigo-100 text-indigo-700 rounded-lg hover:bg-indigo-200 transition-colors">
            <i class="fas fa-chart-bar mr-2"></i> Bar Chart
        </button>
        <button onclick="updateChartType('line')" class="px-4 py-2 bg-pink-100 text-pink-700 rounded-lg hover:bg-pink-200 transition-colors">
            <i class="fas fa-chart-line mr-2"></i> Line Chart
        </button>
        <button onclick="updateChartType('radar')" class="px-4 py-2 bg-teal-100 text-teal-700 rounded-lg hover:bg-teal-200 transition-colors">
            <i class="fas fa-chart-pie mr-2"></i> Radar Chart
        </button>
    </div>
</div>

<!-- Results Table -->
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 recommendation-card">
    <div class="flex flex-wrap justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-gray-800 flex items-center">
            <i class="fas fa-trophy text-yellow-500 mr-3"></i>
            Tabel Hasil Perhitungan
        </h3>
        <span class="px-3 py-1 bg-gradient-to-r from-pink-100 to-teal-100 text-gray-800 rounded-full text-sm font-medium">
            <?= count($gunung_data) ?> Gunung
        </span>
    </div>
    
    <?php if(count($gunung_data) > 0): ?>
    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gradient-to-r from-pink-50 to-indigo-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Peringkat</th>
                    <th class="px-4 py-3 text-left text-xs font-bold text-gray-700 uppercase">Gunung</th>
                    <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Nilai SAW</th>
                    <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Peringkat SAW</th>
                    <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Nilai AHP</th>
                    <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Peringkat AHP</th>
                    <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-bold text-gray-700 uppercase">Detail</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php 
                $rank = 1;
                foreach($gunung_data as $r): 
                    $is_consistent = ($r['peringkat_saw'] == $r['peringkat_ahp'] && $r['peringkat_saw'] && $r['peringkat_ahp']);
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="rank-badge <?= $rank == 1 ? 'rank-1' : ($rank == 2 ? 'rank-2' : ($rank == 3 ? 'rank-3' : 'bg-gray-100 text-gray-700')) ?>">
                            <?= $rank++ ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <a href="detail_gunung.php?id=<?= $r['id_gunung'] ?>" class="flex items-center group">
                            <div class="w-10 h-10 rounded-lg overflow-hidden mr-3 flex-shrink-0 bg-gray-100">
                                <?php if(!empty($r['foto'])): ?>
                                <img src="<?= htmlspecialchars($r['foto']) ?>" class="w-full h-full object-cover" onerror="this.src='https://via.placeholder.com/40?text=Gunung'">
                                <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center">
                                    <i class="fas fa-mountain text-gray-400"></i>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="font-medium text-gray-900 group-hover:text-pink-600 transition-colors">
                                    <?= htmlspecialchars($r['nama_gunung']) ?>
                                </div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($r['lokasi']) ?></div>
                            </div>
                        </a>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <?php if($r['nilai_saw']): ?>
                        <div class="flex flex-col items-center">
                            <div class="w-20 bg-gray-200 rounded-full h-1.5 mb-1">
                                <div class="bg-gradient-to-r from-pink-500 to-pink-600 h-1.5 rounded-full" style="width: <?= min(100, $r['nilai_saw'] * 100) ?>%"></div>
                            </div>
                            <span class="text-sm font-medium text-gray-700"><?= number_format($r['nilai_saw'], 4) ?></span>
                        </div>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <?php if($r['peringkat_saw']): ?>
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= $r['peringkat_saw'] == 1 ? 'bg-yellow-100 text-yellow-800' : 'bg-pink-100 text-pink-800' ?>">
                            <i class="fas fa-ranking-star mr-1 text-xs"></i> #<?= $r['peringkat_saw'] ?>
                        </span>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <?php if($r['nilai_ahp']): ?>
                        <div class="flex flex-col items-center">
                            <div class="w-20 bg-gray-200 rounded-full h-1.5 mb-1">
                                <div class="bg-gradient-to-r from-indigo-500 to-purple-600 h-1.5 rounded-full" style="width: <?= min(100, $r['nilai_ahp'] * 100) ?>%"></div>
                            </div>
                            <span class="text-sm font-medium text-gray-700"><?= number_format($r['nilai_ahp'], 4) ?></span>
                        </div>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <?php if($r['peringkat_ahp']): ?>
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= $r['peringkat_ahp'] == 1 ? 'bg-yellow-100 text-yellow-800' : 'bg-indigo-100 text-indigo-800' ?>">
                            <i class="fas fa-ranking-star mr-1 text-xs"></i> #<?= $r['peringkat_ahp'] ?>
                        </span>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <?php if($r['peringkat_saw'] && $r['peringkat_ahp']): ?>
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?= $is_consistent ? 'bg-teal-100 text-teal-800' : 'bg-orange-100 text-orange-800' ?>">
                            <i class="fas <?= $is_consistent ? 'fa-check-circle' : 'fa-exchange-alt' ?> mr-1"></i>
                            <?= $is_consistent ? 'Konsisten' : 'Berbeda' ?>
                        </span>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <a href="detail_gunung.php?id=<?= $r['id_gunung'] ?>" class="text-teal-600 hover:text-teal-800">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Summary Cards -->
    <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="bg-gradient-to-r from-pink-50 to-pink-100 p-5 rounded-xl border border-pink-200">
            <div class="flex items-center mb-3">
                <div class="w-10 h-10 rounded-lg bg-pink-200 flex items-center justify-center mr-3">
                    <i class="fas fa-crown text-pink-600"></i>
                </div>
                <h4 class="font-bold text-pink-800">Rekomendasi SAW</h4>
            </div>
            <p class="text-xl font-bold text-gray-800 mb-1">
                <?= $top_saw ? htmlspecialchars($top_saw['nama_gunung']) : '-' ?>
            </p>
            <p class="text-sm text-gray-600">Nilai: <?= $top_saw ? number_format($top_saw['nilai_saw'], 4) : '-' ?></p>
        </div>
        
        <div class="bg-gradient-to-r from-indigo-50 to-purple-100 p-5 rounded-xl border border-indigo-200">
            <div class="flex items-center mb-3">
                <div class="w-10 h-10 rounded-lg bg-indigo-200 flex items-center justify-center mr-3">
                    <i class="fas fa-chart-bar text-indigo-600"></i>
                </div>
                <h4 class="font-bold text-indigo-800">Rekomendasi AHP</h4>
            </div>
            <p class="text-xl font-bold text-gray-800 mb-1">
                <?= $top_ahp ? htmlspecialchars($top_ahp['nama_gunung']) : '-' ?>
            </p>
            <p class="text-sm text-gray-600">Nilai: <?= $top_ahp ? number_format($top_ahp['nilai_ahp'], 4) : '-' ?></p>
        </div>
        
        <div class="bg-gradient-to-r from-teal-50 to-teal-100 p-5 rounded-xl border border-teal-200">
            <div class="flex items-center mb-3">
                <div class="w-10 h-10 rounded-lg bg-teal-200 flex items-center justify-center mr-3">
                    <i class="fas fa-check-double text-teal-600"></i>
                </div>
                <h4 class="font-bold text-teal-800">Konsistensi Hasil</h4>
            </div>
            <p class="text-2xl font-bold text-gray-800 mb-1"><?= $total > 0 ? round(($consistent / $total) * 100) : 0 ?>%</p>
            <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                <div class="bg-teal-500 h-2 rounded-full" style="width: <?= $total > 0 ? ($consistent / $total) * 100 : 0 ?>%"></div>
            </div>
            <p class="text-sm text-gray-600 mt-2"><?= $consistent ?> dari <?= $total ?> gunung memiliki peringkat sama</p>
        </div>
    </div>
    
    <!-- Final Recommendation Comparison -->
    <?php if($top_saw && $top_ahp): 
        $is_same = ($top_saw['nama_gunung'] === $top_ahp['nama_gunung']);
    ?>
    <div class="mt-8 p-6 rounded-xl <?= $is_same ? 'bg-gradient-to-r from-green-50 to-teal-50 border border-green-200' : 'bg-gradient-to-r from-orange-50 to-yellow-50 border border-orange-200' ?>">
        <div class="flex items-center gap-4 flex-wrap">
            <div class="w-14 h-14 rounded-full <?= $is_same ? 'bg-green-100' : 'bg-orange-100' ?> flex items-center justify-center">
                <i class="fas <?= $is_same ? 'fa-check-circle text-green-600 text-2xl' : 'fa-exclamation-triangle text-orange-600 text-2xl' ?>"></i>
            </div>
            <div class="flex-1">
                <h4 class="text-lg font-bold text-gray-800">
                    <?= $is_same ? '✅ Rekomendasi Sama!' : '⚠️ Rekomendasi Berbeda' ?>
                </h4>
                <p class="text-gray-600">
                    <?= $is_same 
                        ? "Kedua metode (SAW dan AHP) sepakat merekomendasikan <strong>" . htmlspecialchars($top_saw['nama_gunung']) . "</strong> sebagai gunung terbaik."
                        : "Metode SAW merekomendasikan <strong>" . htmlspecialchars($top_saw['nama_gunung']) . "</strong>, sedangkan metode AHP merekomendasikan <strong>" . htmlspecialchars($top_ahp['nama_gunung']) . "</strong>." 
                    ?>
                </p>
            </div>
            <?php if(!$is_same): ?>
            <div class="flex gap-3">
                <a href="saw.php" class="bg-pink-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-pink-600">
                    <i class="fas fa-calculator mr-1"></i> Detail SAW
                </a>
                <a href="ahp.php" class="bg-indigo-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-indigo-600">
                    <i class="fas fa-chart-bar mr-1"></i> Detail AHP
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <div class="text-center py-12">
        <div class="w-20 h-20 rounded-full bg-gradient-to-r from-pink-50 to-teal-50 flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-chart-line text-3xl text-gray-400"></i>
        </div>
        <h4 class="text-lg font-medium text-gray-700 mb-2">Belum ada hasil perhitungan</h4>
        <p class="text-gray-500 mb-6">Lakukan perhitungan SAW atau AHP terlebih dahulu untuk melihat rekomendasi.</p>
        <div class="flex justify-center space-x-3">
            <a href="saw.php" class="bg-pink-500 hover:bg-pink-600 text-white px-5 py-2.5 rounded-lg transition-all">
                <i class="fas fa-calculator mr-2"></i> Hitung SAW
            </a>
            <a href="ahp.php" class="bg-indigo-500 hover:bg-indigo-600 text-white px-5 py-2.5 rounded-lg transition-all">
                <i class="fas fa-chart-bar mr-2"></i> Hitung AHP
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Prepare data for chart
const labels = <?= json_encode($labels) ?>;
const sawValues = <?= json_encode($saw_values) ?>;
const ahpValues = <?= json_encode($ahp_values) ?>;

// Filter data yang valid
const validLabels = [];
const validSaw = [];
const validAhp = [];

for(let i = 0; i < labels.length; i++) {
    if(sawValues[i] !== null || ahpValues[i] !== null) {
        validLabels.push(labels[i]);
        validSaw.push(sawValues[i] !== null ? sawValues[i] * 100 : 0);
        validAhp.push(ahpValues[i] !== null ? ahpValues[i] * 100 : 0);
    }
}

let chart;

function createChart(type) {
    const ctx = document.getElementById('comparisonChart').getContext('2d');
    
    if(chart) {
        chart.destroy();
    }
    
    chart = new Chart(ctx, {
        type: type,
        data: {
            labels: validLabels,
            datasets: [
                {
                    label: 'Nilai SAW',
                    data: validSaw,
                    backgroundColor: 'rgba(236, 72, 153, 0.7)',
                    borderColor: '#ec4899',
                    borderWidth: 2,
                    borderRadius: 6,
                    tension: 0.3,
                    fill: type === 'radar' ? true : false
                },
                {
                    label: 'Nilai AHP',
                    data: validAhp,
                    backgroundColor: 'rgba(99, 102, 241, 0.7)',
                    borderColor: '#6366f1',
                    borderWidth: 2,
                    borderRadius: 6,
                    tension: 0.3,
                    fill: type === 'radar' ? true : false
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: type === 'radar' ? {} : {
                y: {
                    beginAtZero: true,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Nilai Preferensi (%)',
                        font: { weight: 'bold' }
                    },
                    grid: { color: '#e5e7eb' }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Nama Gunung',
                        font: { weight: 'bold' }
                    },
                    ticks: { rotation: 45, maxRotation: 45, minRotation: 45 }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: { usePointStyle: true, boxWidth: 10 }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `${context.dataset.label}: ${context.raw.toFixed(2)}%`;
                        }
                    }
                }
            }
        }
    });
}

function updateChartType(type) {
    createChart(type);
}

// Initialize chart
if(validLabels.length > 0) {
    createChart('bar');
}
</script>


  <?php endif; ?>
</div>

<?php include __DIR__ . '/../../views/footer.php'; ?>