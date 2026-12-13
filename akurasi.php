<?php
// Halaman akurasi model: hasil pengujian data latih beserta data perhitungannya.
// Sumber angka: assets/hasil_training.json (dibuat oleh buat_data_akurasi.py). Halaman ini publik.
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';

function fmt($v, int $d = 2): string
{
  return number_format((float)$v, $d, ',', '.');
}
function pct($v, int $d = 1): string
{
  return fmt($v, $d) . '%';
}
function tanda($v, int $d = 2): string
{
  $v = round((float)$v, $d);
  return ($v > 0 ? '+' : ($v < 0 ? '−' : '')) . fmt(abs($v), $d);
}
function tgl(string $s): string
{
  $t = strtotime($s);
  return $t ? date('d/m/Y', $t) : $s;
}
function namaFitur(string $k): string
{
  $dasar = ['umur' => 'umur tanaman', 'ppm' => 'nutrisi (ppm)', 'ph' => 'pH air', 'suhu' => 'suhu udara', 'rh' => 'kelembapan udara'];
  if (isset($dasar[$k])) return ucfirst($dasar[$k]) . ' hari ini';
  [$b, $jenis] = explode('_', $k) + [1 => ''];
  $n = $dasar[$b] ?? $b;
  return ucfirst($n) . ($jenis === 'cum' ? ', rata-rata sejak tanam' : ', rata-rata 3 pengukuran terakhir');
}

$berkas = __DIR__ . '/assets/hasil_training.json';
$H = is_file($berkas) ? json_decode((string)file_get_contents($berkas), true) : null;
$masuk = !empty($_SESSION['uid']);

kepala('Evaluasi Model', true, 'akurasi');
echo '<p><a href="index.php">← Beranda</a>' . ($masuk ? '' : ' · <a href="login.php">Masuk</a>') . '</p>';
if (!is_array($H)) {
  echo '<div class="card"><h1>Evaluasi model</h1><p class="muted">Data hasil training belum tersedia. Jalankan <code>buat_data_akurasi.py</code> lalu letakkan <code>hasil_training.json</code> di folder <code>assets</code>.</p></div>';
  kaki();
  exit;
}

$m = $H['meta'];
$g = $H['gkf'];
$k = $H['kron'];
$tol = $H['toleransi'];
$per = $H['persentil'];
$nBatchBesar = count(array_filter($H['per_batch'], fn($b) => $b['MAE'] > 5));

// Contoh perhitungan dari baris nyata (prediksi di luar lipatan)
$baris = [];
$sAbs = 0.0;
$sKuad = 0.0;
$sAkt = 0.0;
foreach ($H['contoh'] as $c) {
  $aktual = $c['umur_akhir_aktual'] - $c['umur'];
  $prediksi = round($c['umur_akhir_prediksi'] - $c['umur'], 2);
  $sel = $prediksi - $aktual;
  $baris[] = ['plant' => $c['plant'], 'tgl' => $c['tanggal'], 'umur' => $c['umur'], 'akhir_p' => $c['umur_akhir_prediksi'], 'aktual' => $aktual, 'prediksi' => $prediksi, 'sel' => $sel];
  $sAbs += abs($sel);
  $sKuad += $sel * $sel;
  $sAkt += $aktual;
}
$n = count($baris);
$rataAkt = $n ? $sAkt / $n : 0.0;
$sTot = 0.0;
foreach ($baris as $b) $sTot += ($b['aktual'] - $rataAkt) ** 2;
$mae = $n ? $sAbs / $n : 0.0;
$rmse = $n ? sqrt($sKuad / $n) : 0.0;
$r2 = $sTot > 0 ? 1 - $sKuad / $sTot : 0.0;
?>
<h1>Akurasi perkiraan panen</h1>
<p class="muted">Halaman ini menunjukkan seberapa tepat model memperkirakan <b>sisa hari menuju panen</b>, berikut data dan cara menghitungnya. Angka dihitung dari data penelitian yang dipakai melatih model (<?= e(fmt($m['n_baris'], 0)) ?> baris pengukuran, <?= (int)$m['n_tanaman'] ?> tanaman), dengan pengujian pada data yang <b>tidak</b> dipakai melatih model.</p>

