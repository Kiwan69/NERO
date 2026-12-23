<?php
require_once __DIR__ . '/config/auth.php';
require_owner();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $idBarang = (int) ($_POST['id_barang'] ?? 0);
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        $stokFisik = trim($_POST['stok_fisik'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');

        if (!DateTime::createFromFormat('Y-m-d', $tanggal)) {
            set_flash('danger', 'Tanggal opname tidak valid.');
            redirect('stok-opname.php');
        }
        if ($idBarang <= 0 || $stokFisik === '' || !ctype_digit($stokFisik)) {
            set_flash('danger', 'Barang dan stok fisik wajib diisi dengan angka bulat.');
            redirect('stok-opname.php');
        }
        $stokFisik = (int) $stokFisik;

        try {
            $koneksi->begin_transaction();

            $stmt = $koneksi->prepare('SELECT nama_barang, stok FROM barang WHERE id_barang = ? FOR UPDATE');
            $stmt->bind_param('i', $idBarang);
            $stmt->execute();
            $barang = $stmt->get_result()->fetch_assoc();
            if (!$barang) {
                throw new RuntimeException('Barang tidak ditemukan.');
            }

            $stokSistem = (int) $barang['stok'];
            $selisih = $stokFisik - $stokSistem;
            $idUser = (int) current_user()['id_user'];

            $stmt = $koneksi->prepare('UPDATE barang SET stok = ? WHERE id_barang = ?');
            $stmt->bind_param('ii', $stokFisik, $idBarang);
            $stmt->execute();

            $stmt = $koneksi->prepare('INSERT INTO stok_opname
              (tanggal, id_barang, stok_sistem, stok_fisik, selisih, keterangan, id_user)
              VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('siiiisi', $tanggal, $idBarang, $stokSistem, $stokFisik, $selisih, $keterangan, $idUser);
            $stmt->execute();

            $koneksi->commit();

            if ($selisih === 0) {
                set_flash('success', 'Stok "' . $barang['nama_barang'] . '" sudah sesuai, tidak ada penyesuaian.');
            } else {
                $arah = $selisih > 0 ? 'bertambah ' . $selisih : 'berkurang ' . abs($selisih);
                set_flash('success', 'Stok "' . $barang['nama_barang'] . '" ' . $arah
                    . ' unit (sistem ' . $stokSistem . ' &rarr; fisik ' . $stokFisik . ').');
            }
        } catch (Throwable $e) {
            $koneksi->rollback();
            set_flash('danger', 'Gagal menyimpan stok opname: ' . $e->getMessage());
        }
        redirect('stok-opname.php');
    }
}

$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $dari)) {
    $dari = date('Y-m-01');
}
if (!DateTime::createFromFormat('Y-m-d', $sampai)) {
    $sampai = date('Y-m-d');
}
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}
$cari = trim($_GET['cari'] ?? '');

$kondisi = ['o.tanggal BETWEEN ? AND ?'];
$tipe = 'ss';
$params = [$dari, $sampai];

if ($cari !== '') {
    $kondisi[] = '(b.kode_barang LIKE ? OR b.nama_barang LIKE ? OR o.keterangan LIKE ?)';
    $tipe .= 'sss';
    $params[] = '%' . $cari . '%';
    $params[] = '%' . $cari . '%';
    $params[] = '%' . $cari . '%';
}

