<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
$u = wajib_login();
$fid = (int)($_GET['batch'] ?? 0);

$st = db()->prepare('SELECT id, nama FROM batches WHERE user_id = ? ORDER BY tanggal_tanam DESC, id DESC');
$st->execute([$u['id']]);
$daftar = $st->fetchAll();

$sql = 'SELECT p.tanggal_ukur, p.umur, p.prediksi_umur_panen, p.prediksi_tanggal_panen, p.versi_model, b.id AS bid, b.nama, b.tanggal_panen
        FROM predictions p JOIN batches b ON b.id = p.batch_id WHERE b.user_id = ?';
$par = [$u['id']];
if ($fid > 0) {
    $sql .= ' AND b.id = ?';
    $par[] = $fid;
}
$sql .= ' ORDER BY p.tanggal_ukur DESC, p.id DESC LIMIT 500';
$st = db()->prepare($sql);
$st->execute($par);
$riwayat = $st->fetchAll();

kepala('Riwayat Prediksi', true, 'riwayat'); ?>
<h1>Riwayat prediksi</h1>
<p class="muted">Perkiraan panen yang tercatat setiap kali halaman batch atau dashboard dibuka dengan data pengukuran baru (rata-rata seluruh paralon).</p>

<section class="card">
    <form method="get" class="inline-form">
        <label>Tampilkan batch
            <select name="batch" onchange="this.form.submit()" style="display:block;margin-top:4px;min-height:44px;padding:8px;border-radius:8px;border:1px solid var(--line);background:var(--bg);color:var(--ink);font:inherit">
                <option value="0">Semua batch</option>
                <?php foreach ($daftar as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= $fid === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <noscript><button class="btn alt">Terapkan</button></noscript>
    </form>

    <?php if (!$riwayat): ?>
        <p class="muted" style="margin-top:12px">Belum ada riwayat prediksi. Isi pengukuran pada sebuah batch, lalu buka halaman batch atau Dashboard.</p>
    <?php else: ?>
        <div class="scroll" style="margin-top:12px">
            <table>
                <tr>
                    <th>Batch</th>
                    <th>Tanggal ukur</th>
                    <th>Umur</th>
                    <th>Perkiraan umur panen</th>
                    <th>Perkiraan tanggal panen</th>
                    <th>Selisih dengan panen nyata</th>
                    <th>Versi model</th>
                </tr>
                <?php foreach ($riwayat as $r):
                    $sel = null;
                    if ($r['tanggal_panen']) $sel = (int)round((strtotime($r['prediksi_tanggal_panen']) - strtotime($r['tanggal_panen'])) / 86400); ?>
                    <tr>
                        <td><a href="batch.php?id=<?= (int)$r['bid'] ?>"><?= e($r['nama']) ?></a></td>
                        <td><?= e(date('d/m/Y', strtotime($r['tanggal_ukur']))) ?></td>
                        <td><?= (int)$r['umur'] ?></td>
                        <td><?= e($r['prediksi_umur_panen']) ?> hari</td>
                        <td><?= e(date('d/m/Y', strtotime($r['prediksi_tanggal_panen']))) ?></td>
                        <td><?= $sel === null ? '<span class="muted">belum dipanen</span>' : ($sel > 0 ? '+' . $sel : $sel) . ' hari' ?></td>
                        <td><?= e($r['versi_model']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <p class="muted small">Tanda + berarti prediksi lebih lambat dari panen nyata, tanda − lebih cepat. Mengubah atau menghapus pengukuran lama menghapus prediksi pada tanggal itu dan sesudahnya, lalu dihitung ulang saat halaman dibuka. Ditampilkan maksimal 500 baris terbaru.</p>
    <?php endif; ?>
</section>
<?php kaki();
