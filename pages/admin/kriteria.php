<?php
session_start(); 
require_once __DIR__.'/../../config/database.php';

$edit_id = null;
$edit_data = null;

if (!isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  $nama = $conn->real_escape_string($_POST['nama']);
  $tipe = $conn->real_escape_string($_POST['tipe']);
  
  // EDIT MODE
  if(isset($_POST['edit_id']) && is_numeric($_POST['edit_id'])){
    $edit_id = (int)$_POST['edit_id'];
    
    $conn->query("
        UPDATE kriteria 
        SET nama_kriteria = '$nama',
            tipe_kriteria = '$tipe'
        WHERE id_kriteria = $edit_id
    ");
    
    $_SESSION['success'] = "Kriteria berhasil diperbarui!";
    header('Location: kriteria.php'); 
    exit;
  }

  else if(isset($_POST['add'])){
    $conn->query("
        INSERT INTO kriteria (nama_kriteria, tipe_kriteria) 
        VALUES ('$nama', '$tipe')
    ");
    
    $_SESSION['success'] = "Kriteria berhasil ditambahkan!";
    header('Location: kriteria.php'); 
    exit;
  }
}


if(isset($_GET['del'])){ 
  $id = (int)$_GET['del']; 
  $conn->query("DELETE FROM kriteria WHERE id_kriteria=$id"); 
  $_SESSION['success'] = "Kriteria berhasil dihapus!";
  header('Location: kriteria.php'); 
  exit; 
}


if(isset($_GET['edit'])){ 
  $edit_id = (int)$_GET['edit']; 
  $result = $conn->query("SELECT * FROM kriteria WHERE id_kriteria=$edit_id");
  if($result->num_rows > 0){
    $edit_data = $result->fetch_assoc();
  } else {
    $_SESSION['error'] = "Data kriteria tidak ditemukan!";
    header('Location: kriteria.php'); 
    exit;
  }
}

if(isset($_GET['cancel'])){
  header('Location: kriteria.php'); 
  exit;
}

include __DIR__ . '/../../views/header_admin.php';
$rows = $conn->query('SELECT * FROM kriteria ORDER BY id_kriteria ASC');

// Ambil total bobot SAW dan AHP untuk ditampilkan
$total_saw = $conn->query("SELECT SUM(bobot_saw) as total FROM kriteria")->fetch_assoc()['total'] ?? 0;
$total_ahp = $conn->query("SELECT SUM(bobot_ahp) as total FROM kriteria")->fetch_assoc()['total'] ?? 0;
$saw_valid = abs($total_saw - 1) < 0.001;
$ahp_valid = abs($total_ahp - 1) < 0.001;
?>

<div class="mb-8">
  <h1 class="text-3xl font-bold text-gray-800 mb-2">Data Kriteria</h1>
  <p class="text-gray-600">Kelola kriteria penilaian untuk sistem rekomendasi SAW dan AHP.</p>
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

<!-- Form Tambah/Edit Kriteria  -->
<div class="card-hover bg-white rounded-xl shadow-sm border border-cream-200 p-6 mb-8">
  <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
    <i class="fas <?= $edit_id ? 'fa-edit text-blue-500' : 'fa-plus-circle text-teal-500' ?> mr-3"></i>
    <?= $edit_id ? 'Edit Kriteria' : 'Tambah Kriteria Baru' ?>
  </h3>
  
  <form method="post" class="space-y-6">
    <?php if($edit_id): ?>
      <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
    <?php endif; ?>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          Nama Kriteria <span class="text-red-500">*</span>
        </label>
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-tag text-gray-400"></i>
          </div>
          <input name="nama" placeholder="Contoh: Tingkat Kesulitan" required 
                 value="<?= $edit_data ? htmlspecialchars($edit_data['nama_kriteria']) : '' ?>"
                 class="pl-10 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent">
        </div>
      </div>
      
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          Tipe Kriteria <span class="text-red-500">*</span>
        </label>
        <div class="relative">
          <select name="tipe" required 
                  class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent appearance-none">
            <option value="benefit" <?= ($edit_data && $edit_data['tipe_kriteria'] == 'benefit') ? 'selected' : '' ?>>Benefit (Semakin tinggi semakin baik)</option>
            <option value="cost" <?= ($edit_data && $edit_data['tipe_kriteria'] == 'cost') ? 'selected' : '' ?>>Cost (Semakin rendah semakin baik)</option>
          </select>
          <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
            <i class="fas fa-chevron-down text-gray-400"></i>
          </div>
        </div>
      </div>
    </div>
    
    <div class="pt-4 flex space-x-4">
      <?php if($edit_id): ?>
        <button type="submit" 
                class="bg-gradient-to-r from-blue-500 to-blue-600 hover:opacity-90 text-white font-medium py-3 px-6 rounded-lg shadow-md transition-all flex items-center">
          <i class="fas fa-save mr-2"></i>
          Simpan Perubahan
        </button>
        
        <a href="?cancel" 
           class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-3 px-6 rounded-lg transition-all flex items-center">
          <i class="fas fa-times mr-2"></i>
          Batal Edit
        </a>
      <?php else: ?>
        <button name="add" type="submit" 
                class="bg-gradient-to-r from-teal-500 to-teal-600 hover:opacity-90 text-white font-medium py-3 px-6 rounded-lg shadow-md transition-all flex items-center">
          <i class="fas fa-plus mr-2"></i>
          Tambah Kriteria
        </button>
        
        <a href="kriteria.php" 
           class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-medium py-3 px-6 rounded-lg transition-all flex items-center">
          <i class="fas fa-redo mr-2"></i>
          Reset Form
        </a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Daftar Kriteria -->
<div class="card-hover bg-white rounded-xl shadow-sm border border-cream-200 p-6">
  <div class="flex justify-between items-center mb-6">
    <h3 class="text-xl font-bold text-gray-800 flex items-center">
      <i class="fas fa-list-check text-pink-500 mr-3"></i>
      Daftar Kriteria
    </h3>
    <span class="px-3 py-1 bg-pink-100 text-pink-800 rounded-full text-sm font-medium">
      <?= $rows->num_rows ?> Kriteria
    </span>
  </div>
  
  <?php if($rows->num_rows > 0): ?>
    <!-- Table View -->
    <div class="overflow-x-auto rounded-lg border border-gray-200">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gradient-to-r from-pink-50 to-teal-50">
          退休
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">ID</th>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Nama Kriteria</th>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Tipe</th>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Bobot SAW</th>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Bobot AHP</th>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Aksi</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <?php 
          $rows->data_seek(0);
          while($r = $rows->fetch_assoc()): 
            $is_benefit = $r['tipe_kriteria'] == 'benefit';
            $is_editing = ($edit_id == $r['id_kriteria']);
          ?>
          <tr class="hover:bg-gray-50 transition-colors <?= $is_editing ? 'bg-blue-50' : '' ?>">
            <td class="px-6 py-4 whitespace-nowrap">
              <span class="font-mono text-gray-600">#<?= $r['id_kriteria'] ?></span>
              <?php if($is_editing): ?>
                <span class="ml-2 px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded">Sedang diedit</span>
              <?php endif; ?>
            </td>
            <td class="px-6 py-4">
              <div class="font-medium text-gray-900"><?= htmlspecialchars($r['nama_kriteria']) ?></div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span class="px-3 py-1 rounded-full text-xs font-medium <?= $is_benefit ? 'bg-teal-100 text-teal-800' : 'bg-pink-100 text-pink-800' ?>">
                <?= $is_benefit ? 'Benefit' : 'Cost' ?>
              </span>
            </td>
            <td class="px-6 py-4">
              <div class="flex items-center">
                <div class="w-32 bg-gray-200 rounded-full h-2.5 mr-3">
                  <div class="bg-yellow-500 h-2.5 rounded-full" style="width: <?= min(100, ($r['bobot_saw'] ?? 0) * 100) ?>%"></div>
                </div>
                <span class="font-bold text-gray-800"><?= number_format($r['bobot_saw'] ?? 0, 3) ?></span>
                <span class="text-sm text-gray-500 ml-1">(<?= number_format(($r['bobot_saw'] ?? 0) * 100, 1) ?>%)</span>
              </div>
            </td>
            <td class="px-6 py-4">
              <div class="flex items-center">
                <div class="w-32 bg-gray-200 rounded-full h-2.5 mr-3">
                  <div class="bg-indigo-500 h-2.5 rounded-full" style="width: <?= min(100, ($r['bobot_ahp'] ?? 0) * 100) ?>%"></div>
                </div>
                <span class="font-bold text-gray-800"><?= number_format($r['bobot_ahp'] ?? 0, 3) ?></span>
                <span class="text-sm text-gray-500 ml-1">(<?= number_format(($r['bobot_ahp'] ?? 0) * 100, 1) ?>%)</span>
              </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="flex space-x-3">
                <a href="?edit=<?= $r['id_kriteria'] ?>" 
                   class="text-blue-600 hover:text-blue-800 font-medium flex items-center"
                   title="Edit kriteria">
                  <i class="fas fa-edit mr-1"></i> Edit
                </a>
                <span class="text-gray-300">|</span>
                <a href="?del=<?= $r['id_kriteria'] ?>" 
                   onclick="return confirm('Yakin menghapus kriteria \'<?= addslashes($r['nama_kriteria']) ?>\'?')"
                   class="text-red-600 hover:text-red-800 font-medium flex items-center"
                   title="Hapus kriteria">
                  <i class="fas fa-trash mr-1"></i> Hapus
                </a>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    
    <!-- Total Bobot Summary  -->
    <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
      <!-- Total Bobot SAW -->
      <div class="p-5 rounded-xl <?= $saw_valid ? 'bg-teal-50 border border-teal-200' : 'bg-yellow-50 border border-yellow-200' ?>">
        <div class="flex items-center mb-3">
          <div class="w-10 h-10 rounded-lg <?= $saw_valid ? 'bg-teal-100' : 'bg-yellow-100' ?> flex items-center justify-center mr-4">
            <i class="fas <?= $saw_valid ? 'fa-check-circle text-teal-600' : 'fa-exclamation-triangle text-yellow-600' ?>"></i>
          </div>
          <div>
            <h4 class="font-bold text-gray-800">Total Bobot SAW</h4>
            <p class="text-sm text-gray-600">(Diinput di menu <a href="saw.php?step=1" class="text-pink-600">SAW</a>)</p>
          </div>
        </div>
        
        <div class="mt-4">
          <div class="flex justify-between items-center mb-2">
            <span class="text-2xl font-bold <?= $saw_valid ? 'text-teal-700' : 'text-yellow-700' ?>">
              <?= number_format($total_saw, 3) ?>
            </span>
            <span class="px-3 py-1 rounded-full text-sm font-medium <?= $saw_valid ? 'bg-teal-100 text-teal-800' : 'bg-yellow-100 text-yellow-800' ?>">
              <?= $saw_valid ? '✓ TEPAT' : '⚠ PERBAIKI' ?>
            </span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-3">
            <div class="<?= $saw_valid ? 'bg-teal-500' : 'bg-yellow-500' ?> h-3 rounded-full" 
                  style="width: <?= min(100, $total_saw * 100) ?>%"></div>
          </div>
          <p class="text-sm text-gray-600 mt-2">
            <?= $saw_valid 
              ? 'Total bobot SAW sudah tepat 1.000. Perhitungan SAW dapat dilakukan.' 
              : 'Total bobot SAW harus tepat 1.000. Silakan perbaiki di menu <a href="saw.php?step=1" class="text-pink-600">SAW</a>.' 
            ?>
          </p>
        </div>
      </div>
      
      <!-- Total Bobot AHP -->
      <div class="p-5 rounded-xl <?= $ahp_valid ? 'bg-indigo-50 border border-indigo-200' : 'bg-orange-50 border border-orange-200' ?>">
        <div class="flex items-center mb-3">
          <div class="w-10 h-10 rounded-lg <?= $ahp_valid ? 'bg-indigo-100' : 'bg-orange-100' ?> flex items-center justify-center mr-4">
            <i class="fas <?= $ahp_valid ? 'fa-check-circle text-indigo-600' : 'fa-exclamation-triangle text-orange-600' ?>"></i>
          </div>
          <div>
            <h4 class="font-bold text-gray-800">Total Bobot AHP</h4>
            <p class="text-sm text-gray-600">(Diinput di menu <a href="ahp.php?step=1" class="text-indigo-600">AHP</a>)</p>
          </div>
        </div>
        
        <div class="mt-4">
          <div class="flex justify-between items-center mb-2">
            <span class="text-2xl font-bold <?= $ahp_valid ? 'text-indigo-700' : 'text-orange-700' ?>">
              <?= number_format($total_ahp, 3) ?>
            </span>
            <span class="px-3 py-1 rounded-full text-sm font-medium <?= $ahp_valid ? 'bg-indigo-100 text-indigo-800' : 'bg-orange-100 text-orange-800' ?>">
              <?= $ahp_valid ? '✓ TEPAT' : '⚠ PERBAIKI' ?>
            </span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-3">
            <div class="<?= $ahp_valid ? 'bg-indigo-500' : 'bg-orange-500' ?> h-3 rounded-full" 
                  style="width: <?= min(100, $total_ahp * 100) ?>%"></div>
          </div>
          <p class="text-sm text-gray-600 mt-2">
            <?= $ahp_valid 
              ? 'Total bobot AHP sudah tepat 1.000. Perhitungan AHP dapat dilakukan.' 
              : 'Total bobot AHP harus tepat 1.000. Silakan perbaiki di menu <a href="ahp.php?step=1" class="text-indigo-600">AHP</a>.' 
            ?>
          </p>
        </div>
      </div>
    </div>
    
    <!-- Status Keseluruhan -->
    <?php if($saw_valid && $ahp_valid): ?>
    <div class="mt-6 p-5 bg-gradient-to-r from-green-50 to-teal-50 rounded-xl border border-green-200">
      <div class="flex items-center">
        <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center mr-4">
          <i class="fas fa-check-double text-green-600 text-xl"></i>
        </div>
        <div>
          <h4 class="font-bold text-green-800">Semua Bobot Sudah Tepat!</h4>
          <p class="text-green-700">Perhitungan SAW dan AHP siap dilakukan.</p>
          <div class="flex gap-3 mt-3">
            <a href="saw.php?step=3" class="text-sm bg-pink-500 text-white px-3 py-1 rounded-lg hover:bg-pink-600">Hitung SAW</a>
            <a href="ahp.php?step=3" class="text-sm bg-indigo-500 text-white px-3 py-1 rounded-lg hover:bg-indigo-600">Hitung AHP</a>
          </div>
        </div>
      </div>
    </div>
 
    <?php endif; ?>
    
  <?php else: ?>
    <div class="text-center py-12">
      <div class="w-20 h-20 rounded-full bg-gradient-to-r from-pink-50 to-teal-50 flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-list-check text-3xl text-gray-400"></i>
      </div>
      <h4 class="text-lg font-medium text-gray-700 mb-2">Belum ada data kriteria</h4>
      <p class="text-gray-500 mb-6">Mulai dengan menambahkan kriteria penilaian menggunakan form di atas.</p>
    </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Auto-format input
  const inputs = document.querySelectorAll('input[name="nama"]');
  
  <?php if($edit_id): ?>
    window.scrollTo({
      top: document.querySelector('.card-hover').offsetTop - 20,
      behavior: 'smooth'
    });
  <?php endif; ?>
});
</script>

<?php include __DIR__ . '/../../views/footer.php'; ?>