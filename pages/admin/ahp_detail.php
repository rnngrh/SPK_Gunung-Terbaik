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


$id_gunung = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($id_gunung == 0) {
    header("Location: ahp.php");
    exit;
}

// Ambil data hasil perhitungan dari session
$hasil = $_SESSION['ahp_hasil'] ?? null;

if(!$hasil || !isset($hasil['step_by_step'][$id_gunung])) {
    $_SESSION['ahp_error'] = "Data detail perhitungan tidak ditemukan. Silakan hitung ulang AHP.";
    header("Location: ahp.php");
    exit;
}

$detail = $hasil['step_by_step'][$id_gunung];
$gunung = null;
foreach($hasil['gunungs'] as $g) {
    if($g['id_gunung'] == $id_gunung) {
        $gunung = $g;
        break;
    }
}

// Ambil nama kriteria dan gunung dari array yang sudah ada
$nama_kriteria = array_column($hasil['kriterias'], 'nama_kriteria');
$nama_gunung = array_column($hasil['gunungs'], 'nama_gunung');

include __DIR__ . '/../../views/header_admin.php';
?>

<style>
.detail-table td, .detail-table th {
    padding: 12px;
    vertical-align: middle;
}
.rumus-box {
    background: #f1f5f9;
    border-left: 4px solid #6366f1;
    padding: 12px 16px;
    font-family: 'Courier New', monospace;
    font-size: 13px;
}
.step-box {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 24px;
}
.step-title {
    font-size: 18px;
    font-weight: bold;
    color: #4f46e5;
    margin-bottom: 16px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e5e7eb;
}
.matrix-table td, .matrix-table th {
    padding: 8px 12px;
    text-align: center;
    border: 1px solid #e5e7eb;
}
.matrix-table {
    border-collapse: collapse;
    width: 100%;
}
</style>

<div class="mb-6">
    <div class="flex items-center">
        <a href="ahp.php" class="text-indigo-600 hover:text-indigo-800 mr-4">
            <i class="fas fa-arrow-left text-xl"></i>
        </a>
        <h1 class="text-2xl font-bold text-gray-800">Detail Perhitungan AHP</h1>
    </div>
</div>

<!-- Info Gunung -->
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 mb-6">
    <div class="flex items-center">
        <?php if(!empty($gunung['foto'])): ?>
        <img src="<?= htmlspecialchars($gunung['foto']) ?>" class="w-20 h-20 rounded-xl object-cover mr-5 border" onerror="this.src='https://via.placeholder.com/80?text=Gunung'">
        <?php else: ?>
        <div class="w-20 h-20 rounded-xl bg-gradient-to-r from-indigo-100 to-purple-100 flex items-center justify-center mr-5">
            <i class="fas fa-mountain text-3xl text-indigo-500"></i>
        </div>
        <?php endif; ?>
        <div>
            <h2 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($detail['nama']) ?></h2>
            <p class="text-gray-600"><i class="fas fa-map-marker-alt mr-1"></i> <?= htmlspecialchars($gunung['lokasi'] ?? '-') ?></p>
            <div class="mt-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-indigo-100 text-indigo-800">
                    <i class="fas fa-chart-line mr-1"></i> Nilai Akhir: <?= number_format($detail['total'], 4) ?>
                </span>
                <?php 
                $peringkat = $hasil['ranking'][$id_gunung] ?? '-';
                ?>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-yellow-100 text-yellow-800 ml-2">
                    <i class="fas fa-trophy mr-1"></i> Peringkat: #<?= $peringkat ?>
                </span>
            </div>
        </div>
    </div>
</div>


<!-- BAGIAN 1: PERBANDINGAN KRITERIA  -->

