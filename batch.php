<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
$u  = wajib_login();
$id = (int)($_GET['id'] ?? 0);
$b  = ambil_batch($id, $u['id']);
$hariIni = date('Y-m-d');
$nPar = (int)$b['jumlah_paralon'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  cek_csrf();
  $aksi = (string)($_POST['aksi'] ?? '');

  if ($aksi === 'ukur') {
    $tgl  = tanggal_valid($_POST['tanggal'] ?? '');
    $suhu = angka('suhu', 15, 40);
    $rh   = angka('rh', 20, 100);
    $cat  = mb_substr(trim((string)($_POST['catatan'] ?? '')), 0, 255);
    $ppmIn = is_array($_POST['ppm'] ?? null) ? $_POST['ppm'] : [];
    $phIn  = is_array($_POST['ph'] ?? null) ? $_POST['ph'] : [];
    $baris = [];
    $salah = false;
    for ($p = 1; $p <= $nPar; $p++) {
      $v1 = trim((string)($ppmIn[$p] ?? ''));
      $v2 = trim((string)($phIn[$p] ?? ''));
      if ($v1 === '' && $v2 === '') continue;                 // paralon ini tidak diisi hari ini
      $ppm = angka_nilai($v1, 100, 2500);
      $ph = angka_nilai($v2, 4.5, 8.5);
      if ($ppm === null || $ph === null) {
        $salah = true;
        break;
      }
      $baris[] = [$p, $ppm, $ph];
    }
    if (!$tgl || $tgl < $b['tanggal_tanam'] || $tgl > $hariIni) {
      pesan('Tanggal harus antara tanggal tanam dan hari ini.', 'err');
    } elseif ($suhu === null || $rh === null || $salah || !$baris) {
      pesan('Periksa isian: ppm 100–2500, pH 4,5–8,5 (isi keduanya untuk tiap paralon, minimal satu paralon), suhu 15–40 °C, kelembapan 20–100%.', 'err');
    } else {
      $pdo = db();
      $pdo->beginTransaction();
      $ins = $pdo->prepare(
        'INSERT INTO measurements (batch_id, tanggal, paralon, ppm, ph, suhu, kelembapan, catatan) VALUES (?,?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE ppm=VALUES(ppm), ph=VALUES(ph), suhu=VALUES(suhu), kelembapan=VALUES(kelembapan), catatan=VALUES(catatan)'
      );
      foreach ($baris as [$p, $ppm, $ph]) $ins->execute([$id, $tgl, $p, $ppm, $ph, $suhu, $rh, $cat !== '' ? $cat : null]);
      $pdo->prepare('DELETE FROM predictions WHERE batch_id = ? AND tanggal_ukur >= ?')->execute([$id, $tgl]);   // prediksi tanggal ini dan sesudahnya sudah basi (fitur kumulatif berubah); dihitung ulang oleh halaman
      $pdo->commit();
      pesan('Pengukuran ' . date('d/m/Y', strtotime($tgl)) . ' tersimpan untuk ' . count($baris) . ' paralon.');
    }
  } elseif ($aksi === 'hapus_tanggal') {
    $tgl = tanggal_valid($_POST['tanggal'] ?? '');
    if ($tgl) {
      $pdo = db();
      $pdo->beginTransaction();
      $pdo->prepare('DELETE FROM measurements WHERE batch_id = ? AND tanggal = ?')->execute([$id, $tgl]);
      $pdo->prepare('DELETE FROM predictions WHERE batch_id = ? AND tanggal_ukur >= ?')->execute([$id, $tgl]);   // prediksi tanggal ini dan sesudahnya sudah basi
      $pdo->commit();
      pesan('Pengukuran tanggal tersebut dihapus.');
    }
  } elseif ($aksi === 'panen') {
    $tgl = tanggal_valid($_POST['tanggal_panen'] ?? '');
    if (!$tgl || $tgl < $b['tanggal_tanam'] || $tgl > $hariIni) {
      pesan('Tanggal panen harus antara tanggal tanam dan hari ini.', 'err');
    } else {
      db()->prepare('UPDATE batches SET tanggal_panen = ? WHERE id = ?')->execute([$tgl, $id]);
      pesan('Tanggal panen nyata tersimpan.');
    }
  } elseif ($aksi === 'batal_panen') {
    db()->prepare('UPDATE batches SET tanggal_panen = NULL WHERE id = ?')->execute([$id]);
    pesan('Tanggal panen dikosongkan.');
  }
  alihkan('batch.php?id=' . $id);
}

