<?php
require_once __DIR__ . '/config/auth.php';
require_owner();

$hari = (int) ($_GET['hari'] ?? 30);
if (!in_array($hari, [30, 60, 90, 180], true)) {
    $hari = 30;
}

$statusFilter = $_GET['status'] ?? 'semua';
if (!in_array($statusFilter, ['semua', 'fast', 'slow', 'dead'], true)) {
    $statusFilter = 'semua';
}

$ringkasan = $koneksi->query('SELECT COUNT(*) AS jenis, COALESCE(SUM(stok), 0) AS unit,
  COALESCE(SUM(stok * harga_beli), 0) AS nilai,
  COALESCE(SUM(stok <= stok_minimum), 0) AS menipis FROM barang')->fetch_assoc();
$totalBarang = (int) $ringkasan['jenis'];
$totalUnit = (int) $ringkasan['unit'];
$nilaiPersediaan = (float) $ringkasan['nilai'];
$stokMenipis = (int) $ringkasan['menipis'];

$stmt = $koneksi->prepare('SELECT b.id_barang, b.kode_barang, b.nama_barang, b.satuan, b.stok, b.stok_minimum,
    b.harga_beli, k.nama_kategori, COALESCE(x.dibeli, 0) AS dibeli
  FROM barang b
  JOIN kategori k ON k.id_kategori = b.id_kategori
  LEFT JOIN (
    SELECT d.id_barang, SUM(d.jumlah) AS dibeli
    FROM detail_pembelian d
    JOIN pembelian kk ON kk.id_pembelian = d.id_pembelian
    WHERE kk.tanggal_pembelian >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
    GROUP BY d.id_barang
  ) x ON x.id_barang = b.id_barang
  ORDER BY dibeli DESC, b.nama_barang ASC');
$stmt->bind_param('i', $hari);
$stmt->execute();
$semuaBarang = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ambangCepat = max(1, (int) round(10 * $hari / 30));
$jumlahCepat = 0;
$jumlahLambat = 0;
$jumlahMati = 0;
$maksDibeli = 1;

foreach ($semuaBarang as &$b) {
    $b['dibeli'] = (int) $b['dibeli'];
    $b['per_hari'] = $hari > 0 ? $b['dibeli'] / $hari : 0;
    if ($b['dibeli'] >= $ambangCepat) {
        $b['status'] = 'fast';
        $jumlahCepat++;
    } elseif ($b['dibeli'] > 0) {
        $b['status'] = 'slow';
        $jumlahLambat++;
    } else {
        $b['status'] = 'dead';
        $jumlahMati++;
    }
    $maksDibeli = max($maksDibeli, $b['dibeli']);
}
unset($b);

$tampil = $statusFilter === 'semua'
    ? $semuaBarang
    : array_values(array_filter($semuaBarang, function ($b) use ($statusFilter) {
        return $b['status'] === $statusFilter;
    }));

$topCepat = array_slice(array_values(array_filter($semuaBarang, function ($b) {
    return $b['status'] === 'fast';
})), 0, 5);

$stokMati = array_slice(array_values(array_filter($semuaBarang, function ($b) {
    return $b['status'] === 'dead';
})), 0, 6);

$totalDibeliTampil = 0;
foreach ($tampil as $t) {
    $totalDibeliTampil += $t['dibeli'];
}

$judul = 'Analisis Inventory';
$active = 'inventory';
$ikon = 'bx-pie-chart-alt-2';
$aksi_tombol = '<button type="button" class="btn btn-primary no-print" onclick="window.print()">
  <i class="bx bx-printer me-1"></i>Cetak Analisis</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="print-only mb-4">
  <img src="assets/img/logo-nero.svg?v=3" alt="NERO" style="height:56px" class="mb-2" />
  <h5 class="fw-bold mb-1">Analisis Inventory - NERO Koperasi ULBI</h5>
  <div class="small">Periode pembelian <?= $hari ?> hari terakhir &middot; Dicetak <?= tanggal_id(date('Y-m-d')) ?></div>
</div>

<div class="card mb-4 no-print">
  <div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="form-section-title me-1">Periode</span>
        <?php foreach ([30, 60, 90, 180] as $p): ?>
          <a href="inventory.php?hari=<?= $p ?>&status=<?= h($statusFilter) ?>"
            class="btn btn-sm <?= $hari === $p ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $p ?> hari</a>
        <?php endforeach; ?>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="form-section-title me-1">Status</span>
        <?php
        $opsiStatus = ['semua' => 'Semua', 'fast' => 'Sering direstock', 'slow' => 'Jarang direstock', 'dead' => 'Belum direstock'];
        foreach ($opsiStatus as $kunci => $label): ?>
          <a href="inventory.php?hari=<?= $hari ?>&status=<?= $kunci ?>"
            class="btn btn-sm <?= $statusFilter === $kunci ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $label ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4 analisis-kpi">
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-package"></i></div>
        <div class="kpi-value"><?= $totalBarang ?></div>
        <div class="kpi-label">Jenis barang</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-green mb-3"><i class="bx bx-trending-up"></i></div>
        <div class="kpi-value"><?= $jumlahCepat ?></div>
        <div class="kpi-label">Sering direstock (&ge; <?= $ambangCepat ?> unit/<?= $hari ?> hari)</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-red mb-3"><i class="bx bx-pause-circle"></i></div>
        <div class="kpi-value"><?= $jumlahMati ?></div>
        <div class="kpi-label">Belum direstock</div>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100">
      <div class="card-body">
        <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-wallet-alt"></i></div>
        <div class="kpi-value fs-5"><?= rupiah($nilaiPersediaan) ?></div>
        <div class="kpi-label">Nilai persediaan</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4 analisis-rank">
  <div class="col-xl-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Sering Direstock</h5>
        <small class="text-muted">top 5 &middot; <?= $hari ?> hari</small>
      </div>
      <div class="card-body">
        <?php if (count($topCepat) === 0): ?>
          <div class="empty-state py-4">
            <i class="bx bx-trending-up"></i>
            Belum ada barang yang sering direstock pada periode ini.
          </div>
        <?php else: ?>
          <?php foreach ($topCepat as $i => $t): ?>
            <?php $lebar = (int) round($t['dibeli'] / $maksDibeli * 100); ?>
            <div class="<?= $i < count($topCepat) - 1 ? 'mb-3' : '' ?>">
              <div class="rank-row <?= $i === 0 ? 'top-1' : '' ?> mb-1">
                <span class="rank-no"><?= $i + 1 ?></span>
                <div class="flex-grow-1 min-w-0">
                  <div class="rank-name text-truncate"><?= h($t['nama_barang']) ?></div>
                  <div class="rank-sub"><?= $t['dibeli'] ?> <?= h($t['satuan']) ?> dibeli &middot;
                    sisa stok <?= (int) $t['stok'] ?></div>
                </div>
              </div>
              <div class="stok-bar is-ok"><span style="width: <?= max(6, $lebar) ?>%"></span></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-6">
    <div class="card h-100">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Belum Direstock</h5>
        <small class="text-muted"><?= $hari ?> hari terakhir</small>
      </div>
      <div class="card-body">
        <?php if (count($stokMati) === 0): ?>
          <div class="empty-state py-4">
            <i class="bx bx-check-shield"></i>
            Semua barang pernah direstock pada periode ini.
          </div>
        <?php else: ?>
          <?php foreach ($stokMati as $i => $d): ?>
            <div class="d-flex justify-content-between align-items-center <?= $i < count($stokMati) - 1 ? 'mb-3' : '' ?>">
              <div class="min-w-0 me-3">
                <div class="fw-semibold text-truncate small"><?= h($d['nama_barang']) ?></div>
                <div class="rank-sub"><?= h($d['nama_kategori']) ?> &middot; stok <?= (int) $d['stok'] ?>
                  <?= h($d['satuan']) ?></div>
              </div>
              <span class="badge bg-label-danger text-nowrap">0 dibeli</span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="card analisis-table">
  <div class="card-header d-flex justify-content-between align-items-center">
    <div>
      <h5 class="mb-0">Analisis per Barang</h5>
      <small class="text-muted">Klasifikasi berdasarkan unit dibeli <?= $hari ?> hari terakhir</small>
    </div>
    <span class="badge bg-label-warning"><?= count($tampil) ?> barang</span>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>Barang</th>
          <th>Kategori</th>
          <th class="text-center">Stok</th>
          <th class="text-center">Dibeli</th>
          <th class="text-center">Rata-rata/hari</th>
          <th class="text-center">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($tampil) === 0): ?>
          <tr>
            <td colspan="6" class="empty-state"><i class="bx bx-info-circle"></i>Tidak ada barang pada kategori status ini.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($tampil as $b): ?>
            <tr>
              <td>
                <div class="fw-semibold small"><?= h($b['nama_barang']) ?></div>
                <small class="text-muted table-kode"><?= h($b['kode_barang']) ?></small>
              </td>
              <td class="small"><?= h($b['nama_kategori']) ?></td>
              <td class="text-center">
                <?= (int) $b['stok'] ?> <?= h($b['satuan']) ?>
                <?php if ((int) $b['stok'] <= (int) $b['stok_minimum']): ?>
                  <span class="badge bg-label-danger ms-1">Min</span>
                <?php endif; ?>
              </td>
              <td class="text-center"><?= $b['dibeli'] ?> <?= h($b['satuan']) ?></td>
              <td class="text-center"><?= number_format($b['per_hari'], 1, ',', '.') ?></td>
              <td class="text-center">
                <?php if ($b['status'] === 'fast'): ?>
                  <span class="badge bg-label-success">Sering direstock</span>
                <?php elseif ($b['status'] === 'slow'): ?>
                  <span class="badge bg-label-warning">Jarang direstock</span>
                <?php else: ?>
                  <span class="badge bg-label-danger">Belum direstock</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="3" class="text-end">Total dibeli</th>
          <th class="text-center"><?= $totalDibeliTampil ?></th>
          <th colspan="2"></th>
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
