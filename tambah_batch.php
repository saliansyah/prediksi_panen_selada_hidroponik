<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
$u = wajib_login();
$hariIni = date('Y-m-d');
$nama = '';
$tglTanam = $hariIni;
$jmlParalon = 6;
$jmlTanaman = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nama       = trim((string)($_POST['nama'] ?? ''));
    $tglTanam   = (string)($_POST['tanggal_tanam'] ?? '');
    $jmlParalon = (int)($_POST['jumlah_paralon'] ?? 6);
    $jmlTanaman = (int)($_POST['jumlah_tanaman'] ?? 0);
    $tgl = tanggal_valid($tglTanam);
    if ($nama === '' || mb_strlen($nama) > 100 || !$tgl || $tgl > $hariIni || $jmlParalon < 1 || $jmlParalon > 50 || $jmlTanaman < 1 || $jmlTanaman > 9999) {
        pesan('Isian batch tidak valid. Tanggal tanam tidak boleh di masa depan, jumlah paralon 1 sampai 50, dan jumlah tanaman 1 sampai 9999.', 'err');
    } else {
        db()->prepare('INSERT INTO batches (user_id, nama, tanggal_tanam, jumlah_paralon, jumlah_tanaman) VALUES (?, ?, ?, ?, ?)')
            ->execute([$u['id'], $nama, $tgl, $jmlParalon, $jmlTanaman]);
        $id = (int)db()->lastInsertId();
        pesan('Batch dibuat. Silakan isi pengukuran harian.');
        alihkan('batch.php?id=' . $id);
    }
}

kepala('Tambah Batch', true, 'tambah'); ?>
<h1>Tambah batch baru</h1>
<section class="card" style="max-width:560px">
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <label>Nama batch <input name="nama" required maxlength="100" value="<?= e($nama) ?>" placeholder="mis. Batch Oktober 1"></label>
        <label>Tanggal tanam <input type="date" name="tanggal_tanam" max="<?= e($hariIni) ?>" value="<?= e($tglTanam) ?>" required></label>
        <div class="row2">
            <label>Jumlah paralon <input type="number" name="jumlah_paralon" min="1" max="50" value="<?= (int)$jmlParalon ?>" required></label>
            <label>Jumlah tanaman <input type="number" name="jumlah_tanaman" min="1" max="9999" value="<?= $jmlTanaman > 0 ? (int)$jmlTanaman : '' ?>" required placeholder="mis. 80"></label>
        </div>
        <p class="muted small">Jumlah tanaman adalah seluruh tanaman pada batch ini dan dipakai untuk ringkasan di Dashboard. Jumlah paralon dipakai untuk pencatatan ppm dan pH per paralon.</p>
        <button class="btn">Buat batch</button>
    </form>
</section>
<?php kaki();
