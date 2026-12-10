/* Hitung prediksi panen per paralon dari data harian, rata-ratakan per batch, tampilkan hasil + grafik, catat ke database. */
(function (root) {
  var HARI = 86400000;
  function ms(s) { var p = s.split('-'); return Date.UTC(+p[0], +p[1] - 1, +p[2]); }
  function rata(u, k, dari, sampai) { var s = 0; for (var i = dari; i <= sampai; i++) s += u[i][k]; return s / (sampai - dari + 1); }

  // Satu paralon = satu deret waktu. 13 fitur persis seperti saat training:
  // umur, 4 nilai hari ini, 4 rata-rata sejak tanam, 4 rata-rata 3 pengukuran terakhir.
  function hitungSemua(data, model, predictForest) {
    var u = data.ukur, hasil = [];
    for (var i = 0; i < u.length; i++) {
      var umur = Math.round((ms(u[i].tanggal) - ms(data.tanam)) / HARI), a = Math.max(0, i - 2);
      var x = [umur, u[i].ppm, u[i].ph, u[i].suhu, u[i].rh,
               rata(u, 'ppm', 0, i), rata(u, 'ph', 0, i), rata(u, 'suhu', 0, i), rata(u, 'rh', 0, i),
               rata(u, 'ppm', a, i), rata(u, 'ph', a, i), rata(u, 'suhu', a, i), rata(u, 'rh', a, i)];
      var total = predictForest(model, x);
      hasil.push({ tanggal: u[i].tanggal, umur: umur, total: total, panen: ms(data.tanam) + Math.round(total) * HARI });
    }
    return hasil;
  }

  // data.paralon = { "1": [{tanggal,ppm,ph,suhu,rh}, ...], "2": [...] }
  // Prediksi batch pada suatu tanggal = rata-rata prediksi paralon yang diukur pada tanggal itu.
  function hitungBatch(data, model, predictForest) {
    var per = {}, tgl = {};
    Object.keys(data.paralon).forEach(function (p) {
      var h = hitungSemua({ tanam: data.tanam, ukur: data.paralon[p] }, model, predictForest);
      per[p] = h;
      h.forEach(function (r) { (tgl[r.tanggal] = tgl[r.tanggal] || []).push(r.total); });
    });
    var harian = Object.keys(tgl).sort().map(function (t) {
      var a = tgl[t], s = 0; a.forEach(function (v) { s += v; });
      return { tanggal: t, umur: Math.round((ms(t) - ms(data.tanam)) / HARI), total: s / a.length,
               n: a.length, min: Math.min.apply(null, a), max: Math.max.apply(null, a) };
    });
    return { perParalon: per, harian: harian };
  }

  if (typeof module !== 'undefined') { module.exports = { hitungSemua: hitungSemua, hitungBatch: hitungBatch }; return; }
  if (!root.DATA) return;

  var D = root.DATA, $ = function (id) { return document.getElementById(id); };
  function fmt(t, o) { return new Intl.DateTimeFormat('id-ID', Object.assign({ timeZone: 'UTC' }, o)).format(new Date(t)); }
  var kunci = Object.keys(D.paralon).sort(function (a, b) { return a - b; });

  if (kunci.length) {
    var R = hitungBatch(D, MODEL, predictForest), h = R.harian, last = h[h.length - 1];
    var panen = ms(D.tanam) + Math.round(last.total) * HARI, now = new Date();
    var hariIni = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());
    var sisa = Math.round((panen - hariIni) / HARI), total = Math.round(last.total);
    var teks = '<div class="big">' + fmt(panen, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) + '</div>' +
      '<p>' + (sisa > 0 ? 'Sekitar <b>' + sisa + ' hari lagi</b> dari hari ini.' : sisa === 0 ? '<b>Hari ini</b> perkiraan hari panen.' :
      'Perkiraan ini <b>sudah lewat ' + (-sisa) + ' hari</b>. Periksa tanaman.') + '</p>' +
      '<p class="muted small">Rata-rata dari ' + last.n + ' paralon pada pengukuran ' + fmt(ms(last.tanggal), { day: 'numeric', month: 'long' }) +
      '. Umur panen perkiraan ' + total + ' hari (antarparalon ' + Math.round(last.min) + '–' + Math.round(last.max) + ' hari). Rentang wajar sekitar ±2 hari.</p>';
    if (last.umur < 16 || last.umur > 54) teks += '<p class="flash err">Umur ' + last.umur + ' hari di luar data latih (16–54 hari), hasil kurang bisa diandalkan.</p>';
    $('hasil').innerHTML = teks;

    var baris = kunci.map(function (p) {
      var s = R.perParalon[p], r = s[s.length - 1];
      return '<tr><td>' + p + '</td><td>' + fmt(ms(r.tanggal), { day: 'numeric', month: 'short' }) + '</td><td>' + r.umur + '</td><td>' +
             Math.round(r.total) + ' hari</td><td>' + fmt(r.panen, { day: 'numeric', month: 'long', year: 'numeric' }) + '</td></tr>';
    }).join('');
    $('per-paralon').innerHTML = '<div class="scroll"><table><tr><th>Paralon</th><th>Pengukuran terakhir</th><th>Umur</th><th>Perkiraan umur panen</th><th>Perkiraan tanggal panen</th></tr>' + baris + '</table></div>';

    // catat prediksi batch ke database bila belum ada untuk tanggal pengukuran terakhir
    if (D.tersimpan.indexOf(last.tanggal) < 0) {
      var gagal = function () {
        $('hasil').insertAdjacentHTML('beforeend', '<p class="flash err">Perkiraan ini belum tersimpan ke riwayat prediksi. Muat ulang halaman untuk mencoba lagi.</p>');
      };
      fetch('simpan_prediksi.php', { method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ csrf: D.csrf, batch_id: D.batch_id, tanggal_ukur: last.tanggal,
                                    prediksi_umur_panen: last.total.toFixed(2) }) })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j || j.ok !== true) gagal(); }); })
        .catch(gagal);
    }

    if (typeof Chart !== 'undefined' && h.length > 1) {
      var lab = h.map(function (r) { return r.tanggal.slice(5); }), idx = {};
      h.forEach(function (r, i) { idx[r.tanggal] = i; });
      var warna = ['#2b6f8f', '#2f7d4f', '#c0612b', '#7a5aa6', '#b0394f', '#4d7c8a', '#8a7a2b', '#555555'];
      var garis = function (id, judul, ds) { var el = $(id); if (!el) return;
        new Chart(el, { type: 'line', data: { labels: lab, datasets: ds }, options: { plugins: { legend: { display: true }, title: { display: true, text: judul } }, scales: { x: { ticks: { maxTicksLimit: 8 } } } } }); };
      var perPar = function (k) { return kunci.map(function (p, j) {
        var arr = lab.map(function () { return null; });
        D.paralon[p].forEach(function (r) { if (idx[r.tanggal] !== undefined) arr[idx[r.tanggal]] = r[k]; });
        return { label: 'Paralon ' + p, data: arr, borderColor: warna[j % warna.length], backgroundColor: warna[j % warna.length], tension: .25, pointRadius: 1.5, spanGaps: true }; }); };
      var udara = function (k, nama, w) { var arr = lab.map(function () { return null; });
        kunci.forEach(function (p) { D.paralon[p].forEach(function (r) { if (idx[r.tanggal] !== undefined && arr[idx[r.tanggal]] === null) arr[idx[r.tanggal]] = r[k]; }); });
        return [{ label: nama, data: arr, borderColor: w, backgroundColor: w, tension: .25, pointRadius: 2, spanGaps: true }]; };
      garis('c-ppm', 'Nutrisi (ppm) per paralon', perPar('ppm'));
      garis('c-ph', 'pH air per paralon', perPar('ph'));
      garis('c-suhu', 'Suhu udara (°C)', udara('suhu', 'Suhu udara', '#c0612b'));
      garis('c-rh', 'Kelembapan udara (%)', udara('rh', 'Kelembapan udara', '#7a5aa6'));
      garis('c-pred', 'Perkiraan umur panen (hari): rata-rata, terendah, tertinggi antarparalon', [
        { label: 'Rata-rata', data: h.map(function (r) { return +r.total.toFixed(1); }), borderColor: '#1f5c3a', backgroundColor: '#1f5c3a', tension: .25, pointRadius: 2 },
        { label: 'Terendah', data: h.map(function (r) { return +r.min.toFixed(1); }), borderColor: '#9db0a3', borderDash: [4, 4], pointRadius: 0 },
        { label: 'Tertinggi', data: h.map(function (r) { return +r.max.toFixed(1); }), borderColor: '#9db0a3', borderDash: [4, 4], pointRadius: 0 }]);
    }
  }
})(typeof window !== 'undefined' ? window : this);