$st = db()->prepare('SELECT id, tanggal, paralon, ppm, ph, suhu, kelembapan, catatan FROM measurements WHERE batch_id = ? ORDER BY tanggal, paralon');
$st->execute([$id]);
$ukur = $st->fetchAll();
$st = db()->prepare('SELECT tanggal_ukur, umur, prediksi_umur_panen, prediksi_tanggal_panen FROM predictions WHERE batch_id = ? ORDER BY tanggal_ukur');
$st->execute([$id]);
$pred = $st->fetchAll();

$perParalon = [];
$harian = [];
foreach ($ukur as $r) {
  $perParalon[(int)$r['paralon']][] = [
    'tanggal' => $r['tanggal'],
    'ppm' => (float)$r['ppm'],
    'ph' => (float)$r['ph'],
    'suhu' => (float)$r['suhu'],
    'rh' => (float)$r['kelembapan']
  ];
  $t = $r['tanggal'];
  $harian[$t]['n']      = ($harian[$t]['n'] ?? 0) + 1;
  $harian[$t]['ppm'][]  = (float)$r['ppm'];
  $harian[$t]['ph'][]   = (float)$r['ph'];
  $harian[$t]['suhu']   = $r['suhu'];
  $harian[$t]['rh']     = $r['kelembapan'];
  if ($r['catatan'] !== null) $harian[$t]['cat'] = $r['catatan'];
}
krsort($harian);

$data = [
  'tanam' => $b['tanggal_tanam'],
  'panen' => $b['tanggal_panen'],
  'batch_id' => $id,
  'csrf' => csrf(),
  'tersimpan' => array_column($pred, 'tanggal_ukur'),
  'paralon' => (object)$perParalon
];
$umurSekarang = (new DateTime($b['tanggal_tanam']))->diff(new DateTime($b['tanggal_panen'] ?: $hariIni))->days;

kepala($b['nama'], true, 'batches'); ?>
<p><a href="batches.php">← Data Batch</a></p>
<h1><?= e($b['nama']) ?></h1>
<p class="muted">Ditanam <?= e(date('d/m/Y', strtotime($b['tanggal_tanam']))) ?> · <?= $nPar ?> paralon<?= (int)$b['jumlah_tanaman'] > 0 ? ' · ' . (int)$b['jumlah_tanaman'] . ' tanaman' : '' ?> · umur <?= (int)$umurSekarang ?> hari
  · <span class="badge <?= $b['tanggal_panen'] ? 'done' : 'run' ?>"><?= $b['tanggal_panen'] ? 'Sudah panen ' . e(date('d/m/Y', strtotime($b['tanggal_panen']))) : 'Berjalan' ?></span></p>

<div class="grid2">
  <section class="card">
    <h2>Perkiraan panen</h2>
    <div id="hasil">
      <p class="muted">Isi pengukuran harian untuk melihat perkiraan.</p>
    </div>
    <p class="muted small"><a href="akurasi.php">Seberapa akurat perkiraan ini?</a></p>
  </section>
  <section class="card">
    <h2>Isi pengukuran harian</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="aksi" value="ukur">
      <label>Tanggal <input type="date" name="tanggal" min="<?= e($b['tanggal_tanam']) ?>" max="<?= e($hariIni) ?>" value="<?= e($hariIni) ?>" required></label>
      <div class="row2">
        <label>Suhu udara (°C) <input name="suhu" inputmode="decimal" required placeholder="mis. 27"></label>
        <label>Kelembapan udara (%) <input name="rh" inputmode="decimal" required placeholder="mis. 56"></label>
      </div>
      <p class="muted small">Nutrisi dan pH diisi untuk tiap paralon. Paralon yang dikosongkan dilewati hari ini.</p>
      <div class="scroll">
        <table class="par">
          <tr>
            <th>Paralon</th>
            <th>Nutrisi (ppm)</th>
            <th>pH air</th>
          </tr>
          <?php for ($p = 1; $p <= $nPar; $p++): ?>
            <tr>
              <td><?= $p ?></td>
              <td><input name="ppm[<?= $p ?>]" inputmode="decimal" placeholder="mis. 1000"></td>
              <td><input name="ph[<?= $p ?>]" inputmode="decimal" placeholder="mis. 6,5"></td>
            </tr>
          <?php endfor; ?>
        </table>
      </div>
      <label>Catatan (opsional) <input name="catatan" maxlength="255" placeholder="mis. ganti larutan"></label>
      <button class="btn">Simpan pengukuran</button>
    </form>
    <p class="muted small">Tanggal yang sama akan ditimpa. Nilai harus hasil ukur hari itu, bukan salinan hari sebelumnya.</p>
  </section>
</div>

<section class="card">
  <h2>Prediksi per paralon</h2>
  <div id="per-paralon">
    <p class="muted">Muncul setelah ada pengukuran.</p>
  </div>
</section>

