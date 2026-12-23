<?php
require_once __DIR__ . '/config/auth.php';
require_login();
require_once __DIR__ . '/config/keuangan.php';

$owner = is_owner();

if ($owner) {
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
    $labelPeriode = tanggal_id($dari) . ' s.d. ' . tanggal_id($sampai);
    $judul = 'Laporan Keuangan';
} else {
    $dari = $sampai = date('Y-m-d');
    $labelPeriode = tanggal_id($dari);
    $judul = 'Laporan Keuangan Harian';
}

$saldoAwal = saldo_sebelum($koneksi, $dari);
$buku = susun_buku_kas(mutasi_keuangan($koneksi, $dari, $sampai), $saldoAwal);
$mutasi = $buku['mutasi'];
$harian = $buku['harian'];
$saldoAkhir = $buku['saldo_akhir'];
$totalPemasukan = total_mutasi($mutasi, 'pemasukan');
$totalPengeluaran = total_mutasi($mutasi, 'pengeluaran');
$arusBersih = $totalPemasukan - $totalPengeluaran;
$jumlahTransaksi = count($mutasi);

// Rincian per kategori: jumlah transaksi dan nominal
$kategori = [
    'Penjualan' => ['jenis' => 'pemasukan', 'jumlah' => 0, 'nominal' => 0.0],
    'Pembelian' => ['jenis' => 'pengeluaran', 'jumlah' => 0, 'nominal' => 0.0],
    'Setoran konsinyasi' => ['jenis' => 'pengeluaran', 'jumlah' => 0, 'nominal' => 0.0],
];
foreach ($mutasi as $m) {
    if (isset($kategori[$m['kategori']])) {
        $kategori[$m['kategori']]['jumlah']++;
        $kategori[$m['kategori']]['nominal'] += (float) $m['nominal'];
    }
}

if (($_GET['export'] ?? '') !== '') {
    require_once __DIR__ . '/config/export.php';
    $data = [['', '', 'Saldo awal periode', '', '', $saldoAwal]];
    foreach ($mutasi as $m) {
        $data[] = [$m['tanggal'], $m['no_bukti'], $m['keterangan'], $m['masuk'], $m['keluar'], $m['saldo']];
    }
    $data[] = ['', '', 'TOTAL', $totalPemasukan, $totalPengeluaran, $saldoAkhir];
    kirim_csv(
        'laporan-keuangan-' . $dari . '_' . $sampai . '.csv',
        ['Tanggal', 'No. Bukti', 'Keterangan', 'Pemasukan', 'Pengeluaran', 'Saldo'],
        $data
    );
}

$active = 'lap-keuangan';
$ikon = 'bx-wallet';
$aksi_tombol = '<a href="laporan-keuangan.php?export=1&amp;dari=' . h($dari) . '&amp;sampai=' . h($sampai) . '"
    class="btn btn-outline-primary no-print"><i class="bx bx-download me-1"></i>Export Excel</a>
  <button type="button" class="btn btn-primary no-print" onclick="window.print()">
  <i class="bx bx-printer me-1"></i>Cetak Laporan</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="print-only mb-4">
  <img src="assets/img/logo-nero.svg?v=3" alt="NERO" style="height:56px" class="mb-2" />
  <h5 class="fw-bold mb-1"><?= h($judul) ?> - NERO Koperasi ULBI</h5>
  <div class="small">Periode <?= $labelPeriode ?> &middot; Dicetak <?= tanggal_id(date('Y-m-d')) ?></div>
</div>

<?php if ($owner): ?>
  <div class="card mb-4 no-print">
    <div class="card-body">
      <form method="get" action="laporan-keuangan.php" class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label" for="dari">Dari Tanggal</label>
          <input type="date" class="form-control" id="dari" name="dari" value="<?= h($dari) ?>" />
        </div>
        <div class="col-md-4">
          <label class="form-label" for="sampai">Sampai Tanggal</label>
          <input type="date" class="form-control" id="sampai" name="sampai" value="<?= h($sampai) ?>" />
        </div>
        <div class="col-md-4">
          <button type="submit" class="btn btn-primary"><i class="bx bx-filter me-1"></i>Tampilkan</button>
        </div>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="card mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h5 class="mb-1">Rekap Keuangan Hari Ini</h5>
        <p class="mb-0 small text-muted">Kasir hanya memperoleh laporan keuangan harian.</p>
      </div>
      <span class="badge bg-label-warning"><?= tanggal_id($dari) ?></span>
    </div>
  </div>
