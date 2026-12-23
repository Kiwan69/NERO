<?php
require_once __DIR__ . '/config/auth.php';
require_owner();
require_once __DIR__ . '/config/qris.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $payload = trim($_POST['qris_payload'] ?? '');
        $merchant = trim($_POST['merchant'] ?? '');
        if (!qris_valid($payload)) {
            set_flash('danger', 'Kode QRIS tidak valid. Pastikan teks disalin utuh dari hasil scan QRIS toko (diawali 000201 dan berakhir 4 karakter kode cek).');
            redirect('pengaturan-qris.php');
        }
        pengaturan_simpan($koneksi, 'qris_payload', $payload);
        pengaturan_simpan($koneksi, 'qris_merchant', $merchant !== '' ? mb_substr($merchant, 0, 60) : 'NERO Koperasi ULBI');
        set_flash('success', 'QRIS koperasi berhasil disimpan. Kasir kini memakai QRIS ini.');
        redirect('pengaturan-qris.php');
    }

    if ($aksi === 'reset') {
        pengaturan_hapus($koneksi, 'qris_payload');
        pengaturan_hapus($koneksi, 'qris_merchant');
        set_flash('success', 'QRIS dikembalikan ke mode simulasi.');
        redirect('pengaturan-qris.php');
    }
}

$qris = qris_pengaturan($koneksi);

$judul = 'Pengaturan QRIS';
$active = 'qris';
$ikon = 'bx-qr-scan';
require __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">QRIS Koperasi</h5>
        <span class="badge <?= $qris['demo'] ? 'bg-label-warning' : 'bg-label-success' ?>">
          <?= $qris['demo'] ? 'Mode simulasi' : 'Terhubung' ?>
        </span>
      </div>
      <form method="post" action="pengaturan-qris.php">
        <div class="card-body">
          <input type="hidden" name="aksi" value="simpan">
          <div class="mb-3">
            <label class="form-label" for="merchant">Nama merchant (tampil di layar kasir)</label>
            <input type="text" class="form-control" id="merchant" name="merchant" maxlength="60"
              value="<?= $qris['demo'] ? '' : h($qris['merchant']) ?>" placeholder="NERO Koperasi ULBI" />
          </div>
          <div class="mb-2">
            <label class="form-label" for="payload">Kode QRIS statis (hasil scan QRIS toko)</label>
            <textarea class="form-control" id="payload" name="qris_payload" rows="5" spellcheck="false"
              style="font-family:'IBM Plex Mono',ui-monospace,Consolas,monospace;font-size:.82rem"
              placeholder="00020101021126..."><?= $qris['demo'] ? '' : h($qris['payload']) ?></textarea>
          </div>
          <div class="small text-muted">
            Cara mendapatkan kode: scan stiker QRIS toko dengan aplikasi pembaca QR, lalu salin teks hasilnya
            (diawali <code>000201</code>). Aplikasi memeriksa kode cek (CRC) sebelum menyimpan.
          </div>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2">
          <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Simpan QRIS</button>
        </div>
      </form>
      <?php if (!$qris['demo']): ?>
        <form method="post" action="pengaturan-qris.php" class="px-4 pb-4" onsubmit="return confirm('Kembalikan ke QRIS simulasi?')">
          <input type="hidden" name="aksi" value="reset">
          <button type="submit" class="btn btn-sm btn-outline-secondary">Kembalikan ke mode simulasi</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Pratinjau QRIS</h5></div>
      <div class="card-body text-center">
        <div id="pratinjau" style="width:240px;max-width:100%;margin:0 auto;background:#fff;padding:10px;border-radius:14px"></div>
        <div class="mt-3 fw-semibold" id="pratinjauNama"><?= h($qris['merchant']) ?></div>
        <div class="small text-muted mt-1">
          Ini QRIS statis (tanpa nominal). Saat transaksi, kasir otomatis membuat kode dengan nominal sesuai total belanja.
        </div>
        <?php if ($qris['demo']): ?>
          <div class="alert alert-warning mt-3 mb-0 text-start small">
            Saat ini memakai QRIS <strong>simulasi</strong> untuk demo. Kode ini tidak terhubung ke rekening mana pun,
            jadi tidak bisa dipakai membayar sungguhan.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php
$extra_js = '<script src="assets/vendor/qrcode/qrcode.js"></script><script>var QRIS_SAAT_INI = '
    . json_encode($qris['payload'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>' . <<<'JS'
<script>
  (function () {
    var kotak = document.getElementById("pratinjau");
    var area = document.getElementById("payload");
    function gambar(teks) {
      try {
        var qr = qrcode(0, "M");
        qr.addData(teks);
        qr.make();
        kotak.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
      } catch (e) {
        kotak.innerHTML = '<div class="small text-muted py-4">Kode terlalu panjang atau tidak dapat dibuat.</div>';
      }
    }
    gambar(QRIS_SAAT_INI);
    area.addEventListener("input", function () {
      var teks = area.value.trim();
      if (teks.indexOf("000201") === 0 && teks.length > 40) gambar(teks);
    });
  })();
</script>
JS;
require __DIR__ . '/includes/footer.php';
