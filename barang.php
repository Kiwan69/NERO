<?php
require_once __DIR__ . '/config/auth.php';
require_owner();

const BATAS_GAMBAR_BARANG = 2097152; // 2 MB

// Mengembalikan path relatif, null bila tidak ada file, false bila gagal (pesan di $pesan).
function simpan_gambar_barang($file, &$pesan)
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $pesan = 'Gambar barang gagal diunggah.';
        return false;
    }
    if ($file['size'] > BATAS_GAMBAR_BARANG) {
        $pesan = 'Ukuran gambar barang maksimal 2 MB.';
        return false;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($ekstensi[$mime])) {
        $pesan = 'Gambar barang harus berformat JPG, PNG, atau WEBP.';
        return false;
    }
    $folder = __DIR__ . '/assets/img/barang/';
    if (!is_dir($folder) && !mkdir($folder, 0775, true)) {
        $pesan = 'Folder gambar barang tidak dapat dibuat.';
        return false;
    }
    $nama = 'brg-' . bin2hex(random_bytes(8)) . '.' . $ekstensi[$mime];
    if (!move_uploaded_file($file['tmp_name'], $folder . $nama)) {
        $pesan = 'Gambar barang tidak dapat disimpan.';
        return false;
    }
    return 'assets/img/barang/' . $nama;
}