<div class="stats">
  <div class="stat"><b><?= e(fmt($g['rf']['MAE'])) ?> hari</b><span>Rata-rata meleset (MAE), GroupKFold</span><small>Selisih rata-rata antara perkiraan dan sisa hari sebenarnya.</small></div>
  <div class="stat"><b><?= e(fmt($k['rf']['MAE'])) ?> hari</b><span>Rata-rata meleset, uji kronologis</span><small>Untuk batch yang ditanam pada periode berikutnya (<?= (int)$k['n_uji_kelompok'] ?> tanggal tanam uji); lebih mirip pemakaian nyata.</small></div>
  <div class="stat"><b><?= e(pct($tol['gkf']['2'], 0)) ?></b><span>Meleset 2 hari atau kurang</span><small>Porsi perkiraan yang selisihnya paling banyak 2 hari.</small></div>
  <div class="stat"><b><?= e(fmt($per['gkf']['p80'], 1)) ?> hari</b><span>Batas selisih 80% perkiraan</span><small>Delapan dari sepuluh perkiraan meleset tidak lebih dari ini.</small></div>
  <div class="stat"><b><?= e(fmt($g['rf']['R2'], 3)) ?></b><span>R²</span><small>Makin mendekati 1, perkiraan makin mengikuti pola sebenarnya.</small></div>
</div>
<p class="muted small">Angka MAE kronologis dihitung pada batch yang ditanam pada periode berikutnya. Empat angka lainnya berasal dari pengujian GroupKFold (batch yang belum pernah dilihat model, dalam periode data yang sama). Angka kronologis lebih mirip pemakaian nyata, tetapi diuji pada lebih sedikit tanaman sehingga kurang stabil.</p>

<div class="callout warn">
  <b>Penting: untuk periode tanam yang berbeda, selisihnya bisa jauh lebih besar.</b>
  Pada pengujian kronologis <?= !empty($k['sumber_uji']) ? '(latih pada seluruh data latih, uji pada data pengujian terpisah yang ditanam pada periode berikutnya)' : '(latih pada batch awal, uji pada batch yang ditanam kemudian)' ?>, rata-rata selisih naik menjadi <b><?= e(fmt($k['rf']['MAE'], 1)) ?> hari</b> dan R² turun menjadi <?= e(fmt($k['rf']['R2'], 2)) ?>.
  Salah satu penyebab yang mungkin: umur akhir pengamatan pada batch uji rata-rata <?= e(fmt($k['akhir_uji_rata2'], 1)) ?> hari, sedangkan pada batch latih <?= e(fmt($k['akhir_latih_rata2'], 1)) ?> hari, sehingga pola datanya bergeser. Anggap perkiraan sebagai panduan dan tetap periksa tanaman secara langsung.
</div>

<section class="card">
  <h2>Dua cara pengujian</h2>
  <div class="scroll">
    <table class="wrap">
      <tr>
        <th>Pengujian</th>
        <th>Pertanyaan yang dijawab</th>
        <th>Data uji</th>
        <th class="n">MAE (hari)</th>
        <th class="n">RMSE (hari)</th>
        <th class="n">R²</th>
      </tr>
      <tr>
        <td>GroupKFold (5 lipatan)</td>
        <td>Bagaimana untuk batch yang belum pernah dilihat model?</td>
        <td>Seluruh <?= (int)$m['n_kelompok'] ?> tanggal tanam, bergiliran (<?= e(fmt($m['n_baris'], 0)) ?> baris)</td>
        <td class="n"><?= e(fmt($g['rf']['MAE'], 3)) ?></td>
        <td class="n"><?= e(fmt($g['rf']['RMSE'], 3)) ?></td>
        <td class="n"><?= e(fmt($g['rf']['R2'], 3)) ?></td>
      </tr>
      <tr>
        <td>Kronologis</td>
        <td>Bagaimana untuk batch yang ditanam pada periode berikutnya?</td>
        <td><?= (int)$k['n_uji_kelompok'] ?> <?= !empty($k['sumber_uji']) ? 'tanggal tanam pada data pengujian terpisah' : 'tanggal tanam terakhir' ?>, ditanam sejak <?= e(tgl($k['batas_tanam'])) ?> (<?= e(fmt($k['n_uji_baris'], 0)) ?> baris)</td>
        <td class="n"><?= e(fmt($k['rf']['MAE'], 3)) ?></td>
        <td class="n"><?= e(fmt($k['rf']['RMSE'], 3)) ?></td>
        <td class="n"><?= e(fmt($k['rf']['R2'], 3)) ?></td>
      </tr>
    </table>
  </div>
  <p class="muted small">Kedua pengujian dilaporkan karena menjawab pertanyaan berbeda. GroupKFold memakai semua batch sebagai data uji sehingga lebih stabil. Pengujian kronologis lebih mirip pemakaian nyata (memperkirakan batch yang akan datang) tetapi hanya memakai <?= (int)$k['n_uji_kelompok'] ?> batch sebagai data uji.</p>