<div class="step-box">
    <div class="step-title">
        <i class="fas fa-list-check text-indigo-500 mr-2"></i>
        Step 1: Matriks Perbandingan Berpasangan Kriteria
    </div>
    
    <?php if(isset($hasil['hasil_kriteria'])): 
        $hk = $hasil['hasil_kriteria'];
        $n_kriteria = $hk['n'] ?? count($hasil['kriterias']);
        
        // Gunakan nama kriteria dari $hasil['kriterias']
        $nama_kriteria_display = [];
        foreach($hasil['kriterias'] as $k) {
            $nama_kriteria_display[] = $k['nama_kriteria'];
        }
    ?>
    
    <!-- Tabel Matriks Awal -->
    <div class="mb-4">
        <h4 class="font-bold text-gray-700 mb-2">A. Matriks Perbandingan Awal (A<sub>ij</sub>)</h4>
        <div class="overflow-x-auto">
            <table class="matrix-table">
                <thead>
                    <tr>
                        <th></th>
                        <?php for($j = 0; $j < $n_kriteria; $j++): ?>
                            <th><?= htmlspecialchars($nama_kriteria_display[$j] ?? "K".($j+1)) ?></th>
                        <?php endfor; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php for($i = 0; $i < $n_kriteria; $i++): ?>
                    <tr>
                        <td class="font-bold bg-gray-50"><?= htmlspecialchars($nama_kriteria_display[$i] ?? "K".($i+1)) ?></td>
                        <?php for($j = 0; $j < $n_kriteria; $j++): ?>
                            <td><?= number_format($hk['matrix'][$i][$j] ?? 1, 3) ?></td>
                        <?php endfor; ?>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
        <p class="text-xs text-gray-500 mt-2">* Matriks perbandingan berpasangan kriteria</p>
    </div>
    
    <!-- Tabel Jumlah per Kolom -->
    <div class="mb-4">
        <h4 class="font-bold text-gray-700 mb-2">B. Jumlah per Kolom (Σ a<sub>ij</sub>)</h4>
        <div class="overflow-x-auto">
            <table class="matrix-table">
                <thead>
                    <tr>
                        <th>Kriteria</th>
                        <?php for($j = 0; $j < $n_kriteria; $j++): ?>
                            <th><?= htmlspecialchars($nama_kriteria_display[$j] ?? "K".($j+1)) ?></th>
                        <?php endfor; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="font-bold bg-gray-50">Jumlah</td>
                        <?php for($j = 0; $j < $n_kriteria; $j++): ?>
                            <td><?= number_format($hk['column_sums'][$j] ?? 0, 3) ?></td>
                        <?php endfor; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Tabel Normalisasi -->
    <div class="mb-4">
        <h4 class="font-bold text-gray-700 mb-2">C. Matriks Normalisasi (b<sub>ij</sub> = a<sub>ij</sub> / Σ a<sub>ij</sub>)</h4>
        <div class="overflow-x-auto">
            <table class="matrix-table">
                <thead>
                    <tr>
                        <th></th>
                        <?php for($j = 0; $j < $n_kriteria; $j++): ?>
                            <th><?= htmlspecialchars($nama_kriteria_display[$j] ?? "K".($j+1)) ?></th>
                        <?php endfor; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php for($i = 0; $i < $n_kriteria; $i++): ?>
                    <tr>
                        <td class="font-bold bg-gray-50"><?= htmlspecialchars($nama_kriteria_display[$i] ?? "K".($i+1)) ?></td>
                        <?php for($j = 0; $j < $n_kriteria; $j++): ?>
                            <td><?= number_format($hk['normalized'][$i][$j] ?? 0, 3) ?></td>
                        <?php endfor; ?>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Bobot Kriteria -->
    <div class="mb-4">
        <h4 class="font-bold text-gray-700 mb-2">D. Bobot Kriteria (w<sub>i</sub> = (Σ b<sub>ij</sub>) / n)</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
            <?php for($i = 0; $i < $n_kriteria; $i++): ?>
            <div class="bg-gray-50 rounded-lg p-3">
                <div class="text-sm text-gray-600"><?= htmlspecialchars($nama_kriteria_display[$i] ?? "K".($i+1)) ?></div>
                <div class="text-xl font-bold text-indigo-600"><?= number_format($hk['bobot'][$i] ?? 0, 4) ?></div>
                <div class="text-xs text-gray-500">(<?= number_format(($hk['bobot'][$i] ?? 0) * 100, 2) ?>%)</div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
    
    <!-- Uji Konsistensi -->
    <div class="mb-4">
        <h4 class="font-bold text-gray-700 mb-2">E. Uji Konsistensi</h4>
        <?php 
        $lambda_max = $hk['lambda_max'] ?? 0;
        $ci = $hk['ci'] ?? 0;
        $ri = $hk['ri'] ?? 0;
        $cr = $hk['cr'] ?? 0;
        $konsisten = $hk['konsisten'] ?? false;
        ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-blue-50 rounded-lg p-3">
                <div class="text-sm text-gray-600">λ Maks (Lambda Max)</div>
                <div class="font-bold text-blue-700"><?= number_format($lambda_max, 4) ?></div>
                <div class="text-xs text-gray-500 mt-1">λmax = (Σ (a<sub>ij</sub> × w<sub>j</sub>) / w<sub>i</sub>) / n</div>
            </div>
            <div class="bg-blue-50 rounded-lg p-3">
                <div class="text-sm text-gray-600">CI (Consistency Index)</div>
                <div class="font-bold text-blue-700"><?= number_format($ci, 4) ?></div>
                <div class="text-xs text-gray-500">CI = (λmax - n) / (n - 1) = (<?= number_format($lambda_max, 4) ?> - <?= $n_kriteria ?>) / <?= $n_kriteria - 1 ?></div>
            </div>
            <div class="bg-blue-50 rounded-lg p-3">
                <div class="text-sm text-gray-600">RI (Random Index) untuk n = <?= $n_kriteria ?></div>
                <div class="font-bold text-blue-700"><?= number_format($ri, 4) ?></div>
            </div>
            <div class="bg-blue-50 rounded-lg p-3">
                <div class="text-sm text-gray-600">CR (Consistency Ratio)</div>
                <div class="font-bold <?= $konsisten ? 'text-green-600' : 'text-red-600' ?>"><?= number_format($cr, 4) ?></div>
                <div class="text-xs text-gray-500">CR = CI / RI = <?= number_format($ci, 4) ?> / <?= number_format($ri, 4) ?></div>
            </div>
        </div>
        <div class="mt-3 p-3 rounded-lg <?= $konsisten ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700' ?>">
            <i class="fas <?= $konsisten ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> mr-2"></i>
            <?php if($konsisten): ?>
                ✓ Rasio Konsistensi (CR) = <?= number_format($cr, 4) ?> ≤ 0.1 → Penilaian <strong>KONSISTEN</strong>, perhitungan valid.
            <?php else: ?>
                ✗ Rasio Konsistensi (CR) = <?= number_format($cr, 4) ?> > 0.1 → Penilaian <strong>TIDAK KONSISTEN</strong>, sebaiknya perbaiki perbandingan kriteria.
            <?php endif; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="p-4 bg-yellow-50 text-yellow-800 rounded-lg">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        Data hasil perhitungan kriteria tidak tersedia. Silakan hitung ulang AHP.
    </div>
    <?php endif; ?>
