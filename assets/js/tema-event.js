/* Tema event NERO: dekorasi per event + tombol pemilih tema. */
(function () {
  var html = document.documentElement;
  var event = html.getAttribute("data-event");
  var wrap = document.getElementById("tema-dekor");
  var idMask = 0;

  /* ---------- Pemilih tema (cookie dibaca server, jadi tidak ada kedipan) ---------- */
  var pill = document.getElementById("temaPill");
  var menu = document.getElementById("temaMenu");
  if (pill && menu) {
    pill.addEventListener("click", function (e) {
      e.stopPropagation();
      var buka = menu.hasAttribute("hidden");
      if (buka) { menu.removeAttribute("hidden"); } else { menu.setAttribute("hidden", ""); }
      pill.setAttribute("aria-expanded", buka ? "true" : "false");
    });
    document.addEventListener("click", function (e) {
      if (!menu.contains(e.target)) { menu.setAttribute("hidden", ""); pill.setAttribute("aria-expanded", "false"); }
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && !menu.hasAttribute("hidden")) {
        menu.setAttribute("hidden", "");
        pill.setAttribute("aria-expanded", "false");
        pill.focus();
      }
    });
    menu.addEventListener("click", function (e) {
      var tombol = e.target.closest("button[data-tema]");
      if (!tombol) return;
      document.cookie = "nero_tema=" + encodeURIComponent(tombol.getAttribute("data-tema"))
        + "; path=/; max-age=31536000; SameSite=Lax";
      window.location.reload();
    });
  }

  if (!event) return;
  var halamanLogin = document.body.classList.contains("login-body");
  if (wrap) wrap.setAttribute("data-halaman", halamanLogin ? "login" : "app");

  var lebar = window.innerWidth || 1200;
  var kecil = lebar < 768;

  function rand(a, b) { return a + Math.random() * (b - a); }
  function pilih(arr) { return arr[Math.floor(Math.random() * arr.length)]; }
  function tambah(el) { if (wrap) wrap.appendChild(el); return el; }
  function buat(tag, kelas, css, teks) {
    var el = document.createElement(tag);
    if (kelas) el.className = kelas;
    if (css) el.style.cssText = css;
    if (teks) el.textContent = teks;
    return el;
  }

  /* ---------- Partikel ---------- */
  function jatuh(jumlah, bangun) {
    for (var i = 0; i < jumlah; i++) {
      var el = bangun(i);
      el.classList.add("dk-partikel");
      el.style.left = rand(0, 100) + "vw";
      el.style.animationDuration = rand(7, 16) + "s";
      el.style.animationDelay = "-" + rand(0, 16) + "s";
      el.style.setProperty("--dx", rand(-60, 60) + "px");
      tambah(el);
    }
  }
  function salju() {
    var n = kecil ? 16 : 34;
    jatuh(n, function () {
      var el = buat("span", "dk-salju", "font-size:" + rand(10, 22) + "px;opacity:" + rand(0.55, 1), pilih(["❄", "❅", "❆", "•"]));
      return el;
    });
  }
  function confetti(warna) {
    var n = kecil ? 18 : 40;
    jatuh(n, function () {
      var el = buat("span", "dk-confetti", "width:" + rand(5, 9) + "px;height:" + rand(8, 14) + "px;background:" + pilih(warna));
      el.style.setProperty("--rot", rand(360, 1080) + "deg");
      return el;
    });
  }
  function bintang(jumlah) {
    var n = kecil ? Math.round(jumlah / 2) : jumlah;
    for (var i = 0; i < n; i++) {
      var el = buat("span", "dk-bintang", "left:" + rand(1, 99) + "vw;top:" + rand(8, 90) + "vh;font-size:" + rand(8, 18) + "px;animation-duration:" + rand(1.4, 3.6) + "s;animation-delay:-" + rand(0, 3) + "s", pilih(["✦", "✧", "★"]));
      tambah(el);
    }
  }

  /* ---------- SVG ---------- */
  var SVG = {
    bauble: function (warna) {
      return '<svg viewBox="0 0 40 78" width="40" height="78"><line x1="20" y1="0" x2="20" y2="24" stroke="#d6c9a8" stroke-width="1.5"/>'
        + '<rect x="15" y="22" width="10" height="7" rx="1.5" fill="#f4c430"/><circle cx="20" cy="52" r="20" fill="' + warna + '"/>'
        + '<path d="M9 46a13 13 0 0 1 9-10" stroke="rgba(255,255,255,.7)" stroke-width="3" fill="none" stroke-linecap="round"/>'
        + '<path d="M6 54h28" stroke="rgba(255,255,255,.35)" stroke-width="2"/></svg>';
    },
    lentera: function () {
      return '<svg viewBox="0 0 54 100" width="54" height="100"><line x1="27" y1="0" x2="27" y2="14" stroke="#f4c430" stroke-width="2"/>'
        + '<rect x="15" y="12" width="24" height="7" rx="2" fill="#d4a017"/><ellipse cx="27" cy="46" rx="24" ry="28" fill="#d90429"/>'
        + '<ellipse cx="27" cy="46" rx="11" ry="28" fill="#a3031f" opacity=".7"/><ellipse cx="27" cy="46" rx="24" ry="28" fill="none" stroke="#f4c430" stroke-width="1.2"/>'
        + '<rect x="15" y="72" width="24" height="7" rx="2" fill="#d4a017"/><line x1="27" y1="79" x2="27" y2="98" stroke="#f4c430" stroke-width="2"/>'
        + '<circle cx="27" cy="98" r="2.5" fill="#f4c430"/><text x="27" y="53" text-anchor="middle" font-size="22" fill="#fcd34d" font-family="serif">福</text></svg>';
    },
    fanous: function () {
      return '<svg viewBox="0 0 50 110" width="50" height="110"><line x1="25" y1="0" x2="25" y2="12" stroke="#fbbf24" stroke-width="2"/>'
        + '<path d="M25 10c10 7 14 15 14 25H11c0-10 4-18 14-25z" fill="#fbbf24"/><rect x="11" y="35" width="28" height="42" rx="3" fill="#f59e0b"/>'
        + '<rect x="16" y="40" width="18" height="32" rx="9" fill="#fde68a"/><path d="M25 44v24M20 56h10" stroke="#f59e0b" stroke-width="1.5"/>'
        + '<path d="M9 77h32l-5 10H14z" fill="#fbbf24"/><line x1="25" y1="87" x2="25" y2="106" stroke="#fbbf24" stroke-width="2"/><circle cx="25" cy="107" r="2.5" fill="#fbbf24"/></svg>';
    },
    ketupat: function () {
      return '<svg viewBox="0 0 54 110" width="54" height="110"><line x1="27" y1="0" x2="27" y2="12" stroke="#a16207" stroke-width="2"/>'
        + '<polygon points="27,12 52,38 27,64 2,38" fill="#4ade80"/><polygon points="27,12 52,38 27,64 2,38" fill="none" stroke="#166534" stroke-width="1.5"/>'
        + '<path d="M14.5 25l25 26M39.5 25l-25 26M27 12v52M2 38h50" stroke="#166534" stroke-width="1.2" fill="none"/>'
        + '<path d="M22 64v34M27 64v40M32 64v34" stroke="#fbbf24" stroke-width="2.2" stroke-linecap="round"/></svg>';
    },
    sabit: function (ukuran, warna) {
      var id = "dkm" + (++idMask);
      return '<svg viewBox="0 0 60 60" width="' + ukuran + '" height="' + ukuran + '"><defs><mask id="' + id + '"><rect width="60" height="60" fill="#fff"/>'
        + '<circle cx="40" cy="25" r="20" fill="#000"/></mask></defs><circle cx="27" cy="31" r="24" fill="' + warna + '" mask="url(#' + id + ')"/></svg>';
    },
    pohon: function () {
      return '<svg viewBox="0 0 120 170" width="120" height="170"><polygon points="60,10 90,56 30,56" fill="#1f7a3a"/>'
        + '<polygon points="60,36 98,92 22,92" fill="#23893f"/><polygon points="60,66 108,130 12,130" fill="#2a9d49"/>'
        + '<rect x="51" y="130" width="18" height="22" fill="#6b3f1d"/>'
        + '<polygon points="60,0 64,10 75,10 66,17 70,28 60,21 50,28 54,17 45,10 56,10" fill="#ffd54a"/>'
        + '<circle cx="50" cy="48" r="4" fill="#ef4444"/><circle cx="68" cy="76" r="4.5" fill="#f4c430"/><circle cx="42" cy="104" r="5" fill="#60a5fa"/>'
        + '<circle cx="80" cy="112" r="5" fill="#ef4444"/><circle cx="58" cy="96" r="4" fill="#fff"/>'
        + '<rect x="92" y="142" width="22" height="18" fill="#ef4444"/><rect x="101" y="142" width="4" height="18" fill="#fde68a"/>'
        + '<path d="M0 160c20-8 40-8 60 0s40 8 60 0v10H0z" fill="#f1f5f9"/></svg>';
    },
    manusiaSalju: function () {
      return '<svg viewBox="0 0 90 150" width="90" height="150"><circle cx="45" cy="108" r="34" fill="#f8fafc"/><circle cx="45" cy="62" r="25" fill="#f8fafc"/>'
        + '<circle cx="45" cy="28" r="17" fill="#f8fafc"/><rect x="31" y="6" width="28" height="9" fill="#1f2937"/><rect x="25" y="14" width="40" height="5" rx="2" fill="#1f2937"/>'
        + '<circle cx="40" cy="26" r="1.8" fill="#111"/><circle cx="50" cy="26" r="1.8" fill="#111"/><polygon points="45,30 58,33 45,35" fill="#f97316"/>'
        + '<circle cx="45" cy="58" r="2.4" fill="#1f2937"/><circle cx="45" cy="70" r="2.4" fill="#1f2937"/><circle cx="45" cy="104" r="2.6" fill="#1f2937"/>'
        + '<path d="M30 46q15 10 30 0" stroke="#dc2626" stroke-width="6" fill="none" stroke-linecap="round"/></svg>';
    },
    masjid: function (warna) {
      return '<svg viewBox="0 0 260 130" width="260" height="130" fill="' + warna + '"><rect x="30" y="66" width="200" height="64"/>'
        + '<path d="M80 66a50 50 0 0 1 100 0z"/><rect x="127" y="4" width="6" height="18"/><circle cx="130" cy="20" r="5"/>'
        + '<rect x="6" y="20" width="14" height="110"/><polygon points="13,2 22,22 4,22"/><rect x="240" y="30" width="14" height="100"/><polygon points="247,12 256,32 238,32"/>'
        + '<path d="M44 66a16 16 0 0 1 32 0z"/><path d="M184 66a16 16 0 0 1 32 0z"/></svg>';
    }
  };

  function gantung(htmlSvg, kiriPersen, jedaAyun, opsi) {
    var el = buat("div", "dk-gantung" + (opsi || ""), "left:" + kiriPersen + "%;animation-delay:-" + jedaAyun + "s");
    el.innerHTML = htmlSvg;
    return tambah(el);
  }
  function pojok(sisi, htmlSvg, lebarPx) {
    var el = buat("div", "dk-pojok " + sisi, "width:" + lebarPx + "px");
    el.innerHTML = htmlSvg;
    return tambah(el);
  }
  function benda(htmlSvg, css, kelas) {
    var el = buat("div", "dk-benda " + (kelas || ""), css);
    el.innerHTML = htmlSvg;
    return tambah(el);
  }

  function lampu() {
    var wadah = tambah(buat("div", "dk-lampu"));
    var warna = ["#ff4d4d", "#ffd23f", "#4dd2ff", "#5eea7a", "#ff7ad9"];
    var n = Math.ceil(lebar / 44);
    for (var i = 0; i < n; i++) {
      var w = warna[i % warna.length];
      var lamp = buat("span", "", "left:" + (i * (100 / n) + 1.2) + "%;top:" + (halamanLogin ? 5 + Math.abs(Math.sin(i * 0.9)) * 9 : 1 + Math.abs(Math.sin(i * 0.9)) * 5) + "px;animation-delay:-" + rand(0, 1.6) + "s");
      lamp.style.setProperty("--w", w);
      wadah.appendChild(lamp);
    }
  }

  /* ---------- Rangkaian dekorasi per event ---------- */
  var DEKOR = {
    natal: function () {
      salju();
      lampu();
      gantung(SVG.bauble("#dc2626"), 6, 0.5, " dk-sembunyi-hp");
      gantung(SVG.bauble("#16a34a"), 12, 2.4, " dk-sembunyi-hp");
      gantung(SVG.bauble("#f4c430"), 86, 1.2, " dk-sembunyi-hp");
      gantung(SVG.bauble("#dc2626"), 93, 3.1, " dk-sembunyi-hp");
      pojok("kiri", '<div style="display:flex;align-items:flex-end"><div style="width:38%">' + SVG.manusiaSalju() + '</div><div style="width:62%">' + SVG.pohon() + "</div></div>", 230);
      pojok("kanan", SVG.pohon(), 130);
    },
    tahunbaru: function () {
      confetti(["#fcd34d", "#e5e7eb", "#60a5fa", "#f472b6", "#a78bfa"]);
      bintang(18);
      tambah(buat("div", "dk-bendera dk-bendera-emas"));
    },
    imlek: function () {
      confetti(["#ffd700", "#fcd34d", "#ff6b6b", "#d90429"]);
      gantung(SVG.lentera(), 5, 0.4, "");
      gantung(SVG.lentera(), 13, 2.2, " dk-sembunyi-hp");
      gantung(SVG.lentera(), 87, 1.1, " dk-sembunyi-hp");
      gantung(SVG.lentera(), 94, 3, "");
      bintang(10);
    },
    ramadan: function () {
      bintang(36);
      benda(SVG.sabit(64, "#fbbf24"), "top:70px;right:9%;filter:drop-shadow(0 0 12px rgba(251,191,36,.7))", "dk-sembunyi-hp");
      gantung(SVG.fanous(), 6, 0.3, "");
      gantung(SVG.fanous(), 14, 2.1, " dk-sembunyi-hp");
      gantung(SVG.fanous(), 90, 1.4, "");
      pojok("kiri", SVG.masjid("rgba(0,0,0,.35)"), 300);
      pojok("kanan", SVG.masjid("rgba(0,0,0,.35)"), 300);
    },
    idulfitri: function () {
      bintang(24);
      confetti(["#fcd34d", "#4ade80", "#fef9c3"]);
      benda(SVG.sabit(58, "#fcd34d"), "top:64px;right:9%;filter:drop-shadow(0 0 12px rgba(252,211,77,.7))", "dk-sembunyi-hp");
      gantung(SVG.ketupat(), 6, 0.2, "");
      gantung(SVG.ketupat(), 13, 2.5, " dk-sembunyi-hp");
      gantung(SVG.ketupat(), 87, 1.3, " dk-sembunyi-hp");
      gantung(SVG.ketupat(), 94, 3.2, "");
      pojok("kiri", SVG.masjid("rgba(0,0,0,.3)"), 300);
      pojok("kanan", SVG.masjid("rgba(0,0,0,.3)"), 300);
    },
    iduladha: function () {
      bintang(24);
      benda(SVG.sabit(58, "#fbbf24"), "top:64px;right:9%;filter:drop-shadow(0 0 12px rgba(251,191,36,.7))", "dk-sembunyi-hp");
      gantung(SVG.fanous(), 7, 0.6, "");
      gantung(SVG.fanous(), 92, 1.7, "");
      pojok("kiri", SVG.masjid("rgba(0,0,0,.3)"), 300);
      pojok("kanan", SVG.masjid("rgba(0,0,0,.3)"), 300);
    },
    kemerdekaan: function () {
      confetti(["#d90429", "#ffffff", "#d90429", "#fecaca"]);
      tambah(buat("div", "dk-bendera dk-bendera-merah-putih"));
    }
  };

  /* ---------- Animasi latar kartu dashboard (hero & nilai persediaan) ----------
     Khusus di dalam kartu; sengaja berbeda jenis dari hiasan layar penuh di atas. */
  var kurangGerak = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function anim(el, nama, dur, fungsi, bolakBalik) {
    el.style.animationName = nama;
    el.style.animationDuration = dur + "s";
    el.style.animationTimingFunction = fungsi || "linear";
    el.style.animationIterationCount = "infinite";
    el.style.animationDelay = "-" + rand(0, dur) + "s";
    if (bolakBalik) el.style.animationDirection = "alternate";
    el.style.setProperty("--dx", rand(-40, 40) + "px");
    el.style.setProperty("--rot", "0deg");
  }
  function jumlahDari(w, h, luas, min, max) {
    return Math.max(min, Math.min(max, Math.round(w * h / luas)));
  }
  function kotak(box, kelas, css, isi) {
    var el = buat("div", kelas, css);
    if (isi) el.innerHTML = isi;
    box.appendChild(el);
    return el;
  }

  var SVGK = {
    kereta: function (lebar) {
      return '<svg viewBox="0 0 170 60" width="' + lebar + '">'
        + '<g fill="none" stroke="#fcd34d" stroke-width="1.5"><path d="M64 30 Q80 22 96 30"/><path d="M64 36 Q82 40 100 34"/></g>'
        + '<path d="M6 30Q4 22 14 22H56Q66 22 64 30L58 42H12Q6 42 6 34z" fill="#dc2626"/>'
        + '<path d="M4 48Q34 56 68 44" stroke="#fcd34d" stroke-width="3" fill="none" stroke-linecap="round"/>'
        + '<rect x="20" y="40" width="3" height="8" fill="#fcd34d"/><rect x="48" y="40" width="3" height="8" fill="#fcd34d"/>'
        + '<circle cx="34" cy="16" r="7" fill="#fde2c4"/><path d="M27 14Q34 0 42 14z" fill="#dc2626"/><circle cx="43" cy="8" r="2.6" fill="#fff"/>'
        + '<rect x="26" y="13" width="16" height="3" fill="#fff"/><rect x="26" y="21" width="16" height="10" rx="4" fill="#dc2626"/>'
        + '<g fill="#f1f5f9"><ellipse cx="110" cy="32" rx="14" ry="8"/><path d="M120 28L130 14L135 17L126 33z"/><circle cx="134" cy="13" r="5.5"/></g>'
        + '<g stroke="#f1f5f9" stroke-width="3" stroke-linecap="round" fill="none"><path d="M100 38l-6 12M107 40l-3 13M115 40l3 13M122 37l7 11"/></g>'
        + '<g stroke="#e2e8f0" stroke-width="2" fill="none"><path d="M135 8l2-7M137 9l6-4M133 8l-3-6"/></g>'
        + '<circle cx="139" cy="14" r="2.3" fill="#ef4444"/></svg>';
    },
    bukit: function () {
      return '<svg viewBox="0 0 400 60" preserveAspectRatio="none">'
        + '<path d="M0 40Q60 14 130 34T260 30T400 36V60H0z" fill="rgba(255,255,255,.5)"/>'
        + '<g fill="#14532d" opacity=".75"><path d="M40 42l8-24 8 24zM52 42l6-17 6 17zM300 40l8-24 8 24zM314 40l6-17 6 17z"/></g>'
        + '<path d="M0 50Q80 30 170 46T330 44T400 48V60H0z" fill="rgba(255,255,255,.88)"/></svg>';
    },
    koi: function (lebar, warna) {
      return '<svg viewBox="0 0 120 50" width="' + lebar + '">'
        + '<g class="ekor"><path d="M28 25Q10 8 2 14Q10 25 2 36Q10 42 28 25z" fill="' + warna + '"/></g>'
        + '<ellipse cx="64" cy="25" rx="36" ry="14" fill="#fff7ed"/>'
        + '<path d="M44 14Q58 7 72 14Q60 21 44 14z" fill="' + warna + '"/><ellipse cx="72" cy="30" rx="14" ry="7" fill="#ef4444" opacity=".85"/>'
        + '<path d="M60 36Q66 47 78 43Q73 36 67 34z" fill="#fdba74"/><path d="M62 12Q72 1 82 8Q76 14 67 14z" fill="#fdba74"/>'
        + '<circle cx="92" cy="21" r="2.3" fill="#111"/></svg>';
    },
    pola: function () {
      return '<svg viewBox="0 0 200 200"><g fill="none" stroke="currentColor" stroke-width="1.2">'
        + '<rect x="40" y="40" width="120" height="120"/><rect x="40" y="40" width="120" height="120" transform="rotate(45 100 100)"/>'
        + '<circle cx="100" cy="100" r="62"/><circle cx="100" cy="100" r="31"/><circle cx="100" cy="100" r="92"/>'
        + '<path d="M100 8v184M8 100h184"/></g></svg>';
    },
    masjid: function () {
      var jendela = [[82, 52], [98, 58], [140, 60], [158, 60], [214, 52], [236, 52], [258, 52], [222, 60], [248, 60],
        [292, 50], [312, 50], [326, 58], [352, 52], [374, 52], [396, 52], [440, 60], [470, 60], [500, 54], [520, 58]];
      var s = '<svg viewBox="0 0 600 70" preserveAspectRatio="xMidYMax slice">'
        + '<path d="M0 70V56H70V48Q90 34 110 48V56H170V50H180L186 24L192 50H202V36Q230 6 258 36V50H282V40Q300 20 318 40V50H340V36Q368 6 396 36V50H406L412 24L418 50H430V56H490V48Q510 34 530 48V56H600V70Z" fill="rgba(12,10,46,.6)"/>';
      for (var i = 0; i < jendela.length; i++) {
        s += '<rect class="ka-jendela" x="' + jendela[i][0] + '" y="' + jendela[i][1] + '" width="4" height="7" rx="2" fill="#fde68a" style="animation-duration:' + rand(1.6, 4).toFixed(1) + 's;animation-delay:-' + rand(0, 3).toFixed(1) + 's"/>';
      }
      return s + '</svg>';
    },
    mandala: function () {
      var s = '<svg viewBox="0 0 200 200"><g fill="none" stroke="currentColor" stroke-width="1.2">';
      for (var i = 0; i < 16; i++) s += '<ellipse cx="100" cy="44" rx="9" ry="30" transform="rotate(' + (i * 22.5) + ' 100 100)"/>';
      for (var j = 0; j < 8; j++) s += '<path d="M100 100V6" transform="rotate(' + (j * 45) + ' 100 100)"/>';
      return s + '<circle cx="100" cy="100" r="22"/><circle cx="100" cy="100" r="74"/><circle cx="100" cy="100" r="94"/></g></svg>';
    },
    unta: function (jumlah, skala) {
      var lebar = 100 * jumlah * skala, tinggi = 64 * skala, g = "";
      for (var i = 0; i < jumlah; i++) {
        g += '<g transform="translate(' + (i * 100) + ' 0)" fill="rgba(60,30,10,.58)">'
          + '<ellipse cx="38" cy="36" rx="22" ry="10"/><circle cx="36" cy="24" r="9"/><path d="M54 32L64 12L70 15L62 38z"/>'
          + '<ellipse cx="74" cy="12" rx="9" ry="4.6" transform="rotate(-12 74 12)"/>'
          + '<rect x="20" y="40" width="4.5" height="22" rx="2"/><rect x="29" y="42" width="4.5" height="20" rx="2"/>'
          + '<rect x="46" y="42" width="4.5" height="20" rx="2"/><rect x="55" y="40" width="4.5" height="22" rx="2"/>'
          + '<path d="M17 32Q8 36 10 46" stroke="rgba(60,30,10,.58)" stroke-width="3" fill="none"/></g>';
      }
      return '<svg viewBox="0 0 ' + (100 * jumlah) + ' 64" width="' + lebar + '" height="' + tinggi + '">' + g + '</svg>';
    },
    bendera: function (lebar, tinggi) {
      var A = tinggi * 0.075, langkah = 6, n = Math.ceil(lebar / langkah);
      function jalur(y0, y1, fase) {
        var atas = [], bawah = [];
        for (var i = 0; i <= n; i++) {
          var x = Math.min(lebar, i * langkah);
          var off = A * Math.sin(x / lebar * Math.PI * 2 * 1.4 + fase) * (0.2 + 0.8 * x / lebar);
          atas.push(x.toFixed(1) + " " + (y0 + off).toFixed(1));
          bawah.push(x.toFixed(1) + " " + (y1 + off).toFixed(1));
        }
        return "M" + atas.join(" L") + " L" + bawah.reverse().join(" L") + " Z";
      }
      var fase = [0, Math.PI * 2 / 3, Math.PI * 4 / 3, Math.PI * 2], tengah = tinggi / 2;
      function nilai(y0, y1) { return fase.map(function (f) { return jalur(y0, y1, f); }).join(";"); }
      return '<svg viewBox="0 -8 ' + (lebar + 10) + ' ' + (tinggi + 70) + '" width="' + (lebar + 10) + '">'
        + '<rect x="0" y="-8" width="4" height="' + (tinggi + 70) + '" rx="2" fill="rgba(255,255,255,.75)"/>'
        + '<g transform="translate(6 0)">'
        + '<path fill="#e11d48" fill-opacity=".9" d="' + jalur(0, tengah, 0) + '"><animate attributeName="d" dur="2.4s" repeatCount="indefinite" values="' + nilai(0, tengah) + '"/></path>'
        + '<path fill="#ffffff" fill-opacity=".92" d="' + jalur(tengah, tinggi, 0) + '"><animate attributeName="d" dur="2.4s" repeatCount="indefinite" values="' + nilai(tengah, tinggi) + '"/></path>'
        + '</g></svg>';
    },
    balon: function (warna, lebar) {
      return '<svg viewBox="0 0 40 90" width="' + lebar + '"><ellipse cx="20" cy="24" rx="15" ry="19" fill="' + warna + '" stroke="#e11d48" stroke-width="1.6"/>'
        + '<path d="M20 43l-3.5 5h7z" fill="' + warna + '" stroke="#e11d48" stroke-width="1.2"/>'
        + '<path d="M20 48Q14 60 20 70T20 88" stroke="rgba(255,255,255,.75)" fill="none"/>'
        + '<ellipse cx="14" cy="16" rx="4" ry="6.5" fill="rgba(255,255,255,.4)" transform="rotate(-20 14 16)"/></svg>';
    }
  };

  function ledak(box, w, h) {
    var cx = rand(0.15, 0.85) * w, cy = rand(0.18, 0.62) * h;
    var warna = pilih(["#fcd34d", "#f472b6", "#60a5fa", "#34d399", "#ffffff", "#fb7185"]);
    var pusat = buat("span", "ka-p ka-kilau-pusat", "left:" + (cx - 7) + "px;top:" + (cy - 7) + "px");
    pusat.style.setProperty("--c", warna);
    box.appendChild(pusat);
    var n = 22;
    for (var i = 0; i < n; i++) {
      var sudut = (i / n) * Math.PI * 2, jarak = rand(48, 96);
      var p = buat("span", "ka-p ka-percik", "left:" + cx + "px;top:" + cy + "px");
      p.style.setProperty("--x", Math.cos(sudut) * jarak + "px");
      p.style.setProperty("--y", Math.sin(sudut) * jarak + "px");
      p.style.setProperty("--c", warna);
      box.appendChild(p);
    }
    setTimeout(function () {
      if (pusat.parentNode) pusat.parentNode.removeChild(pusat);
      Array.prototype.slice.call(box.querySelectorAll(".ka-percik")).forEach(function (e) {
        if (e.parentNode) e.parentNode.removeChild(e);
      });
    }, 1900);
  }

  function lampuNatal(box, w, h) {
    var warna = ["rgba(255,77,77,.95)", "rgba(255,210,63,.95)", "rgba(94,234,122,.9)", "rgba(77,210,255,.9)", "rgba(255,122,217,.9)"];
    for (var i = 0, n = jumlahDari(w, h, 5500, 8, 26); i < n; i++) {
      var u = rand(26, 78);
      var el = buat("span", "ka-p ka-lampu", "left:" + rand(-2, 96) + "%;top:" + rand(-6, 88) + "%;width:" + u + "px;height:" + u + "px");
      el.style.setProperty("--c", pilih(warna));
      el.style.animationDuration = rand(2.2, 5) + "s";
      el.style.animationDelay = "-" + rand(0, 5) + "s";
      box.appendChild(el);
    }
  }

  var KARTU = {
    natal: function (box, w, h) {
      lampuNatal(box, w, h);
      var k = kotak(box, "ka-kereta", "top:" + rand(8, 22) + "%;--dur:15s;animation-delay:-" + rand(2, 9) + "s");
      k.innerHTML = '<div class="ka-lengkung"><div class="ka-jejak"></div>' + SVGK.kereta(h < 200 ? 118 : 150) + "</div>";
      kotak(box, "ka-bukit", "", SVGK.bukit());
    },
    tahunbaru: function (box, w, h) {
      for (var i = 0, n = jumlahDari(w, h, 9000, 8, 24); i < n; i++) {
        var u = rand(6, 18);
        var el = buat("span", "ka-p ka-gelembung", "left:" + rand(0, 100) + "%;width:" + u + "px;height:" + u + "px");
        el.style.setProperty("--o", 0.85);
        anim(el, "ka-naik", rand(6, 12));
        box.appendChild(el);
      }
      kotak(box, "ka-kilat");
      if (!kurangGerak) {
        ledak(box, w, h);
        setInterval(function () { if (document.visibilityState === "visible") ledak(box, w, h); }, 2300);
      }
    },
    imlek: function (box, w, h) {
      for (var r = 0; r < 4; r++) {
        var riak = buat("span", "ka-p ka-riak", "left:" + rand(8, 88) + "%;top:" + rand(15, 80) + "%");
        riak.style.animationDelay = "-" + rand(0, 5) + "s";
        riak.style.animationDuration = rand(4, 6.5) + "s";
        box.appendChild(riak);
      }
      var kecil = h < 200;
      var ikan1 = kotak(box, "ka-ikan", "top:" + rand(48, 62) + "%;--dur:19s;animation-delay:-" + rand(2, 12) + "s", SVGK.koi(kecil ? 84 : 112, "#f97316"));
      var ikan2 = kotak(box, "ka-ikan", "top:" + rand(14, 30) + "%;--dur:26s;animation-delay:-" + rand(4, 20) + "s;opacity:.5", SVGK.koi(kecil ? 62 : 80, "#fb7185"));
      for (var i = 0, n = jumlahDari(w, h, 13000, 4, 11); i < n; i++) {
        var luar = buat("span", "ka-p ka-koin-luar", "left:" + rand(2, 96) + "%");
        luar.innerHTML = '<div class="ka-koin" style="animation-delay:-' + rand(0, 1.5).toFixed(2) + 's"></div>';
        anim(luar, "ka-jatuh", rand(7, 13));
        box.appendChild(luar);
      }
    },
    ramadan: function (box, w, h) {
      kotak(box, "ka-pola", "right:-6%;top:-40%;height:175%;aspect-ratio:1/1", SVGK.pola());
      kotak(box, "ka-pola balik", "left:-10%;bottom:-75%;height:135%;aspect-ratio:1/1", SVGK.pola());
      for (var i = 0; i < 3; i++) {
        var awan = kotak(box, "ka-awan", "top:" + rand(6, 52) + "%;animation-duration:" + rand(26, 44) + "s;animation-delay:-" + rand(0, 30) + "s;width:" + rand(32, 52) + "%");
      }
      kotak(box, "ka-cakrawala", "", SVGK.masjid());
    },
    idulfitri: function (box, w, h) {
      kotak(box, "ka-mandala", "right:-7%;top:-46%;height:190%;aspect-ratio:1/1", SVGK.mandala());
      kotak(box, "ka-mandala balik", "left:-12%;bottom:-80%;height:140%;aspect-ratio:1/1", SVGK.mandala());
      for (var i = 0, n = jumlahDari(w, h, 7000, 10, 34); i < n; i++) {
        var u = rand(2, 4.2);
        var el = buat("span", "ka-p ka-debu", "left:" + rand(0, 100) + "%;width:" + u + "px;height:" + u + "px;opacity:" + rand(0.5, 1));
        anim(el, "ka-jatuh", rand(12, 22));
        box.appendChild(el);
      }
      var frase = "TAQABBALALLAHU MINNA WA MINKUM &nbsp;✦&nbsp; MINAL AIDIN WAL FAIZIN &nbsp;✦&nbsp; MOHON MAAF LAHIR &amp; BATIN &nbsp;✦&nbsp; ";
      var teks = kotak(box, "ka-tayang", "", "<span>" + frase + frase + "</span><span>" + frase + frase + "</span>");
    },
    iduladha: function (box, w, h) {
      kotak(box, "ka-matahari");
      kotak(box, "ka-pasir ka-pasir-a");
      kotak(box, "ka-unta", "--dur:36s;animation-delay:-" + rand(4, 24) + "s", SVGK.unta(3, h < 200 ? 0.62 : 0.78));
      kotak(box, "ka-pasir ka-pasir-b");
    },
    kemerdekaan: function (box, w, h) {
      var besar = h < 200 ? 110 : 150;
      kotak(box, "ka-bendera", "right:5%;bottom:8%;opacity:.5", SVGK.bendera(besar, Math.round(besar * 0.66)));
      kotak(box, "ka-bendera", "left:4%;top:10%;opacity:.28", SVGK.bendera(Math.round(besar * 0.55), Math.round(besar * 0.36)));
      for (var i = 0, n = jumlahDari(w, h, 24000, 3, 8); i < n; i++) {
        var el = buat("span", "ka-p ka-balon", "left:" + rand(4, 92) + "%");
        el.innerHTML = SVGK.balon(i % 2 ? "#ffffff" : "#ef4444", rand(24, 40));
        anim(el, "ka-balon", rand(11, 19));
        el.style.opacity = 0.72;
        box.appendChild(el);
      }
    }
  };

  function animasiKartu() {
    if (!KARTU[event]) return;
    Array.prototype.slice.call(document.querySelectorAll(".hero-card, .value-card")).forEach(function (kartu) {
      if (kartu.querySelector(".kartu-anim")) return;
      var box = buat("div", "kartu-anim");
      kartu.insertBefore(box, kartu.firstChild);
      var w = kartu.offsetWidth, h = kartu.offsetHeight;
      box.style.setProperty("--h", h + "px");
      box.style.setProperty("--w", w + "px");
      KARTU[event](box, w, h, kartu.classList.contains("value-card"));
      if (window.ResizeObserver) {
        new ResizeObserver(function () {
          box.style.setProperty("--h", kartu.offsetHeight + "px");
          box.style.setProperty("--w", kartu.offsetWidth + "px");
        }).observe(kartu);
      }
    });
  }

  if (wrap && DEKOR[event]) DEKOR[event]();
  animasiKartu();
})();