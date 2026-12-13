<?php
function kepala(string $judul, bool $nav = true, string $aktif = ''): void
{
  $nama = $_SESSION['nama'] ?? null;
  $p = pesan();
  $menu = [
    'dashboard' => ['dashboard.php', 'Dashboard'],
    'batches'   => ['batches.php', 'Data Batch'],
    'tambah'    => ['tambah_batch.php', 'Tambah Batch'],
    'akurasi'   => ['akurasi.php', 'Evaluasi Model'],
    'riwayat'   => ['riwayat_prediksi.php', 'Riwayat Prediksi'],
  ]; ?>
  <!DOCTYPE html>
  <html lang="id">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> · Panen Selada</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/dashboard.css">
  </head>

  <body>
    <?php if ($nav && $nama): ?>
      <header class="nav">
        <a class="brand" href="index.php" aria-label="Panen Selada, kembali ke beranda"><span aria-hidden="true">🥬</span><span>Panen Selada</span></a>
        <nav class="menu" aria-label="Menu utama">
          <?php foreach ($menu as $kunci => [$url, $teks]): ?>
            <a href="<?= e($url) ?>" <?= $kunci === $aktif ? 'class="aktif" aria-current="page"' : '' ?>><?= e($teks) ?></a>
          <?php endforeach; ?>
        </nav>
        <span class="akun"><?= e($nama) ?>
          <form method="post" action="logout.php" class="inline">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><button class="link">Keluar</button>
          </form>
        </span>
      </header>
    <?php endif; ?>
    <main class="wrap">
      <?php if ($p): ?><div class="flash <?= e($p['jenis']) ?>"><?= e($p['teks']) ?></div><?php endif; ?>
    <?php
  }

  function kaki(): void
  {
    echo "</main>\n</body>\n</html>";
  }