function hapus_berkas_gambar($path)
{
    if ($path && strpos($path, 'assets/img/barang/') === 0 && is_file(__DIR__ . '/' . $path)) {
        @unlink(__DIR__ . '/' . $path);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // Barang baru hanya ditambahkan lewat Pembelian. Di sini hanya data master yang boleh diubah.
    if ($aksi === 'edit') {
        $id = (int) ($_POST['id_barang'] ?? 0);
        $kode = trim($_POST['kode_barang'] ?? '');
        $nama = trim($_POST['nama_barang'] ?? '');
        $kategori = (int) ($_POST['id_kategori'] ?? 0);
        $satuan = trim($_POST['satuan'] ?? '');
        $hargaJual = (float) ($_POST['harga_jual'] ?? 0);
        $stokMin = (int) ($_POST['stok_minimum'] ?? 0);

        if ($id <= 0 || $kode === '' || $nama === '' || $satuan === '' || $kategori <= 0) {
            set_flash('danger', 'Kode, nama, kategori, dan satuan wajib diisi.');
            redirect('barang.php');
        }
        if ($hargaJual < 0 || $stokMin < 0) {
            set_flash('danger', 'Harga jual dan stok minimum tidak boleh bernilai negatif.');
            redirect('barang.php');
        }

        $stmt = $koneksi->prepare('SELECT gambar FROM barang WHERE id_barang = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $lama = $stmt->get_result()->fetch_assoc();
        if (!$lama) {
            set_flash('danger', 'Barang tidak ditemukan.');
            redirect('barang.php');
        }

        $pesanGambar = '';
        $gambarBaru = simpan_gambar_barang($_FILES['gambar'] ?? [], $pesanGambar);
        if ($gambarBaru === false) {
            set_flash('danger', $pesanGambar);
            redirect('barang.php');
        }

        try {
            $stmt = $koneksi->prepare('UPDATE barang SET kode_barang = ?, nama_barang = ?, id_kategori = ?,
              satuan = ?, harga_jual = ?, stok_minimum = ?, gambar = COALESCE(?, gambar) WHERE id_barang = ?');
            $stmt->bind_param('ssisdisi', $kode, $nama, $kategori, $satuan, $hargaJual, $stokMin, $gambarBaru, $id);
            $stmt->execute();
            if ($gambarBaru !== null) {
                hapus_berkas_gambar($lama['gambar']);
            }
            set_flash('success', 'Data barang berhasil diperbarui.');
        } catch (mysqli_sql_exception $e) {
            if ($gambarBaru !== null) {
                hapus_berkas_gambar($gambarBaru);
            }
            set_flash('danger', 'Kode barang sudah digunakan atau kategori tidak valid.');
        }
        redirect('barang.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id_barang'] ?? 0);
        try {
            $stmt = $koneksi->prepare('SELECT gambar FROM barang WHERE id_barang = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $lama = $stmt->get_result()->fetch_assoc();

            $stmt = $koneksi->prepare('DELETE FROM barang WHERE id_barang = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            if ($lama) {
                hapus_berkas_gambar($lama['gambar']);
            }
            set_flash('success', 'Barang berhasil dihapus.');
        } catch (mysqli_sql_exception $e) {
            set_flash('danger', 'Barang tidak bisa dihapus karena sudah tercatat pada transaksi pembelian, penjualan, atau stok opname.');
        }
        redirect('barang.php');
    }
}

$cari = trim($_GET['q'] ?? '');
$filterKategori = (int) ($_GET['kategori'] ?? 0);
$filterTipe = $_GET['tipe'] ?? '';
if (!in_array($filterTipe, ['reguler', 'konsinyasi'], true)) {
    $filterTipe = '';
}

$sql = 'SELECT b.*, k.nama_kategori, s.nama_supplier
  FROM barang b
  JOIN kategori k ON k.id_kategori = b.id_kategori
  LEFT JOIN supplier s ON s.id_supplier = b.id_supplier
  WHERE 1=1';
$tipe = '';
$parameter = [];

if ($cari !== '') {
    $sql .= ' AND (b.kode_barang LIKE ? OR b.nama_barang LIKE ?)';
    $tipe .= 'ss';
    $parameter[] = '%' . $cari . '%';
    $parameter[] = '%' . $cari . '%';
}
if ($filterKategori > 0) {
    $sql .= ' AND b.id_kategori = ?';
    $tipe .= 'i';
    $parameter[] = $filterKategori;
}
if ($filterTipe !== '') {
    $sql .= ' AND b.tipe = ?';
    $tipe .= 's';
    $parameter[] = $filterTipe;
}
$sql .= ' ORDER BY b.nama_barang';

$stmt = $koneksi->prepare($sql);
if ($tipe !== '') {
    $stmt->bind_param($tipe, ...$parameter);
}
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$kategoriOpsi = $koneksi->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetch_all(MYSQLI_ASSOC);

$judul = 'Data Barang';
$active = 'barang';
$ikon = 'bx-package';
$aksi_tombol = '<a href="purchasing.php?aksi=tambah" class="btn btn-primary">
  <i class="bx bx-plus me-1"></i>Tambah Lewat Pembelian</a>';
require __DIR__ . '/includes/header.php';
?>

<style>
  .barang-card { cursor: pointer; overflow: hidden; transition: transform .15s ease, box-shadow .15s ease; }
  .barang-card:hover, .barang-card:focus-visible { transform: translateY(-3px); box-shadow: 0 .5rem 1.25rem rgba(0, 0, 0, .12); outline: none; }
  .barang-thumb { position: relative; aspect-ratio: 1 / 1; width: 100%; }
  .barang-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .barang-thumb .tanpa-gambar { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 3rem; }
  .barang-thumb .badge-tipe { position: absolute; top: .5rem; right: .5rem; }
</style>

<div class="card mb-4">
  <div class="card-body">
    <form method="get" action="barang.php" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label" for="q">Cari barang</label>
        <input type="text" class="form-control" id="q" name="q" placeholder="Kode atau nama barang..."
          value="<?= h($cari) ?>" />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="kategori">Kategori</label>
        <select class="form-select" id="kategori" name="kategori">
          <option value="0">Semua kategori</option>
          <?php foreach ($kategoriOpsi as $k): ?>
            <option value="<?= (int) $k['id_kategori'] ?>" <?= $filterKategori === (int) $k['id_kategori'] ? 'selected' : '' ?>>
              <?= h($k['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="tipe">Tipe</label>
        <select class="form-select" id="tipe" name="tipe">
          <option value="">Semua</option>
          <option value="reguler" <?= $filterTipe === 'reguler' ? 'selected' : '' ?>>Reguler</option>
          <option value="konsinyasi" <?= $filterTipe === 'konsinyasi' ? 'selected' : '' ?>>Konsinyasi</option>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bx bx-search me-1"></i>Cari</button>
        <a href="barang.php" class="btn btn-outline-secondary">Reset</a>
      </div>
    </form>
    <div class="small text-muted mt-3">
      <i class="bx bx-info-circle me-1"></i>Barang baru, harga beli, dan stok masuk dicatat lewat menu Pembelian.
      Halaman ini untuk melihat detail serta mengubah data master (nama, kategori, harga jual, gambar).
    </div>
  </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0">Daftar Barang</h5>
  <span class="badge bg-label-warning"><?= count($daftar) ?> barang</span>
</div>

<?php if (count($daftar) === 0): ?>
  <div class="card">
    <div class="card-body empty-state"><i class="bx bx-package"></i>Tidak ada barang yang cocok.</div>
  </div>
<?php else: ?>
  <div class="row g-3 mb-4">
    <?php foreach ($daftar as $b): ?>
      <?php
        $menipis = (int) $b['stok'] <= (int) $b['stok_minimum'];
        $adaGambar = !empty($b['gambar']) && is_file(__DIR__ . '/' . $b['gambar']);
        $konsinyasi = $b['tipe'] === 'konsinyasi';
      ?>
      <div class="col-6 col-md-4 col-xl-3">
        <div class="card barang-card h-100" role="button" tabindex="0"
          data-bs-toggle="modal" data-bs-target="#modalDetail"
          data-id="<?= (int) $b['id_barang'] ?>"
          data-kode="<?= h($b['kode_barang']) ?>"
          data-nama="<?= h($b['nama_barang']) ?>"
          data-kategori="<?= (int) $b['id_kategori'] ?>"
          data-kategorinama="<?= h($b['nama_kategori']) ?>"
          data-satuan="<?= h($b['satuan']) ?>"
          data-belib="<?= (float) $b['harga_beli'] ?>"
          data-jualb="<?= (float) $b['harga_jual'] ?>"
          data-stok="<?= (int) $b['stok'] ?>"
          data-min="<?= (int) $b['stok_minimum'] ?>"
          data-tipe="<?= h($b['tipe']) ?>"
          data-supplier="<?= h($b['nama_supplier'] ?? '') ?>"
          data-gambar="<?= $adaGambar ? h($b['gambar']) : '' ?>">
          <div class="barang-thumb bg-label-secondary">
            <?php if ($adaGambar): ?>
              <img src="<?= h($b['gambar']) ?>" alt="<?= h($b['nama_barang']) ?>" loading="lazy" />
            <?php else: ?>
              <div class="tanpa-gambar"><i class="bx bx-package"></i></div>
            <?php endif; ?>
            <?php if ($konsinyasi): ?>
              <span class="badge bg-warning badge-tipe">Konsinyasi</span>
            <?php endif; ?>
          </div>
          <div class="card-body p-3">
            <div class="fw-semibold text-truncate" title="<?= h($b['nama_barang']) ?>"><?= h($b['nama_barang']) ?></div>
            <small class="text-muted table-kode"><?= h($b['kode_barang']) ?></small>
            <div class="d-flex justify-content-between align-items-center mt-2">
              <span class="fw-semibold small"><?= rupiah($b['harga_jual']) ?></span>
              <span class="badge <?= $menipis ? 'bg-label-danger' : 'bg-label-success' ?>">
                <?= (int) $b['stok'] ?> <?= h($b['satuan']) ?>
              </span>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="modal fade" id="modalDetail" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Barang</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-4">
          <div class="col-md-5">
            <div class="barang-thumb bg-label-secondary rounded overflow-hidden">
              <img id="dGambar" src="" alt="" style="display:none" />
              <div class="tanpa-gambar" id="dTanpaGambar"><i class="bx bx-package"></i></div>
            </div>
          </div>
          <div class="col-md-7">
            <h4 class="mb-1" id="dNama"></h4>
            <div class="mb-3">
              <span class="table-kode text-muted" id="dKode"></span>
              <span class="badge bg-label-primary ms-2" id="dTipe"></span>
            </div>
            <dl class="row mb-0 small">
              <dt class="col-5 text-muted fw-normal">Kategori</dt>
              <dd class="col-7" id="dKategori"></dd>
              <dt class="col-5 text-muted fw-normal">Satuan</dt>
              <dd class="col-7" id="dSatuan"></dd>
              <dt class="col-5 text-muted fw-normal">Harga beli</dt>
              <dd class="col-7" id="dBeli"></dd>
              <dt class="col-5 text-muted fw-normal">Harga jual</dt>
              <dd class="col-7 fw-semibold" id="dJual"></dd>
              <dt class="col-5 text-muted fw-normal">Margin / markup</dt>
              <dd class="col-7" id="dMargin"></dd>
              <dt class="col-5 text-muted fw-normal">Stok</dt>
              <dd class="col-7" id="dStok"></dd>
              <dt class="col-5 text-muted fw-normal">Stok minimum</dt>
              <dd class="col-7" id="dMin"></dd>
              <dt class="col-5 text-muted fw-normal" id="dSupplierLabel">Supplier titipan</dt>
              <dd class="col-7 mb-0" id="dSupplier"></dd>
            </dl>
          </div>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <form method="post" action="barang.php" onsubmit="return confirm('Hapus barang ini?')">
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id_barang" id="dHapusId">
          <button type="submit" class="btn btn-outline-danger"><i class="bx bx-trash me-1"></i>Hapus</button>
        </form>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
          <button type="button" class="btn btn-primary btn-ke-edit" data-bs-dismiss="modal">
            <i class="bx bx-edit me-1"></i>Edit
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<button type="button" class="d-none" id="pemicuEdit" data-bs-toggle="modal" data-bs-target="#modalEdit"></button>

<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="post" action="barang.php" enctype="multipart/form-data" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Barang</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="edit">
        <input type="hidden" name="id_barang" id="eId">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="eKode">Kode Barang</label>
            <input type="text" class="form-control" id="eKode" name="kode_barang" required />
          </div>
          <div class="col-md-8">
            <label class="form-label" for="eNama">Nama Barang</label>
            <input type="text" class="form-control" id="eNama" name="nama_barang" required />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="eKategori">Kategori</label>
            <select class="form-select" id="eKategori" name="id_kategori" required>
              <?php foreach ($kategoriOpsi as $k): ?>
                <option value="<?= (int) $k['id_kategori'] ?>"><?= h($k['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="eSatuan">Satuan</label>
            <input type="text" class="form-control" id="eSatuan" name="satuan" required />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="eBeli">Harga Beli</label>
            <input type="number" class="form-control" id="eBeli" readonly />
            <div class="form-text">Berubah otomatis lewat transaksi Pembelian</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="eJual">Harga Jual</label>
            <input type="number" class="form-control" id="eJual" name="harga_jual" min="0" step="1" required />
            <div class="form-text">Otomatis diisi dari margin atau markup</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="eMargin">Margin (%)</label>
            <input type="number" class="form-control" id="eMargin" step="0.01" placeholder="mis. 20" />
            <div class="form-text">Laba terhadap harga jual</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="eMarkup">Markup (%)</label>
            <input type="number" class="form-control" id="eMarkup" step="0.01" placeholder="mis. 25" />
            <div class="form-text">Laba terhadap harga beli</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="eStok">Stok Saat Ini</label>
            <input type="number" class="form-control" id="eStok" readonly />
            <div class="form-text">Diubah lewat Pembelian atau Stok Opname</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="eMin">Stok Minimum</label>
            <input type="number" class="form-control" id="eMin" name="stok_minimum" min="0" required />
          </div>
          <div class="col-12">
            <label class="form-label" for="eGambar">Ganti Gambar</label>
            <input type="file" class="form-control" id="eGambar" name="gambar" accept="image/jpeg,image/png,image/webp" />
            <div class="form-text" id="eGambarInfo">JPG, PNG, atau WEBP, maksimal 2 MB. Kosongkan jika tidak diganti.</div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<?php
$extra_js = <<<'JS'
<script>
  (function () {
    function angka(el) {
      var v = parseFloat(el.value);
      return isNaN(v) ? 0 : v;
    }
    function bulat2(n) {
      return Math.round(n * 100) / 100;
    }
    function rp(n) {
      return "Rp " + Math.round(n).toLocaleString("id-ID");
    }
    function persen(n) {
      return bulat2(n).toLocaleString("id-ID") + "%";
    }
    function el(id) {
      return document.getElementById(id);
    }

    var beli = el("eBeli"), jual = el("eJual"), margin = el("eMargin"), markup = el("eMarkup");
    function dariHargaJual() {
      var b = angka(beli), j = angka(jual);
      margin.value = j > 0 ? bulat2((j - b) / j * 100) : "";
      markup.value = b > 0 ? bulat2((j - b) / b * 100) : "";
    }
    function dariMargin() {
      var b = angka(beli), m = parseFloat(margin.value);
      if (isNaN(m) || m >= 100 || b <= 0) return;
      jual.value = Math.round(b / (1 - m / 100));
      markup.value = bulat2((angka(jual) - b) / b * 100);
    }
    function dariMarkup() {
      var b = angka(beli), u = parseFloat(markup.value);
      if (isNaN(u) || b <= 0) return;
      jual.value = Math.round(b * (1 + u / 100));
      margin.value = angka(jual) > 0 ? bulat2((angka(jual) - b) / angka(jual) * 100) : "";
    }
    jual.addEventListener("input", dariHargaJual);
    margin.addEventListener("input", dariMargin);
    markup.addEventListener("input", dariMarkup);

    var dipilih = null;

    function isiDetail(d) {
      dipilih = d;
      var b = parseFloat(d.belib), j = parseFloat(d.jualb);
      var konsinyasi = d.tipe === "konsinyasi";

      el("dNama").textContent = d.nama;
      el("dKode").textContent = d.kode;
      el("dTipe").textContent = konsinyasi ? "Konsinyasi" : "Reguler";
      el("dTipe").className = "badge ms-2 " + (konsinyasi ? "bg-label-warning" : "bg-label-primary");
      el("dKategori").textContent = d.kategorinama;
      el("dSatuan").textContent = d.satuan;
      el("dBeli").textContent = rp(b);
      el("dJual").textContent = rp(j);
      el("dMargin").textContent = j > 0 && b > 0
        ? persen((j - b) / j * 100) + " / " + persen((j - b) / b * 100)
        : "-";
      el("dStok").textContent = d.stok + " " + d.satuan;
      el("dMin").textContent = d.min + " " + d.satuan;
      el("dSupplier").textContent = d.supplier || "-";
      el("dSupplier").style.display = konsinyasi ? "" : "none";
      el("dSupplierLabel").style.display = konsinyasi ? "" : "none";
      el("dHapusId").value = d.id;

      var gambar = el("dGambar");
      if (d.gambar) {
        gambar.src = d.gambar;
        gambar.alt = d.nama;
        gambar.style.display = "";
        el("dTanpaGambar").style.display = "none";
      } else {
        gambar.removeAttribute("src");
        gambar.style.display = "none";
        el("dTanpaGambar").style.display = "";
      }
    }

    function isiEdit(d) {
      el("eId").value = d.id;
      el("eKode").value = d.kode;
      el("eNama").value = d.nama;
      el("eKategori").value = d.kategori;
      el("eSatuan").value = d.satuan;
      el("eBeli").value = d.belib;
      el("eJual").value = d.jualb;
      el("eStok").value = d.stok;
      el("eMin").value = d.min;
      el("eGambar").value = "";
      el("eGambarInfo").textContent = (d.gambar ? "Gambar saat ini sudah ada. " : "Barang ini belum punya gambar. ")
        + "JPG, PNG, atau WEBP, maksimal 2 MB. Kosongkan jika tidak diganti.";
      dariHargaJual();
    }

    document.querySelectorAll(".barang-card").forEach(function (kartu) {
      kartu.addEventListener("click", function () { isiDetail(this.dataset); });
      kartu.addEventListener("keydown", function (e) {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          this.click();
        }
      });
    });

    document.querySelector(".btn-ke-edit").addEventListener("click", function () {
      if (!dipilih) return;
      isiEdit(dipilih);
      setTimeout(function () { el("pemicuEdit").click(); }, 350);
    });
  })();
</script>
JS;
require __DIR__ . '/includes/footer.php';