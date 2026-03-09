<?php
session_start();
require '../config.php';

if (!isset($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit; }

// MIGRASI OTOMATIS AMAN
try {
    mysqli_query($conn, "ALTER TABLE konten_undangan CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    mysqli_query($conn, "ALTER TABLE buku_tamu CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    $kolom_baru = [
        'file_musik' => 'VARCHAR(255) NULL',
        'pesan_penutup' => 'TEXT NULL',
        'foto_penutup' => 'VARCHAR(255) NULL',
        'aksara_penutup' => 'TEXT NULL',
        'bank_3_nama' => 'VARCHAR(50) NULL', 'bank_3_rek' => 'VARCHAR(50) NULL', 'bank_3_an' => 'VARCHAR(100) NULL',
        'bank_4_nama' => 'VARCHAR(50) NULL', 'bank_4_rek' => 'VARCHAR(50) NULL', 'bank_4_an' => 'VARCHAR(100) NULL',
        'bank_5_nama' => 'VARCHAR(50) NULL', 'bank_5_rek' => 'VARCHAR(50) NULL', 'bank_5_an' => 'VARCHAR(100) NULL',
        'video_gdrive_2' => 'TEXT NULL', 'video_gdrive_3' => 'TEXT NULL', 'video_gdrive_4' => 'TEXT NULL'
    ];
    
    // Menambah kolom galeri_17 sampai galeri_30
    for($i=17; $i<=30; $i++) {
        $kolom_baru['galeri_'.$i] = 'TEXT NULL';
    }
    
    foreach($kolom_baru as $nama_kolom => $tipe_data) {
        $cek = mysqli_query($conn, "SHOW COLUMNS FROM konten_undangan LIKE '$nama_kolom'");
        if(mysqli_num_rows($cek) == 0) {
            mysqli_query($conn, "ALTER TABLE konten_undangan ADD $nama_kolom $tipe_data");
        }
    }
} catch (Exception $e) {}

// Proses Update Data ke Database (MENGGUNAKAN LOOP AGAR QUERY BERSIH & CEPAT)
if (isset($_POST['update'])) {
    
    function aman($koneksi, $input_name) {
        return mysqli_real_escape_string($koneksi, isset($_POST[$input_name]) ? $_POST[$input_name] : '');
    }

    $pria = aman($conn, 'nama_pria'); $wanita = aman($conn, 'nama_wanita');
    $tanggal = aman($conn, 'tanggal_acara'); $lokasi = aman($conn, 'lokasi_acara');
    $intro = aman($conn, 'teks_intro'); $kutipan = aman($conn, 'teks_kutipan'); $sumber = aman($conn, 'sumber_kutipan');
    $nl_pria = aman($conn, 'nama_lengkap_pria'); $ortu_pria = aman($conn, 'ortu_pria'); $almt_pria = aman($conn, 'alamat_pria'); $ig_pria = aman($conn, 'ig_pria');
    $nl_wanita = aman($conn, 'nama_lengkap_wanita'); $ortu_wanita = aman($conn, 'ortu_wanita'); $almt_wanita = aman($conn, 'alamat_wanita'); $ig_wanita = aman($conn, 'ig_wanita');
    $jdl_acara = aman($conn, 'judul_acara'); $wkt_acara = aman($conn, 'waktu_acara'); $maps = aman($conn, 'link_maps');
    $hero_tgl = aman($conn, 'hero_tanggal');

    $j1_title = aman($conn, 'journey_1_title'); $j1_text = aman($conn, 'journey_1_text');
    $j2_title = aman($conn, 'journey_2_title'); $j2_text = aman($conn, 'journey_2_text');
    $j3_title = aman($conn, 'journey_3_title'); $j3_text = aman($conn, 'journey_3_text');
    $j4_title = aman($conn, 'journey_4_title'); $j4_text = aman($conn, 'journey_4_text');
    $t_gift = aman($conn, 'teks_gift');

    // Merekam data untuk 5 Rekening (Bank)
    $b_updates = "";
    for($b=1; $b<=5; $b++) {
        $b_nama = aman($conn, 'bank_'.$b.'_nama');
        $b_rek = aman($conn, 'bank_'.$b.'_rek');
        $b_an = aman($conn, 'bank_'.$b.'_an');
        $b_updates .= "bank_{$b}_nama='$b_nama', bank_{$b}_rek='$b_rek', bank_{$b}_an='$b_an', ";
    }
    
    // Merekam data untuk 4 Video
    $v_updates = "";
    for($v=1; $v<=4; $v++) {
        $v_name = ($v == 1) ? 'video_gdrive' : 'video_gdrive_'.$v;
        $v_val = aman($conn, $v_name);
        $v_updates .= "$v_name='$v_val', ";
    }

    // Merekam data untuk 30 Foto Galeri
    $g_updates = "";
    for($i=1; $i<=30; $i++) {
        $g_val = aman($conn, 'galeri_'.$i);
        $g_updates .= "galeri_$i='$g_val', ";
    }

    $p_penutup = aman($conn, 'pesan_penutup');
    $a_penutup = aman($conn, 'aksara_penutup');
    $f_penutup = aman($conn, 'foto_penutup');

    $f_cover = aman($conn, 'foto_cover'); $f_cover_2 = aman($conn, 'foto_cover_2');
    $f_hero = aman($conn, 'foto_hero'); $f_hero_2 = aman($conn, 'foto_hero_2');
    $f_pria = aman($conn, 'foto_pria'); $f_pria_2 = aman($conn, 'foto_pria_2');
    $f_wanita = aman($conn, 'foto_wanita'); $f_wanita_2 = aman($conn, 'foto_wanita_2');
    $f_count = aman($conn, 'foto_countdown'); $f_count_2 = aman($conn, 'foto_countdown_2');
    $f_acara = aman($conn, 'foto_acara'); $f_acara_2 = aman($conn, 'foto_acara_2');
    $f_hubung = aman($conn, 'foto_penghubung'); $f_journey = aman($conn, 'foto_journey'); $f_gift = aman($conn, 'foto_gift');

    // Update Data Teks ke Database secara utuh (Digabungkan dengan looping yang di atas)
    $q = "UPDATE konten_undangan SET 
          nama_pria='$pria', nama_wanita='$wanita', tanggal_acara='$tanggal', lokasi_acara='$lokasi', 
          teks_intro='$intro', teks_kutipan='$kutipan', sumber_kutipan='$sumber',
          nama_lengkap_pria='$nl_pria', ortu_pria='$ortu_pria', alamat_pria='$almt_pria', ig_pria='$ig_pria',
          nama_lengkap_wanita='$nl_wanita', ortu_wanita='$ortu_wanita', alamat_wanita='$almt_wanita', ig_wanita='$ig_wanita',
          judul_acara='$jdl_acara', waktu_acara='$wkt_acara', link_maps='$maps', hero_tanggal='$hero_tgl',
          journey_1_title='$j1_title', journey_1_text='$j1_text', journey_2_title='$j2_title', journey_2_text='$j2_text',
          journey_3_title='$j3_title', journey_3_text='$j3_text', journey_4_title='$j4_title', journey_4_text='$j4_text',
          teks_gift='$t_gift', 
          $b_updates
          $v_updates
          $g_updates
          foto_cover='$f_cover', foto_cover_2='$f_cover_2', foto_hero='$f_hero', foto_hero_2='$f_hero_2',
          foto_pria='$f_pria', foto_pria_2='$f_pria_2', foto_wanita='$f_wanita', foto_wanita_2='$f_wanita_2',
          foto_countdown='$f_count', foto_countdown_2='$f_count_2', foto_acara='$f_acara', foto_acara_2='$f_acara_2',
          foto_penghubung='$f_hubung', foto_journey='$f_journey', foto_gift='$f_gift',
          pesan_penutup='$p_penutup', aksara_penutup='$a_penutup', foto_penutup='$f_penutup' WHERE id=1";
    
    try {
        mysqli_query($conn, $q);
        
        // PROSES UPLOAD FILE MUSIK LOKAL
        if (isset($_FILES['file_musik']) && !empty($_FILES['file_musik']['name'])) {
            $target_dir = "../assets/music/";
            if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
            
            $file_name = time() . "_" . str_replace(" ", "_", basename($_FILES["file_musik"]["name"]));
            $target_file = $target_dir . $file_name;
            
            if (move_uploaded_file($_FILES["file_musik"]["tmp_name"], $target_file)) {
                mysqli_query($conn, "UPDATE konten_undangan SET file_musik='$file_name' WHERE id=1");
            }
        }
        
        $sukses = "Data berhasil disimpan dengan aman!";
    } catch(Exception $e) {
        $error = "Terjadi Kesalahan Server: " . $e->getMessage();
    }
}

$data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM konten_undangan WHERE id = 1"));
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin CMS GDrive Cloud</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; padding: 20px; color: #333; }
        .card { background: white; padding: 30px; max-width: 900px; margin: 0 auto 30px auto; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { border-bottom: 2px solid #c5a059; padding-bottom: 10px; color: #2c3e50; }
        input, textarea { width: 100%; padding: 10px; margin-top: 5px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; font-family: inherit;}
        button { background: #000; color: #c5a059; padding: 15px; border: none; width: 100%; cursor: pointer; font-size: 16px; font-weight: bold; border-radius: 5px;}
        fieldset { border: 1px solid #e0e0e0; margin-bottom: 25px; padding: 20px; border-radius: 8px; background: #fafafa;}
        legend { font-weight: bold; color: #fff; background: #2c3e50; padding: 5px 15px; border-radius: 20px; font-size: 0.9em; }
        .row { display: flex; gap: 15px; } .col { flex: 1; }
        .hint { display: block; font-size: 0.8em; color: #7f8c8d; margin-top: -12px; margin-bottom: 10px; line-height: 1.4; background: #e8f4f8; padding: 8px; border-left: 3px solid #3498db;}
        .logout-btn { float: right; background: #e74c3c; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px;}
        .btn-excel { background: #27ae60; color: white; padding: 10px; display:inline-block; text-decoration:none; border-radius:5px; font-weight:bold;}
    </style>
</head>
<body>
    <div class="card">
        <a href="logout.php" class="logout-btn">Keluar</a>
        <h2>🖥️ Admin Cloud GDrive System</h2>
        <?php if(isset($sukses)) echo "<p style='color:green; font-weight:bold; background:#e8f8f5; padding:10px;'>$sukses</p>"; ?>
        <?php if(isset($error)) echo "<p style='color:red; font-weight:bold; background:#fdedec; padding:10px;'>$error</p>"; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            
            <fieldset style="border-color: #3498db;"><legend style="background: #3498db;">🎵 Musik Latar Audio</legend>
                <div class="hint">Silakan Upload file Audio Mp3 (Maksimal ukuran disarankan &lt; 5MB agar aman dari blokir browser).<br>
                Saat ini lagu yang tersimpan di server: <b><?php echo !empty($data['file_musik']) ? htmlspecialchars($data['file_musik']) : 'Belum ada'; ?></b></div>
                <input type="file" name="file_musik" accept=".mp3,audio/*">
            </fieldset>

            <fieldset><legend>1. Tampilan Depan (Amplop)</legend>
                <div class="hint">Gunakan Link Google Drive (Akses "Anyone with the link").</div>
                <div class="row">
                    <div class="col"><input type="text" name="foto_cover" placeholder="Link GDrive Cover 1" value="<?php echo htmlspecialchars($data['foto_cover'] ?? ''); ?>"></div>
                    <div class="col"><input type="text" name="foto_cover_2" placeholder="Link GDrive Cover 2" value="<?php echo htmlspecialchars($data['foto_cover_2'] ?? ''); ?>"></div>
                </div>
                <div class="row"><div class="col"><input type="text" name="nama_pria" value="<?php echo htmlspecialchars($data['nama_pria'] ?? ''); ?>"></div><div class="col"><input type="text" name="nama_wanita" value="<?php echo htmlspecialchars($data['nama_wanita'] ?? ''); ?>"></div></div>
            </fieldset>

            <fieldset><legend>2. Halaman Hero & Intro</legend>
                <div class="row">
                    <div class="col"><input type="text" name="foto_hero" placeholder="Link GDrive Hero 1" value="<?php echo htmlspecialchars($data['foto_hero'] ?? ''); ?>"></div>
                    <div class="col"><input type="text" name="foto_hero_2" placeholder="Link GDrive Hero 2" value="<?php echo htmlspecialchars($data['foto_hero_2'] ?? ''); ?>"></div>
                </div>
                <input type="text" name="hero_tanggal" value="<?php echo isset($data['hero_tanggal']) ? htmlspecialchars($data['hero_tanggal']) : ''; ?>">
                <hr style="margin:20px 0; border:1px solid #ddd;">
                <input type="text" name="foto_penghubung" placeholder="Link GDrive Background Penghubung" value="<?php echo htmlspecialchars($data['foto_penghubung'] ?? ''); ?>">
                <textarea name="teks_intro" rows="3"><?php echo htmlspecialchars($data['teks_intro'] ?? ''); ?></textarea>
            </fieldset>

            <fieldset><legend>3. Data Mempelai</legend>
                <h4>MEMPELAI PRIA</h4>
                <div class="row">
                    <div class="col"><input type="text" name="foto_pria" placeholder="Link GDrive Pria 1" value="<?php echo htmlspecialchars($data['foto_pria'] ?? ''); ?>"></div>
                    <div class="col"><input type="text" name="foto_pria_2" placeholder="Link GDrive Pria 2" value="<?php echo htmlspecialchars($data['foto_pria_2'] ?? ''); ?>"></div>
                </div>
                <input type="text" name="nama_lengkap_pria" value="<?php echo htmlspecialchars($data['nama_lengkap_pria'] ?? ''); ?>"><textarea name="ortu_pria" rows="2"><?php echo htmlspecialchars($data['ortu_pria'] ?? ''); ?></textarea><textarea name="alamat_pria" rows="2"><?php echo htmlspecialchars($data['alamat_pria'] ?? ''); ?></textarea><input type="text" name="ig_pria" value="<?php echo htmlspecialchars($data['ig_pria'] ?? ''); ?>">
                <hr style="margin:20px 0; border:1px solid #ddd;">
                <h4>MEMPELAI WANITA</h4>
                <div class="row">
                    <div class="col"><input type="text" name="foto_wanita" placeholder="Link GDrive Wanita 1" value="<?php echo htmlspecialchars($data['foto_wanita'] ?? ''); ?>"></div>
                    <div class="col"><input type="text" name="foto_wanita_2" placeholder="Link GDrive Wanita 2" value="<?php echo htmlspecialchars($data['foto_wanita_2'] ?? ''); ?>"></div>
                </div>
                <input type="text" name="nama_lengkap_wanita" value="<?php echo htmlspecialchars($data['nama_lengkap_wanita'] ?? ''); ?>"><textarea name="ortu_wanita" rows="2"><?php echo htmlspecialchars($data['ortu_wanita'] ?? ''); ?></textarea><textarea name="alamat_wanita" rows="2"><?php echo htmlspecialchars($data['alamat_wanita'] ?? ''); ?></textarea><input type="text" name="ig_wanita" value="<?php echo htmlspecialchars($data['ig_wanita'] ?? ''); ?>">
            </fieldset>

            <fieldset><legend>4. Countdown & Kutipan</legend>
                <div class="row">
                    <div class="col"><input type="text" name="foto_countdown" placeholder="Link GDrive Countdown 1" value="<?php echo htmlspecialchars($data['foto_countdown'] ?? ''); ?>"></div>
                    <div class="col"><input type="text" name="foto_countdown_2" placeholder="Link GDrive Countdown 2" value="<?php echo htmlspecialchars($data['foto_countdown_2'] ?? ''); ?>"></div>
                </div>
                <textarea name="teks_kutipan" rows="3"><?php echo htmlspecialchars($data['teks_kutipan'] ?? ''); ?></textarea><input type="text" name="sumber_kutipan" value="<?php echo htmlspecialchars($data['sumber_kutipan'] ?? ''); ?>">
            </fieldset>

            <fieldset><legend>5. Detail Acara</legend>
                <div class="row">
                    <div class="col"><input type="text" name="foto_acara" placeholder="Link GDrive Acara 1" value="<?php echo htmlspecialchars($data['foto_acara'] ?? ''); ?>"></div>
                    <div class="col"><input type="text" name="foto_acara_2" placeholder="Link GDrive Acara 2" value="<?php echo htmlspecialchars($data['foto_acara_2'] ?? ''); ?>"></div>
                </div>
                <input type="text" name="judul_acara" value="<?php echo htmlspecialchars($data['judul_acara'] ?? ''); ?>"><input type="date" name="tanggal_acara" value="<?php echo htmlspecialchars($data['tanggal_acara'] ?? ''); ?>"><input type="text" name="waktu_acara" value="<?php echo htmlspecialchars($data['waktu_acara'] ?? ''); ?>"><textarea name="lokasi_acara" rows="2"><?php echo htmlspecialchars($data['lokasi_acara'] ?? ''); ?></textarea><input type="text" name="link_maps" value="<?php echo htmlspecialchars($data['link_maps'] ?? ''); ?>">
            </fieldset>

            <fieldset style="border-color: #8e44ad;"><legend style="background: #8e44ad;">🗺️ 6. Our Journey</legend>
                <input type="text" name="foto_journey" placeholder="Link GDrive Background Journey" value="<?php echo htmlspecialchars($data['foto_journey'] ?? ''); ?>">
                <div class="row"><div class="col"><input type="text" name="journey_1_title" value="<?php echo htmlspecialchars($data['journey_1_title'] ?? ''); ?>"><textarea name="journey_1_text" rows="3"><?php echo htmlspecialchars($data['journey_1_text'] ?? ''); ?></textarea></div><div class="col"><input type="text" name="journey_2_title" value="<?php echo htmlspecialchars($data['journey_2_title'] ?? ''); ?>"><textarea name="journey_2_text" rows="3"><?php echo htmlspecialchars($data['journey_2_text'] ?? ''); ?></textarea></div></div>
                <div class="row"><div class="col"><input type="text" name="journey_3_title" value="<?php echo htmlspecialchars($data['journey_3_title'] ?? ''); ?>"><textarea name="journey_3_text" rows="3"><?php echo htmlspecialchars($data['journey_3_text'] ?? ''); ?></textarea></div><div class="col"><input type="text" name="journey_4_title" value="<?php echo htmlspecialchars($data['journey_4_title'] ?? ''); ?>"><textarea name="journey_4_text" rows="3"><?php echo htmlspecialchars($data['journey_4_text'] ?? ''); ?></textarea></div></div>
            </fieldset>

            <fieldset style="border-color: #d35400;"><legend style="background: #d35400;">🎁 7. Wedding Gift (Maks 5 Rekening)</legend>
                <input type="text" name="foto_gift" placeholder="Link GDrive Background Gift" value="<?php echo htmlspecialchars($data['foto_gift'] ?? ''); ?>">
                <textarea name="teks_gift" rows="2"><?php echo htmlspecialchars($data['teks_gift'] ?? ''); ?></textarea>
                
                <div class="row" style="flex-wrap: wrap; margin-top: 15px;">
                    <?php for($b=1; $b<=5; $b++): ?>
                    <div class="col" style="flex: 1 1 30%; min-width: 200px; margin-bottom: 10px; padding: 10px; border: 1px dashed #e0e0e0; border-radius: 8px;">
                        <h4 style="margin-top: 0;">Bank/Wallet <?php echo $b; ?></h4>
                        <input type="text" name="bank_<?php echo $b; ?>_nama" placeholder="Nama Bank (mis: BCA)" value="<?php echo htmlspecialchars($data['bank_'.$b.'_nama'] ?? ''); ?>">
                        <input type="text" name="bank_<?php echo $b; ?>_rek" placeholder="No Rekening" value="<?php echo htmlspecialchars($data['bank_'.$b.'_rek'] ?? ''); ?>">
                        <input type="text" name="bank_<?php echo $b; ?>_an" placeholder="Atas Nama" value="<?php echo htmlspecialchars($data['bank_'.$b.'_an'] ?? ''); ?>">
                    </div>
                    <?php endfor; ?>
                </div>
            </fieldset>

            <fieldset style="border-color: #e67e22;"><legend style="background: #e67e22;">🖼️ 8. Galeri 4 Video & 30 Foto</legend>
                <div class="row" style="flex-wrap: wrap;">
                    <?php for($v=1; $v<=4; $v++): 
                        $v_name = ($v == 1) ? 'video_gdrive' : 'video_gdrive_'.$v;
                    ?>
                    <div class="col" style="flex: 1 1 45%; min-width: 250px;">
                        <input type="text" name="<?php echo $v_name; ?>" placeholder="Link VIDEO GDrive <?php echo $v; ?>" value="<?php echo isset($data[$v_name]) ? htmlspecialchars($data[$v_name]) : ''; ?>">
                    </div>
                    <?php endfor; ?>
                </div>
                
                <hr style="margin:20px 0; border:1px solid #ddd;">
                <p style="font-size: 0.9em; font-weight: bold;">Foto Galeri (Maksimal 30 Foto)</p>
                <div class="row" style="flex-wrap: wrap;">
                    <?php for($i=1; $i<=30; $i++): ?>
                        <div style="flex: 1 1 18%; min-width: 130px;">
                            <input type="text" name="galeri_<?php echo $i; ?>" placeholder="Foto <?php echo $i; ?>" value="<?php echo isset($data['galeri_'.$i]) ? htmlspecialchars($data['galeri_'.$i]) : ''; ?>" style="font-size: 0.8em; padding: 8px;">
                        </div>
                    <?php endfor; ?>
                </div>
            </fieldset>

            <fieldset style="border-color: #27ae60;"><legend style="background: #27ae60;">✨ 9. Halaman Penutup</legend>
                <div class="hint">Background foto penutup dan Teks ucapan terima kasih yang tampil di halaman terbawah sebelum footer.</div>
                <input type="text" name="foto_penutup" placeholder="Link GDrive Background Penutup" value="<?php echo isset($data['foto_penutup']) ? htmlspecialchars($data['foto_penutup']) : ''; ?>">
                <textarea name="pesan_penutup" rows="4" placeholder="Teks Doa dan Ucapan Terima Kasih..."><?php echo isset($data['pesan_penutup']) ? htmlspecialchars($data['pesan_penutup']) : ''; ?></textarea>
                <div class="hint" style="margin-top: 5px;">Teks Aksara Bali di bawah ini akan otomatis menggunakan font khusus Noto Sans Balinese.</div>
                <textarea name="aksara_penutup" rows="2" placeholder="Teks Aksara Bali..."><?php echo isset($data['aksara_penutup']) ? htmlspecialchars($data['aksara_penutup']) : ''; ?></textarea>
            </fieldset>

            <button type="submit" name="update">SIMPAN PENGATURAN</button>
        </form>
    </div>
    
    <div class="card" style="text-align:center;">
        <a href="export.php" target="_blank" class="btn-excel">Lihat Dasbor Full RSVP (Excel) &rarr;</a>
    </div>
</body>
</html>