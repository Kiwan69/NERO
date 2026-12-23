/* ==========================================================================
   NERO Motion JS: Count-Up KPI, Flash Baris Baru, Pulse Stok Kritis,
   Toast Timer, Top Progress Bar, dan Saving State Tombol Simpan.
   ========================================================================== */
(function () {
  "use strict";

  var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  function triggerAnimClass(el, cls) {
    if (!el || reduceMotion) return;
    el.classList.remove(cls);
    // Paksa reflow agar animasi bisa diputar ulang
    void el.offsetWidth;
    el.classList.add(cls);
  }

  /* ---------- Helper global (dipakai di halaman Kasir, dll.) ---------- */
  window.neroMotion = {
    pop: function (el) { triggerAnimClass(el, "nm-badge-bounce"); },
    flashCard: function (el) { triggerAnimClass(el, "nm-pos-pop"); }
  };

  /* ---------- #1 Count-Up angka KPI ---------- */
  function parseAngkaId(raw) {
    var teks = raw.trim();
    var m = teks.match(/^([\-+])?([^\d\-+]*)([\-+])?([\d.]+(?:,\d+)?)(.*)$/);
    if (!m) return null;
    var tanda = m[1] || m[3] || "";
    var prefix = (m[1] ? m[1] : "") + m[2] + (m[3] && !m[1] ? m[3] : "");
    var numStr = m[4];
    var suffix = m[5];
    var desimal = 0;
    if (numStr.indexOf(",") !== -1) {
      desimal = numStr.split(",")[1].length;
    }
    var nilai = parseFloat(numStr.replace(/\./g, "").replace(",", "."));
    if (isNaN(nilai) || nilai === 0) return null;
    return {
      asli: teks,
      tanda: tanda,
      prefix: prefix,
      suffix: suffix,
      nilai: nilai,
      desimal: desimal,
      pakaiRibuan: numStr.indexOf(".") !== -1 || Math.abs(nilai) >= 1000
    };
  }

  function formatAngkaId(val, info) {
    var angka;
    if (info.desimal > 0) {
      angka = val.toFixed(info.desimal).replace(".", ",");
    } else {
      angka = String(Math.round(val));
    }
    if (info.pakaiRibuan) {
      var bagian = angka.split(",");
      bagian[0] = bagian[0].replace(/\B(?=(\d{3})+(?!\d))/g, ".");
      angka = bagian.join(",");
    }
    return info.prefix + angka + info.suffix;
  }

  function initCountUp() {
    if (reduceMotion) return;
    var daftar = document.querySelectorAll(".kpi-value");
    if (!daftar.length) return;
    var durasi = 720;

    daftar.forEach(function (el, idx) {
      // Lewati jika berisi elemen anak kompleks (hanya teks angka murni)
      if (el.children.length > 0) return;
      var info = parseAngkaId(el.textContent);
      if (!info) return;

      var mulai = null;
      var delay = Math.min(idx * 55, 220);

      function langkah(ts) {
        if (mulai === null) mulai = ts + delay;
        var lewat = ts - mulai;
        if (lewat < 0) {
          el.textContent = formatAngkaId(0, info);
          requestAnimationFrame(langkah);
          return;
        }
        var t = Math.min(lewat / durasi, 1);
        var eased = 1 - Math.pow(1 - t, 3); // easeOutCubic
        el.textContent = t < 1 ? formatAngkaId(info.nilai * eased, info) : info.asli;
        if (t < 1) requestAnimationFrame(langkah);
      }
      requestAnimationFrame(langkah);
    });
  }

  /* ---------- #2 Flash Highlight baris baru / baru diedit ---------- */
  var STORAGE_KEY = "nero-last-saved";

  function simpanKunciForm(form) {
    try {
      var kandidat = [
        "kode_barang",
        "nama_barang",
        "nama_kategori",
        "nama_supplier",
        "nama_lengkap",
        "username",
        "id_barang",
        "id"
      ];
      var nilai = [];
      kandidat.forEach(function (nama) {
        var input = form.querySelector('[name="' + nama + '"]');
        if (input && input.value && input.value.trim().length >= 2) {
          nilai.push(input.value.trim());
        }
      });
      if (nilai.length) {
        sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
          path: location.pathname,
          keys: nilai,
          ts: Date.now()
        }));
      }
    } catch (e) {}
  }

  function initRowHighlight() {
    var toastSukses = document.querySelector(".nm-toast.alert-success");
    var data = null;
    try {
      var raw = sessionStorage.getItem(STORAGE_KEY);
      if (raw) {
        data = JSON.parse(raw);
        sessionStorage.removeItem(STORAGE_KEY);
      }
    } catch (e) {}
    if (!toastSukses || !data || !data.keys || !data.keys.length) return;
    if (Date.now() - (data.ts || 0) > 15000) return;

    var target = null;
    var baris = document.querySelectorAll(".tabel-nero tbody tr, .barang-card");
    for (var i = 0; i < data.keys.length && !target; i++) {
      var kunci = data.keys[i].toLowerCase();
      for (var j = 0; j < baris.length; j++) {
        var teks = (baris[j].textContent || "").toLowerCase();
        if (teks.indexOf(kunci) !== -1) {
          target = baris[j];
          break;
        }
      }
    }
    if (target) {
      target.classList.add("nm-row-flash");
      setTimeout(function () {
        if (target.scrollIntoView) {
          var rect = target.getBoundingClientRect();
          if (rect.top < 80 || rect.bottom > window.innerHeight - 40) {
            target.scrollIntoView({ behavior: reduceMotion ? "auto" : "smooth", block: "center" });
          }
        }
      }, 150);
    }
  }

  /* ---------- #3 Soft Pulse indikator stok menipis ---------- */
  function initPulseStok() {
    var pola = /\b(habis|menipis|kritis|min|belum direstock)\b|^0\s+di/i;
    document.querySelectorAll(".badge.bg-label-danger, .badge.bg-label-warning").forEach(function (badge) {
      var teks = (badge.textContent || "").trim();
      var diKartuBarang = badge.closest(".barang-card") && badge.classList.contains("bg-label-danger");
      if (pola.test(teks) || diKartuBarang) {
        badge.classList.add("nm-stok-pulse");
      }
    });
  }

  /* ---------- #5 Toast slide-in auto close ---------- */
  function initToasts() {
    document.querySelectorAll(".nm-toast").forEach(function (toast) {
      var lama = toast.classList.contains("alert-danger") || toast.classList.contains("alert-warning") ? 7000 : 5000;
      toast.style.setProperty("--nm-toast-dur", (lama / 1000) + "s");

      var selesai = false;
      var sisa = lama;
      var mulai = Date.now();
      var timer = null;

      function tutup() {
        if (selesai) return;
        selesai = true;
        if (timer) clearTimeout(timer);
        toast.classList.add("nm-keluar");
        setTimeout(function () {
          var wadah = toast.parentElement;
          toast.remove();
          if (wadah && !wadah.children.length) wadah.remove();
        }, reduceMotion ? 0 : 280);
      }

      function jalankan() {
        mulai = Date.now();
        timer = setTimeout(tutup, sisa);
      }

      toast.addEventListener("mouseenter", function () {
        if (selesai) return;
        clearTimeout(timer);
        sisa = Math.max(400, sisa - (Date.now() - mulai));
      });
      toast.addEventListener("mouseleave", function () {
        if (selesai) return;
        jalankan();
      });

      var tombolTutup = toast.querySelector(".btn-close");
      if (tombolTutup) {
        tombolTutup.addEventListener("click", function (e) {
          e.preventDefault();
          e.stopPropagation();
          tutup();
        });
      }

      jalankan();
    });
  }

  /* ---------- #6 Garis progres tipis di atas layar ---------- */
  var bar = null;
  var barTimer = null;

  function mulaiProgress() {
    if (!bar) {
      bar = document.createElement("div");
      bar.className = "nm-progress-bar";
      bar.setAttribute("aria-hidden", "true");
      document.body.appendChild(bar);
    }
    if (barTimer) clearTimeout(barTimer);
    bar.style.transition = "none";
    bar.style.width = "0%";
    void bar.offsetWidth;
    bar.style.transition = "width 0.4s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.25s ease";
    bar.classList.add("aktif");
    bar.style.width = "38%";
    barTimer = setTimeout(function () {
      bar.style.transition = "width 1.4s ease-out, opacity 0.25s ease";
      bar.style.width = "82%";
    }, 320);
  }

  function resetProgress() {
    if (!bar) return;
    if (barTimer) clearTimeout(barTimer);
    bar.classList.remove("aktif");
    bar.style.width = "0%";
  }

  function initProgressNav() {
    document.addEventListener("click", function (e) {
      if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
      var a = e.target.closest("a[href]");
      if (!a) return;
      var href = a.getAttribute("href") || "";
      if (!href || href.charAt(0) === "#" || href.indexOf("javascript:") === 0) return;
      if (a.target && a.target !== "_self") return;
      if (a.hasAttribute("download") || a.hasAttribute("data-bs-toggle")) return;
      if (/aksi=cetak|export=|cetak=/i.test(href)) return;
      try {
        var url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return;
        if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
      } catch (err) { return; }
      mulaiProgress();
    });

    window.addEventListener("pageshow", function () {
      resetProgress();
      pulihkanTombolSimpan();
    });
  }

  /* ---------- #8 Saving state pada tombol Simpan ---------- */
  function pulihkanTombolSimpan() {
    document.querySelectorAll(".btn.nm-saving").forEach(function (btn) {
      btn.classList.remove("nm-saving");
      btn.disabled = false;
      if (btn.dataset.nmAsli !== undefined) {
        btn.innerHTML = btn.dataset.nmAsli;
        delete btn.dataset.nmAsli;
      }
      btn.style.minWidth = "";
    });
  }

  function initSavingState() {
    document.addEventListener("submit", function (e) {
      var form = e.target;
      if (!form || form.tagName !== "FORM") return;

      var submitter = e.submitter || null;
      // Biarkan listener lain (mis. confirm QRIS di penjualan.php) membatalkan dulu
      setTimeout(function () {
        if (e.defaultPrevented) return;
        var metode = (form.getAttribute("method") || "get").toLowerCase();
        if (metode === "post") {
          simpanKunciForm(form);
        }
        if (form.target === "_blank" || form.hasAttribute("data-no-loading")) return;
        if (metode !== "post") {
          mulaiProgress();
          return;
        }
        mulaiProgress();
        var btn = submitter || form.querySelector('button[type="submit"], button:not([type])');
        if (!btn || btn.disabled || btn.classList.contains("nm-saving")) return;
        btn.dataset.nmAsli = btn.innerHTML;
        btn.style.minWidth = btn.offsetWidth + "px";
        btn.classList.add("nm-saving");
        btn.disabled = true;
        var label = (btn.textContent || "").trim();
        var teks = /hapus/i.test(label) ? "Menghapus..." : /cetak/i.test(label) ? "Memproses..." : "Menyimpan...";
        btn.innerHTML = '<span class="nm-spinner" aria-hidden="true"></span>' + teks;
      }, 0);
    });
  }

  /* ---------- Jalankan saat DOM siap ---------- */
  function start() {
    initToasts();
    initCountUp();
    initRowHighlight();
    initPulseStok();
    initProgressNav();
    initSavingState();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", start);
  } else {
    start();
  }
})();
