<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
if (!empty($_SESSION['uid'])) alihkan('dashboard.php');

$err = []; $nama = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nama  = trim((string)($_POST['nama'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pw    = (string)($_POST['password'] ?? '');
    if ($nama === '' || mb_strlen($nama) > 100) $err[] = 'Nama wajib diisi (maksimal 100 karakter).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $err[] = 'Email tidak valid.';
    if (strlen($pw) < 8) $err[] = 'Kata sandi minimal 8 karakter.';
    if (!$err) {
        $cek = db()->prepare('SELECT id FROM users WHERE email = ?');
        $cek->execute([$email]);
        if ($cek->fetch()) $err[] = 'Email sudah terdaftar.';
    }
    if (!$err) {
        db()->prepare('INSERT INTO users (nama, email, password_hash) VALUES (?, ?, ?)')
            ->execute([$nama, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        $_SESSION['nama'] = $nama;
        alihkan('dashboard.php');
    }
}
kepala('Daftar', false); ?>
<div class="card narrow">
  <p class="muted small"><a href="index.php">← Beranda</a></p>
  <h1>Daftar akun</h1>
  <?php foreach ($err as $m): ?><div class="flash err"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <label>Nama <input name="nama" value="<?= e($nama) ?>" required maxlength="100"></label>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Kata sandi (min. 8 karakter) <input type="password" name="password" required minlength="8"></label>
    <button class="btn">Daftar</button>
  </form>
  <p class="muted">Sudah punya akun? <a href="login.php">Masuk</a></p>
</div>
<?php kaki();
