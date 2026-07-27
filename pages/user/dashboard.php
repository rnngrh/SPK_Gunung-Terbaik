<?php
session_start();
require_once __DIR__.'/../../config/database.php';

// Redirect jika belum login
if(!isset($_SESSION['login']) || $_SESSION['login'] !== true){
    header('Location: ../auth/login.php');
    exit;
}

// Cek role
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'pendaki'){
    session_destroy();
    header('Location: ../auth/login.php');
    exit;
}

// Ambil data user
$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id_user = $user_id")->fetch_assoc();

// Ambil top 3 ranking SAW
$top_saw = $conn->query("
    SELECT h.*, g.nama_gunung, g.lokasi, g.foto, g.ketinggian_m, g.deskripsi
    FROM hasil_perhitungan h
    JOIN gunung g ON h.id_gunung = g.id_gunung
    WHERE h.nilai_saw IS NOT NULL
    ORDER BY h.peringkat_saw ASC
    LIMIT 3
")->fetch_all(MYSQLI_ASSOC);

// Ambil top 3 ranking AHP
$top_ahp = $conn->query("
    SELECT h.*, g.nama_gunung, g.lokasi, g.foto, g.ketinggian_m, g.deskripsi
    FROM hasil_perhitungan h
    JOIN gunung g ON h.id_gunung = g.id_gunung
    WHERE h.nilai_ahp IS NOT NULL
    ORDER BY h.peringkat_ahp ASC
    LIMIT 3
")->fetch_all(MYSQLI_ASSOC);

// Cek apakah ada data rekomendasi yang konsisten (sama di SAW dan AHP)
$recommendations = [];
$consistent_recommendations = 0;

if(!empty($top_saw) && !empty($top_ahp)) {
    foreach($top_saw as $saw) {
        foreach($top_ahp as $ahp) {
            if($saw['id_gunung'] == $ahp['id_gunung']) {
                $consistent_recommendations++;
                break;
            }
        }
    }
}

// Ambil total gunung
$total_gunung = $conn->query("SELECT COUNT(*) as total FROM gunung")->fetch_assoc()['total'];

include __DIR__ . '/../../views/header_user.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Selamat Datang, <?= htmlspecialchars($user['nama_lengkap'] ?: $user['username']) ?>!</h1>
    <p class="text-gray-600">Temukan gunung terbaik untuk pendaki pemula</p>
</div>

<!-- Quick Stats -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="card-hover bg-gradient-to-br from-pink-50 to-white p-6 rounded-xl shadow-sm border border-pink-100">
        <div class="flex items-center">
            <div class="w-12 h-12 rounded-lg bg-pink-100 flex items-center justify-center mr-4">
                <i class="fas fa-mountain text-2xl text-pink-600"></i>
            </div>
            <div>
                <p class="text-gray-500 text-sm">Total Gunung</p>
                <p class="text-3xl font-bold text-gray-800"><?= $total_gunung ?></p>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-pink-100">
            <a href="ranking.php" class="text-pink-600 hover:text-pink-800 text-sm font-medium flex items-center">
                Lihat Semua <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>
    
    <div class="card-hover bg-gradient-to-br from-indigo-50 to-white p-6 rounded-xl shadow-sm border border-indigo-100">
        <div class="flex items-center">
            <div class="w-12 h-12 rounded-lg bg-indigo-100 flex items-center justify-center mr-4">
                <i class="fas fa-calculator text-2xl text-indigo-600"></i>
            </div>
            <div>
                <p class="text-gray-500 text-sm">Rekomendasi SAW</p>
                <p class="text-3xl font-bold text-gray-800"><?= count($top_saw) ?></p>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-indigo-100">
            <a href="ranking.php?sort=saw" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium flex items-center">
                Lihat SAW <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>
    
    <div class="card-hover bg-gradient-to-br from-yellow-50 to-white p-6 rounded-xl shadow-sm border border-yellow-100">
        <div class="flex items-center">
            <div class="w-12 h-12 rounded-lg bg-yellow-100 flex items-center justify-center mr-4">
                <i class="fas fa-chart-bar text-2xl text-yellow-600"></i>
            </div>
            <div>
                <p class="text-gray-500 text-sm">Rekomendasi AHP</p>
                <p class="text-3xl font-bold text-gray-800"><?= count($top_ahp) ?></p>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-yellow-100">
            <a href="ranking.php?sort=ahp" class="text-yellow-600 hover:text-yellow-800 text-sm font-medium flex items-center">
                Lihat AHP <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>
</div>

<!-- Top Recommendations SAW -->
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 mb-8">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-gray-800 flex items-center">
            <i class="fas fa-calculator text-indigo-500 mr-3"></i>
            Top 3 Rekomendasi SAW (Simple Additive Weighting)
        </h3>
        <div class="flex items-center space-x-2">
            <a href="ranking.php?sort=saw" class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">
                Lihat semua <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
    </div>
    
    <?php if(!empty($top_saw)): ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach($top_saw as $index => $gunung): 
            $colors = ['bg-gradient-to-br from-indigo-50 to-indigo-100', 
                      'bg-gradient-to-br from-blue-50 to-blue-100',
                      'bg-gradient-to-br from-purple-50 to-purple-100'];
            $border_colors = ['border-indigo-200', 'border-blue-200', 'border-purple-200'];
            $badge_colors = ['bg-indigo-500', 'bg-blue-500', 'bg-purple-500'];
        ?>
        <div class="card-hover <?= $colors[$index] ?> rounded-xl p-5 border <?= $border_colors[$index] ?>">
            <div class="flex items-start mb-4">
                <div class="flex-shrink-0">
                    <div class="w-10 h-10 rounded-lg <?= $badge_colors[$index] ?> flex items-center justify-center text-white font-bold">
                        #<?= $gunung['peringkat_saw'] ?>
                    </div>
                </div>
                <div class="ml-4 flex-1">
                    <h4 class="font-bold text-gray-800 text-lg"><?= htmlspecialchars($gunung['nama_gunung']) ?></h4>
                    <p class="text-sm text-gray-600"><?= htmlspecialchars($gunung['lokasi']) ?></p>
                </div>
            </div>
            
            <div class="mb-4">
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-600">Skor SAW:</span>
                    <span class="font-bold"><?= number_format($gunung['nilai_saw'], 3) ?></span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-indigo-500 h-2 rounded-full" style="width: <?= min(100, $gunung['nilai_saw'] * 20) ?>%"></div>
                </div>
            </div>
            
            <?php if($gunung['nilai_ahp']): ?>
            <div class="mb-4">
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-600">Skor AHP:</span>
                    <span class="font-bold"><?= number_format($gunung['nilai_ahp'], 3) ?></span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-yellow-500 h-2 rounded-full" style="width: <?= min(100, $gunung['nilai_ahp'] * 20) ?>%"></div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="flex justify-between items-center">
                <div class="text-sm">
                    <i class="fas fa-mountain text-gray-400 mr-1"></i>
                    <span class="text-gray-700"><?= number_format($gunung['ketinggian_m']) ?> m</span>
                </div>
                <a href="detail_gunung.php?id=<?= $gunung['id_gunung'] ?>" 
                   class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">
                    Detail <i class="fas fa-chevron-right ml-1"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-8">
        <div class="w-16 h-16 rounded-full bg-gradient-to-r from-indigo-50 to-blue-50 flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-calculator text-3xl text-gray-400"></i>
        </div>
        <p class="text-gray-700">Belum ada data rekomendasi SAW</p>
        <p class="text-gray-500 text-sm">Admin perlu menghitung SAW terlebih dahulu</p>

    </div>
    <?php endif; ?>
</div>

<!-- Top Recommendations AHP -->
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 mb-8">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-gray-800 flex items-center">
            <i class="fas fa-chart-bar text-yellow-500 mr-3"></i>
            Top 3 Rekomendasi AHP (Analytic Hierarchy Process)
        </h3>
        <div class="flex items-center space-x-2">
            <a href="ranking.php?sort=ahp" class="text-yellow-600 hover:text-yellow-800 text-sm font-medium">
                Lihat semua <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
    </div>
    
    <?php if(!empty($top_ahp)): ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach($top_ahp as $index => $gunung): 
            $colors = ['bg-gradient-to-br from-yellow-50 to-yellow-100', 
                      'bg-gradient-to-br from-orange-50 to-orange-100',
                      'bg-gradient-to-br from-amber-50 to-amber-100'];
            $border_colors = ['border-yellow-200', 'border-orange-200', 'border-amber-200'];
            $badge_colors = ['bg-yellow-500', 'bg-orange-500', 'bg-amber-500'];
        ?>
        <div class="card-hover <?= $colors[$index] ?> rounded-xl p-5 border <?= $border_colors[$index] ?>">
            <div class="flex items-start mb-4">
                <div class="flex-shrink-0">
                    <div class="w-10 h-10 rounded-lg <?= $badge_colors[$index] ?> flex items-center justify-center text-white font-bold">
                        #<?= $gunung['peringkat_ahp'] ?>
                    </div>
                </div>
                <div class="ml-4 flex-1">
                    <h4 class="font-bold text-gray-800 text-lg"><?= htmlspecialchars($gunung['nama_gunung']) ?></h4>
                    <p class="text-sm text-gray-600"><?= htmlspecialchars($gunung['lokasi']) ?></p>
                </div>
            </div>
            
            <div class="mb-4">
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-600">Skor AHP:</span>
                    <span class="font-bold"><?= number_format($gunung['nilai_ahp'], 3) ?></span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-yellow-500 h-2 rounded-full" style="width: <?= min(100, $gunung['nilai_ahp'] * 20) ?>%"></div>
                </div>
            </div>
            
            <?php if($gunung['nilai_saw']): ?>
            <div class="mb-4">
                <div class="flex justify-between text-sm mb-1">
                    <span class="text-gray-600">Skor SAW:</span>
                    <span class="font-bold"><?= number_format($gunung['nilai_saw'], 3) ?></span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-indigo-500 h-2 rounded-full" style="width: <?= min(100, $gunung['nilai_saw'] * 20) ?>%"></div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="flex justify-between items-center">
                <div class="text-sm">
                    <i class="fas fa-mountain text-gray-400 mr-1"></i>
                    <span class="text-gray-700"><?= number_format($gunung['ketinggian_m']) ?> m</span>
                </div>
                <a href="detail_gunung.php?id=<?= $gunung['id_gunung'] ?>" 
                   class="text-yellow-600 hover:text-yellow-800 text-sm font-medium">
                    Detail <i class="fas fa-chevron-right ml-1"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-8">
        <div class="w-16 h-16 rounded-full bg-gradient-to-r from-yellow-50 to-orange-50 flex items-center justify-center mx-auto mb-4">
            <i class="fas fa-chart-bar text-3xl text-gray-400"></i>
        </div>
        <p class="text-gray-700">Belum ada data rekomendasi AHP</p>
        <p class="text-gray-500 text-sm">Admin perlu menghitung AHP terlebih dahulu</p>
        
    </div>
    <?php endif; ?>
</div>

<!-- Comparison & Best Recommendation -->
<?php if(!empty($top_saw) && !empty($top_ahp)): ?>
<div class="bg-gradient-to-r from-teal-50 to-white rounded-xl shadow-sm border border-teal-200 p-6 mb-8">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-gray-800 flex items-center">
            <i class="fas fa-star text-teal-500 mr-3"></i>
            Rekomendasi Terbaik
        </h3>
        
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Best SAW Recommendation -->
        <div class="bg-white rounded-lg p-5 border border-indigo-200">
            <div class="flex items-center mb-4">
                <div class="w-12 h-12 rounded-lg bg-indigo-100 flex items-center justify-center mr-4">
                    <i class="fas fa-crown text-indigo-600 text-xl"></i>
                </div>
                <div>
                    <h4 class="font-bold text-gray-800">#1 Rekomendasi SAW</h4>
                    <p class="text-sm text-gray-600">Metode Simple Additive Weighting</p>
                </div>
            </div>
            
            <?php if(isset($top_saw[0])): 
                $best_saw = $top_saw[0];
            ?>
            <div class="space-y-3">
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center mr-3">
                        <i class="fas fa-mountain text-indigo-500"></i>
                    </div>
                    <div class="flex-1">
                        <h5 class="font-bold text-lg text-gray-800"><?= htmlspecialchars($best_saw['nama_gunung']) ?></h5>
                        <p class="text-sm text-gray-600"><?= htmlspecialchars($best_saw['lokasi']) ?></p>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-3">
                    <div class="text-center">
                        <p class="text-sm text-gray-600">Skor SAW</p>
                        <p class="text-xl font-bold text-indigo-600"><?= number_format($best_saw['nilai_saw'], 3) ?></p>
                    </div>
                    <div class="text-center">
                        <p class="text-sm text-gray-600">Peringkat</p>
                        <p class="text-xl font-bold text-gray-800">#<?= $best_saw['peringkat_saw'] ?></p>
                    </div>
                </div>
                
                <a href="detail_gunung.php?id=<?= $best_saw['id_gunung'] ?>" 
                   class="block w-full bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-center py-2 rounded-lg font-medium">
                    Lihat Detail Gunung
                </a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Best AHP Recommendation -->
        <div class="bg-white rounded-lg p-5 border border-yellow-200">
            <div class="flex items-center mb-4">
                <div class="w-12 h-12 rounded-lg bg-yellow-100 flex items-center justify-center mr-4">
                    <i class="fas fa-award text-yellow-600 text-xl"></i>
                </div>
                <div>
                    <h4 class="font-bold text-gray-800">#1 Rekomendasi AHP</h4>
                    <p class="text-sm text-gray-600">Metode Analytic Hierarchy Process</p>
                </div>
            </div>
            
            <?php if(isset($top_ahp[0])): 
                $best_ahp = $top_ahp[0];
            ?>
            <div class="space-y-3">
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-lg bg-yellow-50 flex items-center justify-center mr-3">
                        <i class="fas fa-mountain text-yellow-500"></i>
                    </div>
                    <div class="flex-1">
                        <h5 class="font-bold text-lg text-gray-800"><?= htmlspecialchars($best_ahp['nama_gunung']) ?></h5>
                        <p class="text-sm text-gray-600"><?= htmlspecialchars($best_ahp['lokasi']) ?></p>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-3">
                    <div class="text-center">
                        <p class="text-sm text-gray-600">Skor AHP</p>
                        <p class="text-xl font-bold text-yellow-600"><?= number_format($best_ahp['nilai_ahp'], 3) ?></p>
                    </div>
                    <div class="text-center">
                        <p class="text-sm text-gray-600">Peringkat</p>
                        <p class="text-xl font-bold text-gray-800">#<?= $best_ahp['peringkat_ahp'] ?></p>
                    </div>
                </div>
                
                <a href="detail_gunung.php?id=<?= $best_ahp['id_gunung'] ?>" 
                   class="block w-full bg-yellow-50 hover:bg-yellow-100 text-yellow-700 text-center py-2 rounded-lg font-medium">
                    Lihat Detail Gunung
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Comparison Result -->
    <?php if(isset($top_saw[0]) && isset($top_ahp[0])): 
        $is_same_recommendation = ($top_saw[0]['id_gunung'] == $top_ahp[0]['id_gunung']);
    ?>
    <div class="mt-6 p-5 rounded-lg <?= $is_same_recommendation ? 'bg-green-50 border border-green-200' : 'bg-orange-50 border border-orange-200' ?>">
        <div class="flex items-center">
            <div class="w-12 h-12 rounded-lg <?= $is_same_recommendation ? 'bg-green-100' : 'bg-orange-100' ?> flex items-center justify-center mr-4">
                <i class="fas <?= $is_same_recommendation ? 'fa-check-circle text-green-600' : 'fa-balance-scale text-orange-600' ?> text-xl"></i>
            </div>
            <div class="flex-1">
                <h4 class="font-bold <?= $is_same_recommendation ? 'text-green-800' : 'text-orange-800' ?>">
                    <?= $is_same_recommendation ? 'Rekomendasi Konsisten!' : 'Rekomendasi Berbeda' ?>
                </h4>
                <p class="text-sm <?= $is_same_recommendation ? 'text-green-700' : 'text-orange-700' ?>">
                    <?php if($is_same_recommendation): ?>
                        Kedua metode (SAW dan AHP) merekomendasikan gunung yang sama: 
                        <strong><?= htmlspecialchars($top_saw[0]['nama_gunung']) ?></strong>
                    <?php else: ?>
                        SAW merekomendasikan <strong><?= htmlspecialchars($top_saw[0]['nama_gunung']) ?></strong>, 
                        sedangkan AHP merekomendasikan <strong><?= htmlspecialchars($top_ahp[0]['nama_gunung']) ?></strong>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        
        <?php if(!$is_same_recommendation): ?>
        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <a href="detail_gunung.php?id=<?= $top_saw[0]['id_gunung'] ?>" 
               class="p-3 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 rounded-lg flex items-center justify-between">
                <span><?= htmlspecialchars($top_saw[0]['nama_gunung']) ?></span>
                <span class="text-sm">Rekomendasi SAW</span>
            </a>
            <a href="detail_gunung.php?id=<?= $top_ahp[0]['id_gunung'] ?>" 
               class="p-3 bg-yellow-50 hover:bg-yellow-100 text-yellow-800 rounded-lg flex items-center justify-between">
                <span><?= htmlspecialchars($top_ahp[0]['nama_gunung']) ?></span>
                <span class="text-sm">Rekomendasi AHP</span>
            </a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
