<?php
function kepala(string $judul, bool $nav = true): void
{
  $nama = $_SESSION['nama'] ?? null;
  $p = pesan(); ?>
  <!DOCTYPE html>
  <html lang="id">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> · Panen Selada</title>
    <link rel="stylesheet" href="assets/style.css">
  </head>

  <body>
    <?php if ($nav && $nama): ?>
      <header class="nav">
        <a class="brand" href="index.php" aria-label="Panen Selada, kembali ke beranda"><span aria-hidden="true">🥬</span><span>Panen Selada</span></a>
        <span><a href="index.php">Beranda</a> · <a href="akurasi.php">Akurasi model</a> · <?= e($nama) ?>
          <form method="post" action="logout.php" class="inline">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><button class="link">Keluar</button>
          </form>
        </span>
      </header>
    <?php endif; ?>
    <main class="wrap">
      <?php if ($p): ?><div class="flash <?= e($p['jenis']) ?>"><?= e($p['teks']) ?></div><?php endif;
                                                                                      }
                                                                                      function kaki(): void
                                                                                      {
                                                                                        echo "</main>\n</body>\n</html>";
                                                                                      }