</div>


<!-- BAGIAN 2: PERBANDINGAN ALTERNATIF PER KRITERIA -->

<div class="step-box">
    <div class="step-title">
        <i class="fas fa-exchange-alt text-indigo-500 mr-2"></i>
        Step 2: Perbandingan Berpasangan Alternatif per Kriteria
    </div>
    
    <?php 
    $has_alternatif_data = false;
    foreach($hasil['kriterias'] as $k): 
        $id_k = $k['id_kriteria'];
        $nama_k = $k['nama_kriteria'];
        $ha = $hasil['hasil_alternatif'][$id_k] ?? null;
        if(!$ha) continue;
        $has_alternatif_data = true;
    ?>
    <div class="mb-6 border-t pt-4 first:border-t-0 first:pt-0">
        <h4 class="font-bold text-gray-800 mb-3">Kriteria: <?= htmlspecialchars($nama_k) ?></h4>
        
        <!-- Matriks Perbandingan Alternatif -->
        <div class="mb-3">
            <div class="text-sm text-gray-600 mb-2">Matriks Perbandingan Alternatif</div>
            <div class="overflow-x-auto">
                <table class="matrix-table">
                    <thead>
                        <tr>
                            <th></th>
                            <?php foreach($hasil['gunungs'] as $g): ?>
                                <th><?= htmlspecialchars($g['nama_gunung']) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($hasil['gunungs'] as $i => $g1): ?>
                        <tr>
                            <td class="font-bold bg-gray-50"><?= htmlspecialchars($g1['nama_gunung']) ?></td>
                            <?php foreach($hasil['gunungs'] as $j => $g2): ?>
                                <td><?= number_format($ha['matrix'][$i][$j] ?? 1, 3) ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Bobot Alternatif -->
        <div class="mb-3">
            <div class="text-sm text-gray-600 mb-2">Bobot Alternatif untuk Kriteria <?= htmlspecialchars($nama_k) ?></div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                <?php foreach($hasil['gunungs'] as $idx_g => $g): ?>
                <div class="bg-gray-50 rounded p-2 text-center">
                    <div class="text-xs text-gray-600"><?= htmlspecialchars($g['nama_gunung']) ?></div>
                    <div class="font-bold text-indigo-600"><?= number_format($ha['bobot'][$idx_g] ?? 0, 4) ?></div>
                    <div class="text-xs text-gray-500">(<?= number_format(($ha['bobot'][$idx_g] ?? 0) * 100, 2) ?>%)</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Uji Konsistensi Alternatif -->
        <div class="text-sm">
            <span class="text-gray-600">Uji Konsistensi:</span>
            <span class="ml-2">λmax = <?= number_format($ha['lambda_max'] ?? 0, 4) ?></span>
            <span class="ml-2">CI = <?= number_format($ha['ci'] ?? 0, 4) ?></span>
            <span class="ml-2">CR = <?= number_format($ha['cr'] ?? 0, 4) ?></span>
            <span class="ml-2 font-bold <?= ($ha['konsisten'] ?? false) ? 'text-green-600' : 'text-red-600' ?>">
                <?= ($ha['konsisten'] ?? false) ? '(Konsisten)' : '(Tidak Konsisten)' ?>
            </span>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php if(!$has_alternatif_data): ?>
    <div class="p-4 bg-yellow-50 text-yellow-800 rounded-lg">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        Data hasil perhitungan alternatif tidak tersedia.
    </div>
    <?php endif; ?>