</section>

<section class="card">
  <h2>Dibandingkan tebakan sederhana</h2>
  <p class="muted">Model dikatakan berguna bila lebih baik daripada tebakan tanpa data sensor. Ada dua tebakan pembanding: <b>rata-rata umur akhir</b> data latih, dan <b>tetap 45 hari</b>.</p>
  <div class="scroll">
    <table>
      <tr>
        <th rowspan="2">Perkiraan</th>
        <th colspan="2" class="n">GroupKFold</th>
        <th colspan="2" class="n">Kronologis</th>
      </tr>
      <tr>
        <th class="n">MAE (hari)</th>
        <th class="n">R²</th>
        <th class="n">MAE (hari)</th>
        <th class="n">R²</th>
      </tr>
      <?php foreach ([['rf', 'Model Random Forest'], ['rata2', 'Rata-rata umur akhir data latih'], ['tetap45', 'Tebakan tetap 45 hari']] as [$kunci, $nama]): ?>
        <tr>
          <td><?= $kunci === 'rf' ? '<b>' . e($nama) . '</b>' : e($nama) ?></td>
          <td class="n"><?= e(fmt($g[$kunci]['MAE'], 3)) ?></td>
          <td class="n"><?= e(fmt($g[$kunci]['R2'], 3)) ?></td>
          <td class="n"><?= e(fmt($k[$kunci]['MAE'], 3)) ?></td>
          <td class="n"><?= e(fmt($k[$kunci]['R2'], 3)) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php if ($k['tetap45']['MAE'] < $k['rf']['MAE']): ?>
    <p class="muted small">Catatan: pada pengujian kronologis, tebakan tetap 45 hari (MAE <?= e(fmt($k['tetap45']['MAE'], 2)) ?>) lebih baik daripada model (MAE <?= e(fmt($k['rf']['MAE'], 2)) ?>), karena umur akhir pengamatan batch uji rata-rata <?= e(fmt($k['akhir_uji_rata2'], 1)) ?> hari. Jadi pada periode yang polanya bergeser, keunggulan model belum terbukti.</p>
  <?php endif; ?>
</section>

<section class="card">
  <h2>Ketepatan menurut toleransi</h2>
  <p class="muted">Persentase perkiraan yang selisihnya (tanpa tanda) tidak melebihi batas tertentu.</p>
  <div class="scroll">
    <table>
      <tr>
        <th>Selisih paling banyak</th>
        <th class="n">GroupKFold</th>
        <th class="n">Kronologis</th>
      </tr>
      <?php foreach (['1', '2', '3', '5'] as $t): ?>
        <tr>
          <td><?= e($t) ?> hari</td>
          <td class="n"><?= e(pct($tol['gkf'][$t])) ?></td>
          <td class="n"><?= e(pct($tol['kron'][$t])) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr>
        <td>Batas selisih untuk 50% perkiraan (median)</td>
        <td class="n"><?= e(fmt($per['gkf']['p50'], 2)) ?> hari</td>
        <td class="n"><?= e(fmt($per['kron']['p50'], 2)) ?> hari</td>
      </tr>
      <tr>
        <td>Batas selisih untuk 80% perkiraan</td>
        <td class="n"><?= e(fmt($per['gkf']['p80'], 2)) ?> hari</td>
        <td class="n"><?= e(fmt($per['kron']['p80'], 2)) ?> hari</td>
      </tr>
      <tr>
        <td>Batas selisih untuk 90% perkiraan</td>
        <td class="n"><?= e(fmt($per['gkf']['p90'], 2)) ?> hari</td>
        <td class="n"><?= e(fmt($per['kron']['p90'], 2)) ?> hari</td>
      </tr>
    </table>
  </div>
</section>