<section class="card">
  <h2>Panen</h2>
  <?php if ($b['tanggal_panen']): ?>
    <form method="post" class="inline"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="aksi" value="batal_panen">
      Tanggal panen nyata: <b><?= e(date('d/m/Y', strtotime($b['tanggal_panen']))) ?></b> <button class="link">Kosongkan</button></form>
  <?php else: ?>
    <form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="aksi" value="panen">
      <label>Tanggal panen nyata <input type="date" name="tanggal_panen" min="<?= e($b['tanggal_tanam']) ?>" max="<?= e($hariIni) ?>" value="<?= e($hariIni) ?>" required></label>
      <button class="btn alt">Tandai sudah panen</button>
    </form>
    <p class="muted small">Catat tanggal ini saat tanaman benar-benar dipanen. Ini menjadi target training yang sebenarnya.</p>
  <?php endif; ?>
</section>

<section class="card">
  <h2>Grafik harian</h2>
  <?php if (count($harian) < 2): ?><p class="muted">Grafik muncul setelah minimal 2 hari pengukuran.</p><?php else: ?>
    <div class="charts">
      <div><canvas id="c-ppm"></canvas></div>
      <div><canvas id="c-ph"></canvas></div>
      <div><canvas id="c-suhu"></canvas></div>
      <div><canvas id="c-rh"></canvas></div>
      <div class="wide"><canvas id="c-pred"></canvas></div>
    </div><?php endif; ?>
</section>

<section class="card">
  <h2>Riwayat pengukuran</h2>
  <?php if (!$harian): ?><p class="muted">Belum ada data.</p><?php else: ?>
    <div class="scroll">
      <table>
        <tr>
          <th>Tanggal</th>
          <th>Umur</th>
          <th>Paralon terisi</th>
          <th>ppm (rata-rata, rentang)</th>
          <th>pH (rata-rata, rentang)</th>
          <th>Suhu</th>
          <th>RH</th>
          <th>Catatan</th>
          <th></th>
        </tr>
        <?php foreach ($harian as $tgl => $h):
                                                                $um = (new DateTime($b['tanggal_tanam']))->diff(new DateTime($tgl))->days;
                                                                $fm = fn(array $a, int $d) => number_format(array_sum($a) / count($a), $d, ',', '') . ' (' . number_format(min($a), $d, ',', '') . '–' . number_format(max($a), $d, ',', '') . ')'; ?>
          <tr>
            <td><?= e(date('d/m/Y', strtotime($tgl))) ?></td>
            <td><?= (int)$um ?></td>
            <td><?= (int)$h['n'] ?> dari <?= $nPar ?></td>
            <td><?= e($fm($h['ppm'], 0)) ?></td>
            <td><?= e($fm($h['ph'], 2)) ?></td>
            <td><?= e($h['suhu']) ?></td>
            <td><?= e($h['rh']) ?></td>
            <td><?= e($h['cat'] ?? '') ?></td>
            <td>
              <form method="post" class="inline" onsubmit="return confirm('Hapus semua pengukuran tanggal ini?')">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="aksi" value="hapus_tanggal"><input type="hidden" name="tanggal" value="<?= e($tgl) ?>">
                <button class="link">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div><?php endif; ?>
</section>

<section class="card">
  <h2>Riwayat prediksi (rata-rata seluruh paralon)</h2>
  <?php if (!$pred): ?><p class="muted">Prediksi tercatat otomatis setiap kali halaman ini dibuka dengan data baru.</p><?php else: ?>
    <div class="scroll">
      <table>
        <tr>
          <th>Tanggal ukur</th>
          <th>Umur</th>
          <th>Perkiraan umur panen</th>
          <th>Perkiraan tanggal panen</th><?php if ($b['tanggal_panen']): ?><th>Selisih dengan panen nyata</th><?php endif; ?>
        </tr>
        <?php foreach (array_reverse($pred) as $p): ?>
          <tr>
            <td><?= e(date('d/m/Y', strtotime($p['tanggal_ukur']))) ?></td>
            <td><?= (int)$p['umur'] ?></td>
            <td><?= e($p['prediksi_umur_panen']) ?> hari</td>
            <td><?= e(date('d/m/Y', strtotime($p['prediksi_tanggal_panen']))) ?></td>
            <?php if ($b['tanggal_panen']):
                                                                                                                            $sel = (int)round((strtotime($p['prediksi_tanggal_panen']) - strtotime($b['tanggal_panen'])) / 86400); ?>
              <td><?= $sel > 0 ? '+' . $sel : $sel ?> hari</td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
    <?php if ($b['tanggal_panen']): ?><p class="muted small">Tanda + berarti prediksi lebih lambat dari panen nyata, tanda − lebih cepat.</p><?php endif; ?>
  <?php endif; ?>
</section>

<script>
  window.DATA = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/model.js"></script>
<script src="assets/engine.js"></script>
<script src="assets/app.js"></script>
<?php kaki();
