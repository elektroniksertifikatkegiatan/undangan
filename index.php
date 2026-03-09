<?php
require 'config.php';

// MIGRASI OTOMATIS AMAN & LENGKAP (Ekspansi 30 Foto, 4 Video, 5 Rekening)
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
    
    $q_cek_aksara = mysqli_query($conn, "SELECT aksara_penutup, pesan_penutup FROM konten_undangan WHERE id=1");
    if ($q_cek_aksara && mysqli_num_rows($q_cek_aksara) > 0) {
        $dt = mysqli_fetch_assoc($q_cek_aksara);
        if (empty($dt['aksara_penutup'])) {
            $default_aksara = "ᬒᬁᬰᬵᬦ᭄ᬢᬶᬄ᭞​ ᬰᬵᬦ᭄ᬢᬶᬄ᭞​ ᬰᬵᬦ᭄ᬢᬶᬄ᭞​ ᬒᬁ​᭟​";
            $default_pesan = "Merupakan suatu kebahagiaan dan kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenaan hadir untuk memberikan doa restu kepada kami. Atas kehadirannya kami ucapkan terima kasih.";
            mysqli_query($conn, "UPDATE konten_undangan SET aksara_penutup='$default_aksara', pesan_penutup='$default_pesan' WHERE id=1");
        }
    }
} catch (Exception $e) {}

$query = mysqli_query($conn, "SELECT * FROM konten_undangan WHERE id = 1");
$data = mysqli_fetch_assoc($query);
$nama_tamu = isset($_GET['to']) ? htmlspecialchars($_GET['to']) : 'Tamu Spesial';

if (isset($_POST['kirim_ucapan'])) {
    $nama_pengirim = htmlspecialchars($_POST['nama_pengirim']);
    $kehadiran = htmlspecialchars($_POST['kehadiran']);
    $ucapan = htmlspecialchars($_POST['ucapan']);
    $stmt = $conn->prepare("INSERT INTO buku_tamu (nama, kehadiran, ucapan) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $nama_pengirim, $kehadiran, $ucapan);
    $stmt->execute();
    header("Location: ?to=" . urlencode($nama_tamu) . "&status=success#buku-tamu");
    exit;
}

$q_ucapan = mysqli_query($conn, "SELECT * FROM buku_tamu ORDER BY tanggal DESC");
$total_ucapan = mysqli_num_rows($q_ucapan);

function timeAgo($timestamp) {
    $time_ago = strtotime($timestamp); $current_time = time(); $time_difference = $current_time - $time_ago;
    $seconds = $time_difference; $minutes = round($seconds / 60); $hours = round($seconds / 3600); $days = round($seconds / 86400);
    if ($seconds <= 60) return "Baru saja"; else if ($minutes <= 60) return "$minutes menit lalu";
    else if ($hours <= 24) return "$hours jam lalu"; else if ($days <= 7) return "$days hari lalu";
    else return date('d M Y', $time_ago);
}

// MESIN GOOGLE DRIVE EMBEDDER
function getGDriveId($url) {
    if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $url, $matches)) { return $matches[1]; } 
    elseif (preg_match('/id=([a-zA-Z0-9_-]+)/', $url, $matches)) { return $matches[1]; }
    return '';
}
function getFoto($url) {
    if (empty($url)) return '';
    if (strpos($url, 'drive.google.com') === false) { return 'assets/images/' . $url; }
    $id = getGDriveId($url);
    return $id ? "https://drive.google.com/thumbnail?id=$id&sz=w1600" : '';
}
function getGDriveVid($url) {
    $id = getGDriveId($url);
    return $id ? "https://drive.google.com/file/d/$id/preview" : '';
}

// MUSIK LOKAL
$bg_music = '';
if (!empty($data['file_musik']) && strpos($data['file_musik'], 'drive.google.com') === false) {
    $bg_music = 'assets/music/' . $data['file_musik']; 
}

$url_hubung = getFoto($data['foto_penghubung']);
$bg_penghubung = !empty($url_hubung) ? "background-image: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.8)), url('$url_hubung'); background-size: cover; background-position: center; background-attachment: fixed;" : "background-color: #050505;";
$url_journey = getFoto($data['foto_journey']);
$bg_journey = !empty($url_journey) ? "background-image: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.8)), url('$url_journey'); background-size: cover; background-position: center; background-attachment: fixed;" : "background-color: #0a0a0a;";
$url_gift = getFoto($data['foto_gift']);
$bg_gift = !empty($url_gift) ? "background-image: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.9)), url('$url_gift'); background-size: cover; background-position: center; background-attachment: fixed;" : "background-color: #111;";
$url_penutup = getFoto($data['foto_penutup']);
$bg_penutup = !empty($url_penutup) ? "background-image: url('$url_penutup'); background-size: cover; background-position: center; background-attachment: fixed;" : "background-color: #050505;";

$date_start = date('Ymd', strtotime($data['tanggal_acara'])) . 'T090000Z';
$date_end = date('Ymd', strtotime($data['tanggal_acara'] . ' +1 day')) . 'T100000Z';
$gcal_url = "https://calendar.google.com/calendar/render?action=TEMPLATE&text=Wedding+of+".urlencode($data['nama_pria'])."+and+".urlencode($data['nama_wanita'])."&dates=".$date_start."/".$date_end."&details=You+are+invited+to+our+wedding.&location=".urlencode($data['lokasi_acara']);

