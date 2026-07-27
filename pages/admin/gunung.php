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


// ============================================
// HANDLE FORM SUBMISSION
// ============================================

if($_SERVER['REQUEST_METHOD']==='POST'){
  $nama = $conn->real_escape_string($_POST['nama']);
  $lokasi = $conn->real_escape_string($_POST['lokasi']);
  $foto = $conn->real_escape_string($_POST['foto'] ?? '');
  $deskripsi = $conn->real_escape_string($_POST['deskripsi'] ?? '');
  $ketinggian_m = (int)($_POST['ketinggian_m'] ?? 0);
  $lokasi_detail = $conn->real_escape_string($_POST['lokasi_detail'] ?? '');
  $jalur_populer = $conn->real_escape_string($_POST['jalur_populer'] ?? '');
  
  // EDIT MODE
  if(isset($_POST['edit_id']) && is_numeric($_POST['edit_id'])){
    $edit_id = (int)$_POST['edit_id'];
    
    $conn->query("
        UPDATE gunung SET 
          nama_gunung = '$nama',
          lokasi = '$lokasi',
          ketinggian_m = $ketinggian_m,
          foto = '$foto',
          deskripsi = '$deskripsi',
          lokasi_detail = '$lokasi_detail',
          jalur_populer = '$jalur_populer'
        WHERE id_gunung = $edit_id
    ");
    
    $_SESSION['success'] = "Data gunung berhasil diperbarui!";
    header('Location: gunung.php'); 
    exit;
  }
  // ADD MODE
  else if(isset($_POST['add'])){
    $conn->query("
        INSERT INTO gunung (nama_gunung, lokasi, ketinggian_m, foto, deskripsi, lokasi_detail, jalur_populer) 
        VALUES('$nama','$lokasi',$ketinggian_m,'$foto','$deskripsi','$lokasi_detail','$jalur_populer')
    ");
    
    $_SESSION['success'] = "Data gunung berhasil ditambahkan!";
    header('Location: gunung.php'); 
    exit;
  }
}

// ============================================
// HANDLE DELETE
// ============================================

if(isset($_GET['del'])){ 
  $id = (int)$_GET['del']; 
  $conn->query("DELETE FROM gunung WHERE id_gunung=$id"); 
  $_SESSION['success'] = "Data gunung berhasil dihapus!";
  header('Location: gunung.php'); 
  exit; 
}

// ============================================
// HANDLE GET EDIT DATA FOR MODAL
// ============================================

$edit_data = null;
if(isset($_GET['edit'])){ 
  $edit_id = (int)$_GET['edit']; 
  $result = $conn->query("SELECT * FROM gunung WHERE id_gunung=$edit_id");
  if($result->num_rows > 0){
    $edit_data = $result->fetch_assoc();
  }
}

include __DIR__ . '/../../views/header_admin.php';
$rows = $conn->query('SELECT * FROM gunung ORDER BY nama_gunung ASC');
?>

<div class="mb-8">
  <h1 class="text-3xl font-bold text-gray-800 mb-2">Data Gunung</h1>
  <p class="text-gray-600">Kelola data gunung untuk sistem rekomendasi.</p>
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

<!-- Form Tambah Gunung -->
<div class="card-hover bg-white rounded-xl shadow-sm border border-cream-200 p-6 mb-8">
  <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
    <i class="fas fa-plus-circle text-pink-500 mr-3"></i>
    Tambah Gunung Baru
  </h3>
  
  <form method="post" class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          Nama Gunung <span class="text-red-500">*</span>
        </label>
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-mountain text-gray-400"></i>
          </div>
          <input name="nama" placeholder="Contoh: Gunung Rinjani" required 
                 class="pl-10 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
        </div>
      </div>
      
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          Lokasi <span class="text-red-500">*</span>
        </label>
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-map-marker-alt text-gray-400"></i>
          </div>
          <input name="lokasi" placeholder="Contoh: Lombok, NTB" required 
                 class="pl-10 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent">
        </div>
      </div>
    </div>
    
    <!-- Field tambahan -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="md:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-2">
          URL Foto Gunung
        </label>
        <input name="foto" placeholder="https://example.com/foto-merapi.jpg" 
              class="w-full p-3 border border-gray-300 rounded-lg">
        <p class="text-xs text-gray-500 mt-1">Masukkan URL gambar dari internet</p>
      </div>
      
      <div class="md:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-2">
          Deskripsi Gunung
        </label>
        <textarea name="deskripsi" rows="3" 
                  placeholder="Deskripsi singkat tentang gunung..." 
                  class="w-full p-3 border border-gray-300 rounded-lg"></textarea>
      </div>
      
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          Ketinggian (meter)
        </label>
        <input name="ketinggian_m" type="number" 
              class="w-full p-3 border border-gray-300 rounded-lg">
      </div>
      
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">
          Lokasi Detail (Kabupaten)
        </label>
        <input name="lokasi_detail" 
              class="w-full p-3 border border-gray-300 rounded-lg">
      </div>
      
      <div class="md:col-span-2">
        <label class="block text-sm font-medium text-gray-700 mb-2">
          Jalur Pendakian Populer
        </label>
        <input name="jalur_populer" 
              placeholder="Contoh: Via Selo, Via Sapuangin" 
              class="w-full p-3 border border-gray-300 rounded-lg">
      </div>
    </div>

    <div class="pt-4">
      <button name="add" type="submit" 
              class="gradient-bg hover:opacity-90 text-white font-medium py-3 px-6 rounded-lg shadow-md transition-all flex items-center">
        <i class="fas fa-plus mr-2"></i>
        Tambah Gunung
      </button>
    </div>
  </form>
</div>

<!-- Daftar Gunung -->
<div class="card-hover bg-white rounded-xl shadow-sm border border-cream-200 p-6">
  <div class="flex justify-between items-center mb-6">
    <h3 class="text-xl font-bold text-gray-800 flex items-center">
      <i class="fas fa-list text-teal-500 mr-3"></i>
      Daftar Gunung
    </h3>
    <div class="flex items-center space-x-4">
      <span class="px-3 py-1 bg-teal-100 text-teal-800 rounded-full text-sm font-medium">
        <?= $rows->num_rows ?> Data
      </span>
      
    </div>
  </div>
  
  <?php if($rows->num_rows > 0): ?>
    <div class="overflow-x-auto rounded-lg border border-gray-200">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gradient-to-r from-pink-50 to-teal-50">
          <tr>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Gunung</th>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Lokasi</th>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Ketinggian</th>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Detail</th>
            <th class="px-6 py-4 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Aksi</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <?php while($r = $rows->fetch_assoc()): 
            $is_editing = isset($edit_data) && $edit_data['id_gunung'] == $r['id_gunung'];
          ?>
          <tr class="hover:bg-gray-50 transition-colors <?= $is_editing ? 'bg-blue-50' : '' ?>">
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="flex items-center">
                <?php if(!empty($r['foto'])): ?>
                <div class="w-10 h-10 rounded-lg overflow-hidden mr-3 flex-shrink-0">
                  <img src="<?= htmlspecialchars($r['foto']) ?>" 
                      alt="<?= htmlspecialchars($r['nama_gunung']) ?>" 
                      class="w-full h-full object-cover"
                      onerror="this.src='https://via.placeholder.com/100x100/cccccc/969696?text=Gunung'">
                </div>
                <?php else: ?>
                <div class="w-10 h-10 rounded-lg gradient-bg flex items-center justify-center text-white mr-3">
                  <i class="fas fa-mountain"></i>
                </div>
                <?php endif; ?>
                <div>
                  <div class="font-medium text-gray-900">
                    <a href="detail_gunung.php?id=<?= $r['id_gunung'] ?>" class="hover:text-teal-700">
                      <?= htmlspecialchars($r['nama_gunung']) ?>
                    </a>
                    <?php if($is_editing): ?>
                      <span class="ml-2 px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded">Sedang diedit</span>
                    <?php endif; ?>
                  </div>
                  <?php if(!empty($r['jalur_populer'])): ?>
                  <div class="text-xs text-gray-500 truncate max-w-xs">
                    <?= htmlspecialchars($r['jalur_populer']) ?>
                  </div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="flex items-center">
                <i class="fas fa-map-marker-alt text-gray-400 mr-2"></i>
                <div>
                  <div class="text-gray-700"><?= htmlspecialchars($r['lokasi']) ?></div>
                  <?php if(!empty($r['lokasi_detail'])): ?>
                  <div class="text-xs text-gray-500"><?= htmlspecialchars($r['lokasi_detail']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="flex items-center">
                <div class="w-16 bg-gray-200 rounded-full h-2 mr-3">
                  <?php 
                  $tinggi_persen = min(100, ($r['ketinggian_m'] ?? 0) / 4000 * 100);
                  ?>
                  <div class="bg-gradient-to-r from-pink-500 to-teal-500 h-2 rounded-full" 
                      style="width: <?= $tinggi_persen ?>%"></div>
                </div>
                <span class="font-bold text-gray-800">
                  <?= number_format($r['ketinggian_m'] ?? 0) ?> m
                </span>
              </div>
            </td>
            
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="space-y-1">
                <?php 
                $cek_nilai = $conn->query("SELECT COUNT(*) as jumlah FROM penilaian WHERE id_gunung = {$r['id_gunung']}")->fetch_assoc();
                $jumlah_nilai = $cek_nilai['jumlah'] ?? 0;
                ?>
                
                <?php if($jumlah_nilai > 0): ?>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                  <i class="fas fa-check mr-1"></i> Sudah Dinilai
                </span>
                <?php else: ?>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                  <i class="fas fa-clock mr-1"></i> Belum Dinilai
                </span>
                <?php endif; ?>
                
                <?php if(!empty($r['deskripsi'])): ?>
                <div class="text-xs text-gray-500 truncate max-w-xs" title="<?= htmlspecialchars($r['deskripsi']) ?>">
                  <i class="fas fa-file-alt mr-1"></i> 
                  <?= substr(htmlspecialchars($r['deskripsi']), 0, 50) ?>...
                </div>
                <?php endif; ?>
              </div>
            </td>
            
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <div class="flex justify-end space-x-2">
                <!-- Tombol Lihat Detail -->
                <a href="detail_gunung.php?id=<?= $r['id_gunung'] ?>" 
                  class="text-teal-600 hover:text-teal-900 p-2 hover:bg-teal-50 rounded-lg transition-colors"
                  title="Lihat Detail">
                  <i class="fas fa-eye"></i>
                </a>
                
                <!-- Tombol Edit (Trigger Modal) -->
                <button type="button" 
                        onclick="openEditModal(<?= htmlspecialchars(json_encode($r)) ?>)" 
                        class="text-blue-600 hover:text-blue-900 p-2 hover:bg-blue-50 rounded-lg transition-colors"
                        title="Edit Data">
                  <i class="fas fa-edit"></i>
                </button>
                
                <!-- Tombol Hapus -->
                <a href="?del=<?= $r['id_gunung'] ?>" 
                  onclick="return confirm('Yakin menghapus gunung <?= htmlspecialchars(addslashes($r['nama_gunung'])) ?>?')"
                  class="text-red-600 hover:text-red-900 p-2 hover:bg-red-50 rounded-lg transition-colors"
                  title="Hapus Data">
                  <i class="fas fa-trash"></i>
                </a>
              </div>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    
  <?php else: ?>
    <div class="text-center py-12">
      <div class="w-20 h-20 rounded-full bg-gradient-to-r from-pink-50 to-teal-50 flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-mountain text-3xl text-gray-400"></i>
      </div>
      <h4 class="text-lg font-medium text-gray-700 mb-2">Belum ada data gunung</h4>
      <p class="text-gray-500 mb-6">Mulai dengan menambahkan data gunung pertama Anda.</p>
    </div>
  <?php endif; ?>
</div>

<!-- Info Box -->
<div class="mt-6 p-4 bg-gradient-to-r from-blue-50 to-teal-50 rounded-xl border border-blue-200">
  <div class="flex items-center">
    <i class="fas fa-info-circle text-blue-500 text-xl mr-3"></i>
    <div>
      <h4 class="font-medium text-blue-800">Tips Mengelola Data Gunung</h4>
      <p class="text-sm text-blue-700 mt-1">
        • Lengkapi data gunung dengan foto dan deskripsi untuk tampilan yang lebih baik.<br>
        • Pastikan semua gunung sudah dinilai sebelum melakukan perhitungan rekomendasi.<br>
        • Klik tombol <i class="fas fa-eye text-teal-600"></i> untuk melihat detail lengkap.
      </p>
    </div>
  </div>
</div>

<!-- ============================================
MODAL EDIT GUNUNG
============================================ -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
  <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
    <!-- Modal Header -->
    <div class="sticky top-0 bg-gradient-to-r from-blue-500 to-teal-500 text-white p-6 rounded-t-xl">
      <div class="flex justify-between items-center">
        <h3 class="text-xl font-bold flex items-center">
          <i class="fas fa-edit mr-3"></i>
          Edit Data Gunung
        </h3>
        <button onclick="closeEditModal()" 
                class="text-white hover:text-gray-200 text-2xl">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <p class="text-blue-100 mt-2">Perbarui informasi gunung yang dipilih</p>
    </div>
    
    <!-- Modal Body -->
    <div class="p-6">
      <form id="editForm" method="post" class="space-y-4">
        <input type="hidden" name="edit_id" id="edit_id">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Nama Gunung <span class="text-red-500">*</span>
            </label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <i class="fas fa-mountain text-gray-400"></i>
              </div>
              <input name="nama" id="edit_nama" placeholder="Contoh: Gunung Rinjani" required 
                    class="pl-10 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Lokasi <span class="text-red-500">*</span>
            </label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <i class="fas fa-map-marker-alt text-gray-400"></i>
              </div>
              <input name="lokasi" id="edit_lokasi" placeholder="Contoh: Lombok, NTB" required 
                    class="pl-10 w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent">
            </div>
          </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-2">
              URL Foto Gunung
            </label>
            <div class="relative">
              <input name="foto" id="edit_foto" placeholder="https://example.com/foto-merapi.jpg" 
                    class="w-full p-3 border border-gray-300 rounded-lg">
              <div class="absolute right-3 top-3 text-gray-400">
                <i class="fas fa-link"></i>
              </div>
            </div>
            <p class="text-xs text-gray-500 mt-1">Masukkan URL gambar dari internet</p>
            
            <!-- Preview Foto -->
            <div id="fotoPreview" class="mt-2 hidden">
              <p class="text-sm text-gray-600 mb-2">Preview:</p>
              <div class="w-32 h-32 rounded-lg overflow-hidden border border-gray-300">
                <img id="previewImage" src="" alt="Preview" class="w-full h-full object-cover">
              </div>
            </div>
          </div>
          
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Deskripsi Gunung
            </label>
            <textarea name="deskripsi" id="edit_deskripsi" rows="3" 
                      placeholder="Deskripsi singkat tentang gunung..." 
                      class="w-full p-3 border border-gray-300 rounded-lg"></textarea>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Ketinggian (meter) <span class="text-red-500">*</span>
            </label>
            <div class="relative">
              <input name="ketinggian_m" id="edit_ketinggian_m" type="number" required 
                    class="w-full p-3 border border-gray-300 rounded-lg">
              <div class="absolute right-3 top-3 text-gray-400">
                <i class="fas fa-mountain"></i>
              </div>
            </div>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Lokasi Detail (Kabupaten)
            </label>
            <input name="lokasi_detail" id="edit_lokasi_detail" 
                  class="w-full p-3 border border-gray-300 rounded-lg">
          </div>
          
          <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Jalur Pendakian Populer
            </label>
            <div class="relative">
              <input name="jalur_populer" id="edit_jalur_populer" 
                    placeholder="Contoh: Via Selo, Via Sapuangin" 
                    class="w-full p-3 border border-gray-300 rounded-lg">
              <div class="absolute right-3 top-3 text-gray-400">
                <i class="fas fa-route"></i>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Preview Data -->
        <div id="dataPreview" class="mt-4 p-4 bg-gray-50 rounded-lg border border-gray-200 hidden">
          <h4 class="font-medium text-gray-700 mb-2 flex items-center">
            <i class="fas fa-eye mr-2"></i> Preview Data
          </h4>
          <div class="grid grid-cols-2 gap-2 text-sm">
            <div class="text-gray-600">Nama:</div>
            <div id="preview_nama" class="font-medium"></div>
            
            <div class="text-gray-600">Lokasi:</div>
            <div id="preview_lokasi" class="font-medium"></div>
            
            <div class="text-gray-600">Ketinggian:</div>
            <div id="preview_ketinggian" class="font-medium"></div>
          </div>
        </div>
      </form>
    </div>
    
    <!-- Modal Footer -->
    <div class="sticky bottom-0 bg-gray-50 p-6 rounded-b-xl border-t border-gray-200">
      <div class="flex justify-end space-x-3">
        <button type="button" 
                onclick="closeEditModal()" 
                class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium transition-colors">
          Batal
        </button>
        <button type="submit" 
                form="editForm" 
                class="px-6 py-3 bg-gradient-to-r from-blue-500 to-teal-500 text-white rounded-lg hover:opacity-90 font-medium transition-all flex items-center">
          <i class="fas fa-save mr-2"></i>
          Simpan Perubahan
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ============================================
JAVASCRIPT UNTUK MODAL
============================================ -->
<script>
// Fungsi untuk membuka modal edit
function openEditModal(data) {
  console.log('Opening modal with data:', data);
  
  // Isi form dengan data
  document.getElementById('edit_id').value = data.id_gunung;
  document.getElementById('edit_nama').value = data.nama_gunung || '';
  document.getElementById('edit_lokasi').value = data.lokasi || '';
  document.getElementById('edit_foto').value = data.foto || '';
  document.getElementById('edit_deskripsi').value = data.deskripsi || '';
  document.getElementById('edit_ketinggian_m').value = data.ketinggian_m || '';
  document.getElementById('edit_lokasi_detail').value = data.lokasi_detail || '';
  document.getElementById('edit_jalur_populer').value = data.jalur_populer || '';
  
  // Update preview
  updatePreview(data);
  
  // Tampilkan modal
  document.getElementById('editModal').classList.remove('hidden');
  document.body.classList.add('overflow-hidden');
  
  // Fokus ke field pertama
  setTimeout(() => {
    document.getElementById('edit_nama').focus();
  }, 100);
}

// Fungsi untuk menutup modal
function closeEditModal() {
  document.getElementById('editModal').classList.add('hidden');
  document.body.classList.remove('overflow-hidden');
  
  // Reset form preview
  document.getElementById('fotoPreview').classList.add('hidden');
  document.getElementById('dataPreview').classList.add('hidden');
}

// Fungsi untuk update preview data
function updatePreview(data) {
  // Preview nama dan lokasi
  document.getElementById('preview_nama').textContent = data.nama_gunung || '-';
  document.getElementById('preview_lokasi').textContent = data.lokasi || '-';
  document.getElementById('preview_ketinggian').textContent = (data.ketinggian_m || '0') + ' meter';
  
  // Preview foto jika ada
  const fotoInput = document.getElementById('edit_foto');
  const fotoPreview = document.getElementById('fotoPreview');
  const previewImage = document.getElementById('previewImage');
  
  if (data.foto && data.foto.trim() !== '') {
    previewImage.src = data.foto;
    fotoPreview.classList.remove('hidden');
    
    // Handle error pada gambar
    previewImage.onerror = function() {
      this.src = 'https://via.placeholder.com/100x100/cccccc/969696?text=Gunung';
    };
  } else {
    fotoPreview.classList.add('hidden');
  }
  
  // Tampilkan preview data
  document.getElementById('dataPreview').classList.remove('hidden');
}

// Event listener untuk preview foto saat diubah
document.getElementById('edit_foto').addEventListener('input', function(e) {
  const fotoPreview = document.getElementById('fotoPreview');
  const previewImage = document.getElementById('previewImage');
  
  if (e.target.value.trim() !== '') {
    previewImage.src = e.target.value;
    fotoPreview.classList.remove('hidden');
    
    // Handle error pada gambar
    previewImage.onerror = function() {
      this.src = 'https://via.placeholder.com/100x100/cccccc/969696?text=Gunung';
    };
  } else {
    fotoPreview.classList.add('hidden');
  }
});

// Event listener untuk preview data real-time
const previewFields = ['edit_nama', 'edit_lokasi', 'edit_ketinggian_m'];
previewFields.forEach(fieldId => {
  document.getElementById(fieldId).addEventListener('input', function() {
    const data = {
      nama_gunung: document.getElementById('edit_nama').value,
      lokasi: document.getElementById('edit_lokasi').value,
      ketinggian_m: document.getElementById('edit_ketinggian_m').value
    };
    updatePreview(data);
  });
});

// Tutup modal dengan ESC
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    closeEditModal();
  }
});

