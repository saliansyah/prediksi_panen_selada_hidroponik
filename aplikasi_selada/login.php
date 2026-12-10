<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
if (!empty($_SESSION['uid'])) alihkan('dashboard.php');

$err = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pw    = (string)($_POST['password'] ?? '');
    $st = db()->prepare('SELECT id, nama, password_hash FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();
    if ($u && password_verify($pw, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        $_SESSION['nama'] = $u['nama'];
        alihkan('dashboard.php');
    }
    $err = 'Email atau kata sandi salah.';      // pesan sama agar tidak membocorkan email terdaftar
}
kepala('Masuk', false); ?>
<div class="card narrow">
  <p class="muted small"><a href="index.php">← Beranda</a></p>
  <h1>Masuk</h1>
  <?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Kata sandi <input type="password" name="password" required></label>
    <button class="btn">Masuk</button>
  </form>
  <p class="muted">Belum punya akun? <a href="register.php">Daftar</a></p>
</div>
<?php kaki();