$stmt = $koneksi->prepare('SELECT o.id_opname, o.tanggal, o.stok_sistem, o.stok_fisik, o.selisih,
    o.keterangan, b.kode_barang, b.nama_barang, b.satuan, u.nama_lengkap
  FROM stok_opname o
  JOIN barang b ON b.id_barang = o.id_barang
  JOIN users u ON u.id_user = o.id_user
  WHERE ' . implode(' AND ', $kondisi) . '
  ORDER BY o.tanggal DESC, o.id_opname DESC');
$stmt->bind_param($tipe, ...$params);
$stmt->execute();
$riwayat = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$jumlahOpname = count($riwayat);
$unitMasuk = 0;
$unitKeluar = 0;
$barangTerdampak = [];
foreach ($riwayat as $r) {
    $selisih = (int) $r['selisih'];
    if ($selisih > 0) {
        $unitMasuk += $selisih;
    } elseif ($selisih < 0) {
        $unitKeluar += abs($selisih);
    }
    if ($selisih !== 0) {
        $barangTerdampak[$r['kode_barang']] = true;
    }
}

$barangOpsi = $koneksi->query('SELECT id_barang, kode_barang, nama_barang, satuan, stok
  FROM barang ORDER BY nama_barang')->fetch_all(MYSQLI_ASSOC);

$judul = 'Stok Opname';
$active = 'stok-opname';
$ikon = 'bx-check-shield';
$aksi_tombol = '<button type="button" class="btn btn-primary no-print" onclick="window.print()">
  <i class="bx bx-printer me-1"></i>Cetak Riwayat</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="print-only mb-4">
  <img src="assets/img/logo-nero.svg?v=3" alt="NERO" style="height:56px" class="mb-2" />
  <h5 class="fw-bold mb-1">Riwayat Stok Opname - NERO Koperasi ULBI</h5>
  <div class="small">Periode <?= tanggal_id($dari) ?> s.d. <?= tanggal_id($sampai) ?> &middot; Dicetak <?= tanggal_id(date('Y-m-d')) ?></div>
</div>

<div class="card mb-4 no-print">
  <div class="card-header">
    <h5 class="mb-0">Catat Stok Opname</h5>
    <small class="text-muted">Hitung fisik barang, lalu sesuaikan stok sistem dengan kondisi nyata.</small>
  </div>
  <form method="post" action="stok-opname.php">
    <div class="card-body">
      <input type="hidden" name="aksi" value="simpan">
      <div class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label" for="opBarang">Barang</label>
          <select class="form-select" id="opBarang" name="id_barang" required>
            <option value="">Pilih barang</option>
            <?php foreach ($barangOpsi as $b): ?>
              <option value="<?= (int) $b['id_barang'] ?>" data-stok="<?= (int) $b['stok'] ?>"
                data-satuan="<?= h($b['satuan']) ?>">
                <?= h($b['kode_barang'] . ' - ' . $b['nama_barang']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label" for="opTanggal">Tanggal</label>
          <input type="date" class="form-control" id="opTanggal" name="tanggal"
            value="<?= date('Y-m-d') ?>" required />
        </div>
        <div class="col-md-2">
          <label class="form-label" for="opSistem">Stok Sistem</label>
          <input type="text" class="form-control" id="opSistem" value="-" readonly />
        </div>
        <div class="col-md-2">
          <label class="form-label" for="opFisik">Stok Fisik</label>
          <input type="number" class="form-control" id="opFisik" name="stok_fisik" min="0" step="1"
            value="" required disabled />
        </div>
        <div class="col-md-2">
          <label class="form-label" for="opSelisih">Selisih</label>
          <input type="text" class="form-control" id="opSelisih" value="-" readonly />
        </div>
        <div class="col-md-8">
          <label class="form-label" for="opKeterangan">Keterangan</label>
          <input type="text" class="form-control" id="opKeterangan" name="keterangan"
            placeholder="Contoh: barang rusak, selisih hitung, salah input" />
        </div>
        <div class="col-md-4 text-md-end">
          <button type="submit" class="btn btn-primary w-100" id="opSimpan" disabled>
            <i class="bx bx-save me-1"></i>Simpan Penyesuaian
          </button>
        </div>
      </div>
    </div>
  </form>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-list-check"></i></div>
        <div class="kpi-value"><?= $jumlahOpname ?></div>
        <div class="kpi-label">Penyesuaian periode ini</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-green mb-3"><i class="bx bx-up-arrow-alt"></i></div>
        <div class="kpi-value"><?= number_format($unitMasuk, 0, ',', '.') ?></div>
        <div class="kpi-label">Unit bertambah (surplus)</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-red mb-3"><i class="bx bx-down-arrow-alt"></i></div>
        <div class="kpi-value"><?= number_format($unitKeluar, 0, ',', '.') ?></div>
        <div class="kpi-label">Unit berkurang (susut)</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-package"></i></div>
        <div class="kpi-value"><?= count($barangTerdampak) ?></div>
        <div class="kpi-label">Barang terdampak selisih</div>
      </div>
    </div>
  </div>
</div>

<div class="card mb-4 no-print">
  <div class="card-body">
    <form method="get" action="stok-opname.php" class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label" for="dari">Dari Tanggal</label>
        <input type="date" class="form-control" id="dari" name="dari" value="<?= h($dari) ?>" />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="sampai">Sampai Tanggal</label>
        <input type="date" class="form-control" id="sampai" name="sampai" value="<?= h($sampai) ?>" />
      </div>
      <div class="col-md-4">
        <label class="form-label" for="cari">Cari</label>
        <input type="text" class="form-control" id="cari" name="cari"
          placeholder="Kode, nama barang, atau keterangan..." value="<?= h($cari) ?>" />
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary text-nowrap"><i class="bx bx-search me-1"></i>Cari</button>
        <a href="stok-opname.php" class="btn btn-outline-secondary">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <div>
      <h5 class="mb-0">Riwayat Stok Opname</h5>
      <small class="text-muted"><?= tanggal_id($dari) ?> &ndash; <?= tanggal_id($sampai) ?></small>
    </div>
    <span class="badge bg-label-warning"><?= $jumlahOpname ?> catatan</span>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Barang</th>
          <th class="text-center">Stok Sistem</th>
          <th class="text-center">Stok Fisik</th>
          <th class="text-center">Selisih</th>
          <th>Keterangan</th>
          <th>Petugas</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($jumlahOpname === 0): ?>
          <tr>
            <td colspan="7" class="empty-state">
              <i class="bx bx-check-shield"></i>
              <?= $cari !== '' ? 'Tidak ada catatan opname yang cocok dengan pencarian.' : 'Belum ada stok opname pada periode ini.' ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($riwayat as $r): ?>
            <?php $selisih = (int) $r['selisih']; ?>
            <tr>
              <td class="small text-nowrap"><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
              <td>
                <div class="fw-semibold small"><?= h($r['nama_barang']) ?></div>
                <small class="text-muted table-kode"><?= h($r['kode_barang']) ?></small>
              </td>
              <td class="text-center"><?= (int) $r['stok_sistem'] ?> <?= h($r['satuan']) ?></td>
              <td class="text-center"><?= (int) $r['stok_fisik'] ?> <?= h($r['satuan']) ?></td>
              <td class="text-center text-nowrap fw-semibold <?= $selisih > 0 ? 'nominal-in' : ($selisih < 0 ? 'nominal-out' : 'text-muted') ?>">
                <?= $selisih > 0 ? '+' . $selisih : $selisih ?>
              </td>
              <td class="small"><?= $r['keterangan'] !== null && $r['keterangan'] !== '' ? h($r['keterangan']) : '<span class="text-muted">-</span>' ?></td>
              <td class="small text-nowrap"><?= h($r['nama_lengkap']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="print-only mt-4">
  <div class="row">
    <div class="col-6 small text-muted">Dicetak dari NERO &middot; Sistem Informasi Koperasi ULBI</div>
    <div class="col-6 text-end small">Kepala Koperasi: ____________________</div>
  </div>
</div>

<?php
$extra_js = '<script>
  var opBarang = document.getElementById("opBarang");
  var opSistem = document.getElementById("opSistem");
  var opFisik = document.getElementById("opFisik");
  var opSelisih = document.getElementById("opSelisih");
  var opSimpan = document.getElementById("opSimpan");

  function hitungSelisih() {
    var opsi = opBarang.options[opBarang.selectedIndex];
    var adaBarang = opBarang.value !== "";
    opFisik.disabled = !adaBarang;
    opSimpan.disabled = !adaBarang;

    if (!adaBarang) {
      opSistem.value = "-";
      opSelisih.value = "-";
      opSelisih.className = "form-control";
      return;
    }

    var stokSistem = parseInt(opsi.dataset.stok || "0", 10);
    var satuan = opsi.dataset.satuan || "";
    opSistem.value = stokSistem + " " + satuan;

    if (opFisik.value === "") {
      opSelisih.value = "-";
      opSelisih.className = "form-control";
      return;
    }

    var selisih = parseInt(opFisik.value, 10) - stokSistem;
    opSelisih.value = (selisih > 0 ? "+" : "") + selisih + " " + satuan;
    opSelisih.className = "form-control " + (selisih > 0 ? "nominal-in" : (selisih < 0 ? "nominal-out" : ""));
  }

  opBarang.addEventListener("change", function () {
    opFisik.value = "";
    hitungSelisih();
    if (opBarang.value !== "") {
      opFisik.focus();
    }
  });
  opFisik.addEventListener("input", hitungSelisih);
</script>';
require __DIR__ . '/includes/footer.php';
