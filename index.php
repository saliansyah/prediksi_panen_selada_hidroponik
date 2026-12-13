<?php
// Landing page (publik): informasi selada hidroponik dan alur pemakaian aplikasi.
require __DIR__ . '/config.php';
$masuk = !empty($_SESSION['uid']);
$nama  = $masuk ? (string)($_SESSION['nama'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Prediksi Waktu Panen Selada Hidroponik</title>
  <meta name="description" content="Catat pengukuran harian dan dapatkan perkiraan tanggal panen selada hidroponik dengan model Random Forest.">
  <link rel="stylesheet" href="assets/style.css">
  <link rel="stylesheet" href="assets/landing.css">
</head>

<body>
  <header class="top">
    <a class="brand" href="index.php#beranda" aria-label="Panen Selada, kembali ke beranda">
      <span class="logo" aria-hidden="true">🥬</span><span class="brand-teks">Panen Selada</span>
    </a>
    <nav aria-label="Navigasi utama" id="nav-utama">
      <a href="#mengenal">Mengenal</a>
      <a href="#pertumbuhan">Pertumbuhan</a>
      <a href="#parameter">Parameter</a>
      <a href="#cara-kerja">Cara kerja</a>
      <a href="#faq">FAQ</a>
    </nav>
    <div class="aksi">
      <?php if ($masuk): ?>
        <details class="profil" id="menu-profil">
          <summary title="<?= e($nama) ?> (sudah masuk)" aria-label="Menu akun <?= e($nama) ?>">
            <span class="avatar" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" />
              </svg>
            </span>
          </summary>
          <div class="profil-menu">
            <p class="profil-nama"><span class="muted small">Sudah masuk sebagai</span><b><?= e($nama) ?></b></p>
            <a href="dashboard.php">Dashboard</a>
            <a href="akurasi.php">Evaluasi model</a>
            <form method="post" action="logout.php">
              <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
              <button class="menu-keluar">Keluar</button>
            </form>
          </div>
        </details>
      <?php else: ?>
        <a class="link-plain" href="login.php">Masuk</a>
      <?php endif; ?>
    </div>
  </header>

  <main>
    <section class="hero" id="beranda">
      <div class="isi">
        <p class="kicker">Sistem prediksi waktu panen</p>
        <h1>Kapan selada hidroponik Anda siap dipanen?</h1>
        <p class="lead">Catat nutrisi, pH, suhu, dan kelembapan setiap hari. Aplikasi memperkirakan tanggal panen dengan model Random Forest yang dilatih dari data penelitian, lalu memperbaruinya setiap ada pengukuran baru.</p>
        <div class="cta">
          <?php if ($masuk): ?>
            <a class="btn besar" href="dashboard.php">Buka dashboard</a>
          <?php else: ?>
            <a class="btn besar" href="register.php">Mulai gratis</a>
            <a class="btn besar alt" href="login.php">Saya sudah punya akun</a>
          <?php endif; ?>
        </div>
      </div>
      <ul class="sorot">
        <li><b>Catat per paralon</b><span>Nutrisi dan pH setiap paralon, suhu dan kelembapan per batch.</span></li>
        <li><b>Perkiraan tanggal panen</b><span>Dihitung otomatis dan diperbarui setiap hari.</span></li>
        <li><b>Grafik dan riwayat</b><span>Pantau tren dan bandingkan prediksi dengan panen nyata.</span></li>
      </ul>
    </section>

    <section class="blok" id="mengenal">
      <h2>Mengenal selada hidroponik</h2>
      <p>Selada hidroponik ditanam tanpa tanah. Akar tanaman terendam atau dialiri larutan nutrisi, misalnya pada sistem NFT yang memakai paralon. Karena air dan nutrisi dikendalikan, pertumbuhan umumnya lebih seragam, pemakaian air lebih hemat, dan tanaman dapat dibudidayakan di lahan yang sempit.</p>
      <div class="tiga">
        <div class="kartu">
          <h3>Lebih terkendali</h3>
          <p>Nutrisi dan pH dapat diatur sesuai kebutuhan tanaman, sehingga hasil lebih mudah diperkirakan.</p>
        </div>
        <div class="kartu">
          <h3>Hemat air dan lahan</h3>
          <p>Larutan nutrisi bersirkulasi, dan instalasi dapat disusun bertingkat atau di lahan terbatas.</p>
        </div>
        <div class="kartu">
          <h3>Perlu pemantauan rutin</h3>
          <p>Karena tanpa tanah sebagai penyangga, perubahan pH, nutrisi, dan suhu langsung berdampak pada tanaman.</p>
        </div>
      </div>
    </section>

    <section class="blok" id="pertumbuhan">
      <h2>Pertumbuhan selada hidroponik</h2>
      <p>Menurut praktisi kebun, selada melewati tiga fase dengan total sekitar 55 hari. Lamanya bisa berbeda di tiap kebun dan musim: pada data pengukuran penelitian ini, pengukuran umumnya berakhir sekitar 44–46 hari.</p>
      <div class="fase" role="img" aria-label="Tiga fase pertumbuhan: semai sekitar 15 hari, remaja sekitar 20 hari, dewasa sekitar 20 hari">
        <div class="f1"><b>Semai</b><span>±15 hari</span></div>
        <div class="f2"><b>Remaja</b><span>±20 hari</span></div>
        <div class="f3"><b>Dewasa</b><span>±20 hari</span></div>
      </div>
      <div class="skala"><span>Hari 0</span><span>15</span><span>35</span><span>55</span></div>
      <div class="tiga">
        <div class="kartu">
          <h3>1. Semai</h3>
          <p>Benih berkecambah dan bibit tumbuh sampai siap dipindah ke instalasi. Pengukuran harian pada penelitian ini dimulai setelah fase ini, yaitu pada umur 16 hari.</p>
        </div>
        <div class="kartu">
          <h3>2. Remaja</h3>
          <p>Daun bertambah dengan cepat dan kebutuhan nutrisi meningkat. Kondisi nutrisi, pH, dan suhu pada fase ini sangat berpengaruh pada pertumbuhan.</p>
        </div>
        <div class="kartu">
          <h3>3. Dewasa</h3>
          <p>Roset daun membesar dan tanaman mendekati ukuran panen. Pemantauan tetap penting sampai tanaman dipanen.</p>
        </div>
      </div>
    </section>

    <section class="blok" id="parameter">
      <h2>Kondisi yang dipantau</h2>
      <p>Empat kondisi ini menjadi masukan model. Angka acuan bersifat umum dan dapat berbeda antar sumber dan jenis selada, jadi sesuaikan dengan panduan kebun Anda.</p>
      <div class="empat">
        <div class="kartu">
          <h3>Nutrisi (ppm)</h3>
          <p>Jumlah zat terlarut dalam larutan. Terlalu rendah membuat tanaman kekurangan hara, terlalu tinggi dapat membakar ujung daun.</p><span class="tag"><b>Acuan umum:</b> EC 1,0–2,0 mS/cm, sekitar 500–1.400 ppm tergantung faktor konversi alat.</span><span class="tag"><b>Data penelitian:</b> umumnya sekitar 1.000 ppm.</span>
        </div>
        <div class="kartu">
          <h3>pH air</h3>
          <p>Mengatur ketersediaan hara bagi akar. pH yang melenceng membuat nutrisi sulit diserap walau jumlahnya cukup.</p><span class="tag"><b>Acuan umum:</b> 5,5–6,5.</span><span class="tag"><b>Data penelitian:</b> umumnya sekitar 6,5.</span>
        </div>
        <div class="kartu">
          <h3>Suhu udara</h3>
          <p>Selada menyukai suhu sejuk. Suhu tinggi dapat membuat tanaman cepat berbunga dan daun terasa pahit.</p><span class="tag"><b>Acuan umum:</b> sekitar 18–24 °C. Di dataran rendah tropis suhu sering lebih tinggi.</span><span class="tag"><b>Data penelitian:</b> umumnya sekitar 27 °C.</span>
        </div>
        <div class="kartu">
          <h3>Kelembapan udara</h3>
          <p>Terlalu rendah membuat daun cepat layu, terlalu tinggi memicu penyakit jamur.</p><span class="tag"><b>Acuan umum:</b> sekitar 50–70%.</span><span class="tag"><b>Data penelitian:</b> umumnya sekitar 57%.</span>
        </div>
      </div>
    </section>

    <section class="blok">
      <div class="dua">
        <div class="kartu">
          <h3>Tips perawatan</h3>
          <ul>
            <li>Cek pH dan ppm setiap hari pada jam yang sama.</li>
            <li>Jaga volume larutan dan ganti sesuai jadwal kebun.</li>
            <li>Pastikan aliran air lancar dan udara bersirkulasi baik.</li>
            <li>Bersihkan paralon dan bak secara berkala agar tidak berlumut.</li>
            <li>Periksa hama seperti kutu daun dan ulat, terutama di pagi hari.</li>
          </ul>
        </div>
        <div class="kartu">
          <h3>Tanda siap panen</h3>
          <ul>
            <li>Daun tampak rimbun, segar, dan seragam ukurannya.</li>
            <li>Roset sudah penuh sesuai standar ukuran kebun Anda.</li>
            <li>Panen di pagi hari agar daun tetap segar.</li>
            <li>Tanggal dari aplikasi hanya perkiraan. Tetap periksa tanaman secara langsung.</li>
          </ul>
        </div>
      </div>
    </section>

    <section class="blok" id="cara-kerja">
      <h2>Cara kerja aplikasi</h2>
      <ol class="langkah">
        <li><b>Daftar dan buat batch</b><span>Isi nama batch, tanggal tanam, dan jumlah paralon.</span></li>
        <li><b>Isi pengukuran harian</b><span>Suhu dan kelembapan sekali per batch, nutrisi dan pH untuk tiap paralon.</span></li>
        <li><b>Lihat perkiraan panen</b><span>Prediksi dihitung per paralon lalu dirata-ratakan untuk batch, lengkap dengan grafik.</span></li>
        <li><b>Catat panen nyata</b><span>Bandingkan prediksi dengan tanggal panen sebenarnya dan unduh data untuk melatih ulang model.</span></li>
      </ol>
      <div class="cta tengah">
        <?php if ($masuk): ?>
          <a class="btn besar" href="dashboard.php">Buka dashboard</a>
        <?php else: ?>
          <a class="btn besar" href="register.php">Buat akun</a>
        <?php endif; ?>
      </div>
    </section>

    <section class="blok faq" id="faq">
      <h2>Pertanyaan umum</h2>
      <details>
        <summary>Bagaimana perkiraan panen dihitung?</summary>
        <p>Aplikasi memakai model Random Forest dengan 300 pohon keputusan. Model menerima umur tanaman dan kondisi nutrisi, pH, suhu, serta kelembapan, lalu memperkirakan umur panen. Tanggal panen dihitung dari tanggal tanam ditambah umur panen tersebut.</p>
      </details>
      <details>
        <summary>Seberapa akurat hasilnya?</summary>
        <p>Pada pengujian internal, rata-rata selisih prediksi sekitar 0,8 hari untuk batch dari periode tanam yang sama dengan data latih dan sekitar 1,7 hari untuk batch yang ditanam kemudian. Untuk kebun atau periode tanam yang berbeda, selisihnya bisa lebih besar. Anggap hasilnya sebagai perkiraan dengan rentang sekitar ±2 hari. <a href="akurasi.php">Lihat rincian akurasi dan cara menghitungnya</a>.</p>
      </details>
      <details>
        <summary>Mengapa nutrisi dan pH dicatat per paralon?</summary>
        <p>Nilai nutrisi dan pH umumnya berbeda antarparalon, sedangkan suhu dan kelembapan udara umumnya sama dalam satu batch. Pencatatan ini sama dengan data yang dipakai untuk melatih model.</p>
      </details>
      <details>
        <summary>Apakah data saya aman?</summary>
        <p>Kata sandi disimpan dalam bentuk hash, setiap pengguna hanya dapat melihat batch miliknya, dan masukan divalidasi di sisi server.</p>
      </details>
    </section>
  </main>

  <footer class="kaki">
    <p>Prediksi dihasilkan model dari data penelitian dan bukan pengganti pengamatan langsung di kebun.</p>
  </footer>

  <script>
    // Menu aktif mengikuti posisi gulir, dan menu profil menutup saat klik di luar.
    (function() {
      var links = Array.prototype.slice.call(document.querySelectorAll('#nav-utama a[href^="#"]'));
      var peta = {};
      links.forEach(function(a) {
        peta[a.getAttribute('href').slice(1)] = a;
      });
      var ids = Object.keys(peta),
        mengunci = false,
        timer = null,
        menunggu = false;

      function aktifkan(id) {
        links.forEach(function(a) {
          var on = peta[id] === a;
          a.classList.toggle('aktif', on);
          if (on) a.setAttribute('aria-current', 'location');
          else a.removeAttribute('aria-current');
        });
      }

      function perbarui() {
        menunggu = false;
        if (mengunci) return;
        var aktif = null;
        ids.forEach(function(id) {
          var el = document.getElementById(id);
          if (el && el.getBoundingClientRect().top <= 90) aktif = id; // 90px = tinggi header + sedikit ruang
        });
        if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) aktif = ids[ids.length - 1];
        aktifkan(aktif);
      }

      function lepas() {
        mengunci = false;
        perbarui();
      }

      links.forEach(function(a) {
        a.addEventListener('click', function() {
          aktifkan(a.getAttribute('href').slice(1));
          mengunci = true;
          clearTimeout(timer);
          timer = setTimeout(lepas, 200); // tahan sampai gulir halus berhenti
        });
      });
      window.addEventListener('scroll', function() {
        if (mengunci) {
          clearTimeout(timer);
          timer = setTimeout(lepas, 200);
          return;
        }
        if (!menunggu) {
          menunggu = true;
          requestAnimationFrame(perbarui);
        }
      }, {
        passive: true
      });
      window.addEventListener('resize', perbarui);
      perbarui();

      var menu = document.getElementById('menu-profil');
      if (menu) {
        document.addEventListener('click', function(e) {
          if (!menu.contains(e.target)) menu.removeAttribute('open');
        });
        document.addEventListener('keydown', function(e) {
          if (e.key === 'Escape') menu.removeAttribute('open');
        });
      }
    })();
  </script>
</body>

</html>