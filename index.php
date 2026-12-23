<?php
require_once __DIR__ . '/config/auth.php';
require_login();
require_once __DIR__ . '/config/keuangan.php';
require_once __DIR__ . '/config/penjualan.php';

function skalar($koneksi, $sql)
{
    $hasil = $koneksi->query($sql);
    $baris = $hasil->fetch_row();
    return (int) ($baris[0] ?? 0);
}

$owner = is_owner();
$user = current_user();

$hariIni = date('Y-m-d');
$mutasiHariIni = mutasi_keuangan($koneksi, $hariIni, $hariIni);
$pengeluaranHariIni = total_mutasi($mutasiHariIni, 'pengeluaran');
$jumlahPembelianHariIni = count(array_filter($mutasiHariIni, function ($m) {
    return $m['kategori'] === 'Pembelian';
}));

// Saldo kas = modal awal + penjualan - pembelian reguler - setoran konsinyasi (satu sumber dengan Buku Keuangan)
$saldoKas = saldo_kas_sekarang($koneksi);

$mutasiBulanIni = mutasi_keuangan($koneksi, date('Y-m-01'), date('Y-m-t'));
$pengeluaranBulanIni = total_mutasi($mutasiBulanIni, 'pengeluaran');

$labelBulan = [];
$namaBulanSingkat = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
for ($i = 5; $i >= 0; $i--) {
    $waktu = strtotime("-$i months", strtotime(date('Y-m-01')));
    $labelBulan[] = $namaBulanSingkat[(int) date('n', $waktu) - 1] . ' ' . date('y', $waktu);
}

// Data penjualan: owner melihat semua kasir, kasir hanya miliknya sendiri.
$idKasir = $owner ? null : (int) $user['id_user'];
$penjHariIni = penjualan_total($koneksi, $hariIni, $hariIni, $idKasir);
$penjBulanIni = penjualan_total($koneksi, date('Y-m-01'), date('Y-m-t'), $idKasir);
$returHariIni = penjualan_retur_hitung($koneksi, $hariIni, $idKasir);

$petaHarian = penjualan_per_hari($koneksi, date('Y-m-d', strtotime('-13 days')), $hariIni, $idKasir);
$labelHarian = [];
$dataHarian = [];
for ($i = 13; $i >= 0; $i--) {
    $waktu = strtotime("-$i days");
    $labelHarian[] = date('d/m', $waktu);
    $dataHarian[] = $petaHarian[date('Y-m-d', $waktu)] ?? 0;
}

$petaBulanan = penjualan_per_bulan(
    $koneksi,
    date('Y-m-d', strtotime('-5 months', strtotime(date('Y-m-01')))),
    date('Y-m-t'),
    $idKasir
);
$dataBulanan = [];
for ($i = 5; $i >= 0; $i--) {
    $waktu = strtotime("-$i months", strtotime(date('Y-m-01')));
    $dataBulanan[] = $petaBulanan[date('Y-m', $waktu)] ?? 0;
}
$total14Hari = array_sum($dataHarian);
$total6Bulan = array_sum($dataBulanan);
$konsinyasi = $owner ? konsinyasi_kewajiban($koneksi) : null;