<section class="card">
  <h2>Grafik hasil pengujian</h2>
  <div class="charts">
    <div>
      <h3 class="sub">Perkiraan vs sebenarnya</h3>
      <div class="chartbox"><canvas id="a-scatter" aria-label="Sebar perkiraan sisa hari terhadap sisa hari sebenarnya" role="img"></canvas></div>
      <p class="muted small">700 titik contoh dari pengujian GroupKFold. Makin dekat ke garis putus-putus, makin tepat.</p>
    </div>
    <div>
      <h3 class="sub">Selisih menurut umur tanaman</h3>
      <div class="chartbox"><canvas id="a-umur" aria-label="MAE menurut rentang umur" role="img"></canvas></div>
      <p class="muted small">Selisih paling kecil pada umur 26–35 hari, lalu membesar menjelang panen. Rentang 46+ hari paling meleset, tetapi datanya paling sedikit.</p>
    </div>
    <div class="wide">
      <h3 class="sub">Selisih rata-rata per tanggal tanam (GroupKFold)</h3>
      <div class="chartbox"><canvas id="a-batch" aria-label="MAE per tanggal tanam" role="img"></canvas></div>
      <p class="muted small">Batang merah: selisih rata-rata di atas 5 hari (<?= (int)$nBatchBesar ?> dari <?= count($H['per_batch']) ?> tanggal tanam). Tabel lengkap ada di bawah.</p>
    </div>
    <div class="wide">
      <h3 class="sub">Fitur yang paling berpengaruh pada model</h3>
      <div class="chartbox tinggi"><canvas id="a-fitur" aria-label="Tingkat kepentingan fitur" role="img"></canvas></div>
      <p class="muted small">Tingkat kepentingan menunjukkan seberapa sering fitur dipakai model untuk memutuskan, bukan hubungan sebab-akibat.</p>
    </div>
  </div>
</section>

<section class="card">
  <h2>Selisih per umur tanaman</h2>
  <div class="scroll">
    <table>
      <tr>
        <th>Rentang umur</th>
        <th class="n">Jumlah baris</th>
        <th class="n">MAE (hari)</th>
      </tr>
      <?php foreach ($H['per_umur'] as $r): ?><tr>
          <td><?= e($r['rentang']) ?> hari</td>
          <td class="n"><?= e(fmt($r['n'], 0)) ?></td>
          <td class="n"><?= e(fmt($r['MAE'], 2)) ?></td>
        </tr><?php endforeach; ?>
    </table>
  </div>
  <details class="tabel">
    <summary>Tabel selisih per tanggal tanam (<?= count($H['per_batch']) ?> kelompok)</summary>
    <div class="scroll">
      <table>
        <tr>
          <th>Tanggal tanam</th>
          <th class="n">Umur akhir rata-rata (hari)</th>
          <th class="n">Jumlah baris</th>
          <th class="n">MAE (hari)</th>
        </tr>
        <?php foreach ($H['per_batch'] as $r): ?><tr>
            <td><?= e(tgl($r['tanggal'])) ?></td>
            <td class="n"><?= e(fmt($r['umur_akhir'], 1)) ?></td>
            <td class="n"><?= e(fmt($r['n_baris'], 0)) ?></td>
            <td class="n"><?= e(fmt($r['MAE'], 2)) ?></td>
          </tr><?php endforeach; ?>
      </table>
    </div>
  </details>
  <details class="tabel">
    <summary>Hasil per lipatan GroupKFold</summary>
    <div class="scroll">
      <table>
        <tr>
          <th class="n">Lipatan</th>
          <th class="n">Tanggal tanam uji</th>
          <th class="n">Tanaman uji</th>
          <th class="n">Baris uji</th>
          <th class="n">MAE</th>
          <th class="n">RMSE</th>
          <th class="n">R²</th>
        </tr>
        <?php foreach ($H['per_lipatan'] as $r): ?><tr>
            <td class="n"><?= (int)$r['lipatan'] ?></td>
            <td class="n"><?= (int)$r['n_kelompok'] ?></td>
            <td class="n"><?= (int)$r['n_tanaman'] ?></td>
            <td class="n"><?= e(fmt($r['n_baris'], 0)) ?></td>
            <td class="n"><?= e(fmt($r['MAE'], 3)) ?></td>
            <td class="n"><?= e(fmt($r['RMSE'], 3)) ?></td>
            <td class="n"><?= e(fmt($r['R2'], 3)) ?></td>
          </tr><?php endforeach; ?>
      </table>
    </div>
  </details>
</section>