// Tutup modal saat klik di luar
document.getElementById('editModal').addEventListener('click', function(e) {
  if (e.target === this) {
    closeEditModal();
  }
});

// Validasi form sebelum submit
document.getElementById('editForm').addEventListener('submit', function(e) {
  const nama = document.getElementById('edit_nama').value.trim();
  const lokasi = document.getElementById('edit_lokasi').value.trim();
  const ketinggian = document.getElementById('edit_ketinggian_m').value;
  
  if (!nama || !lokasi || !ketinggian) {
    e.preventDefault();
    alert('Harap isi semua field yang wajib diisi!');
    return false;
  }
  
  if (isNaN(ketinggian) || parseInt(ketinggian) < 0) {
    e.preventDefault();
    alert('Ketinggian harus berupa angka positif!');
    return false;
  }
  
  // Show loading state
  const submitBtn = this.querySelector('button[type="submit"]');
  const originalText = submitBtn.innerHTML;
  submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Menyimpan...';
  submitBtn.disabled = true;
  
  setTimeout(() => {
    submitBtn.innerHTML = originalText;
    submitBtn.disabled = false;
  }, 2000);
});

// Auto open modal if edit mode from URL
<?php if(isset($edit_data)): ?>
document.addEventListener('DOMContentLoaded', function() {
  setTimeout(() => {
    openEditModal(<?= json_encode($edit_data) ?>);
  }, 500);
});
<?php endif; ?>
</script>

<!-- CSS Tambahan untuk Modal -->
<style>
#editModal {
  backdrop-filter: blur(4px);
}

#editModal > div {
  animation: modalFadeIn 0.3s ease-out;
}

@keyframes modalFadeIn {
  from {
    opacity: 0;
    transform: translateY(-20px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

body.modal-open {
  overflow: hidden;
}
</style>

<?php include __DIR__ . '/../../views/footer.php'; ?>