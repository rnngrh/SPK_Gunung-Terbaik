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
    header("Location: saw.php");
    exit;
}

// Ambil data hasil perhitungan dari session
$hasil = $_SESSION['saw_hasil'] ?? null;

if(!$hasil || !isset($hasil['step_by_step'][$id_gunung])) {
    $_SESSION['saw_error'] = "Data detail perhitungan tidak ditemukan. Silakan hitung ulang SAW.";
    header("Location: saw.php");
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

include __DIR__ . '/../../views/header_admin.php';
?>

<style>
.detail-table td, .detail-table th {
    padding: 12px;
    vertical-align: middle;
}
.rumus-box {
    background: #f1f5f9;
    border-left: 4px solid #ec4899;
    padding: 12px 16px;
    font-family: 'Courier New', monospace;
    font-size: 13px;
}
</style>

<div class="mb-6">
    <div class="flex items-center">
        <a href="saw.php" class="text-pink-600 hover:text-pink-800 mr-4">
            <i class="fas fa-arrow-left text-xl"></i>
        </a>
        <h1 class="text-2xl font-bold text-gray-800">Detail Perhitungan SAW</h1>
    </div>
</div>

<!-- Info Gunung -->
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 mb-6">
    <div class="flex items-center">
        <?php if(!empty($gunung['foto'])): ?>
        <img src="<?= htmlspecialchars($gunung['foto']) ?>" class="w-20 h-20 rounded-xl object-cover mr-5 border" onerror="this.src='https://via.placeholder.com/80?text=Gunung'">
        <?php else: ?>
        <div class="w-20 h-20 rounded-xl bg-gradient-to-r from-pink-100 to-teal-100 flex items-center justify-center mr-5">
            <i class="fas fa-mountain text-3xl text-pink-500"></i>
        </div>
        <?php endif; ?>
        <div>
            <h2 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($detail['nama']) ?></h2>
            <p class="text-gray-600"><i class="fas fa-map-marker-alt mr-1"></i> <?= htmlspecialchars($gunung['lokasi'] ?? '-') ?></p>
            <div class="mt-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-pink-100 text-pink-800">
                    <i class="fas fa-chart-line mr-1"></i> Nilai Akhir: <?= number_format($detail['total'], 4) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Rumus SAW -->
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 mb-6">
    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
        <i class="fas fa-calculator text-pink-500 mr-2"></i>
        Rumus Metode SAW
    </h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rumus-box">
            <div class="font-bold text-gray-700 mb-2">1. Normalisasi Matriks (R<sub>ij</sub>)</div>
            <div class="text-sm">
                <div>Benefit: R<sub>ij</sub> = X<sub>ij</sub> / Max(X<sub>ij</sub>)</div>
                <div class="mt-1">Cost: R<sub>ij</sub> = Min(X<sub>ij</sub>) / X<sub>ij</sub></div>
            </div>
        </div>
        <div class="rumus-box">
            <div class="font-bold text-gray-700 mb-2">2. Nilai Preferensi (V<sub>i</sub>)</div>
            <div class="text-sm">
                V<sub>i</sub> = Σ (R<sub>ij</sub> × W<sub>j</sub>)
            </div>
            <div class="text-xs text-gray-500 mt-2">W<sub>j</sub> = Bobot kriteria ke-j</div>
        </div>
    </div>
</div>

<!-- Tabel Detail Perhitungan -->
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6">
    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
        <i class="fas fa-table-list text-teal-500 mr-2"></i>
        Proses Perhitungan Step by Step
    </h3>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 border rounded-lg detail-table">
            <thead class="bg-gradient-to-r from-pink-50 to-teal-50">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-bold">Kriteria</th>
                    <th class="px-4 py-3 text-center text-sm font-bold">Tipe</th>
                    <th class="px-4 py-3 text-center text-sm font-bold">Nilai Awal (X<sub>ij</sub>)</th>
                    <th class="px-4 py-3 text-center text-sm font-bold">Max / Min</th>
                    <th class="px-4 py-3 text-center text-sm font-bold">Rumus Normalisasi</th>
                    <th class="px-4 py-3 text-center text-sm font-bold">R<sub>ij</sub></th>
                    <th class="px-4 py-3 text-center text-sm font-bold">Bobot (W<sub>j</sub>)</th>
                    <th class="px-4 py-3 text-center text-sm font-bold">Kontribusi</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach($detail['details'] as $d): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium"><?= htmlspecialchars($d['kriteria']) ?></td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-1 rounded-full text-xs font-medium <?= $d['tipe'] == 'benefit' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                <?= strtoupper($d['tipe']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center font-mono"><?= number_format($d['nilai_awal'], 2) ?></td>
                        <td class="px-4 py-3 text-center font-mono">
                            <?php if($d['tipe'] == 'benefit'): ?>
                                Max: <?= number_format($d['max'], 2) ?>
                            <?php else: ?>
                                Min: <?= number_format($d['min'], 2) ?>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center font-mono text-sm">
                            <?php if($d['tipe'] == 'benefit'): ?>
                                <?= number_format($d['nilai_awal'], 2) ?> / <?= number_format($d['max'], 2) ?>
                            <?php else: ?>
                                <?= number_format($d['min'], 2) ?> / <?= number_format($d['nilai_awal'], 2) ?>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center font-bold text-pink-600"><?= number_format($d['normalisasi'], 4) ?></td>
                        <td class="px-4 py-3 text-center"><?= number_format($d['bobot'], 3) ?></td>
                        <td class="px-4 py-3 text-center font-bold text-teal-600"><?= number_format($d['kontribusi'], 4) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="7" class="px-4 py-3 text-right font-bold text-gray-700">Total Nilai Akhir (V<sub>i</sub>):</td>
                        <td class="px-4 py-3 text-center font-bold text-xl text-pink-600 bg-pink-50"><?= number_format($detail['total'], 4) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <!-- Tombol Navigasi -->
        <div class="mt-6 pt-6 border-t flex justify-between">
            <a href="saw.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Hasil SAW
            </a>
            <div class="space-x-3">
                <a href="detail_gunung.php?id=<?= $id_gunung ?>" class="bg-teal-500 text-white px-4 py-2 rounded-lg hover:bg-teal-600 transition-all">
                    <i class="fas fa-info-circle mr-2"></i> Lihat Detail Gunung
                </a>
                <a href="hasil.php" class="bg-gradient-to-r from-pink-500 to-teal-500 text-white px-4 py-2 rounded-lg hover:opacity-90 transition-all">
                    <i class="fas fa-chart-line mr-2"></i> Lihat Rekomendasi Akhir
                </a>
            </div>
        </div>
    </div>

<?php include __DIR__ . '/../../views/footer.php'; ?>