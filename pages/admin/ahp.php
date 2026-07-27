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

if(isset($_GET['reset']) || isset($_POST['reset'])) {
    unset($_SESSION['ahp_step']);
    unset($_SESSION['ahp_hasil']);
    unset($_SESSION['ahp_success']);
    unset($_SESSION['ahp_error']);
    header("Location: ahp.php");
    exit;
}


// HAPUS SEMUA DATA AHP

if(isset($_GET['clear_all'])) {

    $conn->query("TRUNCATE TABLE perbandingan_kriteria_ahp");
    $conn->query("TRUNCATE TABLE perbandingan_alternatif_ahp");

    $conn->query("UPDATE kriteria SET bobot_ahp = NULL");
    
    $conn->query("UPDATE hasil_perhitungan SET status_ahp = 'belum', nilai_ahp = NULL, peringkat_ahp = NULL");
    
    unset($_SESSION['ahp_step']);
    unset($_SESSION['ahp_hasil']);
    
    $_SESSION['ahp_success'] = "Semua data AHP telah direset! Silakan mulai dari awal.";
    header("Location: ahp.php");
    exit;
}

// Ambil data
$gunungs = $conn->query("SELECT * FROM gunung ORDER BY id_gunung")->fetch_all(MYSQLI_ASSOC);
$kriterias = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
$jumlah_kriteria = count($kriterias);
$jumlah_gunung = count($gunungs);
$data_cukup = ($jumlah_kriteria >= 2 && $jumlah_gunung >= 2);

// Cek status
$sudah_hitung = false;
$hasil_ada = $conn->query("SELECT COUNT(*) as c FROM hasil_perhitungan WHERE status_ahp = 'selesai'")->fetch_assoc();
if($hasil_ada && $hasil_ada['c'] > 0) {
    $sudah_hitung = true;
}

$ada_perbandingan_kriteria = false;
$cek_kriteria = $conn->query("SELECT COUNT(*) as c FROM perbandingan_kriteria_ahp")->fetch_assoc();
if($cek_kriteria && $cek_kriteria['c'] > 0) {
    $ada_perbandingan_kriteria = true;
}

$ada_perbandingan_alternatif = false;
$cek_alternatif = $conn->query("SELECT COUNT(*) as c FROM perbandingan_alternatif_ahp")->fetch_assoc();
if($cek_alternatif && $cek_alternatif['c'] > 0) {
    $ada_perbandingan_alternatif = true;
}




$step1_locked = $ada_perbandingan_kriteria || $sudah_hitung;

$step2_locked = $ada_perbandingan_alternatif || $sudah_hitung;


$active_step = 1;

