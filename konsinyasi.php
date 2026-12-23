<?php
require_once __DIR__ . '/config/auth.php';
require_owner();
require_once __DIR__ . '/config/penjualan.php';

// Ringkasan kewajiban per supplier: id_supplier => [supplier, unit, omzet, wajib, disetor, harus]
function ringkasan_konsinyasi($koneksi)
{
    $k = konsinyasi_kewajiban($koneksi);
    $peta = [];
    foreach ($k['rows'] as $r) {
        $peta[$r['id_supplier']] = $r;
    }
    // Supplier yang punya barang konsinyasi tetapi belum ada penjualan juga ditampilkan.
    $q = $koneksi->query("SELECT DISTINCT s.id_supplier, s.nama_supplier
        FROM barang b JOIN supplier s ON s.id_supplier = b.id_supplier WHERE b.tipe = 'konsinyasi'");
    foreach ($q->fetch_all(MYSQLI_ASSOC) as $s) {
        $id = (int) $s['id_supplier'];
        if (!isset($peta[$id])) {
            $peta[$id] = ['id_supplier' => $id, 'supplier' => $s['nama_supplier'], 'unit' => 0,
                'omzet' => 0.0, 'wajib' => 0.0, 'disetor' => 0.0, 'harus' => 0.0];
        }
    }
    uasort($peta, function ($a, $b) {
        return $b['harus'] <=> $a['harus'];
    });

    return ['peta' => $peta, 'total' => $k];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'setor') {
        $idSupplier = (int) ($_POST['id_supplier'] ?? 0);
        $tanggal = $_POST['tanggal'] ?? '';
        $nominal = round((float) ($_POST['nominal'] ?? 0), 2);
        $keterangan = mb_substr(trim($_POST['keterangan'] ?? ''), 0, 255);
        $idUser = (int) current_user()['id_user'];

        if ($idSupplier <= 0 || !DateTime::createFromFormat('Y-m-d', $tanggal) || $nominal <= 0) {
            set_flash('danger', 'Supplier, tanggal, dan nominal setoran wajib diisi dengan benar.');
            redirect('konsinyasi.php');
        }

        $ringkas = ringkasan_konsinyasi($koneksi)['peta'];
        if (!isset($ringkas[$idSupplier])) {
            set_flash('danger', 'Supplier tersebut tidak memiliki barang konsinyasi.');
            redirect('konsinyasi.php');
        }
        $sisa = (float) $ringkas[$idSupplier]['harus'];
        if ($nominal > $sisa + 0.005) {
            set_flash('danger', 'Nominal setoran melebihi sisa kewajiban ' . $ringkas[$idSupplier]['supplier']
                . ' sebesar ' . rupiah(max(0, $sisa)) . '.');
            redirect('konsinyasi.php');
        }

        $stmt = $koneksi->prepare('INSERT INTO setoran_konsinyasi (tanggal, id_supplier, nominal, keterangan, id_user)
            VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sidsi', $tanggal, $idSupplier, $nominal, $keterangan, $idUser);
        $stmt->execute();
        set_flash('success', 'Setoran ' . rupiah($nominal) . ' kepada ' . $ringkas[$idSupplier]['supplier']
            . ' berhasil dicatat dan masuk ke buku keuangan sebagai pengeluaran.');
        redirect('konsinyasi.php');
    }

    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id_setoran'] ?? 0);
        $stmt = $koneksi->prepare('DELETE FROM setoran_konsinyasi WHERE id_setoran = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        set_flash('success', 'Catatan setoran dihapus. Kewajiban supplier dihitung ulang.');
        redirect('konsinyasi.php');
    }
}

$data = ringkasan_konsinyasi($koneksi);
$peta = $data['peta'];
$total = $data['total'];

$barang = $koneksi->query("SELECT b.kode_barang, b.nama_barang, b.satuan, b.stok, b.harga_beli, b.harga_jual,
    s.nama_supplier,
    COALESCE(SUM(CASE WHEN p.status = 'selesai' THEN d.jumlah END), 0) AS terjual
  FROM barang b
  JOIN supplier s ON s.id_supplier = b.id_supplier
  LEFT JOIN detail_penjualan d ON d.id_barang = b.id_barang
  LEFT JOIN penjualan p ON p.id_penjualan = d.id_penjualan
  WHERE b.tipe = 'konsinyasi'
  GROUP BY b.id_barang, b.kode_barang, b.nama_barang, b.satuan, b.stok, b.harga_beli, b.harga_jual, s.nama_supplier
  ORDER BY s.nama_supplier, b.nama_barang")->fetch_all(MYSQLI_ASSOC);

$riwayat = $koneksi->query("SELECT z.id_setoran, z.tanggal, z.nominal, z.keterangan, s.nama_supplier, u.nama_lengkap
  FROM setoran_konsinyasi z
  JOIN supplier s ON s.id_supplier = z.id_supplier
  JOIN users u ON u.id_user = z.id_user
  ORDER BY z.tanggal DESC, z.id_setoran DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);

$bisaSetor = false;
foreach ($peta as $r) {
    if ($r['harus'] > 0.005) {
        $bisaSetor = true;
        break;
    }
}

$judul = 'Konsinyasi';
$active = 'konsinyasi';
$ikon = 'bx-transfer-alt';
$aksi_tombol = '<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalSetor"'
    . (count($peta) === 0 ? ' disabled' : '') . '><i class="bx bx-plus me-1"></i>Catat Setoran</button>';
require __DIR__ . '/includes/header.php';
?>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-package"></i></div>
      <div class="kpi-value"><?= count($barang) ?></div>
      <div class="kpi-label">Jenis barang konsinyasi</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-green mb-3"><i class="bx bx-cart"></i></div>
      <div class="kpi-value"><?= number_format($total['rows'] ? array_sum(array_column($total['rows'], 'unit')) : 0, 0, ',', '.') ?></div>
      <div class="kpi-label">Unit terjual (tanpa retur)</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-money"></i></div>
      <div class="kpi-value fs-5"><?= rupiah($total['disetor']) ?></div>
      <div class="kpi-label">Sudah disetor</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-red mb-3"><i class="bx bx-transfer-alt"></i></div>
      <div class="kpi-value fs-5"><?= rupiah($total['harus']) ?></div>
      <div class="kpi-label">Harus disetor</div>
    </div></div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header">
    <h5 class="mb-0">Kewajiban Setor per Supplier</h5>
    <small class="text-muted">Harga setor (harga beli) &times; unit terjual, dikurangi setoran yang sudah dibayar</small>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>Supplier</th>
          <th class="text-center">Unit Terjual</th>
          <th class="text-end">Hasil Penjualan</th>
          <th class="text-end">Kewajiban Setor</th>
          <th class="text-end">Sudah Disetor</th>
          <th class="text-end">Sisa</th>
          <th class="text-end" style="width:120px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($peta) === 0): ?>
          <tr><td colspan="7" class="empty-state"><i class="bx bx-transfer-alt"></i>Belum ada barang konsinyasi. Tambahkan lewat Pembelian dengan jenis Konsinyasi.</td></tr>
        <?php else: ?>
          <?php foreach ($peta as $r): ?>
            <?php $lunas = $r['harus'] <= 0.005; ?>
            <tr>
              <td class="fw-semibold"><?= h($r['supplier']) ?></td>
              <td class="text-center"><?= number_format($r['unit'], 0, ',', '.') ?></td>
              <td class="text-end"><?= rupiah($r['omzet']) ?></td>
              <td class="text-end"><?= rupiah($r['wajib']) ?></td>
              <td class="text-end"><?= rupiah($r['disetor']) ?></td>
              <td class="text-end">
                <?php if ($r['harus'] < -0.005): ?>
                  <span class="badge bg-label-info">Lebih setor <?= rupiah(-$r['harus']) ?></span>
                <?php elseif ($lunas): ?>
                  <span class="badge bg-label-success">Lunas</span>
                <?php else: ?>
                  <span class="fw-bold nominal-out"><?= rupiah($r['harus']) ?></span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <?php if (!$lunas): ?>
                  <button type="button" class="btn btn-sm btn-primary btn-setor" data-bs-toggle="modal" data-bs-target="#modalSetor"
                    data-supplier="<?= (int) $r['id_supplier'] ?>" data-sisa="<?= (float) $r['harus'] ?>">
                    <i class="bx bx-transfer-alt me-1"></i>Setor
                  </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th class="text-end">Total</th>
          <th class="text-center"><?= number_format($total['rows'] ? array_sum(array_column($total['rows'], 'unit')) : 0, 0, ',', '.') ?></th>
          <th class="text-end"><?= rupiah($total['omzet']) ?></th>
          <th class="text-end"><?= rupiah($total['wajib']) ?></th>
          <th class="text-end"><?= rupiah($total['disetor']) ?></th>
          <th class="text-end"><?= rupiah($total['harus']) ?></th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="mb-0">Barang Konsinyasi</h5>
        <small class="text-muted">Stok titipan dan jumlah yang sudah terjual</small>
      </div>
      <div class="table-responsive">
        <table class="table tabel-nero mb-0">
          <thead>
            <tr>
              <th>Barang</th>
              <th>Supplier</th>
              <th class="text-center">Stok</th>
              <th class="text-center">Terjual</th>
              <th class="text-end">Harga Setor</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($barang) === 0): ?>
              <tr><td colspan="5" class="empty-state"><i class="bx bx-package"></i>Belum ada barang konsinyasi.</td></tr>
            <?php else: ?>
              <?php foreach ($barang as $b): ?>
                <tr>
                  <td>
                    <div class="fw-semibold small"><?= h($b['nama_barang']) ?></div>
                    <small class="text-muted table-kode"><?= h($b['kode_barang']) ?></small>
                  </td>
                  <td class="small"><?= h($b['nama_supplier']) ?></td>
                  <td class="text-center"><?= (int) $b['stok'] ?> <?= h($b['satuan']) ?></td>
                  <td class="text-center"><?= (int) $b['terjual'] ?></td>
                  <td class="text-end small"><?= rupiah($b['harga_beli']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="mb-0">Riwayat Setoran</h5>
        <small class="text-muted"><?= count($riwayat) ?> catatan terakhir</small>
      </div>
      <div class="table-responsive">
        <table class="table tabel-nero mb-0">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Supplier</th>
              <th class="text-end">Nominal</th>
              <th>Petugas</th>
              <th class="text-end" style="width:70px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($riwayat) === 0): ?>
              <tr><td colspan="5" class="empty-state"><i class="bx bx-receipt"></i>Belum ada setoran.</td></tr>
            <?php else: ?>
              <?php foreach ($riwayat as $z): ?>
                <tr>
                  <td class="small text-nowrap">
                    <?= tanggal_id($z['tanggal']) ?>
                    <div><span class="table-kode">STR-<?= str_pad((string) $z['id_setoran'], 4, '0', STR_PAD_LEFT) ?></span></div>
                  </td>
                  <td class="small">
                    <?= h($z['nama_supplier']) ?>
                    <?php if ($z['keterangan'] !== null && $z['keterangan'] !== ''): ?>
                      <div class="text-muted"><?= h($z['keterangan']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="text-end nominal-out text-nowrap"><?= rupiah($z['nominal']) ?></td>
                  <td class="small"><?= h($z['nama_lengkap']) ?></td>
                  <td class="text-end">
                    <form method="post" action="konsinyasi.php" class="d-inline"
                      onsubmit="return confirm('Hapus catatan setoran ini?')">
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="id_setoran" value="<?= (int) $z['id_setoran'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"><i class="bx bx-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalSetor" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="konsinyasi.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Catat Setoran Konsinyasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="setor">
        <div class="mb-3">
          <label class="form-label" for="setorSupplier">Supplier</label>
          <select class="form-select" id="setorSupplier" name="id_supplier" required>
            <option value="">Pilih supplier</option>
            <?php foreach ($peta as $r): ?>
              <option value="<?= (int) $r['id_supplier'] ?>" data-sisa="<?= max(0, (float) $r['harus']) ?>">
                <?= h($r['supplier']) ?> (sisa <?= rupiah(max(0, $r['harus'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="setorTanggal">Tanggal</label>
            <input type="date" class="form-control" id="setorTanggal" name="tanggal" value="<?= date('Y-m-d') ?>" required />
          </div>
          <div class="col-md-6">
            <label class="form-label" for="setorNominal">Nominal (Rp)</label>
            <input type="number" class="form-control" id="setorNominal" name="nominal" min="1" step="1" required />
          </div>
        </div>
        <div class="form-text mt-1" id="setorInfo">Nominal tidak boleh melebihi sisa kewajiban.</div>
        <div class="mt-3">
          <label class="form-label" for="setorKet">Keterangan</label>
          <input type="text" class="form-control" id="setorKet" name="keterangan" maxlength="255"
            placeholder="Opsional, misalnya: transfer BCA atau tunai" />
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Setoran</button>
      </div>
    </form>
  </div>
</div>

<?php
$extra_js = <<<'JS'
<script>
  (function () {
    var pilih = document.getElementById("setorSupplier");
    var nominal = document.getElementById("setorNominal");
    var info = document.getElementById("setorInfo");

    function isiDariPilihan() {
      var opsi = pilih.options[pilih.selectedIndex];
      var sisa = opsi && opsi.dataset.sisa ? parseFloat(opsi.dataset.sisa) : 0;
      nominal.max = sisa > 0 ? sisa : "";
      if (pilih.value !== "") {
        nominal.value = sisa > 0 ? Math.round(sisa) : "";
        info.textContent = sisa > 0
          ? "Sisa kewajiban Rp " + Math.round(sisa).toLocaleString("id-ID") + ". Nominal boleh dikurangi untuk cicilan."
          : "Supplier ini sudah lunas.";
      }
    }

    pilih.addEventListener("change", isiDariPilihan);
    document.querySelectorAll(".btn-setor").forEach(function (tombol) {
      tombol.addEventListener("click", function () {
        pilih.value = this.dataset.supplier;
        isiDariPilihan();
      });
    });
  })();
</script>
JS;
require __DIR__ . '/includes/footer.php';
