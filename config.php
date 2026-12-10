<?php
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_NAME = 'selada_hidroponik';
const DB_USER = 'root';
const DB_PASS = '';            // bawaan Laragon: kosong

const MODE_DEBUG = true;          // true = tampilkan detail error (belajar/pengembangan). Ubah ke false bila dipublikasikan ke internet.
const VERSI_MODEL = 'rf-ril-v1';  // dicatat pada tabel predictions; ubah bila model.js diganti

ini_set('display_errors', MODE_DEBUG ? '1' : '0');

date_default_timezone_set('Asia/Jakarta');
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);   // Secure hanya saat HTTPS
session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('Koneksi database gagal: ' . $e->getMessage());
            if (MODE_DEBUG) throw $e;                       // saat belajar: tampilkan detail error
            http_response_code(500);
            exit('Layanan sedang tidak tersedia. Silakan coba lagi nanti.');
        }
    }
    return $pdo;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function cek_csrf(): void {
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(400);
        exit('Sesi tidak valid. Muat ulang halaman.');
    }
}

function alihkan(string $url) { header('Location: ' . $url); exit; }

function pesan(?string $teks = null, string $jenis = 'ok'): ?array {
    if ($teks !== null) { $_SESSION['pesan'] = ['teks' => $teks, 'jenis' => $jenis]; return null; }
    $p = $_SESSION['pesan'] ?? null; unset($_SESSION['pesan']); return $p;
}

function wajib_login(): array {
    if (empty($_SESSION['uid'])) alihkan('login.php');
    return ['id' => (int)$_SESSION['uid'], 'nama' => (string)$_SESSION['nama']];
}

// Hanya mengembalikan batch milik user yang login (mencegah akses data user lain).
function ambil_batch(int $id, int $uid): array {
    $st = db()->prepare('SELECT * FROM batches WHERE id = ? AND user_id = ?');
    $st->execute([$id, $uid]);
    $b = $st->fetch();
    if (!$b) { http_response_code(404); exit('Batch tidak ditemukan.'); }
    return $b;
}

function tanggal_valid($s): ?string {
    if (!is_string($s)) return null;
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $s : null;
}

// Ubah teks menjadi angka (boleh koma), harus dalam rentang [min, max]; selain itu null.
function angka_nilai($v, float $min, float $max): ?float {
    $v = str_replace(',', '.', trim((string)$v));
    if ($v === '' || !is_numeric($v)) return null;
    $f = (float)$v;
    return ($f >= $min && $f <= $max) ? $f : null;
}
function angka(string $nama, float $min, float $max): ?float {
    return angka_nilai($_POST[$nama] ?? '', $min, $max);
}