$hari_array = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
$bulan_array = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$hari_indo = $hari_array[date('w', strtotime($data['tanggal_acara']))];
$tanggal_indo = date('d', strtotime($data['tanggal_acara']));
$bulan_indo = $bulan_array[(int)date('m', strtotime($data['tanggal_acara']))];
$tahun_indo = date('Y', strtotime($data['tanggal_acara']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>The Wedding of <?php echo $data['nama_pria']; ?> & <?php echo $data['nama_wanita']; ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=Montserrat:wght@300;400;600;700&family=Noto+Sans+Balinese&display=swap" rel="stylesheet">
    
    <style>
        body.locked { overflow: hidden; }
        body { font-family: 'Montserrat', sans-serif; background-color: #050505; color: #fff; margin: 0; padding: 0; scroll-behavior: smooth;}
        
        .gold { color: #d4af37; } 
        .cinzel { font-family: 'Cinzel', serif; letter-spacing: 3px; }
        .cormorant { font-family: 'Cormorant Garamond', serif; }
        .aksara-bali { font-family: 'Noto Sans Balinese', sans-serif; font-size: 2.5em; color: #d4af37; margin-bottom: 20px; text-align: center;}

        /* ANIMASI OBSERVER */
        .reveal { opacity: 0; transform: translateY(40px) scale(0.98); transition: opacity 1.2s cubic-bezier(0.25, 1, 0.5, 1), transform 1.2s cubic-bezier(0.25, 1, 0.5, 1); }
        .reveal.active { opacity: 1; transform: translateY(0) scale(1); }
        
        /* ANIMASI COVER */
        @keyframes coverFadeIn { 0% { opacity: 0; transform: translateY(40px) scale(0.98); } 100% { opacity: 1; transform: translateY(0) scale(1); } }
        .cover-anim { opacity: 0; animation: coverFadeIn 1.2s cubic-bezier(0.25, 1, 0.5, 1) forwards; }

        .delay-1 { transition-delay: 0.1s; animation-delay: 0.1s; } 
        .delay-2 { transition-delay: 0.3s; animation-delay: 0.3s; } 
        .delay-3 { transition-delay: 0.5s; animation-delay: 0.5s; }
        .delay-4 { transition-delay: 0.7s; animation-delay: 0.7s; } 
        .delay-5 { transition-delay: 0.9s; animation-delay: 0.9s; } 
        .delay-6 { transition-delay: 1.1s; animation-delay: 1.1s; }

        /* SLIDESHOW BACKGROUND */
        @keyframes softFadeZoom { 0%, 35% { opacity: 0; transform: scale(1); } 45%, 85% { opacity: 1; transform: scale(1.05); } 100% { opacity: 0; transform: scale(1); } }
        @keyframes slowZoom { 0% { transform: scale(1); } 100% { transform: scale(1.06); } }
        .slide-container { position: absolute; top: 0; left: 0; width: 100%; height: 100%; overflow: hidden; z-index: 0; background: #050505; }
        .slide-img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background-size: cover; background-position: center 20%; object-fit: cover; object-position: center 20%; }
        .slide-img-1 { animation: slowZoom 15s infinite alternate ease-in-out; }
        .slide-img-2 { animation: softFadeZoom 12s infinite ease-in-out; }

        @media (min-width: 768px) { .slide-img { background-size: contain !important; background-repeat: no-repeat !important; background-position: center !important; } .frame-foto-mempelai img.slide-img { object-fit: contain !important; } }

        /* OVERLAY GELAP */
        .bg-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 1; pointer-events: none; }
        .cover-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 1; background: linear-gradient(to bottom, rgba(0,0,0,0) 0%, rgba(0,0,0,0) 50%, rgba(0,0,0,0.85) 100%); pointer-events: none; }

        .content-z { z-index: 10; position: relative; width: 100%; padding: 20px; box-sizing: border-box;}
        
        /* TOMBOL BUKA UNDANGAN */
        .btn-outline { border: 1px solid #fff; background: rgba(0,0,0,0.4); backdrop-filter: blur(5px); color: #fff; padding: 12px 25px; cursor: pointer; border-radius: 30px; font-family: inherit; font-size: 0.9em; transition: 0.3s; display: inline-block; text-decoration: none; position: relative; z-index: 20;}
        .btn-outline:hover { background: #fff; color: #000; transform: scale(1.05);}
        
        .section-full { min-height: 100vh; display: flex; flex-direction: column; justify-content: center; align-items: center; position: relative; text-align: center;}

        /* --- COVER --- */
        #cover { position: fixed; top: 0; left: 0; width: 100%; height: 100vh; z-index: 9999; transition: transform 1.2s cubic-bezier(0.7, 0, 0.3, 1); display: flex; flex-direction: column; justify-content: flex-end;}
        #cover.buka { transform: translateY(-100vh); }
        .cover-content { z-index: 10; position: relative; width: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100vh; padding-bottom: 8vh; box-sizing: border-box; text-align: center;}
        .cover-title { font-size: 1.2em; margin-bottom: 10px; text-shadow: 2px 2px 4px rgba(0,0,0,0.8); }
        .cover-names { font-size: 4.5em; margin: 0 0 35px 0; text-shadow: 3px 3px 6px rgba(0,0,0,0.8); line-height: 1.1;}
        .cover-names span { display: inline-block; }
        .cover-names .amp { font-size: 0.7em; color: #d4af37; margin: 0 15px; font-style: italic;}
        @media (max-width: 768px) { .cover-names { font-size: 4em; } .cover-names span { display: block; } .cover-names .amp { margin: -10px 0; } }

        /* --- HERO --- */
        .hero-layout { display: flex; align-items: center; justify-content: center; gap: 20px; margin-top: 15px; flex-direction: row;}
        .hero-left { text-align: right; }
        .hero-left h1 { margin: 0; font-size: 3.5em; line-height: 1.1; text-shadow: 2px 2px 5px rgba(0,0,0,0.8);}
        .hero-left .amp { font-size: 0.7em; color: #d4af37; display: block; margin: -5px 0; font-style: italic;}
        .hero-line { width: 4px; height: 110px; background-color: #fff; box-shadow: 1px 1px 4px rgba(0,0,0,0.5); border-radius: 2px;}
        .hero-right { text-align: left; }
        .hero-right .hr-hari { margin: 0 0 5px 0; font-size: 1.4em; font-weight: 700; color: #fff; letter-spacing: 2px; line-height: 1.2; text-shadow: 2px 2px 4px rgba(0,0,0,0.8);}
        .hero-right .hr-tgl { margin: 0; font-size: 1.1em; font-weight: 700; color: #fff; letter-spacing: 1px; line-height: 1.2; text-shadow: 2px 2px 4px rgba(0,0,0,0.8);}
        @media (max-width: 768px) { .hero-left h1 { font-size: 2.5em; } .hero-line { height: 80px; width: 3px; } .hero-right .hr-hari { font-size: 1.2em; } .hero-right .hr-tgl { font-size: 0.9em; } }

        /* --- LAIN-LAIN --- */
        .divider-section { padding: 100px 20px; border-top: 1px solid rgba(212, 175, 55, 0.2); border-bottom: 1px solid rgba(212, 175, 55, 0.2); text-align: center; <?php echo $bg_penghubung; ?> }
        .divider-text { max-width: 700px; margin: 0 auto; line-height: 1.8; opacity: 0.9; text-shadow: 2px 2px 4px rgba(0,0,0,0.8);}
        .couple-container { display: flex; flex-wrap: wrap; justify-content: center; gap: 50px; max-width: 1000px; margin: 0 auto; z-index: 2; position: relative; padding: 80px 20px;}
        .card-mempelai { width: 320px; }
        .frame-foto-mempelai { position: relative; width: 100%; height: 500px; margin-bottom: 25px; border-radius: 8px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.8); background: #080808;}
        .nama-lengkap { font-size: 1.8em; margin: 15px 0 5px 0; }
        .ortu-teks { font-size: 0.85em; opacity: 0.8; margin-bottom: 5px; line-height: 1.6;}
        .ig-btn { display: inline-block; border: 1px solid rgba(255,255,255,0.4); color: #fff; padding: 6px 20px; text-decoration: none; font-size: 0.8em; margin-top: 15px; border-radius: 20px; transition: 0.3s; letter-spacing: 1px;}
        .ig-btn:hover { border-color: #d4af37; color: #d4af37; background: rgba(255,255,255,0.1);}
        .label-role { display: flex; align-items: center; gap: 15px; margin-top: 25px; opacity: 0.9;}
        .label-role hr { flex: 1; border: 0; border-top: 1px solid #fff; margin: 0; }
        .label-role span { font-size: 1.3em; color: #d4af37; font-weight: 600;}
        .timer-box { display: flex; justify-content: center; gap: 25px; margin: 25px 0; }
        .time-item span { display: block; font-size: 3em; line-height: 1; margin-bottom: 5px;}
        .time-item small { font-size: 0.7em; letter-spacing: 2px; opacity: 0.8; font-family: 'Montserrat', sans-serif;}
        .frame-acara { border: 1px solid #fff; padding: 45px 30px; max-width: 450px; background: rgba(0,0,0,0.5); backdrop-filter: blur(8px); margin: 0 auto; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.8);}
        .icon-svg { fill: #d4af37; width: 24px; height: 24px; margin-bottom: -5px;}
        .garis-map { display: flex; align-items: center; justify-content: center; gap: 15px; margin: 25px 0;}
        .garis-map hr { width: 60px; border: 0; border-top: 1px solid rgba(255,255,255,0.4); }

        /* --- BUKU TAMU --- */
        .wish-section-bg { background: #050505; padding: 80px 20px 100px 20px; }
        .wish-wrapper { max-width: 500px; margin: 0 auto; background: #faf5eb; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.6); text-align: left; color: #333; position: relative;}
        .wish-header { background: #111; padding: 40px 30px; text-align: center; border-bottom: 2px solid #d4af37; position: relative; border-radius: 8px 8px 0 0;}
        .paper-plane { position: absolute; top: -18px; left: 50%; transform: translateX(-50%); background: #050505; padding: 0 15px; color: #fff; font-size: 1.5em; z-index: 10;}
        .wish-header h2 { color: #d4af37; font-size: 1.8em; margin: 0 0 10px 0; }
        .wish-body { padding: 30px; }
        .wish-count { text-align: center; font-weight: 600; font-size: 0.9em; margin-bottom: 25px; color: #555;}
        .wish-form input, .wish-form select, .wish-form textarea { width: 100%; padding: 12px 15px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: inherit; font-size: 0.9em; box-sizing: border-box; background: #fff;}
        .wish-form input:focus, .wish-form select:focus, .wish-form textarea:focus { outline: none; border-color: #d4af37; }
        .btn-send { background: #8b7355; color: #fff; border: none; padding: 12px; font-weight: 600; border-radius: 4px; cursor: pointer; transition: 0.3s; font-family: inherit; width: 100%; font-size: 1em; letter-spacing: 1px;}
        .btn-send:hover { background: #705b41; }
        .comments-list { margin-top: 30px; max-height: 400px; overflow-y: auto; padding-right: 10px;}
        .comments-list::-webkit-scrollbar { width: 4px; }
        .comments-list::-webkit-scrollbar-track { background: #eee; border-radius: 4px;}
        .comments-list::-webkit-scrollbar-thumb { background: #d4af37; border-radius: 4px;}
        .comment-item { display: flex; gap: 15px; padding: 20px 0; border-top: 1px solid #e5dfd3; }
        .c-icon { font-size: 1.3em; margin-top: 2px;}
        .c-content h4 { margin: 0 0 5px 0; color: #333; font-size: 0.95em; font-weight: 600;}
        .c-content p { margin: 0 0 8px 0; font-size: 0.85em; color: #555; line-height: 1.6;}
        .c-time { font-size: 0.75em; color: #888; }

        /* MODAL POPUP NOTIFIKASI RSVP */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 99999; display: none; justify-content: center; align-items: center; padding: 20px; box-sizing: border-box; backdrop-filter: blur(5px);}
        .modal-box { background: #111; padding: 40px; border: 1px solid #d4af37; border-radius: 12px; text-align: center; max-width: 400px; animation: softFadeZoom 0.6s ease-out; box-shadow: 0 15px 40px rgba(0,0,0,0.8);}

        /* --- OUR JOURNEY --- */
        .journey-section { padding: 80px 20px; <?php echo $bg_journey; ?> text-align: center; }
        .journey-box { max-width: 600px; margin: 40px auto 0 auto; background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); border-radius: 10px; padding: 40px; text-align: left; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .journey-item { margin-bottom: 30px; }
        .journey-item:last-child { margin-bottom: 0; }
        .journey-title { font-size: 1.3em; margin: 0 0 10px 0; color: #fff; text-shadow: 1px 1px 2px rgba(0,0,0,0.8); }
        .journey-text { font-size: 0.9em; line-height: 1.6; opacity: 0.9; margin: 0;}
        .journey-line { border: 0; border-top: 1px solid rgba(255,255,255,0.3); margin: 20px 0; }
        .j-left { text-align: left; } .j-right { text-align: right; }

        /* --- WEDDING GIFT --- */
        .gift-section { padding: 80px 20px; <?php echo $bg_gift; ?> text-align: center; }
        .gift-icon { fill: none; stroke: #fff; stroke-width: 1.5; stroke-linecap: round; stroke-linejoin: round; width: 60px; height: 60px; margin: 20px 0; }
        .gift-dropdown { display: none; margin-top: 20px; max-width: 400px; margin-left: auto; margin-right: auto; animation: softFadeZoom 0.5s ease; }
        .bank-card { background: rgba(255,255,255,0.05); border: 1px solid rgba(212, 175, 55, 0.5); border-radius: 8px; padding: 20px; margin-bottom: 15px; text-align: left; display: flex; justify-content: space-between; align-items: center;}
        .bank-info h4 { margin: 0 0 5px 0; color: #d4af37; font-size: 1.1em; letter-spacing: 1px;}
        .bank-info p { margin: 0; font-size: 0.9em; opacity: 0.9; line-height: 1.5;}
        .bank-info .rek-number { font-size: 1.2em; font-weight: bold; margin: 5px 0; letter-spacing: 1px; font-family: 'Montserrat', sans-serif;}
        .btn-copy { background: rgba(255,255,255,0.1); border: 1px solid #fff; color: #fff; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-size: 0.8em; transition: 0.3s;}
        .btn-copy:hover { background: #fff; color: #000; }
        #toast { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: #2ecc71; color: #fff; padding: 10px 20px; border-radius: 30px; font-size: 0.9em; font-weight: bold; z-index: 100000; display: none; box-shadow: 0 5px 15px rgba(0,0,0,0.3); animation: softFadeZoom 0.3s;}

        /* --- GALERI GOOGLE DRIVE & LIGHTBOX --- */
        .gallery-section { padding: 80px 20px; background: #050505; text-align: center; }
        
        /* GRID KHUSUS VIDEO AGAR RAPI JIKA ADA 4 VIDEO */
        .video-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; max-width: 1000px; margin: 0 auto 30px auto; }
        .video-wrapper { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.8); cursor: pointer; margin: 0; }
        .video-wrapper iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none; pointer-events: none;}
        .video-overlay-play { position: absolute; top:0; left:0; width:100%; height:100%; z-index:5; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.4); transition: 0.3s; }
        .video-overlay-play:hover { background: rgba(0,0,0,0.2); }
        .video-overlay-play svg { width: 70px; height: 70px; fill: #d4af37; filter: drop-shadow(2px 4px 6px rgba(0,0,0,0.5)); transition: transform 0.3s; }
        .video-overlay-play:hover svg { transform: scale(1.1); }
        
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 15px; max-width: 1000px; margin: 0 auto; }
        .gallery-item { position: relative; padding-bottom: 120%; overflow: hidden; border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.5); cursor: pointer; } 
        .gallery-item img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s;}
        .gallery-item img:hover { transform: scale(1.1); }
        @media (min-width: 768px) { .gallery-grid { grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); } }

        /* LIGHTBOX POPUP */
        .lightbox-overlay { display: none; position: fixed; z-index: 999999; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.95); justify-content: center; align-items: center; opacity: 0; transition: opacity 0.3s ease; backdrop-filter: blur(5px);}
        .lightbox-overlay.show { display: flex; opacity: 1; }
        .lightbox-img { max-width: 90%; max-height: 90vh; border-radius: 8px; box-shadow: 0 10px 40px rgba(0,0,0,0.9); transform: scale(0.8); transition: transform 0.3s ease; object-fit: contain; display: none;}
        .lightbox-vid { width: 90%; height: 80vh; max-width: 1000px; border: none; border-radius: 8px; box-shadow: 0 10px 40px rgba(0,0,0,0.9); transform: scale(0.8); transition: transform 0.3s ease; background: #000; display: none; }
        .lightbox-overlay.show .lightbox-img, .lightbox-overlay.show .lightbox-vid { transform: scale(1); }
        .lightbox-close { position: absolute; top: 25px; right: 35px; color: #fff; font-size: 40px; font-weight: bold; cursor: pointer; transition: 0.3s; z-index: 1000000; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);}
        .lightbox-close:hover { color: #d4af37; }

        /* TOMBOL MUSIK ICON */
        .music-btn { position: fixed; bottom: 30px; right: 30px; z-index: 9999; width: 50px; height: 50px; background: rgba(0, 0, 0, 0.7); border: 2px solid #d4af37; border-radius: 50%; display: none; align-items: center; justify-content: center; font-size: 22px; color: #fff; cursor: pointer; box-shadow: 0 4px 15px rgba(0,0,0,0.5); transition: 0.3s; }
        .music-btn:hover { background: #d4af37; color: #000; transform: scale(1.1); }

        /* EFEK BUNGA SAKURA/EMAS BERJATUHAN */
        .petal {
            position: fixed;
            top: -20px;
            z-index: 9998; 
            background-color: #d4af37; 
            border-radius: 15px 0 15px 0; 
            opacity: 0.7;
            pointer-events: none; 
            animation: fall linear forwards, sway ease-in-out infinite alternate;
        }
        @keyframes fall { to { top: 105vh; } }
        @keyframes sway {
            from { transform: translateX(0px) rotate(0deg); }
            to { transform: translateX(30px) rotate(45deg); }
        }
    </style>
</head>
<body class="locked">

    <div id="toast">✅ Nomor Rekening Disalin!</div>

    <div id="lightbox" class="lightbox-overlay" onclick="tutupLightbox()">
        <span class="lightbox-close">&times;</span>
        <img class="lightbox-img" id="lightbox-img" src="">
        <iframe class="lightbox-vid" id="lightbox-vid" src="" allow="autoplay; fullscreen"></iframe>
    </div>

    <?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div id="successModal" class="modal-overlay" style="display: flex;">
            <div class="modal-box">
                <div style="font-size: 3em; margin-bottom: 10px;">✨</div>
                <h3 class="cinzel gold" style="margin-top: 0;">Terima Kasih!</h3>
                <p style="font-size: 0.9em; line-height: 1.6; color: #ddd; margin-bottom: 30px;">
                    Doa restu dan konfirmasi kehadiran Anda telah berhasil dikirim. Semoga kebaikan senantiasa menyertai Anda.
                </p>
                <button onclick="tutupModal()" class="btn-outline cinzel" style="width: 100%; border-color: #d4af37; color: #d4af37;">Tutup</button>
            </div>
        </div>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                document.getElementById('cover').style.display = 'none';
                document.body.classList.remove('locked');
                document.getElementById('main-content').style.display = 'block';
                window.history.replaceState(null, null, window.location.pathname + "?to=<?php echo urlencode($nama_tamu); ?>#buku-tamu");
            });
            function tutupModal() { document.getElementById('successModal').style.display = 'none'; }
        </script>
    <?php endif; ?>

    <?php if($bg_music != ''): ?>
    <audio id="song" loop preload="auto" src="<?php echo $bg_music; ?>"></audio>
    <div class="music-btn" id="musicBtn" onclick="toggleMusic()">🔊</div>
    <?php endif; ?>

    <div id="cover">
        <div class="slide-container">
            <?php if(getFoto($data['foto_cover'])) echo '<div class="slide-img slide-img-1" style="background-image: url('.getFoto($data['foto_cover']).')"></div>'; ?>
            <?php if(getFoto($data['foto_cover_2'])) echo '<div class="slide-img slide-img-2" style="background-image: url('.getFoto($data['foto_cover_2']).')"></div>'; ?>
        </div>
        
        <div class="cover-overlay"></div>
        
        <div class="cover-content">
            <div style="margin-bottom: 20px;">
                <h3 class="cinzel cover-title cover-anim delay-1">THE WEDDING OF</h3>
                <h1 class="cormorant cover-names cover-anim delay-2"><span><?php echo $data['nama_pria']; ?></span><span class="amp">&</span><span><?php echo $data['nama_wanita']; ?></span></h1>
            </div>
            <div style="margin-bottom: 2vh;"> 
                <p class="cover-anim delay-3" style="margin-bottom: 5px; opacity: 0.9; letter-spacing: 1px; font-weight: 300; font-size: 0.9em;">Kepada Bpk/Ibu/Saudara/i</p>
                <h2 class="cover-anim delay-4" style="margin: 0 0 25px 0; font-size: 1.6em; font-weight: 600; letter-spacing: 1px; text-shadow: 2px 2px 4px rgba(0,0,0,0.8);"><?php echo $nama_tamu; ?></h2>
                
                <div class="cover-anim delay-5">
                    <button class="btn-outline" onclick="bukaUndangan()">✉ Buka Undangan</button>
                </div>
                
                <p class="cover-anim delay-6" style="font-size: 0.75em; margin-top: 20px; opacity: 0.7; font-weight: 300; text-shadow: 1px 1px 2px rgba(0,0,0,0.8);">*Mohon maaf apabila ada kesalahan penulisan nama/gelar</p>
            </div>
        </div>
    </div>

    <main id="main-content" style="display: none;">
        
        <div class="section-full">
            <div class="slide-container">
                <?php if(getFoto($data['foto_hero'])) echo '<div class="slide-img slide-img-1" style="background-image: url('.getFoto($data['foto_hero']).')"></div>'; ?>
                <?php if(getFoto($data['foto_hero_2'])) echo '<div class="slide-img slide-img-2" style="background-image: url('.getFoto($data['foto_hero_2']).')"></div>'; ?>
            </div>
            <div class="bg-overlay" style="background: linear-gradient(to bottom, rgba(0,0,0,0) 0%, rgba(0,0,0,0) 50%, rgba(0,0,0,0.85) 100%);"></div>
            <div class="content-z" style="height: 100vh; display: flex; flex-direction: column; justify-content: flex-end; padding-bottom: 12vh; box-sizing: border-box;">
                <h3 class="cinzel reveal delay-1" style="font-size: 1.1em; letter-spacing: 5px; margin-bottom: 10px;">THE WEDDING OF</h3>
                <div class="hero-layout reveal delay-2">
                    <div class="hero-left"><h1 class="cormorant"><?php echo $data['nama_pria']; ?><span class="amp">&</span><?php echo $data['nama_wanita']; ?></h1></div>
                    <div class="hero-line reveal delay-3"></div>
                    <div class="hero-right reveal delay-4"><div class="hr-hari"><?php echo $hari_indo; ?></div><div class="hr-tgl"><?php echo $tanggal_indo . ' ' . $bulan_indo . ' ' . $tahun_indo; ?></div></div>
                </div>
            </div>
        </div>

        <div class="divider-section">
            <div class="divider-text">
                <div class="aksara-bali reveal delay-1">ᬒᬁᬲ᭄ᬯᬲ᭄ᬢ᭄ᬬᬲ᭄ᬢᬸ​᭟</div>
                <p class="cormorant reveal delay-2" style="font-size: 1.4em; line-height: 1.6; font-style: italic; font-weight: 300;"><?php echo nl2br($data['teks_intro']); ?></p>
            </div>
        </div>

        <div style="background: #080808; position: relative;">
            <div class="couple-container">
                <div class="card-mempelai" style="text-align: right;">
                    <div class="frame-foto-mempelai reveal delay-1">
                        <?php if(getFoto($data['foto_pria'])) echo '<img src="'.getFoto($data['foto_pria']).'" class="slide-img slide-img-1">'; ?>
                        <?php if(getFoto($data['foto_pria_2'])) echo '<img src="'.getFoto($data['foto_pria_2']).'" class="slide-img slide-img-2">'; ?>
                        <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 30%; background: linear-gradient(to top, #080808, transparent); z-index: 1;"></div>
                    </div>
                    <h2 class="cormorant nama-lengkap gold reveal delay-2"><?php echo $data['nama_lengkap_pria']; ?></h2>
                    <p class="ortu-teks reveal delay-3"><?php echo nl2br($data['ortu_pria']); ?></p>
                    <p class="ortu-teks reveal delay-4" style="margin-top: 10px;"><?php echo nl2br($data['alamat_pria']); ?></p>
                    <?php if($data['ig_pria']) echo '<div class="reveal delay-5"><a href="https://instagram.com/'.str_replace('@', '', $data['ig_pria']).'" class="ig-btn" target="_blank">Instagram</a></div>'; ?>
                    <div class="label-role reveal delay-6"><hr><span class="cinzel">THE GROOM</span></div>
                </div>
                <div class="card-mempelai" style="text-align: left;">
                    <div class="frame-foto-mempelai reveal delay-1">
                        <?php if(getFoto($data['foto_wanita'])) echo '<img src="'.getFoto($data['foto_wanita']).'" class="slide-img slide-img-1">'; ?>
                        <?php if(getFoto($data['foto_wanita_2'])) echo '<img src="'.getFoto($data['foto_wanita_2']).'" class="slide-img slide-img-2">'; ?>
                        <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 30%; background: linear-gradient(to top, #080808, transparent); z-index: 1;"></div>
                    </div>
                    <h2 class="cormorant nama-lengkap gold reveal delay-2"><?php echo $data['nama_lengkap_wanita']; ?></h2>
                    <p class="ortu-teks reveal delay-3"><?php echo nl2br($data['ortu_wanita']); ?></p>
                    <p class="ortu-teks reveal delay-4" style="margin-top: 10px;"><?php echo nl2br($data['alamat_wanita']); ?></p>
                    <?php if($data['ig_wanita']) echo '<div class="reveal delay-5"><a href="https://instagram.com/'.str_replace('@', '', $data['ig_wanita']).'" class="ig-btn" target="_blank">Instagram</a></div>'; ?>
                    <div class="label-role reveal delay-6" style="flex-direction: row-reverse;"><hr><span class="cinzel">THE BRIDE</span></div>
                </div>
            </div>
        </div>

        <div class="section-full">
            <div class="slide-container">
                <?php if(getFoto($data['foto_countdown'])) echo '<div class="slide-img slide-img-1" style="background-image: url('.getFoto($data['foto_countdown']).')"></div>'; ?>
                <?php if(getFoto($data['foto_countdown_2'])) echo '<div class="slide-img slide-img-2" style="background-image: url('.getFoto($data['foto_countdown_2']).')"></div>'; ?>
            </div>
            <div class="bg-overlay" style="background: linear-gradient(to bottom, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0) 25%, rgba(0,0,0,0) 75%, rgba(0,0,0,0.85) 100%);"></div>
            <div class="content-z" style="height: 100vh; display: flex; flex-direction: column; justify-content: space-between; padding: 12vh 20px 10vh 20px; box-sizing: border-box;">
                <div>
                    <h3 class="cinzel reveal delay-1" style="font-size: 1.2em; letter-spacing: 5px; margin-bottom: 10px;">SAVE THE DATE</h3>
                    <h2 class="cormorant gold reveal delay-2" style="font-size: 3.5em; margin: 0;"><?php echo date("d.m.Y", strtotime($data['tanggal_acara'])); ?></h2>
                </div>
                <div>
                    <h4 class="cormorant reveal delay-3" style="font-size: 1.8em; font-style: italic; margin-bottom: 0; font-weight: 300;">Counting the Days</h4>
                    <div class="timer-box cormorant reveal delay-4">
                        <div class="time-item"><span id="hari">00</span><small>HARI</small></div>
                        <div class="time-item"><span id="jam">00</span><small>JAM</small></div>
                        <div class="time-item"><span id="menit">00</span><small>MENIT</small></div>
                        <div class="time-item"><span id="detik">00</span><small>DETIK</small></div>
                    </div>
                    <div class="reveal delay-5"><a href="<?php echo $gcal_url; ?>" target="_blank" class="btn-outline cinzel" style="margin-top: 10px; letter-spacing: 2px;">Save the Date</a></div>
                </div>
            </div>
        </div>

        <div class="divider-section">
            <div class="divider-text">
                <p class="cormorant reveal delay-1" style="font-style: italic; font-size: 1.15em; line-height: 1.6; opacity: 0.9;">"<?php echo nl2br(str_replace('"', '', $data['teks_kutipan'])); ?>"</p>
                <div class="reveal delay-2" style="display: flex; align-items: center; justify-content: center; gap: 15px; margin-top: 30px;">
                    <hr style="width: 40px; border: 0; border-top: 2px solid #fff;">
                    <p class="cinzel" style="font-size: 0.85em; margin: 0; color: #fff; font-weight: bold; letter-spacing: 2px;"><?php echo $data['sumber_kutipan']; ?></p>
                    <hr style="width: 40px; border: 0; border-top: 2px solid #fff;">
                </div>
            </div>
        </div>

        <div class="section-full">
            <div class="slide-container">
                <?php if(getFoto($data['foto_acara'])) echo '<div class="slide-img slide-img-1" style="background-image: url('.getFoto($data['foto_acara']).')"></div>'; ?>
                <?php if(getFoto($data['foto_acara_2'])) echo '<div class="slide-img slide-img-2" style="background-image: url('.getFoto($data['foto_acara_2']).')"></div>'; ?>
            </div>
            <div class="bg-overlay" style="background: rgba(0,0,0,0.6);"></div>
            <div class="content-z">
                <div class="frame-acara">
                    <svg class="reveal delay-1" viewBox="0 0 24 24" style="width: 50px; height: 50px; margin-bottom: 15px; fill: none; stroke: #d4af37; stroke-width: 1.2; stroke-linecap: round; stroke-linejoin: round;"><circle cx="9" cy="12" r="6" /><circle cx="15" cy="12" r="6" /><path d="M11.4 9.6 l 1.2 -1.2 m -1.2 7.2 l 1.2 1.2" /></svg>
                    <h2 class="cinzel reveal delay-1" style="font-size: 1.5em; margin-top: 0;"><?php echo $data['judul_acara']; ?></h2>
                    <hr class="reveal delay-2" style="border: 0; border-top: 1px solid #fff; margin: 20px auto; width: 80%;">
                    <svg class="icon-svg reveal delay-2" viewBox="0 0 24 24"><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10 10-4.5 10-10S17.5 2 12 2zm0 18c-4.4 0-8-3.6-8-8s3.6-8 8-8 8 3.6 8 8-3.6 8-8 8zm.5-13H11v6l5.2 3.2.8-1.3-4.5-2.7V7z"/></svg>
                    <div class="cormorant reveal delay-3" style="font-weight: 700; color: #fff; letter-spacing: 2px; margin: 15px 0;">
                        <div style="font-size: 1.6em; margin-bottom: 5px;"><?php echo $hari_indo; ?></div>
                        <div style="font-size: 1.1em; font-weight: 400;"><?php echo $tanggal_indo; ?> <?php echo $bulan_indo; ?> <?php echo $tahun_indo; ?></div>
                    </div>
                    <p class="reveal delay-3" style="font-weight: 400; font-size: 1em; letter-spacing: 2px; margin: 0;"><?php echo $data['waktu_acara']; ?></p>
                    <div class="garis-map reveal delay-4"><hr><svg class="icon-svg" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg><hr></div>
                    <p class="reveal delay-4" style="font-size: 0.9em; line-height: 1.6; opacity: 0.9; margin-bottom: 30px;"><?php echo nl2br($data['lokasi_acara']); ?></p>
                    <div class="reveal delay-5"><a href="<?php echo $data['link_maps']; ?>" target="_blank" class="btn-outline cinzel" style="font-size: 0.8em; letter-spacing: 1px;"><span style="margin-right:8px;">📍</span>Buka Google Maps</a></div>
                    <p class="reveal delay-6" style="font-size: 0.7em; margin-top: 15px; opacity: 0.7; font-weight: 300;">*Silahkan klik tombol untuk membuka lokasi acara</p>
                </div>
            </div>
        </div>

        <div id="buku-tamu" class="wish-section-bg">
            <div class="wish-wrapper reveal delay-1">
                <div class="wish-header">
                    <div class="paper-plane">✉</div>
                    <h2 class="cinzel">BUKU TAMU</h2>
                    <p style="font-family: 'Montserrat', sans-serif; color: #ffffff; opacity: 1; font-weight: 600; letter-spacing: 1px;">Doa Restu & Konfirmasi Kehadiran</p>
                </div>
                
                <div class="wish-body">
                    <div class="wish-count"><?php echo $total_ucapan; ?> Ucapan</div>
                    
                    <form method="POST" action="" class="wish-form">
                        <input type="text" name="nama_pengirim" placeholder="Nama Anda" value="<?php echo ($nama_tamu != 'Tamu Spesial') ? $nama_tamu : ''; ?>" required>
                        <select name="kehadiran" required>
                            <option value="" disabled selected>-- Pilih Status Kehadiran --</option>
                            <option value="Hadir">Ya, Saya Akan Hadir</option>
                            <option value="Tidak Hadir">Maaf, Saya Tidak Bisa Hadir</option>
                            <option value="Ragu-ragu">Masih Ragu-ragu</option>
                        </select>
                        <textarea name="ucapan" rows="3" placeholder="Berikan ucapan dan doa restu untuk kedua mempelai..." required></textarea>
                        <button type="submit" name="kirim_ucapan" class="btn-send cinzel">KIRIM UCAPAN</button>
                    </form>

                    <div class="comments-list">
                        <?php 
                        if ($total_ucapan > 0) {
                            while($row = mysqli_fetch_assoc($q_ucapan)) { 
                        ?>
                                <div class="comment-item">
                                    <div class="c-icon">❤️</div>
                                    <div class="c-content">
                                        <h4><?php echo htmlspecialchars($row['nama']); ?></h4>
                                        <p><?php echo nl2br(htmlspecialchars($row['ucapan'])); ?></p>
                                        <div class="c-time">🕒 <?php echo timeAgo($row['tanggal']); ?></div>
                                    </div>
                                </div>
                        <?php 
                            } 
                        } else {
                            echo '<p style="text-align: center; color: #888; font-size: 0.9em; margin-top: 30px;">Belum ada ucapan. Jadilah yang pertama memberikan doa restu!</p>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if(!empty($data['journey_1_title']) || !empty($data['journey_2_title'])): ?>
        <div class="journey-section">
            <h2 class="cinzel gold reveal delay-1" style="font-size: 2em; margin-bottom: 30px;">OUR JOURNEY</h2>
            <div class="journey-box reveal delay-2">
                <?php if(!empty($data['journey_1_title'])): ?>
                <div class="journey-item j-left">
                    <h3 class="cormorant journey-title"><?php echo htmlspecialchars($data['journey_1_title']); ?></h3>
                    <p class="journey-text"><?php echo nl2br(htmlspecialchars($data['journey_1_text'])); ?></p>
                </div>
                <?php endif; ?>
                <?php if(!empty($data['journey_2_title'])): ?>
                <hr class="journey-line">
                <div class="journey-item j-right">
                    <h3 class="cormorant journey-title"><?php echo htmlspecialchars($data['journey_2_title']); ?></h3>
                    <p class="journey-text"><?php echo nl2br(htmlspecialchars($data['journey_2_text'])); ?></p>
                </div>
                <?php endif; ?>
                <?php if(!empty($data['journey_3_title'])): ?>
                <hr class="journey-line">
                <div class="journey-item j-left">
                    <h3 class="cormorant journey-title"><?php echo htmlspecialchars($data['journey_3_title']); ?></h3>
                    <p class="journey-text"><?php echo nl2br(htmlspecialchars($data['journey_3_text'])); ?></p>
                </div>
                <?php endif; ?>
                <?php if(!empty($data['journey_4_title'])): ?>
                <hr class="journey-line">
                <div class="journey-item j-right">
                    <h3 class="cormorant journey-title"><?php echo htmlspecialchars($data['journey_4_title']); ?></h3>
                    <p class="journey-text"><?php echo nl2br(htmlspecialchars($data['journey_4_text'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="gift-section">
            <h2 class="cinzel gold reveal delay-1" style="font-size: 2em; margin-bottom: 0;">WEDDING GIFT</h2>
            <svg class="gift-icon reveal delay-2" viewBox="0 0 24 24"><path d="M20 12v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-9m-2-3h20v3H2zm10-5v20M12 9a3 3 0 0 0-3-3H7a3 3 0 0 0 0 6h5m0 0a3 3 0 0 1 3-3h2a3 3 0 0 1 0 6h-5"/></svg>
            <p class="reveal delay-3" style="max-width: 600px; margin: 0 auto 30px auto; line-height: 1.6; font-size: 0.9em; opacity: 0.9;"><?php echo nl2br($data['teks_gift']); ?></p>
            <div class="reveal delay-4">
                <button class="btn-outline cinzel" onclick="toggleRekening()" style="font-size: 0.8em; letter-spacing: 1px;"><span style="margin-right:8px;">👁</span>Lihat Rekening</button>
            </div>
            
            <div id="dropdown-rekening" class="gift-dropdown">
                <?php for($b=1; $b<=5; $b++): 
                    $b_nama = 'bank_'.$b.'_nama';
                    $b_rek = 'bank_'.$b.'_rek';
                    $b_an = 'bank_'.$b.'_an';
                    if(!empty($data[$b_nama])): 
                ?>
                <div class="bank-card">
                    <div class="bank-info">
                        <h4><?php echo htmlspecialchars($data[$b_nama]); ?></h4>
                        <p id="rek<?php echo $b; ?>" class="rek-number"><?php echo htmlspecialchars($data[$b_rek]); ?></p>
                        <p>a.n. <?php echo htmlspecialchars($data[$b_an]); ?></p>
                    </div>
                    <button class="btn-copy" onclick="salinRekening('rek<?php echo $b; ?>')">Salin</button>
                </div>
                <?php endif; endfor; ?>
            </div>
        </div>

        <div class="gallery-section">
            <h2 class="cinzel gold reveal delay-1" style="font-size: 2em; margin-bottom: 10px;">OUR BEST MOMENT</h2>
            <p class="reveal delay-2" style="font-family: 'Montserrat', sans-serif; opacity: 0.8; font-size: 0.9em; margin-bottom: 40px;">Kisah kasih dalam bingkai kenangan</p>
            
            <div class="video-grid">
                <?php for($v=1; $v<=4; $v++): 
                    $col_vid = ($v == 1) ? 'video_gdrive' : 'video_gdrive_'.$v;
                    if(!empty($data[$col_vid])): 
                ?>
                <div class="video-wrapper reveal delay-3" onclick="bukaLightbox('<?php echo getGDriveVid($data[$col_vid]); ?>', 'video')">
                    <iframe src="<?php echo getGDriveVid($data[$col_vid]); ?>" allow="autoplay"></iframe>
                    <div class="video-overlay-play">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="rgba(0,0,0,0.5)"/><path d="M10 8v8l6-4z"/></svg>
                    </div>
                </div>
                <?php endif; endfor; ?>
            </div>

            <div class="gallery-grid">
                <?php 
                $delay = 1;
                for($i=1; $i<=30; $i++): 
                    $col = 'galeri_'.$i;
                    if(!empty($data[$col])): 
                        $img_src = getFoto($data[$col]);
                        if($img_src):
                ?>
                    <div class="gallery-item reveal delay-<?php echo ($delay % 6) + 1; ?>">
                        <img src="<?php echo $img_src; ?>" loading="lazy" alt="Gallery <?php echo $i; ?>" onclick="bukaLightbox(this.src, 'image')">
                    </div>
                <?php 
                        $delay++;
                        endif;
                    endif; 
                endfor; 
                ?>
            </div>
        </div>

        <div class="closing-section" style="<?php echo $bg_penutup; ?> position: relative; padding: 120px 20px; text-align: center;">
            <div class="bg-overlay" style="background: rgba(0,0,0,0.7);"></div>
            <div class="content-z" style="max-width: 800px; margin: 0 auto;">
                <p class="reveal delay-1" style="font-size: 1em; line-height: 1.8; margin-bottom: 25px; opacity: 0.95;">
                    <?php echo nl2br(htmlspecialchars($data['pesan_penutup'])); ?>
                </p>
                <div class="aksara-bali reveal delay-2" style="font-size: 2em; margin-bottom: 35px; text-shadow: 2px 2px 4px rgba(0,0,0,0.8);">
                    <?php echo htmlspecialchars($data['aksara_penutup']); ?>
                </div>
                <p class="reveal delay-3" style="font-size: 0.95em; margin-bottom: 10px; opacity: 0.8; font-style: italic;">Kami yang berbahagia,</p>
                <h2 class="cormorant gold reveal delay-4" style="font-size: 3em; margin: 0; text-shadow: 2px 2px 5px rgba(0,0,0,0.8);">
                    <?php echo $data['nama_pria']; ?> <span style="font-size:0.6em; font-style:italic;">&</span> <?php echo $data['nama_wanita']; ?>
                </h2>
            </div>
        </div>

        <footer style="background: #050505; text-align: center; padding: 60px 20px; font-size: 0.85em; color: #fff; position: relative; z-index: 10;">
            <p style="margin-bottom: 5px; opacity: 0.8;">Website Invitation by</p>
            <a href="https://shantinareswari.id" target="_blank" style="color: #d4af37; text-decoration: none; font-weight: bold; font-family: 'Montserrat', sans-serif; font-size: 1.2em; letter-spacing: 2px;">SHANTINARESWARI.ID</a>
            
            <div style="margin-top: 25px;">
                <a href="https://wa.me/6281936513573" target="_blank" style="display: inline-flex; align-items: center; justify-content: center; width: 45px; height: 45px; background: #25D366; color: white; border-radius: 50%; text-decoration: none; box-shadow: 0 4px 10px rgba(37, 211, 102, 0.4); transition: transform 0.3s;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M12.031 0C5.385 0 0 5.385 0 12.031c0 2.115.552 4.153 1.585 5.96L.5 24l6.19-1.625A11.968 11.968 0 0 0 12.03 24c6.646 0 12.03-5.385 12.03-12.03S18.676 0 12.031 0zM17.65 16.712c-.274.773-1.58 1.455-2.185 1.517-.55.056-1.25-.11-3.32-1.026-2.52-1.12-4.14-3.7-4.265-3.873-.124-.173-1.018-1.357-1.018-2.59 0-1.233.64-1.84 .867-2.072.228-.233.5-.29.664-.29.166 0 .332 0 .477.007.155.008.362-.06.56.417.207.497.705 1.72.767 1.844.062.124.103.268.02.434-.083.165-.124.268-.248.413-.124.145-.258.32-.372.434-.124.124-.258.258-.114.506.145.248.643 1.06 1.375 1.714.945.844 1.74 1.105 1.988 1.228.248.124.393.103.538-.062.145-.165.62- .723.786-.97.165-.248.33-.207.558-.124.228.083 1.447.683 1.695.807.248.124.413.186.476.29.062.103.062.6-.212 1.373z"/></svg>
                </a>
            </div>
        </footer>

    </main>

    <script>
        // EFEK BUNGA BERJATUHAN
        function createPetal() {
            const petal = document.createElement('div');
            petal.classList.add('petal');
            
            const size = Math.random() * 10 + 5;
            petal.style.width = `${size}px`;
            petal.style.height = `${size}px`;
            petal.style.left = `${Math.random() * 100}vw`;
            
            const fallDuration = Math.random() * 5 + 4;
            const swayDuration = Math.random() * 2 + 1;
            petal.style.animationDuration = `${fallDuration}s, ${swayDuration}s`;
            
            const colors = ['#d4af37', '#f1c40f', '#f9e79f', '#ffffff'];
            petal.style.background = colors[Math.floor(Math.random() * colors.length)];
            
            document.body.appendChild(petal);
            
            setTimeout(() => {
                petal.remove();
            }, fallDuration * 1000);
        }

        let petalInterval;
        function startFlowerAnimation() {
            if (!petalInterval) {
                petalInterval = setInterval(createPetal, 400);
            }
        }

        // LOGIKA PENJEDA MUSIK SAAT VIDEO POPUP MUNCUL
        var statusMusikSebelumVideo = false;

        function bukaLightbox(url, type = 'image') {
            var lightbox = document.getElementById("lightbox");
            var lightboxImg = document.getElementById("lightbox-img");
            var lightboxVid = document.getElementById("lightbox-vid");
            var song = document.getElementById("song");
            var btn = document.getElementById("musicBtn");
            
            if (type === 'video') {
                lightboxImg.style.display = "none";
                lightboxVid.style.display = "block";
                
                // MENGHENTIKAN AUDIO MP3 SEMENTARA JIKA SEDANG MENYALA
                if (song && !song.paused) {
                    statusMusikSebelumVideo = true;
                    song.pause();
                    btn.innerHTML = "🔇";
                } else {
                    statusMusikSebelumVideo = false;
                }
                
                lightboxVid.src = url;
            } else {
                lightboxVid.style.display = "none";
                lightboxImg.style.display = "block";
                lightboxImg.src = url;
            }
            
            lightbox.style.display = "flex";
            setTimeout(function() { lightbox.classList.add("show"); }, 10);
        }

        function tutupLightbox() {
            var lightbox = document.getElementById("lightbox");
            var lightboxVid = document.getElementById("lightbox-vid");
            
            // MENYALAKAN AUDIO MP3 KEMBALI SETELAH VIDEO DITUTUP
            if (lightboxVid.style.display === "block" && statusMusikSebelumVideo) {
                var song = document.getElementById("song");
                var btn = document.getElementById("musicBtn");
                if (song) {
                    song.play();
                    btn.innerHTML = "🔊";
                }
            }
            
            lightbox.classList.remove("show");
            setTimeout(function() { 
                lightbox.style.display = "none"; 
                lightboxVid.src = ""; 
                document.getElementById("lightbox-img").src = "";
            }, 300);
        }

        function salinRekening(elementId) {
            var text = document.getElementById(elementId).innerText;
            var tempInput = document.createElement("input");
            tempInput.value = text;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand("copy");
            document.body.removeChild(tempInput);
            
            var toast = document.getElementById("toast");
            toast.style.display = "block";
            setTimeout(function(){ toast.style.display = "none"; }, 2500);
        }

        function toggleRekening() {
            var box = document.getElementById("dropdown-rekening");
            if(box.style.display === "none" || box.style.display === "") {
                box.style.display = "block";
                box.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else { box.style.display = "none"; }
        }

        document.addEventListener("DOMContentLoaded", function() {
            var observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('active');
                    }
                });
            }, { threshold: 0.1 });

            var reveals = document.querySelectorAll('.reveal');
            reveals.forEach(function(el) { observer.observe(el); });
        });

        // FUNGSI LAYAR PENUH
        function jalankanLayarPenuh() {
            var elem = document.documentElement;
            if (elem.requestFullscreen) {
                elem.requestFullscreen().catch(err => console.log(err));
            } else if (elem.webkitRequestFullscreen) { 
                elem.webkitRequestFullscreen();
            } else if (elem.msRequestFullscreen) { 
                elem.msRequestFullscreen();
            }
        }

        function bukaUndangan() {
            var cover = document.getElementById('cover');
            var mainContent = document.getElementById('main-content');
            
            jalankanLayarPenuh();

            document.body.classList.remove('locked');
            mainContent.style.display = 'block';
            cover.classList.add('buka');
            
            var song = document.getElementById("song");
            var musicBtn = document.getElementById("musicBtn");
            
            if(song) {
                musicBtn.style.display = "flex";
                var playPromise = song.play();
                if (playPromise !== undefined) {
                    playPromise.then(function() {
                        musicBtn.innerHTML = "🔊";
                    }).catch(function(error) {
                        musicBtn.innerHTML = "🔇";
                        console.log("Autoplay dicegah browser");
                    });
                }
            }
            
            startFlowerAnimation();
            
            setTimeout(function() { cover.style.display = 'none'; }, 1200);
        }

        function toggleMusic() {
            var song = document.getElementById("song");
            var btn = document.getElementById("musicBtn");
            if (song.paused) { 
                song.play(); 
                btn.innerHTML = "🔊"; 
            } else { 
                song.pause(); 
                btn.innerHTML = "🔇"; 
            }
        }

        // COUNTDOWN TIMER
        var targetDate = new Date("<?php echo $data['tanggal_acara']; ?> 00:00:00").getTime();
        setInterval(function() {
            var now = new Date().getTime();
            var distance = targetDate - now;
            if (distance > 0) {
                document.getElementById("hari").innerText = Math.floor(distance / (1000 * 60 * 60 * 24)).toString().padStart(2, '0');
                document.getElementById("jam").innerText = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)).toString().padStart(2, '0');
                document.getElementById("menit").innerText = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60)).toString().padStart(2, '0');
                document.getElementById("detik").innerText = Math.floor((distance % (1000 * 60)) / 1000).toString().padStart(2, '0');
            }
        }, 1000);
    </script>
</body>
</html>