<?php endif; ?>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-green mb-3"><i class="bx bx-down-arrow-circle"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($totalPemasukan) ?></div>
        <div class="kpi-label">Pemasukan</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-red mb-3"><i class="bx bx-up-arrow-circle"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($totalPengeluaran) ?></div>
        <div class="kpi-label">Pengeluaran</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-wallet"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($saldoAwal) ?></div>
        <div class="kpi-label">Saldo awal</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-coin-stack"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($saldoAkhir) ?></div>
        <div class="kpi-label">Saldo akhir</div>
      </div>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <h5 class="mb-0">Ringkasan Arus Kas</h5>
      <small class="text-muted"><?= $labelPeriode ?></small>
    </div>
    <span class="badge <?= $arusBersih >= 0 ? 'bg-label-success' : 'bg-label-danger' ?>">
      Arus kas bersih <?= ($arusBersih >= 0 ? '+' : '-') . rupiah(abs($arusBersih)) ?>
    </span>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>Sumber</th>
          <th>Jenis</th>
          <th class="text-center">Transaksi</th>
          <th class="text-end">Nominal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($kategori as $nama => $k): ?>
          <tr>
            <td class="fw-semibold"><?= h($nama) ?></td>
            <td>
              <span class="badge <?= $k['jenis'] === 'pemasukan' ? 'bg-label-success' : 'bg-label-danger' ?>">
                <?= $k['jenis'] === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran' ?>
              </span>
            </td>
            <td class="text-center"><?= $k['jumlah'] ?></td>
            <td class="text-end <?= $k['jenis'] === 'pemasukan' ? 'nominal-in' : 'nominal-out' ?>"><?= rupiah($k['nominal']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="3" class="text-end">Arus kas bersih (pemasukan &minus; pengeluaran)</th>
          <th class="text-end"><?= ($arusBersih >= 0 ? '' : '-') . rupiah(abs($arusBersih)) ?></th>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<?php if ($owner): ?>
  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Rekap Harian</h5>
      <small class="text-muted"><?= count($harian) ?> hari dengan transaksi</small>
    </div>
    <div class="table-responsive">
      <table class="table tabel-nero mb-0">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th class="text-end">Pemasukan</th>
            <th class="text-end">Pengeluaran</th>
            <th class="text-end">Saldo Akhir Hari</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($harian) === 0): ?>
            <tr><td colspan="4" class="empty-state"><i class="bx bx-info-circle"></i>Tidak ada transaksi keuangan pada periode ini.</td></tr>
          <?php else: ?>
            <?php foreach ($harian as $hr): ?>
              <tr>
                <td class="small text-nowrap"><?= tanggal_id($hr['tanggal']) ?></td>
                <td class="text-end nominal-in"><?= $hr['masuk'] > 0 ? rupiah($hr['masuk']) : '-' ?></td>
                <td class="text-end nominal-out"><?= $hr['keluar'] > 0 ? rupiah($hr['keluar']) : '-' ?></td>
                <td class="text-end fw-semibold"><?= rupiah($hr['saldo']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <th class="text-end">Total</th>
            <th class="text-end"><?= rupiah($totalPemasukan) ?></th>
            <th class="text-end"><?= rupiah($totalPengeluaran) ?></th>
            <th class="text-end"><?= rupiah($saldoAkhir) ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <div>
      <h5 class="mb-0">Detail Mutasi</h5>
      <small class="text-muted"><?= $labelPeriode ?> &middot; <?= $jumlahTransaksi ?> transaksi</small>
    </div>
    <span class="badge bg-label-success"><?= $owner ? 'Owner' : 'Kasir' ?></span>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>No. Bukti</th>
          <th>Keterangan</th>
          <th class="text-end">Pemasukan</th>
          <th class="text-end">Pengeluaran</th>
          <th class="text-end">Saldo</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($jumlahTransaksi === 0): ?>
          <tr><td colspan="6" class="empty-state"><i class="bx bx-wallet"></i>Belum ada mutasi keuangan pada periode ini.</td></tr>
        <?php else: ?>
          <?php foreach ($mutasi as $m): ?>
            <tr>
              <td class="small text-nowrap"><?= tanggal_id($m['tanggal']) ?></td>
              <td class="table-kode"><?= h($m['no_bukti']) ?></td>
              <td class="small"><?= h($m['keterangan']) ?></td>
              <td class="text-end text-nowrap <?= $m['masuk'] > 0 ? 'nominal-in' : 'text-muted' ?>"><?= $m['masuk'] > 0 ? rupiah($m['masuk']) : '-' ?></td>
              <td class="text-end text-nowrap <?= $m['keluar'] > 0 ? 'nominal-out' : 'text-muted' ?>"><?= $m['keluar'] > 0 ? rupiah($m['keluar']) : '-' ?></td>
              <td class="text-end text-nowrap fw-semibold"><?= rupiah($m['saldo']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="3" class="text-end">Total</th>
          <th class="text-end text-nowrap"><?= rupiah($totalPemasukan) ?></th>
          <th class="text-end text-nowrap"><?= rupiah($totalPengeluaran) ?></th>
          <th class="text-end text-nowrap"><?= rupiah($saldoAkhir) ?></th>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<div class="print-only mt-4">
  <div class="row">
    <div class="col-6 small text-muted">Dicetak dari NERO &middot; Sistem Informasi Koperasi ULBI</div>
    <div class="col-6 text-end small">Kepala Koperasi: ____________________</div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
