<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
$u = wajib_login();
$hariIni = date('Y-m-d');

// Semua batch milik pengguna, beserta prediksi terakhir yang tersimpan.
$st = db()->prepare(
  'SELECT b.*,
     (SELECT MAX(m.tanggal) FROM measurements m WHERE m.batch_id = b.id) AS terakhir,
     (SELECT p.prediksi_tanggal_panen FROM predictions p WHERE p.batch_id = b.id ORDER BY p.tanggal_ukur DESC LIMIT 1) AS tersimpan_panen,
     (SELECT p.tanggal_ukur FROM predictions p WHERE p.batch_id = b.id ORDER BY p.tanggal_ukur DESC LIMIT 1) AS tersimpan_ukur
   FROM batches b WHERE b.user_id = ? ORDER BY b.tanggal_tanam DESC, b.id DESC'
);
$st->execute([$u['id']]);
$batches = $st->fetchAll();

// Ringkasan keseluruhan (dihitung dari database).
$totalTanaman = 0;
$tanamanAktif = 0;
$tanamanPanen = 0;
$nAktif = 0;
$nPanen = 0;
$terdekat = null;   // cadangan tanpa JavaScript: prediksi tersimpan terdekat
$maks = 0;
foreach ($batches as $b) {
  $t = (int)$b['jumlah_tanaman'];
  $totalTanaman += $t;
  $maks = max($maks, $t);
  if ($b['tanggal_panen']) {
    $tanamanPanen += $t;
    $nPanen++;
  } else {
    $tanamanAktif += $t;
    $nAktif++;
    if ($b['tersimpan_panen'] && $b['tersimpan_panen'] >= $hariIni && ($terdekat === null || $b['tersimpan_panen'] < $terdekat['tgl'])) {
      $terdekat = ['tgl' => $b['tersimpan_panen'], 'nama' => $b['nama']];
    }
  }
}

// Data untuk kalender: pengukuran batch yang masih berjalan dan catatan pengukuran.
$per = [];
$catatan = [];
if ($batches) {
  $semuaId = array_map('intval', array_column($batches, 'id'));
  $aktifId = [];
  foreach ($batches as $b) {
    if (!$b['tanggal_panen']) $aktifId[] = (int)$b['id'];
  }
  if ($aktifId) {
    $in = implode(',', array_fill(0, count($aktifId), '?'));
    $q = db()->prepare("SELECT batch_id, paralon, tanggal, ppm, ph, suhu, kelembapan FROM measurements WHERE batch_id IN ($in) ORDER BY batch_id, paralon, tanggal");
    $q->execute($aktifId);
    foreach ($q->fetchAll() as $r) {
      $per[(int)$r['batch_id']][(int)$r['paralon']][] = [
        'tanggal' => $r['tanggal'],
        'ppm' => (float)$r['ppm'],
        'ph' => (float)$r['ph'],
        'suhu' => (float)$r['suhu'],
        'rh' => (float)$r['kelembapan']
      ];
    }
  }
  $in = implode(',', array_fill(0, count($semuaId), '?'));
  $q = db()->prepare("SELECT batch_id, tanggal, MAX(catatan) AS catatan FROM measurements WHERE batch_id IN ($in) AND catatan IS NOT NULL AND catatan <> '' GROUP BY batch_id, tanggal");
  $q->execute($semuaId);
  foreach ($q->fetchAll() as $r) $catatan[(int)$r['batch_id']][$r['tanggal']] = $r['catatan'];
}

$js = [];
foreach ($batches as $b) {
  $id = (int)$b['id'];
  $js[] = [
    'id' => $id,
    'nama' => $b['nama'],
    'tanam' => $b['tanggal_tanam'],
    'tanaman' => (int)$b['jumlah_tanaman'],
    'panen' => $b['tanggal_panen'],
    'terakhir' => $b['terakhir'],
    'tersimpan_panen' => $b['tersimpan_panen'],
    'tersimpan_ukur' => $b['tersimpan_ukur'],
    'paralon' => (object)($per[$id] ?? [])
  ];
}
$data = ['csrf' => csrf(), 'batches' => $js, 'catatan' => (object)$catatan];

// Batch terbaru (5 teratas menurut waktu dibuat).
$terbaru = $batches;
usort($terbaru, fn($a, $b) => (int)$b['id'] <=> (int)$a['id']);
$terbaru = array_slice($terbaru, 0, 5);

kepala('Dashboard', true, 'dashboard'); ?>
<h1>Dashboard</h1>
<?php if (!$batches): ?>
  <section class="card kosong">
    <p class="muted">Belum ada batch. Tambahkan batch pertama Anda untuk melihat kalender panen dan ringkasan budidaya di sini.</p>
    <a class="btn" href="tambah_batch.php">Tambah batch</a>
  </section>