<section class="card" id="cara-hitung">
  <h2>Cara perhitungan</h2>
  <ol class="langkah-hitung">
    <li><b>Target.</b> Sisa hari menuju panen = umur akhir pengamatan tanaman − umur tanaman saat diukur. Model memprediksi <i>umur akhir</i> dari 13 fitur, lalu aplikasi mengurangkan umur saat ini untuk mendapatkan sisa hari.</li>
    <li><b>Selisih tiap baris.</b> Selisih = sisa hari prediksi − sisa hari sebenarnya. Tanda + berarti perkiraan terlalu lama, tanda − berarti terlalu cepat.</li>
    <li><b>Pengujian tanpa kebocoran.</b> Data dikelompokkan menurut tanggal tanam (<?= (int)$m['n_kelompok'] ?> kelompok) lalu dibagi 5 lipatan. Setiap lipatan diuji dengan model yang dilatih dari 4 lipatan lainnya, sehingga tanaman dari tanggal tanam yang sama tidak pernah ada di data latih dan data uji sekaligus. Prediksi seluruh lipatan digabung, lalu metrik dihitung.</li>
  </ol>
  <p><b>Rumus</b> (n = jumlah baris uji; y<sub>a</sub> = sisa hari sebenarnya; y<sub>p</sub> = sisa hari prediksi):</p>
  <div class="rumus">MAE = (1/n) × Σ |y<sub>p</sub> − y<sub>a</sub>|<br>RMSE = √[ (1/n) × Σ (y<sub>p</sub> − y<sub>a</sub>)² ]<br>R² = 1 − Σ (y<sub>a</sub> − y<sub>p</sub>)² / Σ (y<sub>a</sub> − rata-rata y<sub>a</sub>)²</div>
  <p class="muted small">MAE menghitung semua selisih sama berat. RMSE menghukum selisih besar lebih berat. R² membandingkan galat model dengan galat jika selalu menebak rata-rata (R² = 0), bernilai maksimum 1 dan bisa negatif.</p>

  <h3 class="sub">Contoh perhitungan dari <?= $n ?> baris nyata</h3>
  <p class="muted small">Baris dipilih acak dari data pengujian GroupKFold. Angka resmi di atas memakai seluruh <?= e(fmt($m['n_baris'], 0)) ?> baris dengan cara yang sama.</p>
  <div class="scroll">
    <table class="contoh">
      <tr>
        <th>Tanaman</th>
        <th>Tanggal ukur</th>
        <th class="n">Umur</th>
        <th class="n">Umur akhir prediksi</th>
        <th class="n">Sisa prediksi (y<sub>p</sub>)</th>
        <th class="n">Sisa sebenarnya (y<sub>a</sub>)</th>
        <th class="n">Selisih</th>
        <th class="n">|Selisih|</th>
        <th class="n">Selisih²</th>
        <th class="n">(y<sub>a</sub> − rata)²</th>
      </tr>
      <?php foreach ($baris as $b): ?>
        <tr>
          <td><?= e($b['plant']) ?></td>
          <td><?= e(tgl($b['tgl'])) ?></td>
          <td class="n"><?= (int)$b['umur'] ?></td>
          <td class="n"><?= e(fmt($b['akhir_p'], 2)) ?></td>
          <td class="n"><?= e(fmt($b['prediksi'], 2)) ?></td>
          <td class="n"><?= (int)$b['aktual'] ?></td>
          <td class="n"><?= e(tanda($b['sel'])) ?></td>
          <td class="n"><?= e(fmt(abs($b['sel']), 2)) ?></td>
          <td class="n"><?= e(fmt($b['sel'] ** 2, 3)) ?></td>
          <td class="n"><?= e(fmt(($b['aktual'] - $rataAkt) ** 2, 3)) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="jumlah">
        <td colspan="7"><b>Jumlah</b></td>
        <td class="n"><b><?= e(fmt($sAbs, 2)) ?></b></td>
        <td class="n"><b><?= e(fmt($sKuad, 3)) ?></b></td>
        <td class="n"><b><?= e(fmt($sTot, 3)) ?></b></td>
      </tr>
    </table>
  </div>
  <ul class="hitung">
    <li>MAE = <?= e(fmt($sAbs, 2)) ?> ÷ <?= $n ?> = <b><?= e(fmt($mae, 3)) ?> hari</b></li>
    <li>RMSE = √(<?= e(fmt($sKuad, 3)) ?> ÷ <?= $n ?>) = √<?= e(fmt($sKuad / max($n, 1), 3)) ?> = <b><?= e(fmt($rmse, 3)) ?> hari</b></li>
    <li>rata = rata-rata sisa sebenarnya = <?= e(fmt($rataAkt, 2)) ?> hari, jadi R² = 1 − <?= e(fmt($sKuad, 3)) ?> ÷ <?= e(fmt($sTot, 3)) ?> = <b><?= e(fmt($r2, 3)) ?></b></li>
  </ul>
  <p class="muted small">Ingin memeriksa sendiri? Unduh seluruh data perhitungan (prediksi di luar lipatan untuk <?= e(fmt($m['n_baris'], 0)) ?> baris). Di Excel, rata-rata kolom <code>selisih_absolut</code> adalah MAE: <b><?= e(fmt($g['rf']['MAE'], 3)) ?></b>.
    <a href="assets/prediksi_training.csv" download>Unduh prediksi_training.csv</a>
  </p>
