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



// RESET / MULAI BARU - SAW

if(isset($_GET['reset']) || isset($_POST['reset'])) {
    unset($_SESSION['saw_step']);
    unset($_SESSION['saw_hasil']);
    unset($_SESSION['saw_success']);
    unset($_SESSION['saw_error']);
    header("Location: saw.php");
    exit;
}


// HAPUS SEMUA DATA SAW

if(isset($_GET['clear_all'])) {
    $conn->query("TRUNCATE TABLE penilaian");
    $conn->query("UPDATE kriteria SET bobot_saw = NULL");
    $conn->query("UPDATE hasil_perhitungan SET status_saw = 'belum', nilai_saw = NULL, peringkat_saw = NULL");
    unset($_SESSION['saw_step']);
    unset($_SESSION['saw_hasil']);
    $_SESSION['saw_success'] = "Semua data SAW telah direset!";
    header("Location: saw.php");
    exit;
}

// Ambil data
$gunungs = $conn->query("SELECT * FROM gunung ORDER BY id_gunung")->fetch_all(MYSQLI_ASSOC);
$kriterias = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
$jumlah_kriteria = count($kriterias);
$jumlah_gunung = count($gunungs);
$data_cukup = ($jumlah_kriteria >= 1 && $jumlah_gunung >= 1);

// Cek status perhitungan
$sudah_hitung = false;
$hasil_ada = $conn->query("SELECT COUNT(*) as c FROM hasil_perhitungan WHERE status_saw = 'selesai'")->fetch_assoc();
if($hasil_ada && $hasil_ada['c'] > 0) {
    $sudah_hitung = true;
}

$ada_bobot = false;
$cek_bobot = $conn->query("SELECT COUNT(*) as c FROM kriteria WHERE bobot_saw IS NOT NULL")->fetch_assoc();
if($cek_bobot && $cek_bobot['c'] == $jumlah_kriteria && $jumlah_kriteria > 0) {
    $ada_bobot = true;
}

$total_bobot_saw = 0;
$total_bobot_valid = false;
if($ada_bobot) {
    $total_query = $conn->query("SELECT SUM(bobot_saw) as total FROM kriteria")->fetch_assoc();
    $total_bobot_saw = $total_query['total'] ?? 0;
    $total_bobot_valid = abs($total_bobot_saw - 1) < 0.001;
}

$ada_penilaian = false;
$cek_unik = $conn->query("SELECT COUNT(DISTINCT CONCAT(id_gunung, '-', id_kriteria)) as c FROM penilaian")->fetch_assoc();
$jumlah_penilaian_unik = $cek_unik['c'] ?? 0;
$total_penilaian_required = $jumlah_kriteria * $jumlah_gunung;
if($jumlah_penilaian_unik == $total_penilaian_required && $total_penilaian_required > 0) {
    $ada_penilaian = true;
}

$step1_locked = $ada_bobot || $sudah_hitung;

$step2_locked = $ada_penilaian || $sudah_hitung;

$active_step = 1;

