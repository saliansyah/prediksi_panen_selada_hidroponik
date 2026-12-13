/* Kalender panen dan ringkasan Dashboard.
   Prediksi tiap batch aktif dihitung langsung di peramban (model.js + app.js) dari data pengukuran,
   sehingga selalu sama dengan halaman batch. Prediksi tersimpan di database dipakai sebagai cadangan. */
(function () {
  var D = window.DASH;
  if (!D) return;

  var HARI = 86400000;
  var WARNA = [
    "#2b6f8f",
    "#2f7d4f",
    "#c0612b",
    "#7a5aa6",
    "#b0394f",
    "#4d7c8a",
    "#8a7a2b",
    "#555555",
  ];
  var NAMA_HARI = ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"];
  var TAMPILKAN_SUDAH_PANEN = true; // false = kalender hanya menampilkan perkiraan panen batch yang masih berjalan

  function $(id) {
    return document.getElementById(id);
  }
  function ms(s) {
    var p = s.split("-");
    return Date.UTC(+p[0], +p[1] - 1, +p[2]);
  }
  function iso(t) {
    return new Date(t).toISOString().slice(0, 10);
  }
  function fmt(t, o) {
    return new Intl.DateTimeFormat(
      "id-ID",
      Object.assign({ timeZone: "UTC" }, o),
    ).format(new Date(t));
  }
  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return {
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;",
      }[c];
    });
  }

  var now = new Date();
  var hariIniMs = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());

  // 1. Prediksi tiap batch yang masih berjalan
  var perluSimpan = [];
  D.batches.forEach(function (b, i) {
    b.warna = WARNA[i % WARNA.length];
    b.pred = null;
    if (b.panen) return;
    var adaData = b.paralon && Object.keys(b.paralon).length > 0;
    if (
      adaData &&
      window.Prediksi &&
      typeof MODEL !== "undefined" &&
      typeof predictForest === "function"
    ) {
      try {
        var R = window.Prediksi.hitungBatch(
          { tanam: b.tanam, paralon: b.paralon },
          MODEL,
          predictForest,
        );
        var last = R.harian[R.harian.length - 1];
        b.pred = {
          total: last.total,
          panenMs: ms(b.tanam) + Math.round(last.total) * HARI,
          ukur: last.tanggal,
          n: last.n,
          min: last.min,
          max: last.max,
          sumber: "model",
        };
        if (b.tersimpan_ukur !== last.tanggal)
          perluSimpan.push({ b: b, last: last });
      } catch (e) {
        b.pred = null;
      }
    }
    if (!b.pred && b.tersimpan_panen) {
      b.pred = {
        total: null,
        panenMs: ms(b.tersimpan_panen),
        ukur: b.tersimpan_ukur,
        n: null,
        sumber: "tersimpan",
      };
    }
  });

  // 2. Kejadian per tanggal
  var kejadian = {};
  function tambah(tgl, e) {
    (kejadian[tgl] = kejadian[tgl] || []).push(e);
  }
  D.batches.forEach(function (b) {
    if (b.panen) {
      if (TAMPILKAN_SUDAH_PANEN) tambah(b.panen, { b: b, jenis: "selesai" });
    } else if (b.pred) tambah(iso(b.pred.panenMs), { b: b, jenis: "prediksi" });
  });

  // 3. Ringkasan: estimasi panen terdekat
  var aktifBerprediksi = D.batches.filter(function (b) {
    return !b.panen && b.pred;
  });
  var akanDatang = aktifBerprediksi
    .filter(function (b) {
      return b.pred.panenMs >= hariIniMs;
    })
    .sort(function (a, b) {
      return a.pred.panenMs - b.pred.panenMs;
    });
  var elTgl = $("ringkas-tgl"),
    elKet = $("ringkas-ket");
  if (elTgl && elKet) {
    if (akanDatang.length) {
      var t = akanDatang[0],
        sisa = Math.round((t.pred.panenMs - hariIniMs) / HARI);
      elTgl.textContent = fmt(t.pred.panenMs, {
        day: "numeric",
        month: "short",
        year: "numeric",
      });
      elKet.textContent =
        t.nama + " · " + (sisa === 0 ? "hari ini" : sisa + " hari lagi");
    } else if (aktifBerprediksi.length) {
      var l = aktifBerprediksi.sort(function (a, b) {
        return b.pred.panenMs - a.pred.panenMs;
      })[0];
      elTgl.textContent = fmt(l.pred.panenMs, {
        day: "numeric",
        month: "short",
        year: "numeric",
      });
      elKet.textContent =
        l.nama +
        " · perkiraan sudah lewat " +
        Math.round((hariIniMs - l.pred.panenMs) / HARI) +
        " hari, periksa tanaman";
    } else {
      elTgl.textContent = "–";
      elKet.textContent = "Belum ada prediksi";
    }
  }

  // 4. Legenda
  var leg = $("kal-legenda");
  if (leg)
    leg.innerHTML = D.batches
      .map(function (b) {
        return (
          '<span style="--c:' +
          b.warna +
          '">' +
          esc(b.nama) +
          (b.panen ? " (sudah panen)" : "") +
          "</span>"
        );
      })
      .join("");

  // 5. Kalender
  var acuan = akanDatang.length ? akanDatang[0].pred.panenMs : hariIniMs;
  var d0 = new Date(acuan);
  var tahun = d0.getUTCFullYear(),
    bulan = d0.getUTCMonth();
  var dipilih = akanDatang.length ? iso(acuan) : null;

  function render() {
    var pertama = Date.UTC(tahun, bulan, 1);
    var offset = (new Date(pertama).getUTCDay() + 6) % 7; // Senin = kolom pertama
    var jumlahHari = new Date(Date.UTC(tahun, bulan + 1, 0)).getUTCDate();
    var mulai = pertama - offset * HARI;
    var total = Math.ceil((offset + jumlahHari) / 7) * 7;
    var h = NAMA_HARI.map(function (n) {
      return '<div class="kal-hari">' + n + "</div>";
    }).join("");
    for (var i = 0; i < total; i++) {
      var t = mulai + i * HARI,
        ds = iso(t),
        tg = new Date(t);
      var ev = kejadian[ds] || [];
      var cls =
        "kal-sel" +
        (tg.getUTCMonth() !== bulan ? " luar" : "") +
        (t === hariIniMs ? " hari-ini" : "") +
        (ds === dipilih ? " dipilih" : "");
      var chips = ev
        .slice(0, 2)
        .map(function (e) {
          return (
            '<span class="kal-chip' +
            (e.jenis === "selesai" ? " selesai" : "") +
            '" style="--c:' +
            e.b.warna +
            '">' +
            esc(e.b.nama) +
            "</span>"
          );
        })
        .join("");
      var lagi =
        ev.length > 2
          ? '<span class="kal-lagi">+' + (ev.length - 2) + " lagi</span>"
          : "";
      var label =
        fmt(t, { day: "numeric", month: "long", year: "numeric" }) +
        (ev.length ? ", " + ev.length + " jadwal panen" : "");
      h +=
        '<button type="button" class="' +
        cls +
        '" data-tgl="' +
        ds +
        '" aria-label="' +
        esc(label) +
        '"><span class="kal-no">' +
        tg.getUTCDate() +
        '</span><span class="kal-chips">' +
        chips +
        "</span>" +
        lagi +
        "</button>";
    }
    $("kal-grid").innerHTML = h;
    $("kal-judul").textContent = fmt(pertama, {
      month: "long",
      year: "numeric",
    });
  }

  function detail(ds) {
    dipilih = ds;
    var t = ms(ds),
      ev = kejadian[ds] || [];
    var h =
      '<h3 class="sub">' +
      fmt(t, {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
      }) +
      "</h3>";
    ev.forEach(function (e) {
      var b = e.b,
        tn =
          b.tanaman > 0 ? b.tanaman + " tanaman" : "jumlah tanaman belum diisi";
      h +=
        '<div class="kal-item" style="--c:' +
        b.warna +
        '"><b><a href="batch.php?id=' +
        b.id +
        '">' +
        esc(b.nama) +
        "</a></b>";
      if (e.jenis === "selesai") {
        h += "<p>Sudah dipanen pada tanggal ini · " + tn + ".</p>";
      } else {
        var umur = Math.round((hariIniMs - ms(b.tanam)) / HARI),
          sisa = Math.round((b.pred.panenMs - hariIniMs) / HARI);
        var teksSisa =
          sisa > 0
            ? sisa + " hari lagi dari hari ini"
            : sisa === 0
              ? "hari ini"
              : "sudah lewat " + -sisa + " hari, periksa tanaman";
        h += "<p>Perkiraan panen · " + teksSisa + " · " + tn + ".</p>";
        h +=
          '<p class="muted">Umur sekarang ' +
          umur +
          " hari" +
          (b.pred.total !== null
            ? " · perkiraan umur panen " +
              Math.round(b.pred.total) +
              " hari (antarparalon " +
              Math.round(b.pred.min) +
              "–" +
              Math.round(b.pred.max) +
              " hari)"
            : "") +
          (b.pred.ukur
            ? " · berdasarkan pengukuran " +
              fmt(ms(b.pred.ukur), { day: "numeric", month: "short" })
            : "") +
          (b.pred.sumber === "tersimpan" ? " (prediksi tersimpan)" : "") +
          ".</p>";
      }
      h += "</div>";
    });
    var cat = [];
    D.batches.forEach(function (b) {
      var c = D.catatan && D.catatan[b.id] && D.catatan[b.id][ds];
      if (c) cat.push("<b>" + esc(b.nama) + ":</b> " + esc(c));
    });
    if (cat.length)
      h +=
        '<p class="kal-catatan"><b>Catatan pengukuran tanggal ini</b><br>' +
        cat.join("<br>") +
        "</p>";
    if (!ev.length && !cat.length)
      h +=
        '<p class="muted">Tidak ada jadwal panen atau catatan pada tanggal ini.</p>';
    if (
      ev.some(function (e) {
        return e.jenis === "prediksi";
      })
    )
      h +=
        '<p class="muted small">Tanggal di atas adalah perkiraan model, bukan kepastian waktu panen.</p>';
    $("kal-detail").innerHTML = h;
    render();
  }

  $("kal-grid").addEventListener("click", function (ev) {
    var el = ev.target.closest ? ev.target.closest("button[data-tgl]") : null;
    if (!el) return;
    var ds = el.getAttribute("data-tgl"),
      d = new Date(ms(ds));
    tahun = d.getUTCFullYear();
    bulan = d.getUTCMonth(); // klik tanggal di bulan lain memindahkan tampilan
    detail(ds);
    var tombol = document.querySelector(
      '#kal-grid button[data-tgl="' + ds + '"]',
    );
    if (tombol) tombol.focus();
  });
  function geser(n) {
    bulan += n;
    if (bulan < 0) {
      bulan = 11;
      tahun--;
    }
    if (bulan > 11) {
      bulan = 0;
      tahun++;
    }
    render();
  }
  $("kal-prev").addEventListener("click", function () {
    geser(-1);
  });
  $("kal-next").addEventListener("click", function () {
    geser(1);
  });
  $("kal-today").addEventListener("click", function () {
    var d = new Date(hariIniMs);
    tahun = d.getUTCFullYear();
    bulan = d.getUTCMonth();
    detail(iso(hariIniMs));
  });

  render();
  if (dipilih) detail(dipilih);
  else
    $("kal-detail").innerHTML =
      '<p class="muted">Pilih sebuah tanggal untuk melihat detail jadwal panen.</p>';

  // 6. Perbarui prediksi tersimpan yang sudah tertinggal dari pengukuran terakhir (agar Data Batch dan Riwayat Prediksi ikut mutakhir)
  (function simpan(i) {
    if (i >= perluSimpan.length) return;
    var x = perluSimpan[i];
    fetch("simpan_prediksi.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams({
        csrf: D.csrf,
        batch_id: x.b.id,
        tanggal_ukur: x.last.tanggal,
        prediksi_umur_panen: x.last.total.toFixed(2),
      }),
    })
      .catch(function () {})
      .then(function () {
        simpan(i + 1);
      });
  })(0);
})();