</section>

<section class="card">
  <h2>Data dan model</h2>
  <div class="scroll">
    <table class="wrap">
      <tr>
        <th>Keterangan</th>
        <th>Nilai</th>
      </tr>
      <tr>
        <td>Jumlah baris data / tanaman / tanggal tanam</td>
        <td><?= e(fmt($m['n_baris'], 0)) ?> / <?= (int)$m['n_tanaman'] ?> / <?= (int)$m['n_kelompok'] ?> (enam tanaman per tanggal tanam)</td>
      </tr>
      <tr>
        <td>Periode tanam</td>
        <td><?= e(tgl($m['tanam_awal'])) ?> sampai <?= e(tgl($m['tanam_akhir'])) ?></td>
      </tr>
      <tr>
        <td>Periode pengukuran</td>
        <td><?= e(tgl($m['ukur_awal'])) ?> sampai <?= e(tgl($m['ukur_akhir'])) ?></td>
      </tr>
      <tr>
        <td>Umur tanaman pada data</td>
        <td><?= (int)$m['umur_min'] ?> sampai <?= (int)$m['umur_maks'] ?> hari (umur akhir pengamatan <?= (int)$m['akhir_min'] ?> sampai <?= (int)$m['akhir_maks'] ?> hari)</td>
      </tr>
      <tr>
        <td>Sisa hari menuju panen pada data</td>
        <td>rata-rata <?= e(fmt($m['sisa_rata2'], 1)) ?> hari, simpangan baku <?= e(fmt($m['sisa_sd'], 1)) ?> hari</td>
      </tr>
      <tr>
        <td>Model</td>
        <td><?= e($m['model']['jenis']) ?>, <?= (int)$m['model']['n_estimators'] ?> pohon, min_samples_leaf = <?= (int)$m['model']['min_samples_leaf'] ?>, random_state = <?= (int)$m['model']['random_state'] ?></td>
      </tr>
      <tr>
        <td>13 fitur masukan</td>
        <td><?= e(implode(', ', $m['fitur'])) ?></td>
      </tr>
      <?php if (!empty($H['cek_model_web'])): $cw = $H['cek_model_web']; ?>
        <tr>
          <td>Kesesuaian dengan model di website (model.js)</td>
          <td>Pada <?= (int)$cw['n_contoh'] ?> baris contoh, selisih prediksi rata-rata <?= e(fmt($cw['selisih_rata2'], 3)) ?> hari dan maksimum <?= e(fmt($cw['selisih_maks'], 2)) ?> hari terhadap model yang dilatih dari data ini.</td>
        </tr>
      <?php endif; ?>
      <tr>
        <td>Data dihitung</td>
        <td><?= e(date('d/m/Y', (int)filemtime($berkas))) ?></td>
      </tr>
    </table>
  </div>
</section>

<section class="card">
  <h2>Batas penggunaan</h2>
  <ul class="batas">
    <li>Model dilatih dengan <b>umur pengukuran terakhir</b> sebagai pengganti umur panen, sehingga selisih terhadap tanggal panen nyata di kebun dapat berbeda.</li>
    <li>Perkiraan paling dapat diandalkan untuk tanaman berumur <?= (int)$m['umur_min'] ?>–<?= (int)$m['umur_maks'] ?> hari dan kondisi yang mirip data latih.</li>
    <li>Perkiraan bukan pengganti pengamatan langsung. Periksa tanaman sebelum memanen.</li>
  </ul>
</section>