if(isset($_GET['step']) && is_numeric($_GET['step'])) {
    $requested_step = (int)$_GET['step'];
    
    // Validasi akses ke step
    if($requested_step == 1) {
        $active_step = 1;
    } elseif($requested_step == 2 && $ada_perbandingan_kriteria) {
        $active_step = 2;
    } elseif($requested_step == 3 && $ada_perbandingan_alternatif) {
        $active_step = 3;
    } elseif($requested_step == 4 && $sudah_hitung) {
        $active_step = 4;
    } else {
        if($sudah_hitung) {
            $active_step = 4;
        } elseif($ada_perbandingan_alternatif) {
            $active_step = 3;
        } elseif($ada_perbandingan_kriteria) {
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
            WHERE h.status_ahp = 'selesai'
            ORDER BY h.peringkat_ahp ASC
        ")->fetch_all(MYSQLI_ASSOC);
        $bobot_kriteria = $conn->query("SELECT nama_kriteria, bobot_ahp FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
    } elseif($ada_perbandingan_alternatif) {
        $active_step = 3;
    } elseif($ada_perbandingan_kriteria) {
        $active_step = 2;
    }
}


if($sudah_hitung) {
    $hasil_akhir = $conn->query("
        SELECT h.*, g.nama_gunung, g.lokasi, g.foto, g.id_gunung
        FROM hasil_perhitungan h 
        JOIN gunung g ON h.id_gunung = g.id_gunung 
        WHERE h.status_ahp = 'selesai'
        ORDER BY h.peringkat_ahp ASC
    ")->fetch_all(MYSQLI_ASSOC);
    $bobot_kriteria = $conn->query("SELECT nama_kriteria, bobot_ahp FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
}

if(isset($_SESSION['ahp_step']) && !$sudah_hitung) {
    $active_step = $_SESSION['ahp_step'];
}


function clean($str) {
    return strtolower(trim(preg_replace('/\s+/', ' ', $str)));
}

// FUNGSI HITUNG AHP 

function hitungAHPLengkap($matrix, $nama_items = null) {
    $n = count($matrix);
    
    if($n == 0) {
        return ['error' => 'Matriks kosong'];
    }
    
    // STEP 1: Hitung jumlah per kolom
    $columnSums = array_fill(0, $n, 0);
    for($j = 0; $j < $n; $j++) {
        for($i = 0; $i < $n; $i++) {
            $value = isset($matrix[$i][$j]) ? (float)$matrix[$i][$j] : 1;
            $columnSums[$j] += $value;
        }
    }
    
    // STEP 2: Normalisasi matriks
    $normalized = [];
    for($i = 0; $i < $n; $i++) {
        for($j = 0; $j < $n; $j++) {
            $value = isset($matrix[$i][$j]) ? (float)$matrix[$i][$j] : 1;
            $normalized[$i][$j] = $value / $columnSums[$j];
        }
    }
    
    // STEP 3: Hitung bobot (rata-rata baris)
    $bobot = [];
    for($i = 0; $i < $n; $i++) {
        $bobot[$i] = array_sum($normalized[$i]) / $n;
    }
    
    // STEP 4: Hitung lambda max
    $lambdaMax = 0;
    for($i = 0; $i < $n; $i++) {
        $rowSum = 0;
        for($j = 0; $j < $n; $j++) {
            $value = isset($matrix[$i][$j]) ? (float)$matrix[$i][$j] : 1;
            $rowSum += $value * $bobot[$j];
        }
        if($bobot[$i] != 0) {
            $lambdaMax += $rowSum / $bobot[$i];
        } else {
            $lambdaMax += $n;
        }
    }
    $lambdaMax /= $n;
    
    // STEP 5: Hitung CI dan CR
    $CI = ($lambdaMax - $n) / ($n - 1);
    $RI = [1=>0, 2=>0, 3=>0.58, 4=>0.9, 5=>1.12, 6=>1.24, 7=>1.32, 8=>1.41, 9=>1.45, 10=>1.49, 11=>1.51, 12=>1.48, 13=>1.56, 14=>1.57, 15=>1.59];
    $ri_value = isset($RI[$n]) ? $RI[$n] : 1.5;
    $CR = $CI / $ri_value;
    
    return [
        'n' => $n,
        'matrix' => $matrix,
        'column_sums' => $columnSums,
        'normalized' => $normalized,
        'bobot' => $bobot,
        'lambda_max' => $lambdaMax,
        'ci' => $CI,
        'cr' => $CR,
        'ri' => $ri_value,
        'konsisten' => $CR < 0.1,
        'nama_items' => $nama_items
    ];
}


// FUNGSI SIMPAN MATRIKS ALTERNATIF 

function simpanMatrixAlternatif($conn, $id_kriteria, $matrix_data, $gunung_names, $id_gunung_by_name) {
    $n = count($matrix_data);
    
    if ($n == 0 || count($gunung_names) == 0) {
        return;
    }
    
    $index_to_id = [];
    foreach ($gunung_names as $idx => $nama) {
        if (isset($id_gunung_by_name[$nama])) {
            $index_to_id[$idx] = $id_gunung_by_name[$nama];
        }
    }
    
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
            $id1 = $index_to_id[$i] ?? null;
            $id2 = $index_to_id[$j] ?? null;
            $nilai = isset($matrix_data[$i][$j]) ? floatval(str_replace(',', '.', $matrix_data[$i][$j])) : 1;
            
            // Validasi nilai
            if ($nilai <= 0) $nilai = 1;
            
            if ($id1 && $id2) {
                $stmt = $conn->prepare("
                    INSERT INTO perbandingan_alternatif_ahp 
                    (id_kriteria, alternatif_1, alternatif_2, nilai_perbandingan)
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE nilai_perbandingan = VALUES(nilai_perbandingan)
                ");
                $stmt->bind_param("iiid", $id_kriteria, $id1, $id2, $nilai);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
}


// UPLOAD EXCEL - PERBANDINGAN KRITERIA 

if(isset($_POST['upload_kriteria_excel'])) {

    if($step1_locked) {
        $_SESSION['ahp_error'] = "Tidak dapat mengupload karena data perbandingan kriteria sudah ada. Gunakan tombol Reset jika ingin mengubah.";
        header("Location: ahp.php");
        exit;
    }

    if(!$data_cukup) {
        $_SESSION['ahp_error'] = "Data tidak lengkap! Minimal 2 kriteria dan 2 gunung.";
        header("Location: ahp.php");
        exit;
    }

    if(isset($_FILES['file_excel_kriteria']) && $_FILES['file_excel_kriteria']['error'] == 0) {

        require_once __DIR__.'/../../vendor/autoload.php';

        $file = $_FILES['file_excel_kriteria']['tmp_name'];
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        
        $rows = $sheet->toArray(null, true, true, true);

        if(count($rows) < 2) {
            $_SESSION['ahp_error'] = "Format Excel tidak valid!";
            header("Location: ahp.php");
            exit;
        }

        $header = $rows[1];
        $nama_kriteria_excel = [];

        foreach ($header as $col => $value) {
            if ($col != 'A' && !empty($value)) {
                $nama_kriteria_excel[] = clean($value);
            }
        }

        $kriterias_db = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
        $nama_kriteria_db = array_map(function($k){ return clean($k['nama_kriteria']); }, $kriterias_db);

        $excel_sorted = $nama_kriteria_excel;
        $db_sorted = $nama_kriteria_db;
        sort($excel_sorted);
        sort($db_sorted);

        if ($excel_sorted !== $db_sorted) {
            $_SESSION['ahp_error'] = "Nama kriteria tidak cocok!<br>
                Excel: " . implode(', ', $nama_kriteria_excel) . "<br>
                Database: " . implode(', ', $nama_kriteria_db);
            header("Location: ahp.php");
            exit;
        }

        $id_kriteria_by_name = [];
        foreach ($kriterias_db as $k) {
            $id_kriteria_by_name[clean($k['nama_kriteria'])] = $k['id_kriteria'];
        }

        $valid_rows = [];
        foreach ($rows as $i => $row) {
            if ($i == 1) continue; // skip header
            if (!empty(trim($row['A'] ?? ''))) {
                $valid_rows[] = $row;
            }
        }
        
        // Hapus data lama
        $conn->query("TRUNCATE TABLE perbandingan_kriteria_ahp");

        $jumlah_kriteria = count($valid_rows);

        for($i = 0; $i < $jumlah_kriteria; $i++) {
            $nama_i = clean($valid_rows[$i]['A']);
            $id1 = $id_kriteria_by_name[$nama_i] ?? null;

            for($j = 0; $j < $jumlah_kriteria; $j++) {
                $nama_j = clean($valid_rows[$j]['A']);
                $id2 = $id_kriteria_by_name[$nama_j] ?? null;
                
                // Ambil nilai dari Excel (kolom B, C, D, ...)
                $colIndex = chr(66 + $j); // B = 66
                $nilai = isset($valid_rows[$i][$colIndex]) ? floatval(str_replace(',', '.', $valid_rows[$i][$colIndex])) : 1;
                
                // Validasi nilai
                if($nilai <= 0) $nilai = 1;
                
                if($id1 && $id2) {
                    $stmt = $conn->prepare("
                        INSERT INTO perbandingan_kriteria_ahp 
                        (kriteria_1, kriteria_2, nilai_perbandingan) 
                        VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE nilai_perbandingan = VALUES(nilai_perbandingan)
                    ");
                    $stmt->bind_param("iid", $id1, $id2, $nilai);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        $_SESSION['ahp_step'] = 2;
        $_SESSION['ahp_success'] = "Upload Excel berhasil! Matriks lengkap tersimpan.";
        header("Location: ahp.php");
        exit;

    } else {
        $_SESSION['ahp_error'] = "Gagal upload file!";
        header("Location: ahp.php");
        exit;
    }
}


// UPLOAD EXCEL - PERBANDINGAN ALTERNATIF 

if(isset($_POST['upload_alternatif_excel'])) {

    
    if($step2_locked) {
        $_SESSION['ahp_error'] = "Tidak dapat mengupload karena data perbandingan alternatif sudah ada. Gunakan tombol Reset jika ingin mengubah.";
        header("Location: ahp.php");
        exit;
    }

    if(isset($_FILES['file_excel_alternatif']) && $_FILES['file_excel_alternatif']['error'] == 0) {

        require_once __DIR__.'/../../vendor/autoload.php';

        $file = $_FILES['file_excel_alternatif']['tmp_name'];
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();

        $rows = $sheet->toArray(null, true, true, true);

        // DATA DB
        $kriterias_db = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
        $gunungs_db = $conn->query("SELECT * FROM gunung ORDER BY id_gunung")->fetch_all(MYSQLI_ASSOC);

        // mapping
        $id_kriteria_by_name = [];
        foreach($kriterias_db as $k) {
            $id_kriteria_by_name[clean($k['nama_kriteria'])] = $k['id_kriteria'];
        }

        $id_gunung_by_name = [];
        foreach($gunungs_db as $g) {
            $id_gunung_by_name[clean($g['nama_gunung'])] = $g['id_gunung'];
        }

        // reset tabel
        $conn->query("TRUNCATE TABLE perbandingan_alternatif_ahp");

        
        $current_kriteria = null;
        $matrix_data = [];
        $in_matrix_block = false;
        $gunung_names_in_matrix = [];
        
        $kriteria_keywords = [
            'ketinggian' => 'ketinggian',
            'tingkat kesulitan' => 'tingkat kesulitan',
            'kesulitan' => 'tingkat kesulitan',
            'aksesibilitas' => 'aksesibilitas',
            'ketersediaan air' => 'ketersediaan air',
            'air' => 'ketersediaan air'
        ];

        foreach ($rows as $i => $row) {
            $firstCol = trim($row['A'] ?? '');
            $cleanFirstCol = clean($firstCol);

            foreach ($kriteria_keywords as $keyword => $kriteria_name) {
                if (stripos($cleanFirstCol, $keyword) !== false) {
                  
                    if ($current_kriteria && !empty($matrix_data)) {
                        simpanMatrixAlternatif($conn, $current_kriteria, $matrix_data, $gunung_names_in_matrix, $id_gunung_by_name);
                    }
                    
        
                    foreach ($id_kriteria_by_name as $nama_k => $id_k) {
                        if (stripos($nama_k, $keyword) !== false || stripos($keyword, $nama_k) !== false) {
                            $current_kriteria = $id_k;
                            break;
                        }
                    }
                    
                    $matrix_data = [];
                    $gunung_names_in_matrix = [];
                    $in_matrix_block = false;
                    continue;
                }
            }

        
            if (stripos($cleanFirstCol, 'alternatif') !== false) {
                $in_matrix_block = true;
                
                for ($col = 1; $col <= 10; $col++) {
                    $colLetter = chr(65 + $col); 
                    if (isset($row[$colLetter])) {
                        $gunung_name = clean($row[$colLetter]);
                        if (!empty($gunung_name)) {
                            $gunung_names_in_matrix[] = $gunung_name;
                        }
                    }
                }
                continue;
            }

            
            if (stripos($cleanFirstCol, 'total') !== false) {
                if ($current_kriteria && !empty($matrix_data)) {
                    simpanMatrixAlternatif($conn, $current_kriteria, $matrix_data, $gunung_names_in_matrix, $id_gunung_by_name);
                }
                $in_matrix_block = false;
                continue;
            }

            
            if ($in_matrix_block && $current_kriteria && !empty($firstCol) && $firstCol !== 'Alternatif') {
                $gunung_name_row = clean($firstCol);
                
            
                if (isset($id_gunung_by_name[$gunung_name_row])) {
                    $row_values = [];
                    
                    for ($col = 1; $col <= count($gunung_names_in_matrix); $col++) {
                        $colLetter = chr(65 + $col);
                        $value = isset($row[$colLetter]) ? $row[$colLetter] : 1;
                        $row_values[] = $value;
                    }
                    
                    $matrix_data[] = $row_values;
                }
            }
        }

        if ($current_kriteria && !empty($matrix_data)) {
            simpanMatrixAlternatif($conn, $current_kriteria, $matrix_data, $gunung_names_in_matrix, $id_gunung_by_name);
        }

        $_SESSION['ahp_step'] = 3;
        $_SESSION['ahp_success'] = "Upload alternatif berhasil! Matriks lengkap tersimpan.";
        header("Location: ahp.php");
        exit;

    } else {
        $_SESSION['ahp_error'] = "Gagal upload file!";
        header("Location: ahp.php");
        exit;
    }
}


// STEP 1: PERBANDINGAN KRITERIA 

if(isset($_POST['step1_save'])) {
  
    if($step1_locked) {
        $_SESSION['ahp_error'] = "Tidak dapat menyimpan karena data perbandingan kriteria sudah ada. Gunakan tombol Reset jika ingin mengubah.";
        header("Location: ahp.php");
        exit;
    }
    
    if(!$data_cukup) {
        $_SESSION['ahp_error'] = "Data tidak lengkap! Minimal 2 kriteria dan 2 gunung.";
        header("Location: ahp.php");
        exit;
    }
    
    $conn->query("TRUNCATE TABLE perbandingan_kriteria_ahp");
    

    for($i = 0; $i < $jumlah_kriteria; $i++) {
        for($j = 0; $j < $jumlah_kriteria; $j++) {
            $id1 = $kriterias[$i]['id_kriteria'];
            $id2 = $kriterias[$j]['id_kriteria'];
            $nilai = isset($_POST["nilai_k_{$id1}_{$id2}"]) ? (float)$_POST["nilai_k_{$id1}_{$id2}"] : 1;
            if($nilai <= 0) $nilai = 1;
            
            $stmt = $conn->prepare("
                INSERT INTO perbandingan_kriteria_ahp (kriteria_1, kriteria_2, nilai_perbandingan) 
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE nilai_perbandingan = VALUES(nilai_perbandingan)
            ");
            $stmt->bind_param("iid", $id1, $id2, $nilai);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    $_SESSION['ahp_step'] = 2;
    $_SESSION['ahp_success'] = "Perbandingan kriteria berhasil disimpan!";
    header("Location: ahp.php");
    exit;
}


// STEP 2: PERBANDINGAN ALTERNATIF 

if(isset($_POST['step2_save'])) {
   
    if($step2_locked) {
        $_SESSION['ahp_error'] = "Tidak dapat menyimpan karena data perbandingan alternatif sudah ada. Gunakan tombol Reset jika ingin mengubah.";
        header("Location: ahp.php");
        exit;
    }
    
    $conn->query("TRUNCATE TABLE perbandingan_alternatif_ahp");
    
    foreach($kriterias as $k) {
        $id_kriteria = $k['id_kriteria'];
        
        for($i = 0; $i < $jumlah_gunung; $i++) {
            for($j = 0; $j < $jumlah_gunung; $j++) {
                $id1 = $gunungs[$i]['id_gunung'];
                $id2 = $gunungs[$j]['id_gunung'];
                $nilai = isset($_POST["nilai_a_{$id_kriteria}_{$id1}_{$id2}"]) ? (float)$_POST["nilai_a_{$id_kriteria}_{$id1}_{$id2}"] : 1;
                if($nilai <= 0) $nilai = 1;
                
                $stmt = $conn->prepare("
                    INSERT INTO perbandingan_alternatif_ahp (id_kriteria, alternatif_1, alternatif_2, nilai_perbandingan) 
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE nilai_perbandingan = VALUES(nilai_perbandingan)
                ");
                $stmt->bind_param("iiid", $id_kriteria, $id1, $id2, $nilai);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
    
    $_SESSION['ahp_step'] = 3;
    $_SESSION['ahp_success'] = "Perbandingan alternatif berhasil disimpan!";
    header("Location: ahp.php");
    exit;
}


if(isset($_POST['step3_hitung'])) {
    // Cek data
    $cekKriteria = $conn->query("SELECT COUNT(*) as c FROM perbandingan_kriteria_ahp")->fetch_assoc();
    if($cekKriteria['c'] == 0) {
        $_SESSION['ahp_error'] = "Data perbandingan kriteria belum diisi!";
        $_SESSION['ahp_step'] = 1;
        header("Location: ahp.php");
        exit;
    }
    
    $cekAlternatif = $conn->query("SELECT COUNT(*) as c FROM perbandingan_alternatif_ahp")->fetch_assoc();
    if($cekAlternatif['c'] == 0) {
        $_SESSION['ahp_error'] = "Data perbandingan alternatif belum diisi!";
        $_SESSION['ahp_step'] = 2;
        header("Location: ahp.php");
        exit;
    }
    
    
    // 1. HITUNG BOBOT KRITERIA 
    
    $matrixKriteria = array_fill(0, $jumlah_kriteria, array_fill(0, $jumlah_kriteria, 1));
    $idToIndexK = [];
    foreach($kriterias as $idx => $k) {
        $idToIndexK[$k['id_kriteria']] = $idx;
    }
    
    // Ambil SEMUA data perbandingan dari database 
    $perbandinganK = $conn->query("SELECT * FROM perbandingan_kriteria_ahp")->fetch_all(MYSQLI_ASSOC);
    foreach($perbandinganK as $p) {
        $i = $idToIndexK[$p['kriteria_1']];
        $j = $idToIndexK[$p['kriteria_2']];
        
        $matrixKriteria[$i][$j] = (float)$p['nilai_perbandingan'];
    }
    
    $nama_kriteria = array_column($kriterias, 'nama_kriteria');
    $hasilKriteria = hitungAHPLengkap($matrixKriteria, $nama_kriteria);
    $bobotKriteria = $hasilKriteria['bobot'];
    
    
    // 2. HITUNG BOBOT ALTERNATIF 
    
    $idToIndexG = [];
    foreach($gunungs as $idx => $g) {
        $idToIndexG[$g['id_gunung']] = $idx;
    }
    
    $bobotAlternatif = [];
    $hasilAlternatif = [];
    $matrix_bobot_alternatif = [];
    
    foreach($kriterias as $k) {
        $id_k = $k['id_kriteria'];
        $nama_k = $k['nama_kriteria'];
        $matrixAlt = array_fill(0, $jumlah_gunung, array_fill(0, $jumlah_gunung, 1));
        
        // Ambil SEMUA data perbandingan alternatif untuk kriteria 
        $perbandinganAlt = $conn->query("SELECT * FROM perbandingan_alternatif_ahp WHERE id_kriteria = $id_k")->fetch_all(MYSQLI_ASSOC);
        foreach($perbandinganAlt as $p) {
            if(isset($idToIndexG[$p['alternatif_1']]) && isset($idToIndexG[$p['alternatif_2']])) {
                $i = $idToIndexG[$p['alternatif_1']];
                $j = $idToIndexG[$p['alternatif_2']];
                // GUNAKAN NILAI APA ADANYA, TIDAK PERLU DIBALIK
                $matrixAlt[$i][$j] = (float)$p['nilai_perbandingan'];
            }
        }
        
        $nama_gunung = array_column($gunungs, 'nama_gunung');
        $hasilAlt = hitungAHPLengkap($matrixAlt, $nama_gunung);
        $bobotAlternatif[$id_k] = $hasilAlt['bobot'];
        $hasilAlternatif[$id_k] = $hasilAlt;
        
        foreach($gunungs as $idx_g => $g) {
            $matrix_bobot_alternatif[$g['id_gunung']][$id_k] = $hasilAlt['bobot'][$idx_g];
        }
    }
    
    
    // 3. HITUNG NILAI AKHIR ALTERNATIF
    
    $nilaiAkhir = [];
    $step_by_step = [];
    
    foreach($gunungs as $idx_g => $g) {
        $total = 0;
        $step_by_step[$g['id_gunung']] = [
            'nama' => $g['nama_gunung'],
            'foto' => $g['foto'],
            'lokasi' => $g['lokasi'],
            'details' => []
        ];
        
        foreach($kriterias as $idx_k => $k) {
            $bobot_alt = $bobotAlternatif[$k['id_kriteria']][$idx_g];
            $bobot_krit = $bobotKriteria[$idx_k];
            $kontribusi = $bobot_alt * $bobot_krit;
            $total += $kontribusi;
            
            $step_by_step[$g['id_gunung']]['details'][] = [
                'kriteria' => $k['nama_kriteria'],
                'bobot_alternatif' => $bobot_alt,
                'bobot_kriteria' => $bobot_krit,
                'kontribusi' => $kontribusi,
                'bobot_alternatif_persen' => $bobot_alt * 100,
                'bobot_kriteria_persen' => $bobot_krit * 100,
                'rumus' => number_format($bobot_alt, 3) . " × " . number_format($bobot_krit, 3)
            ];
        }
        
        $nilaiAkhir[$g['id_gunung']] = $total;
        $step_by_step[$g['id_gunung']]['total'] = $total;
    }
    
    // Urutkan
    arsort($nilaiAkhir);
    $ranking = [];
    $rank = 1;
    foreach($nilaiAkhir as $idg => $skor) {
        $ranking[$idg] = $rank++;
    }
    
    // Simpan ke database
    $conn->begin_transaction();
    try {
        foreach($nilaiAkhir as $idg => $skor) {
            $cek = $conn->query("SELECT id_hasil FROM hasil_perhitungan WHERE id_gunung = $idg");
            if($cek->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE hasil_perhitungan SET nilai_ahp = ?, peringkat_ahp = ?, status_ahp = 'selesai' WHERE id_gunung = ?");
                $stmt->bind_param("dii", $skor, $ranking[$idg], $idg);
            } else {
                $stmt = $conn->prepare("INSERT INTO hasil_perhitungan (id_gunung, nilai_ahp, peringkat_ahp, status_ahp) VALUES (?, ?, ?, 'selesai')");
                $stmt->bind_param("idi", $idg, $skor, $ranking[$idg]);
            }
            $stmt->execute();
            $stmt->close();
        }
        
        foreach($kriterias as $idx => $k) {
            $stmt = $conn->prepare("UPDATE kriteria SET bobot_ahp = ? WHERE id_kriteria = ?");
            $stmt->bind_param("di", $bobotKriteria[$idx], $k['id_kriteria']);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->commit();
        $_SESSION['ahp_step'] = 4;
        $_SESSION['ahp_success'] = "Perhitungan AHP selesai!";
        $_SESSION['ahp_hasil'] = [
            'nilai_akhir' => $nilaiAkhir,
            'ranking' => $ranking,
            'step_by_step' => $step_by_step,
            'bobot_kriteria' => $bobotKriteria,
            'hasil_kriteria' => $hasilKriteria,
            'hasil_alternatif' => $hasilAlternatif,
            'matrix_bobot_alternatif' => $matrix_bobot_alternatif,
            'gunungs' => $gunungs,
            'kriterias' => $kriterias
        ];
        header("Location: ahp.php");
        exit;
        
    } catch(Exception $e) {
        $conn->rollback();
        $_SESSION['ahp_error'] = "Gagal menyimpan hasil: " . $e->getMessage();
        header("Location: ahp.php");
        exit;
    }
}

include __DIR__ . '/../../views/header_admin.php';
?>

<style>
.ahp-card {
    transition: transform 0.2s, box-shadow 0.2s;
}
.ahp-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
}
.step-active {
    background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
    color: white;
    box-shadow: 0 4px 10px rgba(99, 102, 241, 0.3);
}
.step-completed {
    background: #10b981;
    color: white;
}
.step-inactive {
    background: #e5e7eb;
    color: #6b7280;
}
.gunung-thumb {
    width: 40px;
    height: 40px;
    object-fit: cover;
    border-radius: 8px;
}
.consistency-good {
    background: #f0fdf4;
    border-left: 4px solid #22c55e;
}
.consistency-bad {
    background: #fef2f2;
    border-left: 4px solid #ef4444;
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
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Metode AHP</h1>
    <p class="text-gray-600">Analytic Hierarchy Process - Perbandingan Berpasangan</p>
    <?php if($sudah_hitung): ?>
    <div class="mt-2 inline-flex items-center px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm">
        <i class="fas fa-check-circle mr-2"></i> Perhitungan Selesai - Semua data terkunci
    </div>
    <?php elseif($ada_perbandingan_alternatif): ?>
    <div class="mt-2 inline-flex items-center px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm">
        <i class="fas fa-lock mr-2"></i> Step 1 & 2 terkunci - Siap hitung
    </div>
    <?php elseif($ada_perbandingan_kriteria): ?>
    <div class="mt-2 inline-flex items-center px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm">
        <i class="fas fa-lock mr-2"></i> Step 1 terkunci - Lanjut ke perbandingan alternatif
    </div>
    <?php endif; ?>
</div>


<?php if(!$data_cukup): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-6 mb-6 text-center">
    <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-3"></i>
    <h3 class="text-xl font-bold text-red-800 mb-2">Data Tidak Lengkap!</h3>
    <p class="text-red-700 mb-4">Metode AHP membutuhkan minimal 2 kriteria dan 2 gunung.<br>Saat ini: <?= $jumlah_kriteria ?> kriteria, <?= $jumlah_gunung ?> gunung.</p>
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
            1 => ['name' => 'Perbandingan Kriteria', 'icon' => 'fa-list-check', 'link' => '?step=1'],
            2 => ['name' => 'Perbandingan Alternatif', 'icon' => 'fa-exchange-alt', 'link' => '?step=2'],
            3 => ['name' => 'Perhitungan', 'icon' => 'fa-calculator', 'link' => '?step=3'],
            4 => ['name' => 'Hasil', 'icon' => 'fa-chart-line', 'link' => '?step=4']
        ];
        
        $can_access_step1 = true;
        $can_access_step2 = $ada_perbandingan_kriteria;
        $can_access_step3 = $ada_perbandingan_alternatif;
        $can_access_step4 = $sudah_hitung;
        
        foreach($steps as $step => $info):
            $is_active = $active_step == $step;
            $is_completed = ($step == 2 && $ada_perbandingan_kriteria) || ($step == 3 && $ada_perbandingan_alternatif) || ($step == 4 && $sudah_hitung);
            
            $can_access = false;
            if($step == 1) $can_access = $can_access_step1;
            if($step == 2) $can_access = $can_access_step2;
            if($step == 3) $can_access = $can_access_step3;
            if($step == 4) $can_access = $can_access_step4;
            
            if($sudah_hitung) {
                $can_access = true;
            }
        ?>
        <div class="text-center flex-1">
            <a href="<?= $can_access ? $info['link'] : 'javascript:void(0)' ?>" 
               class="block <?= !$can_access ? 'cursor-not-allowed opacity-50' : '' ?>">
                <div class="relative">
                    <?php if($step > 1): ?>
                    <div class="absolute left-0 top-5 w-full h-0.5 <?= ($is_completed || $active_step > $step) ? 'bg-indigo-500' : 'bg-gray-200' ?>" style="left: -50%; width: 100%;"></div>
                    <?php endif; ?>
                    <div class="relative z-10">
                        <div class="w-10 h-10 rounded-full mx-auto flex items-center justify-center 
                            <?= $is_active ? 'step-active' : ($is_completed ? 'step-completed' : 'step-inactive') ?>">
                            <i class="fas <?= $info['icon'] ?> text-sm"></i>
                        </div>
                    </div>
                </div>
                <div class="text-xs mt-2 <?= $is_active ? 'text-indigo-600 font-bold' : 'text-gray-500' ?>">
                    <?= $info['name'] ?>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Notifikasi -->
<?php if(isset($_SESSION['ahp_success'])): ?>
<div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg flex items-center justify-between">
    <div><i class="fas fa-check-circle text-green-500 mr-3"></i><span class="text-green-800"><?= $_SESSION['ahp_success'] ?></span></div>
    <button onclick="this.parentElement.remove()" class="text-green-600"></button>
</div>
<?php unset($_SESSION['ahp_success']); ?>
<?php endif; ?>

<?php if(isset($_SESSION['ahp_error'])): ?>
<div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg flex items-center justify-between">
    <div><i class="fas fa-exclamation-circle text-red-500 mr-3"></i><span class="text-red-800"><?= $_SESSION['ahp_error'] ?></span></div>
    <button onclick="this.parentElement.remove()" class="text-red-600"></button>
</div>
<?php unset($_SESSION['ahp_error']); ?>
<?php endif; ?>


<!-- STEP 1: PERBANDINGAN KRITERIA -->

<?php if($active_step == 1 && $data_cukup): 
    $existing_kriteria = [];
    $res = $conn->query("SELECT * FROM perbandingan_kriteria_ahp");
    while($row = $res->fetch_assoc()) {
        $existing_kriteria[$row['kriteria_1']][$row['kriteria_2']] = $row['nilai_perbandingan'];
    }
    
    $form_disabled = $step1_locked;
?>
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 ahp-card <?= $form_disabled ? 'disabled-overlay' : '' ?>">
    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
        <i class="fas fa-list-check text-indigo-500 mr-3"></i>
        Step 1: Perbandingan Kriteria
        <?php if($form_disabled): ?>
        <span class="ml-3 text-sm bg-orange-100 text-orange-800 px-3 py-1 rounded-full">
            <i class="fas fa-lock mr-1"></i> Data Terkunci
        </span>
        <?php endif; ?>
    </h3>
    

    <!-- Upload Excel Section -->
    <?php if(!$form_disabled): ?>
    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
        <h4 class="font-bold text-blue-800 mb-2 flex items-center">
            <i class="fas fa-file-excel mr-2 text-green-600"></i>
            Upload Excel Perbandingan Kriteria
        </h4>
        <p class="text-sm text-blue-600 mb-3">Upload file Excel yang sudah diisi matriks perbandingan kriteria (format lengkap termasuk diagonal)</p>
        <div class="flex items-center gap-3">
            <form method="post" enctype="multipart/form-data" class="inline-flex items-center gap-2">
                <input type="file" name="file_excel_kriteria" accept=".xlsx,.xls" required class="text-sm border rounded-lg p-1">
                <button type="submit" name="upload_kriteria_excel" class="bg-blue-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-600">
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
                <thead class="bg-gradient-to-r from-indigo-50 to-purple-50">
                    <tr>
                        <th class="px-4 py-3 text-left">Kriteria</th>
                        <?php foreach($kriterias as $k): ?>
                            <th class="px-4 py-3 text-center"><?= htmlspecialchars($k['nama_kriteria']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($kriterias as $i => $k1): ?>
                    <tr class="border-t">
                        <td class="px-4 py-3 font-medium bg-gray-50"><?= htmlspecialchars($k1['nama_kriteria']) ?></td>
                        <?php foreach($kriterias as $j => $k2): ?>
                            <td class="px-4 py-3 text-center">
                                <input type="number" 
                                       name="nilai_k_<?= $k1['id_kriteria'] ?>_<?= $k2['id_kriteria'] ?>"
                                       value="<?= $existing_kriteria[$k1['id_kriteria']][$k2['id_kriteria']] ?? ($i == $j ? 1 : '') ?>"
                                       step="any"
                                       min="0.001"
                                       <?= $form_disabled ? 'readonly disabled' : 'required' ?>
                                       class="w-20 p-2 border border-gray-300 rounded-lg text-center focus:ring-2 focus:ring-indigo-500 <?= $form_disabled ? 'bg-gray-100' : '' ?>">
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if(!$form_disabled): ?>
        <div class="mt-6 flex justify-end">
            <button type="submit" name="step1_save" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                <i class="fas fa-save mr-2"></i> Simpan & Lanjut
            </button>
        </div>
        <?php else: ?>
        <div class="mt-6 flex justify-between">
            <div></div>
            <a href="?step=2" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                <i class="fas fa-arrow-right mr-2"></i> Lanjut ke Step 2
            </a>
        </div>
        <?php endif; ?>
    </form>
</div>


<!-- STEP 2: PERBANDINGAN ALTERNATIF -->

<?php elseif($active_step == 2 && $data_cukup): 
    $existing_alternatif = [];
    $res = $conn->query("SELECT * FROM perbandingan_alternatif_ahp");
    while($row = $res->fetch_assoc()) {
        $existing_alternatif[$row['id_kriteria']][$row['alternatif_1']][$row['alternatif_2']] = $row['nilai_perbandingan'];
    }
    
   
    $form_disabled = $step2_locked;
?>
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 ahp-card <?= $form_disabled ? 'disabled-overlay' : '' ?>">
    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
        <i class="fas fa-exchange-alt text-indigo-500 mr-3"></i>
        Step 2: Perbandingan Alternatif per Kriteria
        <?php if($form_disabled): ?>
        <span class="ml-3 text-sm bg-orange-100 text-orange-800 px-3 py-1 rounded-full">
            <i class="fas fa-lock mr-1"></i> Data Terkunci
        </span>
        <?php endif; ?>
    </h3>
    
    
    <!-- Upload Excel Section -->
    <?php if(!$form_disabled): ?>
    <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
        <h4 class="font-bold text-blue-800 mb-2 flex items-center">
            <i class="fas fa-file-excel mr-2 text-green-600"></i>
            Upload Excel Perbandingan Alternatif
        </h4>
        <p class="text-sm text-blue-600 mb-3">Upload file Excel yang sudah diisi matriks perbandingan alternatif (format lengkap termasuk diagonal)</p>
        <div class="flex items-center gap-3">
            <form method="post" enctype="multipart/form-data" class="inline-flex items-center gap-2">
                <input type="file" name="file_excel_alternatif" accept=".xlsx,.xls" required class="text-sm border rounded-lg p-1">
                <button type="submit" name="upload_alternatif_excel" class="bg-blue-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-600">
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
        <?php foreach($kriterias as $k): ?>
        <div class="mb-8 border rounded-lg overflow-hidden">
            <div class="bg-gradient-to-r from-indigo-50 to-purple-50 px-4 py-2 font-bold">
                Kriteria: <?= htmlspecialchars($k['nama_kriteria']) ?>
            </div>
            <div class="overflow-x-auto p-4">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2">Gunung</th>
                            <?php foreach($gunungs as $g): ?>
                                <th class="px-4 py-2 text-center text-sm">
                                    <div class="flex flex-col items-center">
                                        <?php if(!empty($g['foto'])): ?>
                                        <img src="<?= htmlspecialchars($g['foto']) ?>" class="w-8 h-8 rounded-full object-cover mb-1" onerror="this.src='https://via.placeholder.com/32?text=G'">
                                        <?php else: ?>
                                        <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center mb-1">
                                            <i class="fas fa-mountain text-gray-400 text-xs"></i>
                                        </div>
                                        <?php endif; ?>
                                        <span class="text-xs"><?= htmlspecialchars($g['nama_gunung']) ?></span>
                                    </div>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($gunungs as $i => $g1): ?>
                        <tr class="border-t">
                            <td class="px-4 py-2 font-medium bg-gray-50"><?= htmlspecialchars($g1['nama_gunung']) ?></td>
                            <?php foreach($gunungs as $j => $g2): ?>
                                <td class="px-4 py-2 text-center">
                                    <input type="number" 
                                           name="nilai_a_<?= $k['id_kriteria'] ?>_<?= $g1['id_gunung'] ?>_<?= $g2['id_gunung'] ?>"
                                           value="<?= $existing_alternatif[$k['id_kriteria']][$g1['id_gunung']][$g2['id_gunung']] ?? ($i == $j ? 1 : '') ?>"
                                           step="any"
                                           min="0.001"
                                           <?= $form_disabled ? 'readonly disabled' : 'required' ?>
                                           class="w-20 p-2 border border-gray-300 rounded-lg text-center focus:ring-2 focus:ring-indigo-500 <?= $form_disabled ? 'bg-gray-100' : '' ?>">
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div class="mt-6 flex justify-between">
            <a href="?step=1" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-300 transition-all">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Step 1
            </a>
            <?php if(!$form_disabled): ?>
            <button type="submit" name="step2_save" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                <i class="fas fa-save mr-2"></i> Simpan & Lanjut
            </button>
            <?php else: ?>
            <a href="?step=3" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all flex items-center">
                <i class="fas fa-arrow-right mr-2"></i> Lanjut ke Step 3
            </a>
            <?php endif; ?>
        </div>
    </form>
</div>


<!-- STEP 3: PROSES PERHITUNGAN -->

<?php elseif($active_step == 3 && $data_cukup): ?>
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 text-center ahp-card">
    <div class="py-12">
        <div class="w-24 h-24 rounded-full bg-gradient-to-r from-indigo-100 to-purple-100 flex items-center justify-center mx-auto mb-6 <?= $sudah_hitung ? '' : 'animate-pulse' ?>">
            <i class="fas fa-chart-bar text-indigo-500 text-4xl"></i>
        </div>
        <h3 class="text-2xl font-bold text-gray-800 mb-4">
            <?= $sudah_hitung ? 'Perhitungan Sudah Selesai' : 'Siap Menghitung AHP' ?>
        </h3>
        <p class="text-gray-600 mb-8">
            <?= $sudah_hitung ? 'Data perbandingan kriteria dan alternatif sudah lengkap dan perhitungan sudah dilakukan.' : 'Data perbandingan kriteria dan alternatif sudah lengkap. Klik tombol di bawah untuk memulai perhitungan.' ?>
        </p>
        
        <?php if(!$sudah_hitung): ?>
        <form method="post">
            <button type="submit" name="step3_hitung" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white px-8 py-4 rounded-lg text-lg font-bold hover:opacity-90 transition-all shadow-lg">
                <i class="fas fa-play-circle mr-3"></i> Hitung AHP Sekarang
            </button>
        </form>
        <?php else: ?>
        <a href="?step=4" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white px-8 py-4 rounded-lg text-lg font-bold hover:opacity-90 transition-all shadow-lg inline-block">
            <i class="fas fa-chart-line mr-3"></i> Lihat Hasil Perhitungan
        </a>
        <?php endif; ?>
        
    </div>
</div>


<!-- STEP 4: HASIL PERHITUNGAN -->

<?php  elseif($active_step == 4 && $sudah_hitung): 
    
    $hasil = $_SESSION['ahp_hasil'] ?? null;
    
    $bobot_kriteria_db = $conn->query("SELECT nama_kriteria, bobot_ahp, tipe_kriteria FROM kriteria ORDER BY id_kriteria")->fetch_all(MYSQLI_ASSOC);
    
    $hasil_akhir = $conn->query("
        SELECT h.*, g.nama_gunung, g.lokasi, g.foto, g.id_gunung
        FROM hasil_perhitungan h 
        JOIN gunung g ON h.id_gunung = g.id_gunung 
        WHERE h.status_ahp = 'selesai'
        ORDER BY h.peringkat_ahp ASC
    ")->fetch_all(MYSQLI_ASSOC);
    
    $rank = 1;
?>
<div class="bg-white rounded-xl shadow-sm border border-cream-200 p-6 ahp-card">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-bold text-gray-800 flex items-center">
            <i class="fas fa-chart-line text-indigo-500 mr-3"></i>
            Hasil Perhitungan AHP
        </h3>
        <div class="space-x-2">
           <a href="?clear_all" class="text-red-600 hover:text-red-800  px-4 py-2 rounded-lg border border-red-200" onclick="return confirm('Hapus semua data AHP?')">
                <i class="fas fa-trash mr-1"></i> Reset Semua Data
            </a>
        </div>
    </div>
    

    <div class="mb-6">
        <h4 class="font-bold text-gray-800 mb-3 flex items-center">
            <i class="fas fa-weight-hanging text-indigo-500 mr-2"></i>
            Bobot Kriteria Hasil AHP
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
            <?php foreach($bobot_kriteria_db as $b): ?>
            <div class="bg-gray-50 rounded-lg p-3">
                <div class="flex justify-between text-sm">
                    <span class="font-medium"><?= htmlspecialchars($b['nama_kriteria']) ?></span>
                    <span class="font-bold text-indigo-600">
                        <?= $b['bobot_ahp'] !== null ? number_format($b['bobot_ahp'] * 100, 2) . '%' : '-' ?>
                    </span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-1.5 mt-1">
                    <div class="bg-indigo-500 h-1.5 rounded-full" style="width: <?= $b['bobot_ahp'] !== null ? min(100, $b['bobot_ahp'] * 100) : 0 ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
      
    </div>
    

    <div class="overflow-x-auto mb-6">
        <table class="min-w-full divide-y divide-gray-200 border rounded-lg">
            <thead class="bg-gradient-to-r from-indigo-50 to-purple-50">
                <tr>
                    <th class="px-4 py-3 text-left text-sm font-bold">Peringkat</th>
                    <th class="px-4 py-3 text-left text-sm font-bold">Gunung</th>
                    <th class="px-4 py-3 text-left text-sm font-bold">Nilai AHP</th>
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
                                <div class="font-bold text-gray-800 group-hover:text-indigo-600 transition-colors">
                                    <?= htmlspecialchars($r['nama_gunung']) ?>
                                </div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($r['lokasi']) ?></div>
                            </div>
                        </a>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                <div class="bg-gradient-to-r from-indigo-500 to-purple-600 h-2 rounded-full" style="width: <?= min(100, $r['nilai_ahp'] * 100) ?>%"></div>
                            </div>
                            <span class="font-bold text-gray-800"><?= number_format($r['nilai_ahp'], 3) ?></span>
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
                        <a href="ahp_detail.php?id=<?= $r['id_gunung'] ?>" class="text-indigo-600 hover:text-indigo-800 text-sm">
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
                <i class="fas fa-table mr-2"></i> Lihat Perbandingan Alternatif
            </a>
            <a href="?step=1" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition-all">
                <i class="fas fa-list-check mr-2"></i> Lihat Perbandingan Kriteria
            </a>
        </div>
        <div class="space-x-3">
            <a href="saw.php" class="bg-pink-500 text-white px-4 py-2 rounded-lg hover:bg-pink-600 transition-all">
                <i class="fas fa-calculator mr-2"></i> Lihat SAW
            </a>
            <a href="hasil.php" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white px-4 py-2 rounded-lg hover:opacity-90 transition-all">
                <i class="fas fa-chart-line mr-2"></i> Rekomendasi Akhir
            </a>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Default message -->
<div class="bg-gradient-to-r from-indigo-50 to-purple-50 border border-indigo-200 rounded-lg p-8 text-center">
    <i class="fas fa-chart-bar text-indigo-500 text-5xl mb-4"></i>
    <h3 class="text-xl font-bold text-gray-800 mb-2">Belum Ada Data AHP</h3>
    <p class="text-gray-600 mb-6">Silakan mulai dengan mengisi perbandingan kriteria terlebih dahulu.</p>
    <a href="?step=1" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white px-6 py-3 rounded-lg hover:opacity-90 transition-all inline-flex items-center">
        <i class="fas fa-play-circle mr-2"></i> Mulai AHP
    </a>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../views/footer.php'; ?>