</div>


<!-- BAGIAN 3: PERHITUNGAN NILAI AKHIR -->

<div class="step-box">
    <div class="step-title">
        <i class="fas fa-chart-line text-indigo-500 mr-2"></i>
        Step 3: Perhitungan Nilai Akhir Alternatif
    </div>
    
    <div class="mb-4">
        <h4 class="font-bold text-gray-700 mb-2">Rumus Nilai Akhir: V<sub>i</sub> = Σ (Bobot Alternatif<sub>ik</sub> × Bobot Kriteria<sub>k</sub>)</h4>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 border rounded-lg">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2">Kriteria</th>
                        <th class="px-3 py-2 text-center">Bobot Alternatif</th>
                        <th class="px-3 py-2 text-center">Bobot Kriteria</th>
                        <th class="px-3 py-2 text-center">Kontribusi</th>
                        <th class="px-3 py-2 text-center">Rumus</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($detail['details'] as $d): ?>
                    <tr class="border-t">
                        <td class="px-3 py-2 font-medium"><?= htmlspecialchars($d['kriteria']) ?></td>
                        <td class="px-3 py-2 text-center"><?= number_format($d['bobot_alternatif'], 4) ?></td>
                        <td class="px-3 py-2 text-center"><?= number_format($d['bobot_kriteria'], 4) ?></td>
                        <td class="px-3 py-2 text-center font-bold text-indigo-600"><?= number_format($d['kontribusi'], 4) ?></td>
                        <td class="px-3 py-2 text-center font-mono text-sm"><?= $d['rumus'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="3" class="px-3 py-2 text-right font-bold">Total Nilai Akhir (V<sub>i</sub>):</td>
                        <td class="px-3 py-2 text-center font-bold text-xl text-indigo-600 bg-indigo-50"><?= number_format($detail['total'], 4) ?></td>
                        <td class="px-3 py-2 text-center">Σ (Bobot Alternatif × Bobot Kriteria)</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    
    <!-- Matriks Bobot Alternatif Keseluruhan -->
    <div class="mt-4">
        <h4 class="font-bold text-gray-700 mb-2">Matriks Bobot Alternatif × Bobot Kriteria</h4>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 border rounded-lg">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2">Gunung</th>
                        <?php foreach($hasil['kriterias'] as $k): ?>
                            <th class="px-3 py-2 text-center"><?= htmlspecialchars($k['nama_kriteria']) ?></th>
                        <?php endforeach; ?>
                        <th class="px-3 py-2 text-center bg-indigo-50">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($hasil['gunungs'] as $g): 
                        $total = $hasil['nilai_akhir'][$g['id_gunung']] ?? 0;
                    ?>
                    <tr class="border-t <?= $g['id_gunung'] == $id_gunung ? 'bg-yellow-50' : '' ?>">
                        <td class="px-3 py-2 font-medium"><?= htmlspecialchars($g['nama_gunung']) ?></td>
                        <?php foreach($hasil['kriterias'] as $k): ?>
                            <td class="px-3 py-2 text-center">
                                <?php 
                                $bobot_alt = $hasil['matrix_bobot_alternatif'][$g['id_gunung']][$k['id_kriteria']] ?? 0;
                                echo number_format($bobot_alt, 4);
                                ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="px-3 py-2 text-center font-bold text-indigo-600 bg-indigo-50"><?= number_format($total, 4) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tombol Navigasi -->
<div class="mt-6 flex justify-between">
    <a href="ahp.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all">
        <i class="fas fa-arrow-left mr-2"></i> Kembali ke Hasil AHP
    </a>
    <div class="space-x-3">
        <a href="detail_gunung.php?id=<?= $id_gunung ?>" class="bg-teal-500 text-white px-4 py-2 rounded-lg hover:bg-teal-600 transition-all">
            <i class="fas fa-info-circle mr-2"></i> Lihat Detail Gunung
        </a>
        <a href="hasil.php" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white px-4 py-2 rounded-lg hover:opacity-90 transition-all">
            <i class="fas fa-chart-line mr-2"></i> Lihat Rekomendasi Akhir
        </a>
    </div>
</div>

<?php include __DIR__ . '/../../views/footer.php'; ?>