<?php
// ====== Akurasi pada batch milik pengguna (hanya bila sudah masuk dan ada batch yang sudah panen) ======
if ($masuk):
  $bt = [];
  try {
    $st = db()->prepare(
      'SELECT b.id, b.nama, b.tanggal_panen,
               (SELECT p.prediksi_tanggal_panen FROM predictions p WHERE p.batch_id = b.id ORDER BY p.tanggal_ukur DESC LIMIT 1) AS p_akhir,
               (SELECT p.tanggal_ukur FROM predictions p WHERE p.batch_id = b.id ORDER BY p.tanggal_ukur DESC LIMIT 1) AS t_akhir,
               (SELECT p.prediksi_tanggal_panen FROM predictions p WHERE p.batch_id = b.id AND p.tanggal_ukur <= DATE_SUB(b.tanggal_panen, INTERVAL 7 DAY) ORDER BY p.tanggal_ukur DESC LIMIT 1) AS p_7,
               (SELECT p.tanggal_ukur FROM predictions p WHERE p.batch_id = b.id AND p.tanggal_ukur <= DATE_SUB(b.tanggal_panen, INTERVAL 7 DAY) ORDER BY p.tanggal_ukur DESC LIMIT 1) AS t_7
             FROM batches b WHERE b.user_id = ? AND b.tanggal_panen IS NOT NULL ORDER BY b.tanggal_panen DESC'
    );
    $st->execute([(int)$_SESSION['uid']]);
    $bt = $st->fetchAll();
  } catch (Throwable $ex) {
    $bt = [];
  }
  $selisih = function (?string $pred, string $panen): ?int {
    return $pred ? (int)round((strtotime($pred) - strtotime($panen)) / 86400) : null;
  };
  $sel7 = [];
  foreach ($bt as $r) {
    $s = $selisih($r['p_7'], $r['tanggal_panen']);
    if ($s !== null) $sel7[] = abs($s);
  }
