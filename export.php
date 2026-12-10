<?php
// CSV dengan kolom sama seperti DatasetCOBA.xlsx; satu baris per paralon per hari (Plant_ID = B<batch>P<paralon>).
require __DIR__ . '/config.php';
$u = wajib_login();

$sql = 'SELECT b.id AS bid, b.tanggal_tanam, b.tanggal_panen, m.tanggal, m.paralon, m.ppm, m.ph, m.suhu, m.kelembapan
        FROM measurements m JOIN batches b ON b.id = m.batch_id
        WHERE b.user_id = ?';
$par = [$u['id']];
if (isset($_GET['id'])) { $sql .= ' AND b.id = ?'; $par[] = (int)$_GET['id']; }
$sql .= ' ORDER BY b.tanggal_tanam, b.id, m.paralon, m.tanggal';
$st = db()->prepare($sql); $st->execute($par);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="data_selada_' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");      // BOM agar Excel membaca UTF-8
fputcsv($out, ['Plant_ID', 'Date', 'tanggal_tanam', 'growth Days', 'TDS Value (ppm)', 'pH Level',
               'Temperature', 'Humidity', 'tanggal_panen_aktual', 'sisa_hari_menuju_panen']);
while ($r = $st->fetch()) {
    $tanam = new DateTime($r['tanggal_tanam']);
    $umur  = $tanam->diff(new DateTime($r['tanggal']))->days;
    $sisa  = $r['tanggal_panen'] ? (new DateTime($r['tanggal']))->diff(new DateTime($r['tanggal_panen']))->format('%r%a') : '';
    fputcsv($out, ['B' . $r['bid'] . 'P' . $r['paralon'], $r['tanggal'], $r['tanggal_tanam'], $umur, $r['ppm'], $r['ph'],
                   $r['suhu'], $r['kelembapan'], $r['tanggal_panen'] ?? '', $sisa]);
}
fclose($out);