<?php else: ?>

  <!-- A. Kalender panen -->
  <section class="card" aria-labelledby="judul-kalender">
    <div class="judul-bagian">
      <h2 id="judul-kalender">Kalender Prediksi Panen</h2>
    </div>
    <p class="muted small">Tanggal pada kalender adalah perkiraan model Random Forest dari pengukuran terakhir tiap batch, bukan kepastian waktu panen (rentang wajar sekitar ±2 hari). Pilih sebuah tanggal untuk melihat detailnya.</p>
    <div class="kal-kepala">
      <h3 id="kal-judul" aria-live="polite"></h3>
      <div class="kal-kontrol">
        <button type="button" id="kal-prev" aria-label="Bulan sebelumnya">‹</button>
        <button type="button" id="kal-today">Hari ini</button>
        <button type="button" id="kal-next" aria-label="Bulan berikutnya">›</button>
      </div>
    </div>
    <div id="kal-grid" class="kal-grid"></div>
    <div id="kal-legenda" class="kal-legenda"></div>
    <div id="kal-detail" class="kal-detail" aria-live="polite"></div>
    <noscript>
      <p class="muted">Kalender membutuhkan JavaScript. Perkiraan panen setiap batch tetap dapat dilihat di halaman Data Batch.</p>
    </noscript>
  </section>

  <!-- B. Ringkasan keseluruhan -->
  <section aria-label="Ringkasan keseluruhan">
    <div class="stats">
      <div class="stat"><b><?= (int)$totalTanaman ?></b><span>Total tanaman dibudidayakan</span><small><?= (int)$tanamanAktif ?> aktif · <?= (int)$tanamanPanen ?> sudah dipanen</small></div>
      <div class="stat"><b><?= (int)$nAktif ?></b><span>Batch aktif</span><small>dari <?= count($batches) ?> batch</small></div>
      <div class="stat"><b id="ringkas-tgl"><?= $terdekat ? e(date('d/m/Y', strtotime($terdekat['tgl']))) : '–' ?></b><span>Estimasi panen terdekat</span><small id="ringkas-ket"><?= $terdekat ? e($terdekat['nama']) : 'Belum ada prediksi' ?></small></div>
      <div class="stat"><b><?= (int)$nPanen ?></b><span>Batch sudah dipanen</span><small><?= (int)$tanamanPanen ?> tanaman</small></div>
    </div>
  </section>

  <!-- C. Gambaran kondisi tanaman -->
  <section class="card" style="margin-top:16px">
    <div class="judul-bagian">
      <h2>Gambaran kondisi tanaman</h2><a href="batches.php">Kelola batch</a>
    </div>
    <ul class="kondisi">
      <?php foreach ($batches as $b):
        $t = (int)$b['jumlah_tanaman'];
        $pct = $maks > 0 ? (int)round($t / $maks * 100) : 0;
        $selesai = (bool)$b['tanggal_panen'];
        $umur = (new DateTime($b['tanggal_tanam']))->diff(new DateTime($selesai ? $b['tanggal_panen'] : $hariIni))->days; ?>
        <li>
          <a href="batch.php?id=<?= (int)$b['id'] ?>"><?= e($b['nama']) ?></a>
          <span><?= $t > 0 ? $t . ' tanaman' : '<a href="batches.php?ubah=' . (int)$b['id'] . '#form-ubah">isi jumlah tanaman</a>' ?></span>
          <div class="bar <?= $selesai ? 'selesai' : '' ?>" role="img" aria-label="<?= $t ?> tanaman"><i style="width:<?= $pct ?>%"></i></div>
          <span class="muted small"><?= $selesai ? 'Sudah dipanen ' . e(date('d/m/Y', strtotime($b['tanggal_panen']))) : 'Berjalan · umur ' . (int)$umur . ' hari' ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="muted small">Panjang batang menunjukkan jumlah tanaman tiap batch. Batang abu-abu adalah batch yang sudah dipanen.</p>
  </section>

  <!-- D. Batch terbaru -->
  <section class="card">
    <div class="judul-bagian">
      <h2>Batch terbaru</h2><a href="batches.php">Lihat semua batch</a>
    </div>
    <div class="scroll">
      <table>
        <tr>
          <th>Batch</th>
          <th>Tanaman</th>
          <th>Status</th>
          <th></th>
        </tr>
        <?php foreach ($terbaru as $b): ?>
          <tr>
            <td><?= e($b['nama']) ?></td>
            <td><?= (int)$b['jumlah_tanaman'] > 0 ? (int)$b['jumlah_tanaman'] : '–' ?></td>
            <td><span class="badge <?= $b['tanggal_panen'] ? 'done' : 'run' ?>"><?= $b['tanggal_panen'] ? 'Sudah panen' : 'Berjalan' ?></span></td>
            <td><a href="batch.php?id=<?= (int)$b['id'] ?>">Buka</a></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </section>

  <script>
    window.DASH = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="assets/model.js"></script>
  <script src="assets/engine.js"></script>
  <script src="assets/app.js"></script>
  <script src="assets/kalender.js"></script>
<?php endif; ?>
<?php kaki();
