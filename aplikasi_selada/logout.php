<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $_SESSION = [];
    session_destroy();
}
alihkan('index.php');
