<?php
// admin/export.php
// KITA HAPUS session_start() DAN CEK LOGIN AGAR LINK INI BISA DIBUKA SIAPA SAJA
require '../config.php';

// ========================================================
// LOGIKA 1: JIKA TOMBOL "DOWNLOAD EXCEL" DITEKAN
// ========================================================
if (isset($_GET['download']) && $_GET['download'] == 'excel') {
    // Memberi tahu browser untuk mengunduhnya sebagai file Excel (.xls)
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=Rekap_RSVP_Pernikahan.xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    // Trik Developer: Kita buat tabel HTML agar kolom Excel langsung rapi otomatis
    echo '<table border="1">';
    echo '<tr>
            <th style="background-color: #f2f2f2;">No</th>
            <th style="background-color: #f2f2f2;">Nama Tamu</th>
            <th style="background-color: #f2f2f2;">Status Kehadiran</th>
            <th style="background-color: #f2f2f2;">Ucapan & Doa</th>
            <th style="background-color: #f2f2f2;">Waktu Mengisi</th>
          </tr>';

    $q_download = mysqli_query($conn, "SELECT * FROM buku_tamu ORDER BY tanggal DESC");
    $no = 1;
    while ($row = mysqli_fetch_assoc($q_download)) {
        echo '<tr>';
        echo '<td>' . $no++ . '</td>';
        echo '<td>' . htmlspecialchars($row['nama']) . '</td>';
        echo '<td>' . htmlspecialchars($row['kehadiran']) . '</td>';
        echo '<td>' . htmlspecialchars($row['ucapan']) . '</td>';
        echo '<td>' . date('d M Y, H:i', strtotime($row['tanggal'])) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
    exit; // Berhenti di sini agar HTML di bawah tidak ikut masuk ke dalam file Excel
}

// ========================================================
// LOGIKA 2: JIKA LINK DIBUKA BIASA (TAMPILAN DASHBOARD)
// ========================================================
$total_tamu = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM buku_tamu"));
$hadir = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM buku_tamu WHERE kehadiran='Hadir'"));
$tidak_hadir = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM buku_tamu WHERE kehadiran='Tidak Hadir'"));
$ragu = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM buku_tamu WHERE kehadiran='Ragu-ragu'"));

$q_buku_tamu = mysqli_query($conn, "SELECT * FROM buku_tamu ORDER BY tanggal DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Kehadiran Tamu (RSVP)</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; padding: 20px; color: #333; }
        .container { background: white; padding: 30px; max-width: 900px; margin: 0 auto; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { border-bottom: 2px solid #c5a059; padding-bottom: 10px; color: #2c3e50; text-align: center; margin-top: 0;}
        
        .stats-container { display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; }
        .stat-box { flex: 1; min-width: 150px; padding: 20px; border-radius: 8px; text-align: center; color: white; }
        .stat-box h3 { margin: 0; font-size: 2.5em; }
        .stat-box p { margin: 5px 0 0 0; font-size: 0.9em; text-transform: uppercase; letter-spacing: 1px;}
        .bg-blue { background: #3498db; } .bg-green { background: #2ecc71; } .bg-red { background: #e74c3c; } .bg-orange { background: #f39c12; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table th, table td { padding: 12px; border: 1px solid #eee; text-align: left; }
        table th { background: #f9f9f9; color: #555; }
        table tr:nth-child(even) { background: #fbfbfb; }
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 0.8em; font-weight: bold; }
        .b-hadir { background: #e8f8f5; color: #2ecc71; }
        .b-tidak { background: #fdedec; color: #e74c3c; }
        .b-ragu { background: #fef5e7; color: #f39c12; }

        .btn-action { display: inline-block; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold; margin: 5px;}
        .btn-excel { background: #27ae60; color: white; }
        .btn-excel:hover { background: #219150; }
        .btn-print { background: #7f8c8d; color: white; cursor: pointer; border: none; font-family: inherit; font-size: 1em;}
        .btn-print:hover { background: #606b6c; }

        /* Sembunyikan form saat dicetak ke PDF/Kertas */
        @media print {
            .no-print { display: none !important; }
            body { background: white; padding: 0;}
            .container { box-shadow: none; max-width: 100%; padding: 0;}
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>📋 Laporan Konfirmasi Kehadiran (RSVP)</h2>
        <p style="text-align:center; color:#777; margin-top:-5px; margin-bottom: 25px;">Pembaruan Real-Time</p>
        
        <div class="stats-container">
            <div class="stat-box bg-blue"><h3><?php echo $total_tamu; ?></h3><p>Total Mengisi</p></div>
            <div class="stat-box bg-green"><h3><?php echo $hadir; ?></h3><p>Akan Hadir</p></div>
            <div class="stat-box bg-red"><h3><?php echo $tidak_hadir; ?></h3><p>Tidak Hadir</p></div>
            <div class="stat-box bg-orange"><h3><?php echo $ragu; ?></h3><p>Ragu-ragu</p></div>
        </div>

        <div class="no-print" style="margin-bottom: 20px; text-align: center;">
            <a href="?download=excel" class="btn-action btn-excel">📥 Download Excel (.xls)</a>
            <button onclick="window.print()" class="btn-action btn-print">🖨️ Cetak / Simpan PDF</button>
        </div>

        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th width="5%">No</th>
                        <th width="20%">Nama Tamu</th>
                        <th width="15%">Kehadiran</th>
                        <th width="45%">Ucapan & Doa</th>
                        <th width="15%">Waktu Isi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if ($total_tamu > 0) {
                        while($row = mysqli_fetch_assoc($q_buku_tamu)) { 
                            $badge = 'b-ragu';
                            if ($row['kehadiran'] == 'Hadir') $badge = 'b-hadir';
                            elseif ($row['kehadiran'] == 'Tidak Hadir') $badge = 'b-tidak';
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td style="font-weight:bold;"><?php echo htmlspecialchars($row['nama']); ?></td>
                        <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($row['kehadiran']); ?></span></td>
                        <td style="font-size:0.9em;"><?php echo nl2br(htmlspecialchars($row['ucapan'])); ?></td>
                        <td style="font-size:0.8em; color:#777;"><?php echo date('d M Y, H:i', strtotime($row['tanggal'])); ?></td>
                    </tr>
                    <?php } } else { ?>
                    <tr><td colspan="5" style="text-align:center; padding:20px;">Belum ada tamu yang mengisi RSVP.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>