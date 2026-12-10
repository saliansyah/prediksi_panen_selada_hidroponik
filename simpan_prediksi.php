<?php
// Dipanggil otomatis oleh app.js untuk mencatat hasil prediksi (log riwayat prediksi).
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['uid'])) { http_response_code(401); exit('{"ok":false}'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('{"ok":false}'); }
cek_csrf();

$uid = (int)$_SESSION['uid'];
$b   = ambil_batch((int)($_POST['batch_id'] ?? 0), $uid);
$tgl = tanggal_valid($_POST['tanggal_ukur'] ?? '');
$pred = is_numeric($_POST['prediksi_umur_panen'] ?? null) ? (float)$_POST['prediksi_umur_panen'] : null;

// tanggal harus sudah ada pengukurannya di batch ini
$cek = db()->prepare('SELECT 1 FROM measurements WHERE batch_id = ? AND tanggal = ?');
$cek->execute([$b['id'], $tgl]);
if (!$tgl || !$cek->fetch() || $pred === null || $pred <= 0 || $pred > 150) {
    http_response_code(422); exit('{"ok":false}');
}
$umur = (new DateTime($b['tanggal_tanam']))->diff(new DateTime($tgl))->days;
$tglPanen = (new DateTime($b['tanggal_tanam']))->modify('+' . (int)round($pred) . ' days')->format('Y-m-d');

db()->prepare(
    'INSERT INTO predictions (batch_id, tanggal_ukur, umur, prediksi_umur_panen, prediksi_tanggal_panen, versi_model) VALUES (?,?,?,?,?,?)
     ON DUPLICATE KEY UPDATE umur=VALUES(umur), prediksi_umur_panen=VALUES(prediksi_umur_panen), prediksi_tanggal_panen=VALUES(prediksi_tanggal_panen), versi_model=VALUES(versi_model)'
)->execute([$b['id'], $tgl, $umur, round($pred, 2), $tglPanen, VERSI_MODEL]);
echo '{"ok":true}';
