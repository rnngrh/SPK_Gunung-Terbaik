<?php
session_start();
require_once __DIR__.'/../../config/database.php';

// CEK: Jika bukan user, redirect
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pendaki') {
    header('Location: ../auth/login.php');
    exit;
}


$res = $conn->query('
    SELECT h.*, g.nama_gunung, g.lokasi, g.foto
    FROM hasil_perhitungan h 
    JOIN gunung g ON h.id_gunung=g.id_gunung 
    ORDER BY peringkat_saw ASC, peringkat_ahp ASC
');

include __DIR__ . '/../../views/header_user.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Peringkat Rekomendasi Gunung</h1>
    <p class="text-gray-600">Rekomendasi berdasarkan perhitungan SAW dan AHP untuk pendaki pemula.</p>
</div>

<table class="w-full mt-4">
    <thead>
        <tr class="bg-gradient-to-r from-pink-100 to-teal-100">
            <th class="p-3 text-left">No.</th>
            <th class="p-3 text-left">Gunung</th>
            <th class="p-3 text-left">Nilai SAW</th>
            <th class="p-3 text-left">Peringkat SAW</th>
            <th class="p-3 text-left">Nilai AHP</th>
            <th class="p-3 text-left">Peringkat AHP</th>
            <th class="p-3 text-left">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $rank = 1;
        while($r = $res->fetch_assoc()): 
            $is_consistent = ($r['peringkat_saw'] == $r['peringkat_ahp']);
        ?>
        <tr class="border-b hover:bg-gray-50">
            <td class="p-3">
                <?php if($rank <= 3): ?>
                <div class="w-8 h-8 rounded-full <?= $rank==1?'bg-yellow-100 text-yellow-800':($rank==2?'bg-gray-100 text-gray-800':'bg-orange-100 text-orange-800') ?> flex items-center justify-center font-bold">
                    <?= $rank ?>
                </div>
                <?php else: ?>
                <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center font-medium">
                    <?= $rank ?>
                </div>
                <?php endif; ?>
            </td>
            <td class="p-3">
                <a href="detail_gunung.php?id=<?= $r['id_gunung'] ?>" class="flex items-center hover:text-teal-700">
                    <div class="w-10 h-10 rounded-lg overflow-hidden mr-3 flex-shrink-0">
                  <img src="<?= htmlspecialchars($r['foto']) ?>" 
                      alt="<?= htmlspecialchars($r['nama_gunung']) ?>" 
                      class="w-full h-full object-cover" ?>
                </div>
                    <div>
                        <div class="font-medium"><?= htmlspecialchars($r['nama_gunung']) ?></div>
                    </div>
                </a>
            </td>
            <td class="p-3"><?= $r['nilai_saw'] ? number_format($r['nilai_saw'], 3) : '-' ?></td>
            <td class="p-3">
                <?php if($r['peringkat_saw']): ?>
                <span class="px-3 py-1 rounded-full text-sm <?= $r['peringkat_saw']==1?'bg-yellow-100 text-yellow-800':'bg-indigo-100 text-indigo-800' ?>">
                    #<?= $r['peringkat_saw'] ?>
                </span>
                <?php else: ?>
                <span class="text-gray-400">-</span>
                <?php endif; ?>
            </td>
            <td class="p-3"><?= $r['nilai_ahp'] ? number_format($r['nilai_ahp'], 3) : '-' ?></td>
            <td class="p-3">
                <?php if($r['peringkat_ahp']): ?>
                <span class="px-3 py-1 rounded-full text-sm <?= $r['peringkat_ahp']==1?'bg-indigo-100 text-indigo-800':'bg-yellow-100 text-yellow-800' ?>">
                    #<?= $r['peringkat_ahp'] ?>
                </span>
                <?php else: ?>
                <span class="text-gray-400">-</span>
                <?php endif; ?>
            </td>
            <td class="p-3">
                <?php if($r['peringkat_saw'] && $r['peringkat_ahp']): ?>
                <span class="px-3 py-1 rounded-full text-sm <?= $is_consistent?'bg-teal-100 text-teal-800':'bg-pink-100 text-pink-800' ?>">
                    <?= $is_consistent ? '✓ Konsisten' : '✗ Berbeda' ?>
                </span>
                <?php else: ?>
                <span class="text-gray-400">-</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php $rank++; endwhile; ?>
    </tbody>
</table>