if ($owner) {
    $totalBarang = skalar($koneksi, 'SELECT COUNT(*) FROM barang');
    $totalKategori = skalar($koneksi, 'SELECT COUNT(*) FROM kategori');
    $totalSupplier = skalar($koneksi, 'SELECT COUNT(*) FROM supplier');
    $stokMenipis = skalar($koneksi, 'SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum');

    $masukBulanIni = skalar($koneksi, "SELECT COUNT(*) FROM pembelian
      WHERE MONTH(tanggal_pembelian) = MONTH(CURDATE()) AND YEAR(tanggal_pembelian) = YEAR(CURDATE())");

    $ringkasanNilai = $koneksi->query('SELECT COALESCE(SUM(stok), 0) AS total_unit,
      COALESCE(SUM(stok * harga_beli), 0) AS total_nilai FROM barang')->fetch_assoc();
    $totalUnit = (int) $ringkasanNilai['total_unit'];
    $totalNilai = (float) $ringkasanNilai['total_nilai'];

    $petaMasuk = [];
    $q = $koneksi->query("SELECT DATE_FORMAT(m.tanggal_pembelian, '%Y-%m') AS ym, SUM(d.jumlah) AS total
      FROM pembelian m JOIN detail_pembelian d ON d.id_pembelian = m.id_pembelian
      GROUP BY ym");
    while ($r = $q->fetch_assoc()) {
        $petaMasuk[$r['ym']] = (int) $r['total'];
    }

    $dataMasuk = [];
    for ($i = 5; $i >= 0; $i--) {
        $waktu = strtotime("-$i months", strtotime(date('Y-m-01')));
        $kunci = date('Y-m', $waktu);
        $dataMasuk[] = $petaMasuk[$kunci] ?? 0;
    }
    $totalMasuk6 = array_sum($dataMasuk);

    $labelKategori = [];
    $dataKategori = [];
    $totalStokSemua = 0;
    $q = $koneksi->query('SELECT k.nama_kategori, COALESCE(SUM(b.stok), 0) AS total
      FROM kategori k LEFT JOIN barang b ON b.id_kategori = k.id_kategori
      GROUP BY k.id_kategori, k.nama_kategori
      HAVING total > 0
      ORDER BY total DESC');
    while ($r = $q->fetch_assoc()) {
        $labelKategori[] = $r['nama_kategori'];
        $dataKategori[] = (int) $r['total'];
        $totalStokSemua += (int) $r['total'];
    }

    $daftarMenipis = $koneksi->query("SELECT b.*, k.nama_kategori FROM barang b
      JOIN kategori k ON k.id_kategori = b.id_kategori
      WHERE b.stok <= b.stok_minimum
      ORDER BY (b.stok - b.stok_minimum) ASC, b.nama_barang ASC LIMIT 5");

    $topStokList = [];
    $q = $koneksi->query('SELECT b.nama_barang, b.satuan, b.stok, k.nama_kategori
      FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori
      ORDER BY b.stok DESC, b.nama_barang ASC LIMIT 5');
    while ($r = $q->fetch_assoc()) {
        $topStokList[] = $r;
    }
    $maksStok = 0;
    foreach ($topStokList as $t) {
        $maksStok = max($maksStok, (int) $t['stok']);
    }

    $masukTerakhir = $koneksi->query("SELECT m.id_pembelian, m.no_transaksi, m.tanggal_pembelian, s.nama_supplier,
      COALESCE(SUM(d.jumlah), 0) AS total_item
      FROM pembelian m
      JOIN supplier s ON s.id_supplier = m.id_supplier
      LEFT JOIN detail_pembelian d ON d.id_pembelian = m.id_pembelian
      GROUP BY m.id_pembelian, m.no_transaksi, m.tanggal_pembelian, s.nama_supplier
      ORDER BY m.tanggal_pembelian DESC, m.id_pembelian DESC LIMIT 6");

    $timeline = [];
    while ($m = $masukTerakhir->fetch_assoc()) {
        $timeline[] = [
            'id' => (int) $m['id_pembelian'],
            'judul' => $m['no_transaksi'],
            'meta' => 'Pembelian dari ' . $m['nama_supplier'],
            'tanggal' => $m['tanggal_pembelian'],
            'unit' => (int) $m['total_item'],
        ];
    }

    $warnaKategori = ['#f97316', '#fb923c', '#fbbf24', '#fdba74', '#c2410c', '#f59e0b', '#ffedd5'];
} else {
    $totalBarang = skalar($koneksi, 'SELECT COUNT(*) FROM barang');
    $stokMenipis = skalar($koneksi, 'SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum');

    $petaPengeluaran = [];
    $q = $koneksi->query("SELECT DATE_FORMAT(tanggal_pembelian, '%Y-%m') AS ym, SUM(total_pembelian) AS total
      FROM pembelian WHERE jenis = 'reguler'
      GROUP BY ym");
    while ($r = $q->fetch_assoc()) {
        $petaPengeluaran[$r['ym']] = (float) $r['total'];
    }

    $dataPengeluaran = [];
    for ($i = 5; $i >= 0; $i--) {
        $waktu = strtotime("-$i months", strtotime(date('Y-m-01')));
        $kunci = date('Y-m', $waktu);
        $dataPengeluaran[] = $petaPengeluaran[$kunci] ?? 0;
    }

    $pembelianTerakhir = $koneksi->query("SELECT m.id_pembelian, m.no_transaksi, m.tanggal_pembelian, s.nama_supplier,
      COALESCE(SUM(d.jumlah), 0) AS total_item,
      COALESCE(m.total_pembelian, 0) AS total_nilai
      FROM pembelian m
      JOIN supplier s ON s.id_supplier = m.id_supplier
      LEFT JOIN detail_pembelian d ON d.id_pembelian = m.id_pembelian
      GROUP BY m.id_pembelian, m.no_transaksi, m.tanggal_pembelian, s.nama_supplier, m.total_pembelian
      ORDER BY m.tanggal_pembelian DESC, m.id_pembelian DESC LIMIT 5");
}

$jam = (int) date('G');
if ($jam < 11) {
    $salam = 'Selamat Pagi';
} elseif ($jam < 15) {
    $salam = 'Selamat Siang';
} elseif ($jam < 19) {
    $salam = 'Selamat Sore';
} else {
    $salam = 'Selamat Malam';
}

$judul = 'Dashboard';
$active = 'dashboard';
$ikon = 'bx-home-circle';
require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="card hero-card h-100">
      <div class="card-body p-4 p-md-5 d-flex flex-column justify-content-center">
        <span class="badge bg-accent mb-3">Koperasi ULBI &middot; <?= tanggal_id(date('Y-m-d')) ?></span>
        <h3 class="hero-title fw-bold mb-2"><span id="salamWaktu"><?= $salam ?></span>,
          <?= h($user['nama_lengkap']) ?></h3>
        <?php if ($owner): ?>
          <p class="mb-4">Penjualan hari ini <strong><?= rupiah($penjHariIni['total']) ?></strong>
            dari <?= $penjHariIni['transaksi'] ?> transaksi. Ada <strong><?= $stokMenipis ?></strong>
            barang yang stoknya sudah mencapai batas minimum.</p>
          <div class="d-flex flex-wrap gap-2">
            <a href="penjualan.php?aksi=baru" class="btn btn-accent">
              <i class="bx bx-receipt me-1"></i>Transaksi Penjualan
            </a>
            <a href="purchasing.php?aksi=tambah" class="btn btn-outline-light">
              <i class="bx bx-cart me-1"></i>Catat Pembelian
            </a>
            <a href="inventory.php" class="btn btn-outline-light">
              <i class="bx bx-pie-chart-alt-2 me-1"></i>Analisis Inventory
            </a>
          </div>
        <?php else: ?>
          <p class="mb-4">Penjualan Anda hari ini <strong><?= rupiah($penjHariIni['total']) ?></strong>
            dari <?= $penjHariIni['transaksi'] ?> transaksi. Siap melayani pembeli berikutnya.</p>
          <div class="d-flex flex-wrap gap-2">
            <a href="penjualan.php?aksi=baru" class="btn btn-accent">
              <i class="bx bx-receipt me-1"></i>Transaksi Baru
            </a>
            <a href="buku-keuangan.php" class="btn btn-outline-light">
              <i class="bx bx-wallet me-1"></i>Buku Keuangan
            </a>
            <a href="laporan-keuangan.php" class="btn btn-outline-light">
              <i class="bx bx-file me-1"></i>Laporan Harian
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="row g-4">
      <?php if ($owner): ?>
        <div class="col-6">
          <div class="card kpi-card h-100">
            <div class="card-body">
              <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-package"></i></div>
              <div class="kpi-value"><?= $totalBarang ?></div>
              <div class="kpi-label">Jenis barang</div>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="card kpi-card h-100">
            <div class="card-body">
              <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-error-circle"></i></div>
              <div class="kpi-value"><?= $stokMenipis ?></div>
              <div class="kpi-label">Stok menipis</div>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="card kpi-card h-100">
            <div class="card-body">
              <div class="kpi-icon kpi-green mb-3"><i class="bx bx-cart"></i></div>
              <div class="kpi-value"><?= $masukBulanIni ?></div>
              <div class="kpi-label">Pembelian bulan ini</div>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="card kpi-card h-100">
            <div class="card-body">
              <div class="kpi-icon kpi-red mb-3"><i class="bx bx-wallet"></i></div>
              <div class="kpi-value fs-5"><?= rupiah($pengeluaranBulanIni) ?></div>
              <div class="kpi-label">Pengeluaran bulan ini</div>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="col-6">
          <div class="card kpi-card h-100">
            <div class="card-body">
              <div class="kpi-icon kpi-red mb-3"><i class="bx bx-up-arrow-circle"></i></div>
              <div class="kpi-value fs-5"><?= rupiah($pengeluaranHariIni) ?></div>
              <div class="kpi-label">Pengeluaran hari ini</div>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="card kpi-card h-100">
            <div class="card-body">
              <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-receipt"></i></div>
              <div class="kpi-value"><?= $jumlahPembelianHariIni ?></div>
              <div class="kpi-label">Pembelian hari ini</div>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="card kpi-card h-100">
            <div class="card-body">
              <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-wallet"></i></div>
              <div class="kpi-value fs-5"><?= rupiah($saldoKas) ?></div>
              <div class="kpi-label">Saldo kas</div>
            </div>
          </div>
        </div>
        <div class="col-6">
          <div class="card kpi-card h-100">
            <div class="card-body">
              <div class="kpi-icon kpi-green mb-3"><i class="bx bx-package"></i></div>
              <div class="kpi-value"><?= $totalBarang ?></div>
              <div class="kpi-label">Jenis barang</div>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($owner): ?>
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl">
      <a href="penjualan.php?aksi=baru" class="quick-tile h-100">
        <span class="quick-icon"><i class="bx bx-receipt"></i></span>
        <span>
          <span class="quick-title d-block">Penjualan</span>
          <span class="quick-sub">Kasir &amp; nota</span>
        </span>
      </a>
    </div>
    <div class="col-sm-6 col-xl">
      <a href="purchasing.php?aksi=tambah" class="quick-tile h-100">
        <span class="quick-icon"><i class="bx bx-cart"></i></span>
        <span>
          <span class="quick-title d-block">Pembelian</span>
          <span class="quick-sub">Catat pembelian stok</span>
        </span>
      </a>
    </div>
    <div class="col-sm-6 col-xl">
      <a href="inventory.php" class="quick-tile quick-red h-100">
        <span class="quick-icon"><i class="bx bx-pie-chart-alt-2"></i></span>
        <span>
          <span class="quick-title d-block">Analisis Inventory</span>
          <span class="quick-sub">Pergerakan &amp; status stok</span>
        </span>
      </a>
    </div>
    <div class="col-sm-6 col-xl">
      <a href="buku-keuangan.php" class="quick-tile quick-green h-100">
        <span class="quick-icon"><i class="bx bx-wallet"></i></span>
        <span>
          <span class="quick-title d-block">Buku Keuangan</span>
          <span class="quick-sub">Mutasi kas koperasi</span>
        </span>
      </a>
    </div>
    <div class="col-sm-6 col-xl">
      <a href="laporan.php" class="quick-tile quick-amber h-100">
        <span class="quick-icon"><i class="bx bx-file"></i></span>
        <span>
          <span class="quick-title d-block">Laporan</span>
          <span class="quick-sub">Laporan per modul</span>
        </span>
      </a>
    </div>
  </div>
<?php else: ?>
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
      <a href="penjualan.php?aksi=baru" class="quick-tile h-100">
        <span class="quick-icon"><i class="bx bx-receipt"></i></span>
        <span>
          <span class="quick-title d-block">Penjualan</span>
          <span class="quick-sub">Transaksi, nota &amp; retur</span>
        </span>
      </a>
    </div>
    <div class="col-sm-6 col-xl-4">
      <a href="buku-keuangan.php" class="quick-tile quick-green h-100">
        <span class="quick-icon"><i class="bx bx-wallet"></i></span>
        <span>
          <span class="quick-title d-block">Buku Keuangan</span>
          <span class="quick-sub">Lihat mutasi kas</span>
        </span>
      </a>
    </div>
    <div class="col-sm-6 col-xl-4">
      <a href="laporan-keuangan.php" class="quick-tile quick-amber h-100">
        <span class="quick-icon"><i class="bx bx-file"></i></span>
        <span>
          <span class="quick-title d-block">Laporan Harian</span>
          <span class="quick-sub">Rekap keuangan hari ini</span>
        </span>
      </a>
    </div>
  </div>
<?php endif; ?>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-green mb-3"><i class="bx bx-money"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($penjHariIni['total']) ?></div>
        <div class="kpi-label">Total penjualan hari ini</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-trending-up"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($penjBulanIni['total']) ?></div>
        <div class="kpi-label">Pendapatan bulan ini (<?= $penjBulanIni['transaksi'] ?> transaksi)</div>
      </div>
    </div>
  </div>
  <?php if ($owner): ?>
    <div class="col-md-6 col-xl-3">
      <div class="card kpi-card h-100">
        <div class="card-body">
          <div class="kpi-icon kpi-red mb-3"><i class="bx bx-transfer-alt"></i></div>
          <div class="kpi-value fs-5"><?= rupiah($konsinyasi['harus']) ?></div>
          <div class="kpi-label">Konsinyasi harus disetor</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card kpi-card h-100">
        <div class="card-body">
          <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-coin-stack"></i></div>
          <div class="kpi-value fs-5"><?= rupiah($saldoKas) ?></div>
          <div class="kpi-label">Saldo kas</div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="col-md-6 col-xl-3">
      <div class="card kpi-card h-100">
        <div class="card-body">
          <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-receipt"></i></div>
          <div class="kpi-value"><?= $penjHariIni['transaksi'] ?></div>
          <div class="kpi-label">Transaksi hari ini</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card kpi-card h-100">
        <div class="card-body">
          <div class="kpi-icon kpi-red mb-3"><i class="bx bx-undo"></i></div>
          <div class="kpi-value"><?= $returHariIni ?></div>
          <div class="kpi-label">Retur hari ini</div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<div class="row g-4 mb-4">
  <div class="<?= $owner ? 'col-xl-8' : 'col-12' ?>">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <h5 class="mb-0">Grafik Pendapatan</h5>
          <small class="text-muted" id="ketPendapatan">14 hari terakhir &middot; rupiah, tanpa transaksi retur</small>
        </div>
        <div class="btn-group btn-group-sm" role="group" aria-label="Periode grafik">
          <button type="button" class="btn btn-primary" id="btnHarian">14 hari</button>
          <button type="button" class="btn btn-outline-primary" id="btnBulanan">6 bulan</button>
        </div>
      </div>
      <div class="card-body">
        <div id="chartPendapatan"></div>
        <div class="chart-summary">
          <div class="chart-summary-item">
            <span class="chart-summary-icon grad-masuk"><i class="bx bx-money"></i></span>
            <span>
              <span class="chart-summary-label d-block" id="labelTotalPendapatan">Total 14 hari</span>
              <span class="chart-summary-value" id="nilaiTotalPendapatan"><?= rupiah($total14Hari) ?></span>
            </span>
          </div>
          <a href="penjualan.php" class="chart-summary-link ms-auto">
            Lihat penjualan <i class="bx bx-right-arrow-alt"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
  <?php if ($owner): ?>
    <div class="col-xl-4">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-0">Konsinyasi Harus Disetor</h5>
            <small class="text-muted">penjualan titip jual &middot; per supplier</small>
          </div>
          <a href="konsinyasi.php" class="btn btn-sm btn-outline-primary no-print">Kelola</a>
        </div>
        <div class="card-body">
          <div class="fs-4 fw-bold mb-1"><?= rupiah($konsinyasi['harus']) ?></div>
          <div class="small text-muted mb-3">
            Terjual (harga setor) <?= rupiah($konsinyasi['wajib']) ?> &middot;
            sudah disetor <?= rupiah($konsinyasi['disetor']) ?>
          </div>
          <?php if (count($konsinyasi['rows']) === 0): ?>
            <div class="empty-state py-4">
              <i class="bx bx-transfer-alt"></i>
              Belum ada penjualan barang konsinyasi.
            </div>
          <?php else: ?>
            <?php foreach (array_slice($konsinyasi['rows'], 0, 5) as $k): ?>
              <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="min-w-0 me-3">
                  <div class="fw-semibold small text-truncate"><?= h($k['supplier']) ?></div>
                  <div class="rank-sub"><?= $k['unit'] ?> unit terjual &middot; disetor <?= rupiah($k['disetor']) ?></div>
                </div>
                <span class="badge <?= $k['harus'] > 0 ? 'bg-label-danger' : 'bg-label-success' ?> text-nowrap">
                  <?= $k['harus'] > 0 ? rupiah($k['harus']) : 'Lunas' ?>
                </span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php if ($owner): ?>
  <div class="row g-4 mb-4">
    <div class="col-xl-8">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <h5 class="mb-0">Arus Barang Masuk</h5>
            <small class="text-muted">6 bulan terakhir &middot; jumlah unit dibeli</small>
          </div>
          <div class="chart-legend">
            <span class="chart-legend-item"><span class="chart-dot grad-masuk"></span>Pembelian</span>
          </div>
        </div>
        <div class="card-body">
          <div id="chartMasukKeluar"></div>

          <div class="chart-summary">
            <div class="chart-summary-item">
              <span class="chart-summary-icon grad-masuk"><i class="bx bx-cart"></i></span>
              <span>
                <span class="chart-summary-label d-block">Total pembelian</span>
                <span class="chart-summary-value"><?= number_format($totalMasuk6, 0, ',', '.') ?> <small>unit</small></span>
              </span>
            </div>
            <a href="purchasing.php" class="chart-summary-link ms-auto">
              Lihat pembelian <i class="bx bx-right-arrow-alt"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-4">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Komposisi Stok</h5>
          <small class="text-muted">per kategori</small>
        </div>
        <div class="card-body">
          <div class="chart-donut-wrap">
            <div id="chartKategori"></div>
            <div class="donut-center">
              <span class="donut-total"><?= number_format($totalStokSemua, 0, ',', '.') ?></span>
              <span class="donut-label">unit tersimpan</span>
            </div>
          </div>
          <div class="legend-list mt-3">
            <?php foreach ($labelKategori as $i => $nama): ?>
              <?php
              $nilaiKategori = $dataKategori[$i];
              $persenKategori = $totalStokSemua > 0 ? (int) round($nilaiKategori / $totalStokSemua * 100) : 0;
              ?>
              <div class="legend-item">
                <span class="legend-dot" style="background: <?= $warnaKategori[$i % count($warnaKategori)] ?>"></span>
                <span class="text-truncate"><?= h($nama) ?></span>
                <span class="legend-value ms-auto"><?= number_format($nilaiKategori, 0, ',', '.') ?>
                  <small class="text-muted fw-normal">(<?= $persenKategori ?>%)</small>
                </span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php $kolomRingkas = 'col-lg-4'; ?>
  <div class="row g-4 mb-4">
    <div class="col-lg-4">
      <div class="card value-card h-100">
        <div class="card-body d-flex flex-column">
          <i class="bx bx-wallet-alt value-icon"></i>
          <span class="value-label mb-2">Nilai Persediaan</span>
          <span class="value-num"><?= rupiah($totalNilai) ?></span>
          <span class="value-sub mt-2">Total <?= number_format($totalUnit, 0, ',', '.') ?> unit dari
            <?= $totalBarang ?> jenis barang</span>
          <div class="mt-auto pt-3 d-flex flex-wrap gap-2">
            <span class="value-chip"><i class="bx bx-purchase-tag-alt"></i>Harga beli</span>
            <span class="value-chip"><i class="bx bx-buildings"></i><?= $totalSupplier ?> supplier</span>
          </div>
        </div>
      </div>
    </div>

    <div class="<?= $kolomRingkas ?>">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Perlu Restock</h5>
          <a href="barang.php" class="small text-decoration-none">Lihat semua</a>
        </div>
        <div class="card-body">
          <?php if ($daftarMenipis->num_rows === 0): ?>
            <div class="empty-state py-4">
              <i class="bx bx-check-shield"></i>
              Semua stok aman.
            </div>
          <?php else: ?>
            <?php while ($b = $daftarMenipis->fetch_assoc()): ?>
              <?php
              $minimum = (int) $b['stok_minimum'];
              $stok = (int) $b['stok'];
              $rasio = $minimum > 0 ? min(100, (int) round($stok / ($minimum * 2) * 100)) : 100;
              ?>
              <div class="mb-3">
                <div class="stok-meta">
                  <span class="fw-semibold text-truncate me-2"><?= h($b['nama_barang']) ?></span>
                  <span class="text-nowrap"><?= $stok ?> / min <?= $minimum ?></span>
                </div>
                <div class="stok-bar is-danger"><span style="width: <?= max(6, $rasio) ?>%"></span></div>
                <div class="small text-muted mt-1"><?= h($b['nama_kategori']) ?> &middot; <?= h($b['satuan']) ?></div>
              </div>
            <?php endwhile; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="<?= $kolomRingkas ?>">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Stok Terbanyak</h5>
          <small class="text-muted">saat ini</small>
        </div>
        <div class="card-body">
          <?php if (count($topStokList) === 0): ?>
            <div class="empty-state py-4">
              <i class="bx bx-package"></i>
              Belum ada data barang.
            </div>
          <?php else: ?>
            <?php foreach ($topStokList as $i => $t): ?>
              <?php $lebar = $maksStok > 0 ? (int) round((int) $t['stok'] / $maksStok * 100) : 0; ?>
              <div class="<?= $i < count($topStokList) - 1 ? 'mb-3' : '' ?>">
                <div class="rank-row <?= $i === 0 ? 'top-1' : '' ?> mb-1">
                  <span class="rank-no"><?= $i + 1 ?></span>
                  <div class="flex-grow-1 min-w-0">
                    <div class="rank-name text-truncate"><?= h($t['nama_barang']) ?></div>
                    <div class="rank-sub"><?= (int) $t['stok'] ?> <?= h($t['satuan']) ?> &middot;
                      <?= h($t['nama_kategori']) ?></div>
                  </div>
                </div>
                <div class="stok-bar is-ok"><span style="width: <?= max(6, $lebar) ?>%"></span></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Pembelian Terbaru</h5>
          <a href="purchasing.php" class="small text-decoration-none">Lihat semua</a>
        </div>
        <div class="card-body">
          <?php if (count($timeline) === 0): ?>
            <div class="empty-state py-4">
              <i class="bx bx-time-five"></i>
              Belum ada transaksi pembelian.
            </div>
          <?php else: ?>
            <div class="nero-timeline">
              <?php foreach ($timeline as $t): ?>
                <div class="timeline-item is-in">
                  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                      <div class="timeline-title">
                        <a href="purchasing.php?detail=<?= $t['id'] ?>"
                          class="text-decoration-none"><?= h($t['judul']) ?></a>
                        <span class="badge bg-label-warning ms-1">Pembelian</span>
                      </div>
                      <div class="timeline-meta"><?= h($t['meta']) ?> &middot; <?= $t['unit'] ?> unit</div>
                    </div>
                    <div class="timeline-time text-nowrap"><?= tanggal_id($t['tanggal']) ?></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php else: ?>
  <div class="row g-4 mb-4">
    <div class="col-xl-7">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <h5 class="mb-0">Arus Pengeluaran</h5>
            <small class="text-muted">6 bulan terakhir &middot; rupiah</small>
          </div>
          <div class="chart-legend">
            <span class="chart-legend-item"><span class="chart-dot grad-keluar"></span>Pengeluaran</span>
          </div>
        </div>
        <div class="card-body">
          <div id="chartKas"></div>
        </div>
      </div>
    </div>
    <div class="col-xl-5">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0">Pembelian Terbaru</h5>
          <small class="text-muted"><?= rupiah($pengeluaranBulanIni) ?> bulan ini</small>
        </div>
        <div class="card-body">
          <?php if ($pembelianTerakhir->num_rows === 0): ?>
            <div class="empty-state py-4">
              <i class="bx bx-cart"></i>
              Belum ada transaksi pembelian.
            </div>
          <?php else: ?>
            <?php while ($p = $pembelianTerakhir->fetch_assoc()): ?>
              <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="min-w-0 me-3">
                  <div class="table-kode text-truncate"><?= h($p['no_transaksi']) ?></div>
                  <div class="rank-sub text-truncate"><?= h($p['nama_supplier']) ?> &middot; <?= tanggal_id($p['tanggal_pembelian']) ?></div>
                </div>
                <div class="text-end text-nowrap">
                  <div class="fw-semibold small"><?= rupiah($p['total_nilai']) ?></div>
                  <div class="rank-sub"><?= (int) $p['total_item'] ?> unit</div>
                </div>
              </div>
            <?php endwhile; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php
if ($owner) {
    $extra_js = '<script src="assets/vendor/libs/apex-charts/apexcharts.js"></script>
<script>
  var labelBulan = ' . json_encode($labelBulan) . ';
  var dataMasuk = ' . json_encode($dataMasuk) . ';
  var labelKategori = ' . json_encode($labelKategori) . ';
  var dataKategori = ' . json_encode($dataKategori) . ';
  var warnaKategori = ' . json_encode($warnaKategori) . ';

  function temaSekarang() {
    return document.documentElement.getAttribute("data-theme-mode") === "dark";
  }
  var dark = temaSekarang();
  var warnaSumbu = dark ? "#c9ab98" : "#9a6b4f";
  var warnaGrid = dark ? "#3a2a22" : "#f6e3d5";
  var warnaKartu = dark ? "#211812" : "#fff";

  var chart = new ApexCharts(document.querySelector("#chartMasukKeluar"), {
    chart: {
      type: "bar", height: 300, toolbar: { show: false }, fontFamily: "IBM Plex Sans, sans-serif",
      dropShadow: { enabled: true, top: 4, left: 0, blur: 6, opacity: 0.14 }
    },
    series: [
      { name: "Pembelian", data: dataMasuk }
    ],
    colors: ["#fbbf24"],
    fill: {
      type: "gradient",
      gradient: { shade: "light", type: "vertical", shadeIntensity: 0.45, opacityFrom: 1, opacityTo: 1, stops: [0, 100] }
    },
    plotOptions: { bar: { columnWidth: "48%", borderRadius: 10, borderRadiusApplication: "end" } },
    dataLabels: { enabled: false },
    stroke: { show: false },
    xaxis: { categories: labelBulan, axisBorder: { show: false }, axisTicks: { show: false },
      labels: { style: { colors: warnaSumbu, fontSize: "11px", fontWeight: 500 } } },
    yaxis: { tickAmount: 4, labels: { style: { colors: warnaSumbu, fontSize: "11px" } } },
    grid: { borderColor: warnaGrid, strokeDashArray: 4, padding: { left: 4, right: 4 } },
    legend: { show: false },
    tooltip: { theme: dark ? "dark" : "light", shared: true, intersect: false,
      y: { formatter: function (v) { return v + " unit"; } } }
  });
  chart.render();

  var chartKategori = new ApexCharts(document.querySelector("#chartKategori"), {
    chart: { type: "donut", height: 240, fontFamily: "IBM Plex Sans, sans-serif" },
    series: dataKategori,
    labels: labelKategori,
    colors: warnaKategori,
    stroke: { width: 3, colors: [warnaKartu] },
    dataLabels: { enabled: false },
    legend: { show: false },
    plotOptions: { pie: { expandOnClick: false, donut: { size: "72%" } } },
    tooltip: { theme: dark ? "dark" : "light", y: { formatter: function (v) { return v + " unit"; } } }
  });
  chartKategori.render();

  document.addEventListener("nero-theme-change", function (e) {
    var gelap = e.detail === "dark";
    var sumbu = gelap ? "#c9ab98" : "#9a6b4f";
    var grid = gelap ? "#3a2a22" : "#f6e3d5";
    var kartu = gelap ? "#211812" : "#fff";
    chart.updateOptions({
      xaxis: { labels: { style: { colors: sumbu } } },
      yaxis: { labels: { style: { colors: sumbu } } },
      grid: { borderColor: grid },
      tooltip: { theme: gelap ? "dark" : "light" }
    });
    chartKategori.updateOptions({
      stroke: { colors: [kartu] },
      tooltip: { theme: gelap ? "dark" : "light" }
    });
  });

  function salamDariJam(jam) {
    if (jam < 11) return "Selamat Pagi";
    if (jam < 15) return "Selamat Siang";
    if (jam < 19) return "Selamat Sore";
    return "Selamat Malam";
  }

  function perbaruiSalam() {
    var el = document.getElementById("salamWaktu");
    if (el) {
      el.textContent = salamDariJam(new Date().getHours());
    }
  }

  perbaruiSalam();
  setInterval(perbaruiSalam, 60000);
  document.addEventListener("visibilitychange", function () {
    if (!document.hidden) {
      perbaruiSalam();
    }
  });
</script>';
} else {
    $extra_js = '<script src="assets/vendor/libs/apex-charts/apexcharts.js"></script>
<script>
  var labelBulan = ' . json_encode($labelBulan) . ';
  var dataPengeluaran = ' . json_encode($dataPengeluaran) . ';

  function temaSekarang() {
    return document.documentElement.getAttribute("data-theme-mode") === "dark";
  }
  var dark = temaSekarang();
  var warnaSumbu = dark ? "#c9ab98" : "#9a6b4f";
  var warnaGrid = dark ? "#3a2a22" : "#f6e3d5";

  function rupiahJs(angka) {
    return "Rp " + Math.round(angka).toLocaleString("id-ID");
  }

  function ringkasRupiah(v) {
    return v >= 1000000 ? (v / 1000000).toFixed(1) + " jt" : (v / 1000).toFixed(0) + " rb";
  }

  var chartKas = new ApexCharts(document.querySelector("#chartKas"), {
    chart: {
      type: "bar", height: 300, toolbar: { show: false }, fontFamily: "IBM Plex Sans, sans-serif",
      dropShadow: { enabled: true, top: 4, left: 0, blur: 6, opacity: 0.14 }
    },
    series: [
      { name: "Pengeluaran", data: dataPengeluaran }
    ],
    colors: ["#ea580c"],
    fill: {
      type: "gradient",
      gradient: { shade: "light", type: "vertical", shadeIntensity: 0.45, opacityFrom: 1, opacityTo: 1, stops: [0, 100] }
    },
    plotOptions: { bar: { columnWidth: "48%", borderRadius: 10, borderRadiusApplication: "end" } },
    dataLabels: { enabled: false },
    stroke: { show: false },
    xaxis: { categories: labelBulan, axisBorder: { show: false }, axisTicks: { show: false },
      labels: { style: { colors: warnaSumbu, fontSize: "11px", fontWeight: 500 } } },
    yaxis: { tickAmount: 4, labels: { style: { colors: warnaSumbu, fontSize: "11px" },
      formatter: ringkasRupiah } },
    grid: { borderColor: warnaGrid, strokeDashArray: 4, padding: { left: 4, right: 4 } },
    legend: { show: false },
    tooltip: { theme: dark ? "dark" : "light", shared: true, intersect: false,
      y: { formatter: function (v) { return rupiahJs(v); } } }
  });
  chartKas.render();

  document.addEventListener("nero-theme-change", function (e) {
    var gelap = e.detail === "dark";
    var sumbu = gelap ? "#c9ab98" : "#9a6b4f";
    var grid = gelap ? "#3a2a22" : "#f6e3d5";
    chartKas.updateOptions({
      xaxis: { labels: { style: { colors: sumbu } } },
      yaxis: { labels: { style: { colors: sumbu }, formatter: ringkasRupiah } },
      grid: { borderColor: grid },
      tooltip: { theme: gelap ? "dark" : "light" }
    });
  });

  function salamDariJam(jam) {
    if (jam < 11) return "Selamat Pagi";
    if (jam < 15) return "Selamat Siang";
    if (jam < 19) return "Selamat Sore";
    return "Selamat Malam";
  }

  function perbaruiSalam() {
    var el = document.getElementById("salamWaktu");
    if (el) {
      el.textContent = salamDariJam(new Date().getHours());
    }
  }

  perbaruiSalam();
  setInterval(perbaruiSalam, 60000);
  document.addEventListener("visibilitychange", function () {
    if (!document.hidden) {
      perbaruiSalam();
    }
  });
</script>';
}
$extra_js .= '<script>
  var labelHarian = ' . json_encode($labelHarian) . ';
  var labelBulanPend = ' . json_encode($labelBulan) . ';
  var dataHarianPend = ' . json_encode($dataHarian) . ';
  var dataBulananPend = ' . json_encode($dataBulanan) . ';
  var totalHarianPend = ' . json_encode((float) $total14Hari) . ';
  var totalBulananPend = ' . json_encode((float) $total6Bulan) . ';
</script>' . <<<'JS'
<script>
  (function () {
    function rp(n) { return "Rp " + Math.round(n).toLocaleString("id-ID"); }
    function ringkas(v) {
      if (v >= 1000000) return (v / 1000000).toFixed(1).replace(".", ",") + " jt";
      if (v >= 1000) return Math.round(v / 1000) + " rb";
      return Math.round(v);
    }
    var gelap = document.documentElement.getAttribute("data-theme-mode") === "dark";
    var sumbu = gelap ? "#c9ab98" : "#9a6b4f";
    var grid = gelap ? "#3a2a22" : "#f6e3d5";

    var warnaUtama = (getComputedStyle(document.documentElement).getPropertyValue("--ev-primary") || "").trim() || "#f97316";
    var chartPend = new ApexCharts(document.querySelector("#chartPendapatan"), {
      chart: { type: "area", height: 300, toolbar: { show: false }, fontFamily: "IBM Plex Sans, sans-serif", zoom: { enabled: false } },
      series: [{ name: "Pendapatan", data: dataHarianPend }],
      colors: [warnaUtama],
      stroke: { curve: "smooth", width: 3 },
      fill: { type: "gradient", gradient: { shadeIntensity: 1, opacityFrom: 0.38, opacityTo: 0.02, stops: [0, 100] } },
      markers: { size: 3, strokeWidth: 0, hover: { size: 6 } },
      dataLabels: { enabled: false },
      xaxis: { categories: labelHarian, axisBorder: { show: false }, axisTicks: { show: false },
        labels: { style: { colors: sumbu, fontSize: "11px" } } },
      yaxis: { min: 0, tickAmount: 4, labels: { style: { colors: sumbu, fontSize: "11px" }, formatter: ringkas } },
      grid: { borderColor: grid, strokeDashArray: 4, padding: { left: 4, right: 4 } },
      legend: { show: false },
      tooltip: { theme: gelap ? "dark" : "light", y: { formatter: function (v) { return rp(v); } } }
    });
    chartPend.render();

    var btnHarian = document.getElementById("btnHarian");
    var btnBulanan = document.getElementById("btnBulanan");

    function pilih(harian) {
      chartPend.updateOptions({
        series: [{ name: "Pendapatan", data: harian ? dataHarianPend : dataBulananPend }],
        xaxis: { categories: harian ? labelHarian : labelBulanPend }
      });
      btnHarian.className = "btn " + (harian ? "btn-primary" : "btn-outline-primary");
      btnBulanan.className = "btn " + (harian ? "btn-outline-primary" : "btn-primary");
      document.getElementById("ketPendapatan").textContent =
        (harian ? "14 hari terakhir" : "6 bulan terakhir") + " \u00b7 rupiah, tanpa transaksi retur";
      document.getElementById("labelTotalPendapatan").textContent = harian ? "Total 14 hari" : "Total 6 bulan";
      document.getElementById("nilaiTotalPendapatan").textContent = rp(harian ? totalHarianPend : totalBulananPend);
    }
    btnHarian.addEventListener("click", function () { pilih(true); });
    btnBulanan.addEventListener("click", function () { pilih(false); });

    document.addEventListener("nero-theme-change", function (e) {
      var g = e.detail === "dark";
      chartPend.updateOptions({
        xaxis: { labels: { style: { colors: g ? "#c9ab98" : "#9a6b4f" } } },
        yaxis: { labels: { style: { colors: g ? "#c9ab98" : "#9a6b4f" }, formatter: ringkas } },
        grid: { borderColor: g ? "#3a2a22" : "#f6e3d5" },
        tooltip: { theme: g ? "dark" : "light" }
      });
    });
  })();
</script>
JS;
require __DIR__ . '/includes/footer.php';
