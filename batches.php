<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
$u = wajib_login();
$hariIni = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = (string)($_POST['aksi'] ?? '');
    $bid  = (int)($_POST['id'] ?? 0);
    if ($aksi === 'ubah') {
        ambil_batch($bid, $u['id']);                       // memastikan batch milik pengguna ini
        $nama = trim((string)($_POST['nama'] ?? ''));
        $tan  = (int)($_POST['jumlah_tanaman'] ?? 0);
        if ($nama === '' || mb_strlen($nama) > 100 || $tan < 1 || $tan > 9999) {
            pesan('Isian tidak valid: nama wajib diisi (maksimal 100 karakter) dan jumlah tanaman 1 sampai 9999.', 'err');
            alihkan('batches.php?ubah=' . $bid);
        }
        db()->prepare('UPDATE batches SET nama = ?, jumlah_tanaman = ? WHERE id = ? AND user_id = ?')->execute([$nama, $tan, $bid, $u['id']]);
        pesan('Batch diperbarui.');
    } elseif ($aksi === 'hapus') {
        $b = ambil_batch($bid, $u['id']);
        db()->prepare('DELETE FROM batches WHERE id = ? AND user_id = ?')->execute([$bid, $u['id']]);
        pesan('Batch "' . $b['nama'] . '" dihapus beserta seluruh pengukuran dan prediksinya.');
    }
    alihkan('batches.php');
}

$edit = isset($_GET['ubah']) ? ambil_batch((int)$_GET['ubah'], $u['id']) : null;

$st = db()->prepare(
    'SELECT b.*,
     (SELECT MAX(m.tanggal) FROM measurements m WHERE m.batch_id = b.id) AS terakhir,
     (SELECT COUNT(DISTINCT m.tanggal) FROM measurements m WHERE m.batch_id = b.id) AS jml,
     (SELECT p.prediksi_tanggal_panen FROM predictions p WHERE p.batch_id = b.id ORDER BY p.tanggal_ukur DESC LIMIT 1) AS tersimpan_panen,
     (SELECT p.tanggal_ukur FROM predictions p WHERE p.batch_id = b.id ORDER BY p.tanggal_ukur DESC LIMIT 1) AS tersimpan_ukur
   FROM batches b WHERE b.user_id = ? ORDER BY b.tanggal_tanam DESC, b.id DESC'
);
$st->execute([$u['id']]);
$batches = $st->fetchAll();

kepala('Data Batch', true, 'batches'); ?>
<div class="judul-bagian">
    <h1>Data batch</h1>
    <span>
        <a class="btn" href="tambah_batch.php">Tambah batch</a>
        <a class="btn alt" href="export.php">Unduh CSV semua batch</a>
    </span>
</div>
<p class="muted">Kelola seluruh batch tanam Anda. Buka sebuah batch untuk mengisi pengukuran harian dan melihat perkiraan panennya.</p>

<?php if ($edit): ?>
    <section class="card" id="form-ubah" style="max-width:560px">
        <h2>Ubah batch</h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
            <label>Nama batch <input name="nama" required maxlength="100" value="<?= e($edit['nama']) ?>"></label>
            <label>Jumlah tanaman <input type="number" name="jumlah_tanaman" min="1" max="9999" required value="<?= (int)$edit['jumlah_tanaman'] > 0 ? (int)$edit['jumlah_tanaman'] : '' ?>" placeholder="mis. 80"></label>
            <p class="muted small">Tanggal tanam dan jumlah paralon tidak dapat diubah karena memengaruhi data pengukuran dan prediksi.</p>
            <button class="btn">Simpan</button> <a href="batches.php">Batal</a>
        </form>
    </section>
<?php endif; ?>

<section class="card">
    <?php if (!$batches): ?>
        <div class="kosong">
            <p class="muted">Belum ada batch. Buat batch pertama Anda untuk mulai mencatat pengukuran.</p>
            <a class="btn" href="tambah_batch.php">Tambah batch</a>
        </div>
    <?php else: ?>
        <div class="scroll">
            <table>
                <tr>
                    <th>Batch</th>
                    <th>Tanggal tanam</th>
                    <th>Umur</th>
                    <th>Tanaman</th>
                    <th>Paralon</th>
                    <th>Pengukuran</th>
                    <th>Perkiraan panen</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
                <?php foreach ($batches as $b):
                    $akhir = $b['tanggal_panen'] ?: $hariIni;
                    $umur = (new DateTime($b['tanggal_tanam']))->diff(new DateTime($akhir))->days;
                    $basi = !$b['tanggal_panen'] && $b['terakhir'] && (!$b['tersimpan_ukur'] || $b['tersimpan_ukur'] < $b['terakhir']); ?>
                    <tr>
                        <td><?= e($b['nama']) ?></td>
                        <td><?= e(date('d/m/Y', strtotime($b['tanggal_tanam']))) ?></td>
                        <td><?= (int)$umur ?> hari</td>
                        <td><?= (int)$b['jumlah_tanaman'] > 0 ? (int)$b['jumlah_tanaman'] : '<span class="muted">belum diisi</span>' ?></td>
                        <td><?= (int)$b['jumlah_paralon'] ?></td>
                        <td><?= (int)$b['jml'] ?> hari terisi<?= $b['terakhir'] ? ' · terakhir ' . e(date('d/m', strtotime($b['terakhir']))) : '' ?></td>
                        <td>
                            <?php if ($b['tanggal_panen']): ?>
                                <span class="muted">–</span>
                            <?php elseif ($b['tersimpan_panen']): ?>
                                <?= e(date('d/m/Y', strtotime($b['tersimpan_panen']))) ?><?= $basi ? ' <span class="muted small">(buka batch untuk memperbarui)</span>' : '' ?>
                            <?php else: ?>
                                <span class="muted">–</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= $b['tanggal_panen'] ? 'done' : 'run' ?>"><?= $b['tanggal_panen'] ? 'Sudah panen' : 'Berjalan' ?></span></td>
                        <td>
                            <a href="batch.php?id=<?= (int)$b['id'] ?>">Buka</a> ·
                            <a href="batches.php?ubah=<?= (int)$b['id'] ?>#form-ubah">Ubah</a> ·
                            <form method="post" class="inline" onsubmit="return confirm('Hapus batch ini beserta seluruh pengukuran dan prediksinya? Tindakan ini tidak dapat dibatalkan.')">
                                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                <button class="link">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php kaki();