?>
  <section class="card" id="batch-saya">
    <h2>Akurasi pada batch Anda</h2>
    <?php if (!$bt): ?>
      <p class="muted">Belum ada batch yang ditandai sudah panen. Setelah Anda mengisi tanggal panen nyata pada halaman batch, perbandingan perkiraan dengan panen nyata akan muncul di sini.</p>
    <?php else: ?>
      <div class="scroll">
        <table>
          <tr>
            <th>Batch</th>
            <th>Panen nyata</th>
            <th>Perkiraan ±7 hari sebelum panen</th>
            <th class="n">Selisih</th>
            <th>Perkiraan terakhir</th>
            <th class="n">Selisih</th>
          </tr>
          <?php foreach ($bt as $r): $s7 = $selisih($r['p_7'], $r['tanggal_panen']);
            $sa = $selisih($r['p_akhir'], $r['tanggal_panen']); ?>
            <tr>
              <td><a href="batch.php?id=<?= (int)$r['id'] ?>"><?= e($r['nama']) ?></a></td>
              <td><?= e(tgl($r['tanggal_panen'])) ?></td>
              <td><?= $r['p_7'] ? e(tgl($r['p_7'])) . ' <span class="muted small">(diukur ' . e(tgl($r['t_7'])) . ')</span>' : '–' ?></td>
              <td class="n"><?= $s7 === null ? '–' : e(tanda($s7, 0)) . ' hari' ?></td>
              <td><?= $r['p_akhir'] ? e(tgl($r['p_akhir'])) . ' <span class="muted small">(diukur ' . e(tgl($r['t_akhir'])) . ')</span>' : '–' ?></td>
              <td class="n"><?= $sa === null ? '–' : e(tanda($sa, 0)) . ' hari' ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
      <?php if ($sel7): ?><p>Rata-rata selisih mutlak perkiraan ±7 hari sebelum panen: <b><?= e(fmt(array_sum($sel7) / count($sel7), 1)) ?> hari</b> dari <?= count($sel7) ?> batch.</p><?php endif; ?>
      <p class="muted small">Tanda + berarti perkiraan lebih lambat dari panen nyata, tanda − lebih cepat. Jumlah batch masih sedikit, jadi jangan dijadikan kesimpulan umum. Perkiraan yang dibuat mendekati panen biasanya lebih akurat, sehingga kolom ±7 hari sebelum panen lebih bermakna.</p>
    <?php endif; ?>
  </section>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  (function() {
    if (typeof Chart === 'undefined') return; // tabel di atas tetap bisa dibaca bila grafik gagal dimuat
    var H = <?= json_encode(
              [
                'scatter' => $H['scatter'],
                'per_umur' => $H['per_umur'],
                'per_batch' => $H['per_batch'],
                'kepentingan' => array_map(fn($x) => ['nama' => namaFitur($x['fitur']), 'nilai' => $x['nilai']], $H['kepentingan'])
              ],
              JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
            ) ?>;
    var css = getComputedStyle(document.body);
    Chart.defaults.color = css.getPropertyValue('--mute').trim() || '#5b6b61';
    Chart.defaults.borderColor = css.getPropertyValue('--line').trim() || '#cfd9cf';
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.locale = 'id-ID'; // angka berkoma, bukan bertitik
    var hijau = '#2f7d4f',
      biru = '#2b6f8f',
      merah = '#c0612b';
    var koma = function(v) {
      return String(v).replace('.', ',');
    };

    var maks = 0;
    H.scatter.forEach(function(p) {
      maks = Math.max(maks, p[0], p[1]);
    });
    maks = Math.ceil(maks / 5) * 5;
    new Chart(document.getElementById('a-scatter'), {
      type: 'scatter',
      data: {
        datasets: [{
            label: 'Data uji',
            data: H.scatter.map(function(p) {
              return {
                x: p[0],
                y: p[1]
              };
            }),
            backgroundColor: 'rgba(43,111,143,.35)',
            pointRadius: 2
          },
          {
            label: 'Prediksi sempurna',
            type: 'line',
            data: [{
              x: 0,
              y: 0
            }, {
              x: maks,
              y: maks
            }],
            borderColor: merah,
            borderDash: [6, 4],
            pointRadius: 0,
            borderWidth: 1.5
          }
        ]
      },
      options: {
        scales: {
          x: {
            title: {
              display: true,
              text: 'Sisa hari sebenarnya'
            },
            min: 0,
            max: maks
          },
          y: {
            title: {
              display: true,
              text: 'Sisa hari prediksi'
            },
            min: 0,
            max: maks
          }
        },
        plugins: {
          legend: {
            display: true
          }
        }
      }
    });

    new Chart(document.getElementById('a-umur'), {
      type: 'bar',
      data: {
        labels: H.per_umur.map(function(r) {
          return r.rentang;
        }),
        datasets: [{
          label: 'MAE (hari)',
          data: H.per_umur.map(function(r) {
            return +r.MAE.toFixed(2);
          }),
          backgroundColor: biru
        }]
      },
      options: {
        scales: {
          x: {
            title: {
              display: true,
              text: 'Rentang umur tanaman (hari)'
            }
          },
          y: {
            beginAtZero: true,
            title: {
              display: true,
              text: 'MAE (hari)'
            }
          }
        },
        plugins: {
          legend: {
            display: false
          }
        }
      }
    });

    new Chart(document.getElementById('a-batch'), {
      type: 'bar',
      data: {
        labels: H.per_batch.map(function(r) {
          return r.tanggal.slice(5);
        }),
        datasets: [{
          label: 'MAE (hari)',
          data: H.per_batch.map(function(r) {
            return +r.MAE.toFixed(2);
          }),
          backgroundColor: H.per_batch.map(function(r) {
            return r.MAE > 5 ? merah : hijau;
          })
        }]
      },
      options: {
        scales: {
          x: {
            title: {
              display: true,
              text: 'Tanggal tanam (bulan-tanggal)'
            },
            ticks: {
              maxRotation: 90,
              autoSkip: true,
              font: {
                size: 9
              }
            }
          },
          y: {
            beginAtZero: true,
            title: {
              display: true,
              text: 'MAE (hari)'
            }
          }
        },
        plugins: {
          legend: {
            display: false
          }
        }
      }
    });

    var fit = H.kepentingan.slice().sort(function(a, b) {
      return b.nilai - a.nilai;
    });
    new Chart(document.getElementById('a-fitur'), {
      type: 'bar',
      data: {
        labels: fit.map(function(r) {
          return r.nama;
        }),
        datasets: [{
          label: 'Kepentingan',
          data: fit.map(function(r) {
            return +r.nilai.toFixed(3);
          }),
          backgroundColor: hijau
        }]
      },
      options: {
        indexAxis: 'y',
        scales: {
          x: {
            beginAtZero: true,
            title: {
              display: true,
              text: 'Tingkat kepentingan'
            }
          },
          y: {
            ticks: {
              font: {
                size: 10
              }
            }
          }
        },
        plugins: {
          legend: {
            display: false
          }
        }
      }
    });
  })();
</script>
<?php kaki();
