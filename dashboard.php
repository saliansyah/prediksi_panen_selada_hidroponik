<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
$u = wajib_login();
$hariIni = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nama = trim((string)($_POST['nama'] ?? ''));
    $tgl  = tanggal_valid($_POST['tanggal_tanam'] ?? '');
    $jml  = (int)($_POST['jumlah_paralon'] ?? 6);
    if ($nama === '' || mb_strlen($nama) > 100 || !$tgl || $tgl > $hariIni || $jml < 1 || $jml > 50) {
        pesan('Isian batch tidak valid. Tanggal tanam tidak boleh di masa depan.', 'err');
    } else {
        db()->prepare('INSERT INTO batches (user_id, nama, tanggal_tanam, jumlah_paralon) VALUES (?, ?, ?, ?)')
            ->execute([$u['id'], $nama, $tgl, $jml]);
        $id = (int)db()->lastInsertId();
        pesan('Batch dibuat. Silakan isi pengukuran harian.');
        alihkan('batch.php?id=' . $id);
    }
    alihkan('dashboard.php');
}

$st = db()->prepare(
    'SELECT b.*,
       (SELECT MAX(m.tanggal) FROM measurements m WHERE m.batch_id = b.id) AS terakhir,
       (SELECT COUNT(DISTINCT m.tanggal) FROM measurements m WHERE m.batch_id = b.id) AS jml,
       (SELECT p.prediksi_tanggal_panen FROM predictions p WHERE p.batch_id = b.id ORDER BY p.tanggal_ukur DESC LIMIT 1) AS prediksi
     FROM batches b WHERE b.user_id = ? ORDER BY b.tanggal_tanam DESC');
$st->execute([$u['id']]);
$batches = $st->fetchAll();

kepala('Dashboard'); ?>
<h1>Batch tanam saya</h1>
<div class="grid2">
  <section class="card">
    <h2>Tambah batch baru</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <label>Nama batch <input name="nama" required maxlength="100" placeholder="mis. Batch Oktober 1"></label>
      <label>Tanggal tanam <input type="date" name="tanggal_tanam" max="<?= e($hariIni) ?>" value="<?= e($hariIni) ?>" required></label>
      <label>Jumlah paralon <input type="number" name="jumlah_paralon" min="1" max="50" value="6" required></label>
      <button class="btn">Buat batch</button>
    </form>
  </section>
  <section class="card">
    <h2>Ekspor data</h2>
    <p class="muted">Unduh seluruh pengukuran dan tanggal panen nyata dalam format CSV untuk training ulang di Google Colab.</p>
    <a class="btn alt" href="export.php">Unduh CSV semua batch</a>
  </section>
</div>

<section class="card">
  <h2>Daftar batch</h2>
  <?php if (!$batches): ?><p class="muted">Belum ada batch. Buat batch pertama Anda di atas.</p><?php else: ?>
  <div class="scroll"><table>
    <tr><th>Batch</th><th>Tanggal tanam</th><th>Umur</th><th>Pengukuran</th><th>Perkiraan panen</th><th>Status</th><th></th></tr>
    <?php foreach ($batches as $b):
        $akhir = $b['tanggal_panen'] ?: $hariIni;
        $umur = (new DateTime($b['tanggal_tanam']))->diff(new DateTime($akhir))->days; ?>
    <tr>
      <td><?= e($b['nama']) ?></td>
      <td><?= e(date('d/m/Y', strtotime($b['tanggal_tanam']))) ?></td>
      <td><?= (int)$umur ?> hari</td>
      <td><?= (int)$b['jml'] ?> hari terisi<?= $b['terakhir'] ? ' · terakhir ' . e(date('d/m', strtotime($b['terakhir']))) : '' ?></td>
      <td><?= $b['prediksi'] ? e(date('d/m/Y', strtotime($b['prediksi']))) : '–' ?></td>
      <td><span class="badge <?= $b['tanggal_panen'] ? 'done' : 'run' ?>"><?= $b['tanggal_panen'] ? 'Sudah panen' : 'Berjalan' ?></span></td>
      <td><a href="batch.php?id=<?= (int)$b['id'] ?>">Buka</a></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</section>
<?php kaki();