if(isset($_GET['step']) && is_numeric($_GET['step'])) {
    $requested_step = (int)$_GET['step'];
    
    // Validasi akses ke step
    if($requested_step == 1) {
        $active_step = 1;
    } elseif($requested_step == 2 && $ada_bobot) {
        $active_step = 2;
    } elseif($requested_step == 3 && $ada_penilaian && $total_bobot_valid) {
        $active_step = 3;
    } elseif($requested_step == 4 && $sudah_hitung) {
        $active_step = 4;
    } else {
       
        if($sudah_hitung) {
            $active_step = 4;
        } elseif($ada_penilaian && $total_bobot_valid) {
            $active_step = 3;
        } elseif($ada_bobot) {
            $active_step = 2;
        }
    }
} else {
    
    if($sudah_hitung) {
        $active_step = 4;
        $hasil_akhir = $conn->query("
            SELECT h.*, g.nama_gunung, g.lokasi, g.foto, g.id_gunung
            FROM hasil_perhitungan h 
            JOIN gunung g ON h.id_gunung = g.id_gunung 
            WHERE h.status_saw = 'selesai'
            ORDER BY h.peringkat_saw ASC
        ")->fetch_all(MYSQLI_ASSOC);
        $bobot_kriteria = $conn->query("SELECT nama_kriteria, bobot_saw, tipe_kriteria FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
    } elseif($ada_penilaian && $total_bobot_valid) {
        $active_step = 3;
    } elseif($ada_bobot) {
        $active_step = 2;
    }
}

if($sudah_hitung) {
    $hasil_akhir = $conn->query("
        SELECT h.*, g.nama_gunung, g.lokasi, g.foto, g.id_gunung
        FROM hasil_perhitungan h 
        JOIN gunung g ON h.id_gunung = g.id_gunung 
        WHERE h.status_saw = 'selesai'
        ORDER BY h.peringkat_saw ASC
    ")->fetch_all(MYSQLI_ASSOC);
    $bobot_kriteria = $conn->query("SELECT nama_kriteria, bobot_saw, tipe_kriteria FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
}

if(isset($_SESSION['saw_step']) && !$sudah_hitung) {
    $active_step = $_SESSION['saw_step'];
}


function cleanSAW($str) {
    return strtolower(trim(preg_replace('/\s+/', ' ', $str)));
}


// UPLOAD EXCEL - BOBOT KRITERIA (STEP 1)

if(isset($_POST['upload_bobot_excel'])) {
   
    if($step1_locked) {
        $_SESSION['saw_error'] = "Tidak dapat mengupload karena data bobot sudah ada. Gunakan tombol Reset jika ingin mengubah.";
        header("Location: saw.php");
        exit;
    }
    
    if(!$data_cukup) {
        $_SESSION['saw_error'] = "Data tidak lengkap! Minimal 1 kriteria dan 1 gunung.";
        header("Location: saw.php");
        exit;
    }
    
    if(isset($_FILES['file_excel_bobot']) && $_FILES['file_excel_bobot']['error'] == 0) {
        
        require_once __DIR__.'/../../vendor/autoload.php';
        
        $file = $_FILES['file_excel_bobot']['tmp_name'];
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        
        $rows = $sheet->toArray(null, true, true, true);
        
        if(count($rows) < 2) {
            $_SESSION['saw_error'] = "Format Excel tidak valid!";
            header("Location: saw.php");
            exit;
        }
        
        // Ambil data kriteria dari database
        $kriterias_db = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
        
        // Mapping nama kriteria ke ID
        $id_kriteria_by_name = [];
        foreach($kriterias_db as $k) {
            $id_kriteria_by_name[cleanSAW($k['nama_kriteria'])] = $k['id_kriteria'];
        }
        
        // Cari baris yang mengandung "BOBOT"
        $bobot_row = null;
        $header_row = null;
        
        foreach($rows as $i => $row) {
            $firstCol = cleanSAW($row['A'] ?? '');
            
            // Deteksi header kriteria (K1, K2, K3, K4)
            if(empty($header_row)) {
                foreach($row as $col => $value) {
                    if($col != 'A' && !empty($value) && preg_match('/^K\d+$/i', trim($value))) {
                        $header_row = $row;
                        break;
                    }
                }
            }
            
            // Deteksi baris bobot
            if(stripos($firstCol, 'bobot') !== false || $firstCol === 'bobot') {
                $bobot_row = $row;
                break;
            }
        }
        
        if(!$bobot_row || !$header_row) {
            $_SESSION['saw_error'] = "Format Excel tidak valid! Pastikan ada header (K1, K2, ...) dan baris BOBOT.";
            header("Location: saw.php");
            exit;
        }
        
        // Mapping kolom ke nama kriteria
        $total_bobot = 0;
        $bobot_values = [];
        
        // Reset semua bobot dulu
        $conn->query("UPDATE kriteria SET bobot_saw = NULL");
        
        foreach($kriterias_db as $index => $k) {
            $colLetter = chr(66 + $index); // B, C, D, E, ...
            $kode_kriteria = 'K' . ($index + 1);
            
            // Cari kolom yang sesuai dengan kode kriteria
            $target_col = null;
            foreach($header_row as $col => $value) {
                if(trim($value) == $kode_kriteria) {
                    $target_col = $col;
                    break;
                }
            }
            
            if($target_col && isset($bobot_row[$target_col])) {
                $bobot = floatval($bobot_row[$target_col]);
                if($bobot < 0) $bobot = 0;
                if($bobot > 1) $bobot = $bobot / 100; // Jika dalam persen
                
                $bobot_values[$k['id_kriteria']] = $bobot;
                $total_bobot += $bobot;
            }
        }
        
        // Validasi total bobot
        if(abs($total_bobot - 1) > 0.001) {
            $_SESSION['saw_error'] = "Total bobot = " . number_format($total_bobot, 3) . ". Harus 1.000!";
            header("Location: saw.php");
            exit;
        }
        
        // Simpan ke database
        foreach($bobot_values as $id_kriteria => $bobot) {
            $stmt = $conn->prepare("UPDATE kriteria SET bobot_saw = ? WHERE id_kriteria = ?");
            $stmt->bind_param("di", $bobot, $id_kriteria);
            $stmt->execute();
            $stmt->close();
        }
        
        $_SESSION['saw_step'] = 2;
        $_SESSION['saw_success'] = "Upload Excel bobot berhasil! Total bobot = " . number_format($total_bobot, 3);
        header("Location: saw.php");
        exit;
        
    } else {
        $_SESSION['saw_error'] = "Gagal upload file!";
        header("Location: saw.php");
        exit;
    }
}


// UPLOAD EXCEL - PENILAIAN ALTERNATIF (STEP 2)

if(isset($_POST['upload_penilaian_excel'])) {
    
   
    if($step2_locked) {
        $_SESSION['saw_error'] = "Tidak dapat mengupload karena data penilaian sudah ada. Gunakan tombol Reset jika ingin mengubah.";
        header("Location: saw.php");
        exit;
    }
    
    if(isset($_FILES['file_excel_penilaian']) && $_FILES['file_excel_penilaian']['error'] == 0) {
        
        require_once __DIR__.'/../../vendor/autoload.php';
        
        $file = $_FILES['file_excel_penilaian']['tmp_name'];
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        
        $rows = $sheet->toArray(null, true, true, true);
        
        if(count($rows) < 2) {
            $_SESSION['saw_error'] = "Format Excel tidak valid!";
            header("Location: saw.php");
            exit;
        }
        
        // Ambil data dari database
        $kriterias_db = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
        $gunungs_db = $conn->query("SELECT * FROM gunung ORDER BY id_gunung")->fetch_all(MYSQLI_ASSOC);
        
        // Mapping nama ke ID
        $id_gunung_by_name = [];
        foreach($gunungs_db as $g) {
            $id_gunung_by_name[cleanSAW($g['nama_gunung'])] = $g['id_gunung'];
        }

        $header_row = $rows[1];
        
        $col_to_kriteria = [];
        foreach($header_row as $col => $value) {
            if($col != 'A' && !empty($value)) {
                $kode = trim($value);
                if(preg_match('/^K(\d+)$/i', $kode, $matches)) {
                    $index = intval($matches[1]) - 1;
                    if(isset($kriterias_db[$index])) {
                        $col_to_kriteria[$col] = $kriterias_db[$index]['id_kriteria'];
                    }
                }
            }
        }
        
        // Reset tabel penilaian
        $conn->query("TRUNCATE TABLE penilaian");
        
        $total_data = 0;
        $errors = [];
        
        // Proses setiap baris data (mulai dari baris ke-2)
        for($i = 2; $i <= count($rows); $i++) {
            $row = $rows[$i];
            $nama_gunung = cleanSAW($row['A'] ?? '');
            
            if(empty($nama_gunung)) continue;
            
            // Cari ID gunung
            $id_gunung = $id_gunung_by_name[$nama_gunung] ?? null;
            
            if(!$id_gunung) {
                $errors[] = "Gunung tidak ditemukan: " . $row['A'];
                continue;
            }
            
            // Simpan nilai untuk setiap kriteria
            foreach($col_to_kriteria as $col => $id_kriteria) {
                $nilai = isset($row[$col]) ? floatval($row[$col]) : 0;
                
                // Validasi nilai
                if($nilai < 0) $nilai = 0;
                if($nilai > 5) $nilai = 5;
                
                $stmt = $conn->prepare("
                    INSERT INTO penilaian (id_gunung, id_kriteria, nilai) 
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)
                ");
                $stmt->bind_param("iid", $id_gunung, $id_kriteria, $nilai);
                $stmt->execute();
                $stmt->close();
                
                $total_data++;
            }
        }
        
        if(!empty($errors)) {
            $_SESSION['saw_error'] = "Beberapa data gagal: " . implode(", ", array_slice($errors, 0, 3));
        }
        
        if($total_data > 0) {
            $_SESSION['saw_step'] = 3;
            $_SESSION['saw_success'] = "Upload Excel penilaian berhasil! $total_data data tersimpan.";
        } else {
            $_SESSION['saw_error'] = "Tidak ada data yang berhasil disimpan!";
        }
        
        header("Location: saw.php");
        exit;
        
    } else {
        $_SESSION['saw_error'] = "Gagal upload file!";
        header("Location: saw.php");
        exit;
    }
}


// STEP 1: INPUT BOBOT SAW

if(isset($_POST['step1_save'])) {
    // Cegah penyimpanan jika step 1 sudah terkunci
    if($step1_locked) {
        $_SESSION['saw_error'] = "Tidak dapat menyimpan karena data bobot sudah ada. Gunakan tombol Reset jika ingin mengubah.";
        header("Location: saw.php");
        exit;
    }
    
    if(!$data_cukup) {
        $_SESSION['saw_error'] = "Data tidak lengkap! Minimal 1 kriteria dan 1 gunung.";
        header("Location: saw.php");
        exit;
    }
    
    $total_bobot = 0;
    foreach($_POST['bobot'] as $id_kriteria => $bobot) {
        $bobot = (float)$bobot;
        $total_bobot += $bobot;
        $stmt = $conn->prepare("UPDATE kriteria SET bobot_saw = ? WHERE id_kriteria = ?");
        $stmt->bind_param("di", $bobot, $id_kriteria);
        $stmt->execute();
        $stmt->close();
    }
    
    if(abs($total_bobot - 1) < 0.001) {
        $_SESSION['saw_step'] = 2;
        $_SESSION['saw_success'] = "Bobot SAW berhasil disimpan! Total bobot = " . number_format($total_bobot, 3);
    } else {
        $_SESSION['saw_error'] = "Total bobot = " . number_format($total_bobot, 3) . ". Harus 1.000!";
        $_SESSION['saw_step'] = 1;
    }
    header("Location: saw.php");
    exit;
}


// STEP 2: INPUT PENILAIAN ALTERNATIF

if(isset($_POST['step2_save'])) {
   
    if($step2_locked) {
        $_SESSION['saw_error'] = "Tidak dapat menyimpan karena data penilaian sudah ada. Gunakan tombol Reset jika ingin mengubah.";
        header("Location: saw.php");
        exit;
    }
    
    foreach($_POST['nilai'] as $id_kriteria => $map) {
        foreach($map as $id_gunung => $val) {
            $id_k = (int)$id_kriteria;
            $id_g = (int)$id_gunung;
            $v = (float)$val;
            if($v < 0) $v = 0;
            if($v > 5) $v = 5;
            
            $stmt = $conn->prepare("SELECT id_penilaian FROM penilaian WHERE id_gunung = ? AND id_kriteria = ?");
            $stmt->bind_param("ii", $id_g, $id_k);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if($result->num_rows > 0) {
                $stmt2 = $conn->prepare("UPDATE penilaian SET nilai = ? WHERE id_gunung = ? AND id_kriteria = ?");
                $stmt2->bind_param("dii", $v, $id_g, $id_k);
                $stmt2->execute();
                $stmt2->close();
            } else {
                $stmt2 = $conn->prepare("INSERT INTO penilaian (id_gunung, id_kriteria, nilai) VALUES (?, ?, ?)");
                $stmt2->bind_param("iid", $id_g, $id_k, $v);
                $stmt2->execute();
                $stmt2->close();
            }
            $stmt->close();
        }
    }
    
    $_SESSION['saw_step'] = 3;
    $_SESSION['saw_success'] = "Penilaian alternatif berhasil disimpan!";
    header("Location: saw.php");
    exit;
}


// STEP 3: HITUNG SAW & SIMPAN DETAIL KE SESSION

if(isset($_POST['step3_hitung'])) {
    $gunungs_hitung = $conn->query("SELECT * FROM gunung")->fetch_all(MYSQLI_ASSOC);
    $kriterias_hitung = $conn->query("SELECT * FROM kriteria")->fetch_all(MYSQLI_ASSOC);
    
    $cekBobot = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN bobot_saw IS NULL THEN 1 ELSE 0 END) as null_count FROM kriteria")->fetch_assoc();
    if($cekBobot['null_count'] > 0) {
        $_SESSION['saw_error'] = "Masih ada kriteria yang belum memiliki bobot SAW!";
        $_SESSION['saw_step'] = 1;
        header("Location: saw.php");
        exit;
    }
    
    $totalBobot = $conn->query("SELECT SUM(bobot_saw) as total FROM kriteria")->fetch_assoc()['total'];
    if(abs($totalBobot - 1) > 0.001) {
        $_SESSION['saw_error'] = "Total bobot SAW = " . number_format($totalBobot, 3) . ". Harus 1.000!";
        $_SESSION['saw_step'] = 1;
        header("Location: saw.php");
        exit;
    }
    
    $nilai = [];
    $res = $conn->query("SELECT * FROM penilaian");
    while($row = $res->fetch_assoc()) {
        $nilai[$row['id_gunung']][$row['id_kriteria']] = (float)$row['nilai'];
    }
    
    $jumlah_terisi = 0;
    $total_maksimal = count($gunungs_hitung) * count($kriterias_hitung);
    foreach($gunungs_hitung as $g) {
        foreach($kriterias_hitung as $k) {
            if(isset($nilai[$g['id_gunung']][$k['id_kriteria']])) {
                $jumlah_terisi++;
            }
        }
    }
    
    if($jumlah_terisi < $total_maksimal) {
        $_SESSION['saw_error'] = "Penilaian alternatif belum lengkap! Terisi $jumlah_terisi dari $total_maksimal data.";
        $_SESSION['saw_step'] = 2;
        header("Location: saw.php");
        exit;
    }
    
    // Hitung max dan min
    $max = []; $min = [];
    foreach($kriterias_hitung as $k) {
        $idk = $k['id_kriteria'];
        $values = [];
        foreach($gunungs_hitung as $g) {
            $values[] = $nilai[$g['id_gunung']][$idk] ?? 0;
        }
        $max[$idk] = max($values);
        $min[$idk] = min($values);
    }
    
   
    $results = [];
    $step_by_step = [];
    $matrix_normalisasi = [];
    
    foreach($gunungs_hitung as $g) {
        $idg = $g['id_gunung'];
        $skor = 0;
        $step_by_step[$idg] = [
            'nama' => $g['nama_gunung'],
            'foto' => $g['foto'],
            'lokasi' => $g['lokasi'],
            'details' => []
        ];
        $matrix_normalisasi[$idg] = [];
        
        foreach($kriterias_hitung as $k) {
            $idk = $k['id_kriteria'];
            $v = $nilai[$idg][$idk] ?? 0;
            $bobot = (float)$k['bobot_saw'];
            $tipe = $k['tipe_kriteria'];
            
            if($tipe === 'benefit') {
                $r = ($max[$idk] == 0) ? 0 : $v / $max[$idk];
            } else {
                $r = ($v == 0) ? 0 : $min[$idk] / $v;
            }
            
            $matrix_normalisasi[$idg][$idk] = $r;
            $kontribusi = $r * $bobot;
            $skor += $kontribusi;
            
            $step_by_step[$idg]['details'][] = [
                'kriteria' => $k['nama_kriteria'],
                'tipe' => $tipe,
                'nilai_awal' => $v,
                'max' => $max[$idk],
                'min' => $min[$idk],
                'normalisasi' => $r,
                'bobot' => $bobot,
                'kontribusi' => $kontribusi
            ];
        }
        
        $results[$idg] = $skor;
        $step_by_step[$idg]['total'] = $skor;
    }
    
    arsort($results);
    $ranking = [];
    $rank = 1;
    foreach($results as $idg => $skor) {
        $ranking[$idg] = $rank++;
    }
    
    // Simpan ke database
    $conn->begin_transaction();
    try {
        foreach($results as $idg => $skor) {
            $cek = $conn->query("SELECT id_hasil FROM hasil_perhitungan WHERE id_gunung = $idg");
            if($cek->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE hasil_perhitungan SET nilai_saw = ?, peringkat_saw = ?, status_saw = 'selesai' WHERE id_gunung = ?");
                $stmt->bind_param("dii", $skor, $ranking[$idg], $idg);
            } else {
                $stmt = $conn->prepare("INSERT INTO hasil_perhitungan (id_gunung, nilai_saw, peringkat_saw, status_saw) VALUES (?, ?, ?, 'selesai')");
                $stmt->bind_param("idi", $idg, $skor, $ranking[$idg]);
            }
            $stmt->execute();
            $stmt->close();
        }
        $conn->commit();
        $_SESSION['saw_step'] = 4;
        $_SESSION['saw_success'] = "Perhitungan SAW selesai!";
        $_SESSION['saw_hasil'] = [
            'results' => $results,
            'ranking' => $ranking,
            'step_by_step' => $step_by_step,
            'matrix_normalisasi' => $matrix_normalisasi,
            'gunungs' => $gunungs_hitung,
            'kriterias' => $kriterias_hitung,
            'max' => $max,
            'min' => $min,
            'bobot_kriteria' => $bobot_kriteria
        ];
        header("Location: saw.php");
        exit;
    } catch(Exception $e) {
        $conn->rollback();
        $_SESSION['saw_error'] = "Gagal menyimpan hasil: " . $e->getMessage();
        header("Location: saw.php");
        exit;
    }
}

include __DIR__ . '/../../views/header_admin.php';
?>

<style>
.saw-card {
    transition: transform 0.2s, box-shadow 0.2s;
}
.saw-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
}
.gunung-thumb {
    width: 40px;
    height: 40px;
    object-fit: cover;
    border-radius: 8px;
}
.step-active {
    background: linear-gradient(135deg, #ec4899 0%, #14b8a6 100%);
    color: white;
    box-shadow: 0 4px 10px rgba(236, 72, 153, 0.3);
}
.step-completed {
    background: #10b981;
    color: white;
}
.step-inactive {
    background: #e5e7eb;
    color: #6b7280;
}
/* Style untuk form yang dinonaktifkan */
.disabled-form {
    opacity: 0.8;
    pointer-events: none;
}
.disabled-overlay {
    position: relative;
}
.disabled-overlay::before {
    content: "🔒 DATA TERKUNCI - Gunakan Reset untuk mengubah";
    position: absolute;
    top: 10px;
    right: 10px;
    background: #f59e0b;
    color: white;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 12px;
    z-index: 10;
}
/* Alert info */
.alert-locked {
    background: #fef3c7;
    border: 1px solid #f59e0b;
    color: #92400e;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
}
.alert-locked i {
    color: #f59e0b;
    margin-right: 10px;
    font-size: 18px;
}
</style>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Metode SAW</h1>
    <p class="text-gray-600">Simple Additive Weighting - Penjumlahan Terbobot</p>
    <?php if($sudah_hitung): ?>
    <div class="mt-2 inline-flex items-center px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm">
        <i class="fas fa-check-circle mr-2"></i> Perhitungan Selesai - Semua data terkunci
    </div>
    <?php elseif($ada_penilaian): ?>
    <div class="mt-2 inline-flex items-center px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm">
        <i class="fas fa-lock mr-2"></i> Step 1 & 2 terkunci - Siap hitung
    </div>
    <?php elseif($ada_bobot): ?>
    <div class="mt-2 inline-flex items-center px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm">
        <i class="fas fa-lock mr-2"></i> Step 1 terkunci - Lanjut ke penilaian
    </div>
    <?php endif; ?>
</div>

<!-- Peringatan jika data tidak cukup -->
<?php if(!$data_cukup): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-6 mb-6 text-center">
    <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-3"></i>
    <h3 class="text-xl font-bold text-red-800 mb-2">Data Tidak Lengkap!</h3>
    <p class="text-red-700 mb-4">Metode SAW membutuhkan minimal 1 kriteria dan 1 gunung.<br>Saat ini: <?= $jumlah_kriteria ?> kriteria, <?= $jumlah_gunung ?> gunung.</p>
    <div class="flex justify-center space-x-4">
        <a href="kriteria.php" class="bg-teal-500 text-white px-4 py-2 rounded-lg">Tambah Kriteria</a>
        <a href="gunung.php" class="bg-pink-500 text-white px-4 py-2 rounded-lg">Tambah Gunung</a>
    </div>
</div>
<?php endif; ?>

<!-- Progress Steps -->
<div class="mb-8 <?= !$data_cukup ? 'opacity-50 pointer-events-none' : '' ?>">
    <div class="flex items-center justify-between max-w-2xl mx-auto">
        <?php
        $steps = [
            1 => ['name' => 'Input Bobot', 'icon' => 'fa-weight-hanging', 'link' => '?step=1'],
            2 => ['name' => 'Penilaian', 'icon' => 'fa-star', 'link' => '?step=2'],
            3 => ['name' => 'Perhitungan', 'icon' => 'fa-calculator', 'link' => '?step=3'],
            4 => ['name' => 'Hasil', 'icon' => 'fa-chart-line', 'link' => '?step=4']
        ];
        
        // Semua step bisa diakses sesuai status
        $can_access_step1 = true;
        $can_access_step2 = $ada_bobot;
        $can_access_step3 = $ada_penilaian && $total_bobot_valid;
        $can_access_step4 = $sudah_hitung;
        
        foreach($steps as $step => $info):
            $is_active = $active_step == $step;
            $is_completed = ($step == 2 && $ada_bobot) || ($step == 3 && $ada_penilaian && $total_bobot_valid) || ($step == 4 && $sudah_hitung);
            
            // Tentukan apakah step bisa diakses
            $can_access = false;
            if($step == 1) $can_access = $can_access_step1;
            if($step == 2) $can_access = $can_access_step2;
            if($step == 3) $can_access = $can_access_step3;
            if($step == 4) $can_access = $can_access_step4;
            
            // Jika sudah ada hasil, semua step bisa diakses untuk view only
            if($sudah_hitung) {
                $can_access = true;
            }
        ?>
        <div class="text-center flex-1">
            <a href="<?= $can_access ? $info['link'] : 'javascript:void(0)' ?>" 
               class="block <?= !$can_access ? 'cursor-not-allowed opacity-50' : '' ?>">
                <div class="relative">
                    <?php if($step > 1): ?>
                    <div class="absolute left-0 top-5 w-full h-0.5 <?= ($is_completed || $active_step > $step) ? 'bg-pink-500' : 'bg-gray-200' ?>" style="left: -50%; width: 100%;"></div>
                    <?php endif; ?>
                    <div class="relative z-10">
                        <div class="w-10 h-10 rounded-full mx-auto flex items-center justify-center 
                            <?= $is_active ? 'step-active' : ($is_completed ? 'step-completed' : 'step-inactive') ?>">
                            <i class="fas <?= $info['icon'] ?> text-sm"></i>
                        </div>
                    </div>
                </div>
                <div class="text-xs mt-2 <?= $is_active ? 'text-pink-600 font-bold' : 'text-gray-500' ?>">
                    <?= $info['name'] ?>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Notifikasi -->
<?php if(isset($_SESSION['saw_success'])): ?>
<div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg flex items-center justify-between">
    <div><i class="fas fa-check-circle text-green-500 mr-3"></i><span class="text-green-800"><?= $_SESSION['saw_success'] ?></span></div>
    <button onclick="this.parentElement.remove()" class="text-green-600">&times;</button>
</div>
<?php unset($_SESSION['saw_success']); ?>
<?php endif; ?>

<?php if(isset($_SESSION['saw_error'])): ?>
<div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg flex items-center justify-between">
    <div><i class="fas fa-exclamation-circle text-red-500 mr-3"></i><span class="text-red-800"><?= $_SESSION['saw_error'] ?></span></div>
    <button onclick="this.parentElement.remove()" class="text-red-600">&times;</button>
</div>
<?php unset($_SESSION['saw_error']); ?>
<?php endif; ?>


<?php if($active_step == 1 && $data_cukup): 
    $existing_bobot = [];
    $res = $conn->query("SELECT id_kriteria, bobot_saw FROM kriteria");
    while($row = $res->fetch_assoc()) {
        $existing_bobot[$row['id_kriteria']] = $row['bobot_saw'];
    }
    
   
    $form_disabled = $step1_locked;
?>
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 saw-card <?= $form_disabled ? 'disabled-overlay' : '' ?>">
    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
        <i class="fas fa-weight-hanging text-pink-500 mr-3"></i>
        Step 1: Input Bobot Kriteria SAW
        <?php if($form_disabled): ?>
        <span class="ml-3 text-sm bg-orange-100 text-orange-800 px-3 py-1 rounded-full">
            <i class="fas fa-lock mr-1"></i> Data Terkunci
        </span>
        <?php endif; ?>
    </h3>
    
    <p class="text-gray-600 mb-6">Masukkan bobot untuk setiap kriteria berdasarkan kuesioner. <span class="font-bold text-pink-600">Total bobot harus = 1.000</span></p>
    
    <!-- Upload Excel Section -->
    <?php if(!$form_disabled): ?>
    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
        <h4 class="font-bold text-blue-800 mb-2 flex items-center">
            <i class="fas fa-file-excel mr-2 text-green-600"></i>
            Upload Excel Bobot Kriteria
        </h4>
        <p class="text-sm text-blue-600 mb-3">Upload file Excel yang berisi bobot kriteria (format: header K1, K2, ... dan baris BOBOT)</p>
        <div class="flex items-center gap-3">
            <form method="post" enctype="multipart/form-data" class="inline-flex items-center gap-2">
                <input type="file" name="file_excel_bobot" accept=".xlsx,.xls" required class="text-sm border rounded-lg p-1">
                <button type="submit" name="upload_bobot_excel" class="bg-blue-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-600">
                    <i class="fas fa-upload mr-1"></i> Upload Excel
                </button>
            </form>
        </div>
    </div>
    <?php else: ?>
    <div class="mb-6 p-4 bg-gray-50 border border-gray-200 rounded-lg">
        <p class="text-gray-500 text-center">
            <i class="fas fa-lock mr-2"></i> Upload Excel dinonaktifkan - Data sudah terkunci
        </p>
    </div>
    <?php endif; ?>
    
    <form method="post" id="bobotForm" class="<?= $form_disabled ? 'disabled-form' : '' ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach($kriterias as $k): ?>
            <div class="bg-gray-50 rounded-lg p-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <?= htmlspecialchars($k['nama_kriteria']) ?>
                    <span class="text-xs text-gray-500">(Tipe: <?= ucfirst($k['tipe_kriteria']) ?>)</span>
                </label>
                <div class="flex items-center">
                    <input type="number" 
                           name="bobot[<?= $k['id_kriteria'] ?>]" 
                           value="<?= $existing_bobot[$k['id_kriteria']] ?? '' ?>"
                           step="0.001"
                           min="0"
                           max="1"
                           <?= $form_disabled ? 'readonly disabled' : 'required' ?>
                           class="w-40 p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 text-center <?= $form_disabled ? 'bg-gray-100' : '' ?>">
                    <span class="ml-3 text-gray-500">x 100 = <span id="percent_<?= $k['id_kriteria'] ?>" class="font-bold text-pink-600">0</span>%</span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="mt-6 p-4 bg-gradient-to-r from-pink-50 to-teal-50 rounded-lg">
            <div class="flex justify-between items-center">
                <span class="font-bold text-gray-700">Total Bobot:</span>
                <span id="total_bobot" class="text-2xl font-bold text-pink-600">0.000</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                <div id="total_bar" class="bg-gradient-to-r from-pink-500 to-teal-500 h-2 rounded-full" style="width: 0%"></div>
            </div>
            <p id="total_status" class="text-sm mt-2"></p>
        </div>
        
        <?php if(!$form_disabled): ?>
        <div class="mt-6 flex justify-end">
            <button type="submit" name="step1_save" class="bg-gradient-to-r from-pink-500 to-teal-500 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                <i class="fas fa-arrow-right mr-2"></i> Simpan & Lanjut
            </button>
        </div>
        <?php else: ?>
        <div class="mt-6 flex justify-between">
            <div></div>
            <a href="?step=2" class="bg-gradient-to-r from-pink-500 to-teal-500 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                <i class="fas fa-arrow-right mr-2"></i> Lanjut ke Step 2
            </a>
        </div>
        <?php endif; ?>
    </form>
</div>

<script>
<?php if(!$form_disabled): ?>
const inputs = document.querySelectorAll('input[name^="bobot"]');
const totalSpan = document.getElementById('total_bobot');
const totalBar = document.getElementById('total_bar');
const totalStatus = document.getElementById('total_status');

function updateTotal() {
    let total = 0;
    inputs.forEach(input => {
        let val = parseFloat(input.value) || 0;
        total += val;
        const percentSpan = document.getElementById(`percent_${input.name.split('[')[1].split(']')[0]}`);
        if(percentSpan) percentSpan.textContent = (val * 100).toFixed(1);
    });
    
    totalSpan.textContent = total.toFixed(3);
    totalBar.style.width = Math.min(100, total * 100) + '%';
    
    if(Math.abs(total - 1) < 0.001) {
        totalStatus.innerHTML = '<i class="fas fa-check-circle text-green-500 mr-1"></i> Total bobot tepat 1.000!';
        totalStatus.className = 'text-sm mt-2 text-green-600';
    } else {
        totalStatus.innerHTML = `<i class="fas fa-exclamation-triangle text-yellow-500 mr-1"></i> Total bobot = ${total.toFixed(3)}. Harus 1.000! Selisih: ${(total - 1).toFixed(3)}`;
        totalStatus.className = 'text-sm mt-2 text-yellow-600';
    }
}

inputs.forEach(input => {
    input.addEventListener('input', updateTotal);
});
updateTotal();
<?php else: ?>
// Update display untuk view only mode
document.querySelectorAll('input[name^="bobot"]').forEach(input => {
    const val = parseFloat(input.value) || 0;
    const percentSpan = document.getElementById(`percent_${input.name.split('[')[1].split(']')[0]}`);
    if(percentSpan) percentSpan.textContent = (val * 100).toFixed(1);
});

let total = 0;
document.querySelectorAll('input[name^="bobot"]').forEach(input => {
    total += parseFloat(input.value) || 0;
});
document.getElementById('total_bobot').textContent = total.toFixed(3);
document.getElementById('total_bar').style.width = Math.min(100, total * 100) + '%';
if(Math.abs(total - 1) < 0.001) {
    document.getElementById('total_status').innerHTML = '<i class="fas fa-check-circle text-green-500 mr-1"></i> Total bobot tepat 1.000!';
    document.getElementById('total_status').className = 'text-sm mt-2 text-green-600';
} else {
    document.getElementById('total_status').innerHTML = `<i class="fas fa-exclamation-triangle text-yellow-500 mr-1"></i> Total bobot = ${total.toFixed(3)}. Harus 1.000! Selisih: ${(total - 1).toFixed(3)}`;
    document.getElementById('total_status').className = 'text-sm mt-2 text-yellow-600';
}
<?php endif; ?>
</script>


<!-- STEP 2: INPUT PENILAIAN ALTERNATIF -->

<?php elseif($active_step == 2 && $data_cukup): 
    $existing_penilaian = [];
    $res = $conn->query("SELECT * FROM penilaian");
    while($row = $res->fetch_assoc()) {
        $existing_penilaian[$row['id_kriteria']][$row['id_gunung']] = $row['nilai'];
    }
    
    // Cek apakah form harus dinonaktifkan - STEP 2 TERKUNCI JIKA ADA PENILAIAN ATAU SUDAH HITUNG
    $form_disabled = $step2_locked;
?>
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 saw-card <?= $form_disabled ? 'disabled-overlay' : '' ?>">
    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
        <i class="fas fa-star text-yellow-500 mr-3"></i>
        Step 2: Input Penilaian Alternatif
        <?php if($form_disabled): ?>
        <span class="ml-3 text-sm bg-orange-100 text-orange-800 px-3 py-1 rounded-full">
            <i class="fas fa-lock mr-1"></i> Data Terkunci
        </span>
        <?php endif; ?>
    </h3>
    
   
    
    <p class="text-gray-600 mb-6">Berikan nilai untuk setiap gunung terhadap setiap kriteria <span class="font-bold text-pink-600">(skala 1-5)</span>.</p>
    
    <!-- Upload Excel Section -->
    <?php if(!$form_disabled): ?>
    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
        <h4 class="font-bold text-blue-800 mb-2 flex items-center">
            <i class="fas fa-file-excel mr-2 text-green-600"></i>
            Upload Excel Penilaian Alternatif
        </h4>
        <p class="text-sm text-blue-600 mb-3">Upload file Excel yang berisi penilaian alternatif (format: Alternatif | K1 | K2 | K3 | K4)</p>
        <div class="flex items-center gap-3">
            <form method="post" enctype="multipart/form-data" class="inline-flex items-center gap-2">
                <input type="file" name="file_excel_penilaian" accept=".xlsx,.xls" required class="text-sm border rounded-lg p-1">
                <button type="submit" name="upload_penilaian_excel" class="bg-blue-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-600">
                    <i class="fas fa-upload mr-1"></i> Upload Excel
                </button>
            </form>
        </div>
    </div>
    <?php else: ?>
    <div class="mb-6 p-4 bg-gray-50 border border-gray-200 rounded-lg">
        <p class="text-gray-500 text-center">
            <i class="fas fa-lock mr-2"></i> Upload Excel dinonaktifkan - Data sudah terkunci
        </p>
    </div>
    <?php endif; ?>
    
    <form method="post" class="<?= $form_disabled ? 'disabled-form' : '' ?>">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 border rounded-lg">
                <thead class="bg-gradient-to-r from-pink-50 to-teal-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-bold text-gray-700">Kriteria / Gunung</th>
                        <?php foreach($gunungs as $g): ?>
                            <th class="px-4 py-3 text-center text-sm">
                                <div class="flex flex-col items-center">
                                    <?php if(!empty($g['foto'])): ?>
                                    <img src="<?= htmlspecialchars($g['foto']) ?>" class="w-10 h-10 rounded-full object-cover mb-1" onerror="this.src='https://via.placeholder.com/40?text=Gunung'">
                                    <?php else: ?>
                                    <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center mb-1">
                                        <i class="fas fa-mountain text-gray-400"></i>
                                    </div>
                                    <?php endif; ?>
                                    <span class="text-xs font-medium"><?= htmlspecialchars($g['nama_gunung']) ?></span>
                                </div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach($kriterias as $k): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium bg-gray-50">
                            <?= htmlspecialchars($k['nama_kriteria']) ?>
                            <span class="text-xs text-gray-500 block">(<?= ucfirst($k['tipe_kriteria']) ?>)</span>
                        </td>
                        <?php foreach($gunungs as $g): ?>
                            <td class="px-4 py-3 text-center">
                                <input type="number" 
                                       name="nilai[<?= $k['id_kriteria'] ?>][<?= $g['id_gunung'] ?>]"
                                       value="<?= $existing_penilaian[$k['id_kriteria']][$g['id_gunung']] ?? '' ?>"
                                       step="0.01"
                                       min="0"
                                       max="5"
                                       <?= $form_disabled ? 'readonly disabled' : '' ?>
                                       class="w-20 p-2 border border-gray-300 rounded-lg text-center focus:ring-2 focus:ring-pink-500 <?= $form_disabled ? 'bg-gray-100' : '' ?>">
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-6 flex justify-between">
            <a href="?step=1" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-300 transition-all">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Step 1
            </a>
            <?php if(!$form_disabled): ?>
            <button type="submit" name="step2_save" class="bg-gradient-to-r from-pink-500 to-teal-500 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all">
                <i class="fas fa-save mr-2"></i> Simpan & Lanjut
            </button>
            <?php else: ?>
            <a href="?step=3" class="bg-gradient-to-r from-pink-500 to-teal-500 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                <i class="fas fa-arrow-right mr-2"></i> Lanjut ke Step 3
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>


<!-- STEP 3: PROSES PERHITUNGAN -->

<?php elseif($active_step == 3 && $data_cukup): ?>
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 text-center saw-card">
    <div class="py-12">
        <div class="w-24 h-24 rounded-full bg-gradient-to-r from-pink-100 to-teal-100 flex items-center justify-center mx-auto mb-6 <?= $sudah_hitung ? '' : 'animate-pulse' ?>">
            <i class="fas fa-calculator text-pink-500 text-4xl"></i>
        </div>
        <h3 class="text-2xl font-bold text-gray-800 mb-4">
            <?= $sudah_hitung ? 'Perhitungan Sudah Selesai' : 'Siap Menghitung SAW' ?>
        </h3>
        <p class="text-gray-600 mb-8">
            <?= $sudah_hitung ? 'Data bobot dan penilaian sudah lengkap dan perhitungan sudah dilakukan.' : 'Data bobot dan penilaian sudah lengkap. Klik tombol di bawah untuk memulai perhitungan.' ?>
        </p>
        
        <?php if(!$sudah_hitung): ?>
        <form method="post">
            <button type="submit" name="step3_hitung" class="bg-gradient-to-r from-pink-500 to-teal-500 text-white px-8 py-4 rounded-lg text-lg font-bold hover:opacity-90 transition-all shadow-lg">
                <i class="fas fa-play-circle mr-3"></i> Hitung SAW Sekarang
            </button>
        </form>
        <?php else: ?>
        <a href="?step=4" class="bg-gradient-to-r from-pink-500 to-teal-500 text-white px-8 py-4 rounded-lg text-lg font-bold hover:opacity-90 transition-all shadow-lg inline-block">
            <i class="fas fa-chart-line mr-3"></i> Lihat Hasil Perhitungan
        </a>
        <?php endif; ?>
        
    
    </div>
</div>


<!-- STEP 4: HASIL PERHITUNGAN -->

<?php elseif($active_step == 4 && $sudah_hitung): 
    $hasil = $_SESSION['saw_hasil'] ?? null;
    $rank = 1;
?>
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 saw-card">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-gray-800 flex items-center">
            <i class="fas fa-trophy text-yellow-500 mr-3"></i>
            Hasil Perhitungan SAW
        </h3>
        <div class="space-x-2">
            <a href="?clear_all" class="text-red-600 hover:text-red-800 px-4 py-2 rounded-lg border border-red-200" onclick="return confirm('Hapus semua data SAW? Data yang sudah dihitung akan hilang dan Anda bisa memulai dari awal.')">
                <i class="fas fa-trash mr-1"></i> Reset Semua Data
            </a>
        </div>
    </div>
    
    <!-- Bobot Kriteria Summary -->
    <div class="mb-6">
        <h4 class="font-bold text-gray-800 mb-3 flex items-center">
            <i class="fas fa-weight-hanging text-pink-500 mr-2"></i>
            Bobot Kriteria SAW
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
            <?php foreach($bobot_kriteria as $b): ?>
            <div class="bg-gray-50 rounded-lg p-3">
                <div class="flex justify-between text-sm">
                    <span class="font-medium"><?= htmlspecialchars($b['nama_kriteria']) ?></span>
                    <span class="font-bold text-pink-600"><?= number_format($b['bobot_saw'] * 100, 2) ?>%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-1.5 mt-1">
                    <div class="bg-pink-500 h-1.5 rounded-full" style="width: <?= min(100, $b['bobot_saw'] * 100) ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Ranking Table -->
    <div class="overflow-x-auto mb-6">
        <table class="min-w-full divide-y divide-gray-200 border rounded-lg">
            <thead class="bg-gradient-to-r from-pink-50 to-teal-50">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-bold">Peringkat</th>
                    <th class="px-4 py-3 text-left text-sm font-bold">Gunung</th>
                    <th class="px-4 py-3 text-left text-sm font-bold">Nilai SAW</th>
                    <th class="px-4 py-3 text-left text-sm font-bold">Rekomendasi</th>
                    <th class="px-4 py-3 text-center text-sm font-bold">Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach($hasil_akhir as $r): ?>
                <tr class="hover:bg-gray-50 transition-colors <?= $rank == 1 ? 'bg-yellow-50' : '' ?>">
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full <?= $rank == 1 ? 'bg-yellow-400 text-yellow-900' : 'bg-gray-200 text-gray-700' ?> font-bold">
                            <?= $rank++ ?>
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <a href="detail_gunung.php?id=<?= $r['id_gunung'] ?>" class="flex items-center group">
                            <?php if(!empty($r['foto'])): ?>
                            <img src="<?= htmlspecialchars($r['foto']) ?>" class="w-10 h-10 rounded-lg object-cover mr-3 border" onerror="this.src='https://via.placeholder.com/40?text=Gunung'">
                            <?php else: ?>
                            <div class="w-10 h-10 rounded-lg bg-gray-200 flex items-center justify-center mr-3">
                                <i class="fas fa-mountain text-gray-400"></i>
                            </div>
                            <?php endif; ?>
                            <div>
                                <div class="font-bold text-gray-800 group-hover:text-pink-600 transition-colors">
                                    <?= htmlspecialchars($r['nama_gunung']) ?>
                                </div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($r['lokasi']) ?></div>
                            </div>
                        </a>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                <div class="bg-gradient-to-r from-pink-500 to-teal-500 h-2 rounded-full" style="width: <?= min(100, $r['nilai_saw'] * 100) ?>%"></div>
                            </div>
                            <span class="font-bold text-gray-800"><?= number_format($r['nilai_saw'], 3) ?></span>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <?php if($rank-1 == 1): ?>
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-800">
                                <i class="fas fa-crown mr-1"></i> Terbaik
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400 text-xs">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <a href="saw_detail.php?id=<?= $r['id_gunung'] ?>" class="text-pink-600 hover:text-pink-800 text-sm">
                            <i class="fas fa-chart-line mr-1"></i> Perhitungan
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Navigation Buttons -->
    <div class="mt-6 pt-6 border-t flex justify-between">
        <div class="space-x-3">
            <a href="?step=3" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Step 3
            </a>
            <a href="?step=2" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all">
                <i class="fas fa-table mr-2"></i> Lihat Penilaian
            </a>
            <a href="?step=1" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all">
                <i class="fas fa-weight-hanging mr-2"></i> Lihat Bobot
            </a>
        </div>
        <div class="space-x-3">
            <a href="ahp.php" class="bg-indigo-500 text-white px-4 py-2 rounded-lg hover:bg-indigo-600 transition-all">
                <i class="fas fa-chart-bar mr-2"></i> Lihat AHP
            </a>
            <a href="hasil.php" class="bg-gradient-to-r from-pink-500 to-teal-500 text-white px-4 py-2 rounded-lg hover:opacity-90 transition-all">
                <i class="fas fa-chart-line mr-2"></i> Rekomendasi Akhir
            </a>
        </div>
    </div>
</div>


<!-- DEFAULT: TAMPILKAN PESAN UNTUK MEMULAI -->

<?php else: ?>
<div class="bg-gradient-to-r from-yellow-50 to-orange-50 border border-yellow-200 rounded-lg p-8 text-center">
    <i class="fas fa-calculator text-yellow-500 text-5xl mb-4"></i>
    <h3 class="text-xl font-bold text-gray-800 mb-2">Belum Ada Data SAW</h3>
    <p class="text-gray-600 mb-6">Silakan mulai dengan mengisi bobot kriteria terlebih dahulu.</p>
    <a href="?step=1" class="bg-gradient-to-r from-pink-500 to-teal-500 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all inline-flex items-center">
        <i class="fas fa-play-circle mr-2"></i> Mulai SAW
    </a>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../views/footer.php'; ?>