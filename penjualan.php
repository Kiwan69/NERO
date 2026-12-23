<?php
require_once __DIR__ . '/config/auth.php';
require_login();
require_once __DIR__ . '/config/penjualan.php';
require_once __DIR__ . '/config/qris.php';

$user = current_user();
$owner = is_owner();
$idSaya = (int) $user['id_user'];

// Kasir hanya boleh membuka transaksinya sendiri; owner boleh semua.
function boleh_akses($penjualan, $owner, $idSaya)
{
    return $penjualan && ($owner || (int) $penjualan['id_user'] === $idSaya);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $ids = $_POST['id_barang'] ?? [];
        $jumlahPost = $_POST['jumlah'] ?? [];
        $keranjang = [];
        foreach ($ids as $i => $idb) {
            $idb = (int) $idb;
            $qty = (int) ($jumlahPost[$i] ?? 0);
            if ($idb > 0 && $qty > 0) {
                $keranjang[$idb] = ($keranjang[$idb] ?? 0) + $qty;
            }
        }
        $bayar = round((float) ($_POST['bayar'] ?? 0), 2);
        $metode = ($_POST['metode_bayar'] ?? 'tunai') === 'qris' ? 'qris' : 'tunai';
        $refBayar = $metode === 'qris' ? mb_substr(trim($_POST['ref_bayar'] ?? ''), 0, 60) : '';

        if (count($keranjang) === 0) {
            set_flash('danger', 'Keranjang masih kosong.');
            redirect('penjualan.php?aksi=baru');
        }

        try {
            $koneksi->begin_transaction();

            $cek = $koneksi->prepare('SELECT id_barang, nama_barang, stok, harga_jual, harga_beli
                FROM barang WHERE id_barang = ? FOR UPDATE');
            $baris = [];
            $total = 0.0;
            foreach ($keranjang as $idb => $qty) {
                $cek->bind_param('i', $idb);
                $cek->execute();
                $b = $cek->get_result()->fetch_assoc();
                if (!$b) {
                    throw new RuntimeException('Barang pada keranjang tidak ditemukan.');
                }
                if ((int) $b['stok'] < $qty) {
                    throw new RuntimeException('Stok "' . $b['nama_barang'] . '" tidak cukup (tersisa ' . (int) $b['stok'] . ').');
                }
                $sub = $qty * (float) $b['harga_jual'];
                $total += $sub;
                $baris[] = [
                    'id' => (int) $b['id_barang'],
                    'qty' => $qty,
                    'jual' => (float) $b['harga_jual'],
                    'beli' => (float) $b['harga_beli'],
                    'sub' => $sub,
                ];
            }
            $total = round($total, 2);
            if ($metode === 'qris') {
                // QRIS dibayar pas sesuai total; kasir mengonfirmasi dana sudah masuk.
                $bayar = $total;
                $kembalian = 0.0;
            } else {
                if ($bayar < $total) {
                    throw new RuntimeException('Nominal bayar kurang dari total belanja.');
                }
                $kembalian = round($bayar - $total, 2);
            }

            $waktu = date('Y-m-d H:i:s');
            $sementara = 'TMP-' . uniqid();
            $stmt = $koneksi->prepare('INSERT INTO penjualan
                (no_nota, tanggal_penjualan, id_user, total, bayar, kembalian, metode_bayar, ref_bayar)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('ssidddss', $sementara, $waktu, $idSaya, $total, $bayar, $kembalian, $metode, $refBayar);
            $stmt->execute();
            $idPenjualan = $koneksi->insert_id;

            $noNota = 'NT-' . date('ymd') . '-' . str_pad((string) $idPenjualan, 4, '0', STR_PAD_LEFT);
            $stmt = $koneksi->prepare('UPDATE penjualan SET no_nota = ? WHERE id_penjualan = ?');
            $stmt->bind_param('si', $noNota, $idPenjualan);
            $stmt->execute();

            $stmtDetail = $koneksi->prepare('INSERT INTO detail_penjualan
                (id_penjualan, id_barang, jumlah, harga_jual, harga_beli, subtotal) VALUES (?, ?, ?, ?, ?, ?)');
            $stmtStok = $koneksi->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?');
            foreach ($baris as $r) {
                $stmtDetail->bind_param('iiiddd', $idPenjualan, $r['id'], $r['qty'], $r['jual'], $r['beli'], $r['sub']);
                $stmtDetail->execute();
                $stmtStok->bind_param('ii', $r['qty'], $r['id']);
                $stmtStok->execute();
            }

            $koneksi->commit();
            redirect('penjualan.php?nota=' . $idPenjualan . '&cetak=1');
        } catch (Throwable $e) {
            $koneksi->rollback();
            set_flash('danger', 'Transaksi gagal disimpan: ' . $e->getMessage());
            redirect('penjualan.php?aksi=baru');
        }
    }

    if ($aksi === 'retur') {
        $id = (int) ($_POST['id_penjualan'] ?? 0);
        $alasan = trim($_POST['alasan_retur'] ?? '');
        if ($alasan === '') {
            set_flash('danger', 'Alasan retur wajib diisi.');
            redirect('penjualan.php?detail=' . $id);
        }

        try {
            $koneksi->begin_transaction();

            $stmt = $koneksi->prepare('SELECT * FROM penjualan WHERE id_penjualan = ? FOR UPDATE');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $p = $stmt->get_result()->fetch_assoc();
            if (!boleh_akses($p, $owner, $idSaya)) {
                throw new RuntimeException('Transaksi tidak ditemukan.');
            }
            if ($p['status'] === 'retur') {
                throw new RuntimeException('Transaksi ini sudah diretur.');
            }
            if (!$owner && substr($p['tanggal_penjualan'], 0, 10) !== date('Y-m-d')) {
                throw new RuntimeException('Kasir hanya dapat meretur transaksi hari ini. Hubungi Owner untuk transaksi sebelumnya.');
            }

            $stmt = $koneksi->prepare('SELECT id_barang, jumlah FROM detail_penjualan WHERE id_penjualan = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            $stmtStok = $koneksi->prepare('UPDATE barang SET stok = stok + ? WHERE id_barang = ?');
            foreach ($detail as $d) {
                $stmtStok->bind_param('ii', $d['jumlah'], $d['id_barang']);
                $stmtStok->execute();
            }

            $waktu = date('Y-m-d H:i:s');
            $stmt = $koneksi->prepare("UPDATE penjualan SET status = 'retur', alasan_retur = ?,
                id_user_retur = ?, tanggal_retur = ? WHERE id_penjualan = ?");
            $stmt->bind_param('sisi', $alasan, $idSaya, $waktu, $id);
            $stmt->execute();

            $koneksi->commit();
            set_flash('success', 'Transaksi ' . $p['no_nota'] . ' diretur. Stok dikembalikan dan transaksi tidak dihitung sebagai penjualan.');
        } catch (Throwable $e) {
            $koneksi->rollback();
            set_flash('danger', $e->getMessage());
        }
        redirect('penjualan.php?detail=' . $id);
    }
}

// ---------------------------------------------------------------- NOTA (cetak)
$notaId = (int) ($_GET['nota'] ?? 0);
if ($notaId > 0) {
    $p = ambil_penjualan($koneksi, $notaId);
    if (!boleh_akses($p, $owner, $idSaya)) {
        set_flash('danger', 'Nota tidak ditemukan.');
        redirect('penjualan.php');
    }
    $detail = ambil_detail_penjualan($koneksi, $notaId);
    $otomatisCetak = ($_GET['cetak'] ?? '') === '1';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Nota <?= h($p['no_nota']) ?> | NERO</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 16px; background: #f3f3f3; font-family: "Courier New", monospace; font-size: 12px; color: #111; }
    .nota { width: 302px; margin: 0 auto; background: #fff; padding: 14px 12px; position: relative; }
    .tengah { text-align: center; }
    .judul { font-size: 16px; font-weight: bold; letter-spacing: 1px; }
    .garis { border-top: 1px dashed #333; margin: 8px 0; }
    table { width: 100%; border-collapse: collapse; }
    td { vertical-align: top; padding: 1px 0; }
    .kanan { text-align: right; white-space: nowrap; }
    .tebal { font-weight: bold; }
    .retur { margin: 8px 0; padding: 4px; border: 2px solid #b00020; color: #b00020; text-align: center; font-weight: bold; }
    .aksi { width: 302px; margin: 12px auto 0; display: flex; gap: 8px; font-family: Arial, sans-serif; }
    .aksi a, .aksi button { flex: 1; text-align: center; padding: 9px; border: 1px solid #c2410c; background: #ea580c; color: #fff; border-radius: 6px; text-decoration: none; font-size: 13px; cursor: pointer; }
    .aksi a.sekunder { background: #fff; color: #c2410c; }
    .nota-sukses {
      width: 302px; margin: 0 auto 12px; padding: 12px 14px; border-radius: 14px;
      background: #fff; border: 1px solid rgba(22, 163, 74, 0.25);
      box-shadow: 0 12px 26px -12px rgba(22, 163, 74, 0.35);
      display: flex; align-items: center; gap: 10px;
      font-family: "IBM Plex Sans", Arial, sans-serif; color: #166534;
      animation: nota-pop 0.38s cubic-bezier(0.2, 1.3, 0.35, 1) both;
    }
    .nota-sukses svg { width: 30px; height: 30px; flex: none; }
    .nota-sukses circle { stroke: #16a34a; stroke-width: 2.2; fill: rgba(22,163,74,0.08); stroke-dasharray: 66; stroke-dashoffset: 66; animation: nota-circle 0.45s ease-out forwards; }
    .nota-sukses path { stroke: #16a34a; stroke-width: 2.6; stroke-linecap: round; stroke-linejoin: round; fill: none; stroke-dasharray: 24; stroke-dashoffset: 24; animation: nota-check 0.32s ease-out 0.28s forwards; }
    .nota-sukses strong { display: block; font-size: 13.5px; }
    .nota-sukses span { display: block; font-size: 11.5px; color: #15803d; opacity: 0.85; }
    @keyframes nota-pop { from { opacity: 0; transform: translateY(-8px) scale(0.95); } to { opacity: 1; transform: none; } }
    @keyframes nota-circle { to { stroke-dashoffset: 0; } }
    @keyframes nota-check { to { stroke-dashoffset: 0; } }
    @media (prefers-reduced-motion: reduce) {
      .nota-sukses, .nota-sukses circle, .nota-sukses path { animation: none !important; }
      .nota-sukses circle, .nota-sukses path { stroke-dashoffset: 0 !important; }
    }
    @media print {
      body { background: #fff; padding: 0; }
      .nota { width: 100%; padding: 0; }
      .aksi, .nota-sukses { display: none !important; }
      @page { size: 80mm auto; margin: 4mm; }
    }
  </style>
</head>
<body>
  <?php if ($otomatisCetak && $p['status'] === 'selesai'): ?>
    <div class="nota-sukses" role="status">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="10" />
        <path d="M7.5 12.5l3 3 6-6.5" />
      </svg>
      <div>
        <strong>Transaksi berhasil disimpan</strong>
        <span>Nota <?= h($p['no_nota']) ?> siap dicetak.</span>
      </div>
    </div>
  <?php endif; ?>
  <div class="nota">
    <div class="tengah">
      <div class="judul">NERO</div>
      <div>Koperasi ULBI</div>
    </div>
    <div class="garis"></div>
    <table>
      <tr><td>No. Nota</td><td class="kanan"><?= h($p['no_nota']) ?></td></tr>
      <tr><td>Tanggal</td><td class="kanan"><?= date('d/m/Y H:i', strtotime($p['tanggal_penjualan'])) ?></td></tr>
      <tr><td>Kasir</td><td class="kanan"><?= h($p['kasir']) ?></td></tr>
    </table>
    <div class="garis"></div>
    <table>
      <?php foreach ($detail as $d): ?>
        <tr><td colspan="2" class="tebal"><?= h($d['nama_barang']) ?></td></tr>
        <tr>
          <td><?= (int) $d['jumlah'] ?> <?= h($d['satuan']) ?> x <?= number_format((float) $d['harga_jual'], 0, ',', '.') ?></td>
          <td class="kanan"><?= number_format((float) $d['subtotal'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <div class="garis"></div>
    <table>
      <tr class="tebal"><td>TOTAL</td><td class="kanan"><?= rupiah($p['total']) ?></td></tr>
      <?php if ($p['metode_bayar'] === 'qris'): ?>
        <tr><td>Metode</td><td class="kanan">QRIS</td></tr>
        <tr><td>Dibayar</td><td class="kanan"><?= rupiah($p['bayar']) ?></td></tr>
        <?php if (!empty($p['ref_bayar'])): ?>
          <tr><td>Ref.</td><td class="kanan"><?= h($p['ref_bayar']) ?></td></tr>
        <?php endif; ?>
      <?php else: ?>
        <tr><td>Metode</td><td class="kanan">Tunai</td></tr>
        <tr><td>Bayar</td><td class="kanan"><?= rupiah($p['bayar']) ?></td></tr>
        <tr><td>Kembalian</td><td class="kanan"><?= rupiah($p['kembalian']) ?></td></tr>
      <?php endif; ?>
    </table>
    <?php if ($p['status'] === 'retur'): ?>
      <div class="retur">TRANSAKSI DIRETUR<br /><?= h($p['alasan_retur']) ?></div>
    <?php endif; ?>
    <div class="garis"></div>
    <div class="tengah">Terima kasih atas kunjungan Anda</div>
  </div>
  <div class="aksi">
    <button type="button" onclick="window.print()">Cetak</button>
    <a href="penjualan.php?detail=<?= (int) $p['id_penjualan'] ?>" class="sekunder">Detail</a>
    <a href="penjualan.php?aksi=baru" class="sekunder">Transaksi Baru</a>
  </div>
  <?php if ($otomatisCetak && $p['status'] === 'selesai'): ?>
    <script>window.addEventListener("load", function () { window.print(); });</script>
  <?php endif; ?>
</body>
</html>
    <?php
    return;
}

// ---------------------------------------------------------------- DETAIL
$lihatDetail = (int) ($_GET['detail'] ?? 0);
if ($lihatDetail > 0) {
    $p = ambil_penjualan($koneksi, $lihatDetail);
    if (!boleh_akses($p, $owner, $idSaya)) {
        set_flash('danger', 'Transaksi tidak ditemukan.');
        redirect('penjualan.php');
    }
    $detail = ambil_detail_penjualan($koneksi, $lihatDetail);
    $retur = $p['status'] === 'retur';
    $bisaRetur = !$retur && ($owner || substr($p['tanggal_penjualan'], 0, 10) === date('Y-m-d'));

    $judul = 'Detail Penjualan';
    $active = 'penjualan';
    $ikon = 'bx-receipt';
    $aksi_tombol = '<a href="penjualan.php?nota=' . (int) $p['id_penjualan'] . '" target="_blank" class="btn btn-primary">
        <i class="bx bx-printer me-1"></i>Cetak Nota</a>
      <a href="penjualan.php" class="btn btn-outline-secondary"><i class="bx bx-arrow-back me-1"></i>Kembali</a>';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Informasi Transaksi</h5>
            <span class="badge <?= $retur ? 'bg-label-danger' : 'bg-label-success' ?>"><?= $retur ? 'Retur' : 'Selesai' ?></span>
          </div>
          <div class="card-body">
            <dl class="row mb-0 small">
              <dt class="col-5 text-muted fw-normal">No. Nota</dt>
              <dd class="col-7 table-kode"><?= h($p['no_nota']) ?></dd>
              <dt class="col-5 text-muted fw-normal">Waktu</dt>
              <dd class="col-7"><?= date('d/m/Y H:i', strtotime($p['tanggal_penjualan'])) ?></dd>
              <dt class="col-5 text-muted fw-normal">Kasir</dt>
              <dd class="col-7"><?= h($p['kasir']) ?></dd>
              <dt class="col-5 text-muted fw-normal">Metode bayar</dt>
              <dd class="col-7">
                <span class="badge <?= $p['metode_bayar'] === 'qris' ? 'bg-label-info' : 'bg-label-success' ?>">
                  <?= $p['metode_bayar'] === 'qris' ? 'QRIS' : 'Tunai' ?>
                </span>
                <?php if ($p['metode_bayar'] === 'qris' && !empty($p['ref_bayar'])): ?>
                  <small class="text-muted ms-1">Ref. <?= h($p['ref_bayar']) ?></small>
                <?php endif; ?>
              </dd>
              <dt class="col-5 text-muted fw-normal">Total</dt>
              <dd class="col-7 fw-semibold"><?= rupiah($p['total']) ?></dd>
              <dt class="col-5 text-muted fw-normal">Bayar</dt>
              <dd class="col-7"><?= rupiah($p['bayar']) ?></dd>
              <dt class="col-5 text-muted fw-normal">Kembalian</dt>
              <dd class="col-7 <?= $retur ? '' : 'mb-0' ?>"><?= rupiah($p['kembalian']) ?></dd>
              <?php if ($retur): ?>
                <dt class="col-5 text-muted fw-normal">Diretur oleh</dt>
                <dd class="col-7"><?= h($p['peretur'] ?? '-') ?></dd>
                <dt class="col-5 text-muted fw-normal">Waktu retur</dt>
                <dd class="col-7"><?= $p['tanggal_retur'] ? date('d/m/Y H:i', strtotime($p['tanggal_retur'])) : '-' ?></dd>
                <dt class="col-5 text-muted fw-normal">Alasan</dt>
                <dd class="col-7 mb-0"><?= h($p['alasan_retur']) ?></dd>
              <?php endif; ?>
            </dl>
          </div>
          <?php if ($bisaRetur): ?>
            <div class="card-footer">
              <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#modalRetur">
                <i class="bx bx-undo me-1"></i>Retur Transaksi
              </button>
            </div>
          <?php elseif (!$retur): ?>
            <div class="card-footer small text-muted">Kasir hanya dapat meretur transaksi hari ini.</div>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="card h-100">
          <div class="card-header"><h5 class="mb-0">Daftar Barang</h5></div>
          <div class="table-responsive">
            <table class="table tabel-nero mb-0">
              <thead>
                <tr>
                  <th>Barang</th>
                  <th class="text-center">Jumlah</th>
                  <th class="text-end">Harga</th>
                  <th class="text-end">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($detail as $d): ?>
                  <tr>
                    <td>
                      <div class="fw-semibold small"><?= h($d['nama_barang']) ?></div>
                      <small class="text-muted table-kode"><?= h($d['kode_barang']) ?></small>
                    </td>
                    <td class="text-center"><?= (int) $d['jumlah'] ?> <?= h($d['satuan']) ?></td>
                    <td class="text-end text-nowrap small"><?= rupiah($d['harga_jual']) ?></td>
                    <td class="text-end text-nowrap"><?= rupiah($d['subtotal']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="3" class="text-end">Total</th>
                  <th class="text-end text-nowrap"><?= rupiah($p['total']) ?></th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>

    <?php if ($bisaRetur): ?>
      <div class="modal fade" id="modalRetur" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <form method="post" action="penjualan.php" class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Retur Transaksi <?= h($p['no_nota']) ?></h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="aksi" value="retur">
              <input type="hidden" name="id_penjualan" value="<?= (int) $p['id_penjualan'] ?>">
              <p class="small text-muted">Transaksi yang diretur tidak dihitung sebagai penjualan, dan stok barang
                dikembalikan. Data transaksi tetap tersimpan sebagai riwayat.</p>
              <label class="form-label" for="alasanRetur">Alasan Retur</label>
              <input type="text" class="form-control" id="alasanRetur" name="alasan_retur" maxlength="255"
                placeholder="Contoh: pembeli batal, salah input" required />
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-danger">Retur Transaksi</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
    <?php
    require __DIR__ . '/includes/footer.php';
    return;
}

// ---------------------------------------------------------------- TRANSAKSI BARU (kasir)
if (($_GET['aksi'] ?? '') === 'baru') {
    $qris = qris_pengaturan($koneksi);
    $barangJual = [];
    $q = $koneksi->query('SELECT b.id_barang, b.kode_barang, b.nama_barang, b.satuan, b.harga_jual, b.stok, b.tipe, b.gambar,
        k.nama_kategori FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori ORDER BY b.nama_barang');
    while ($r = $q->fetch_assoc()) {
        $adaGambar = !empty($r['gambar']) && is_file(__DIR__ . '/' . $r['gambar']);
        $barangJual[] = [
            'id' => (int) $r['id_barang'],
            'kode' => $r['kode_barang'],
            'nama' => $r['nama_barang'],
            'kategori' => $r['nama_kategori'],
            'satuan' => $r['satuan'],
            'harga' => (float) $r['harga_jual'],
            'stok' => (int) $r['stok'],
            'tipe' => $r['tipe'],
            'gambar' => $adaGambar ? $r['gambar'] : '',
        ];
    }

    $judul = 'Transaksi Penjualan';
    $active = 'penjualan';
    $ikon = 'bx-receipt';
    $aksi_tombol = '<a href="penjualan.php" class="btn btn-outline-secondary"><i class="bx bx-list-ul me-1"></i>Daftar Transaksi</a>';
    require __DIR__ . '/includes/header.php';
    ?>
    <style>
      .pos-card { cursor: pointer; overflow: hidden; transition: transform .12s ease, box-shadow .12s ease; }
      .pos-card:hover { transform: translateY(-2px); box-shadow: 0 .4rem 1rem rgba(0, 0, 0, .12); }
      .pos-card.habis { opacity: .5; cursor: not-allowed; }
      .pos-thumb { aspect-ratio: 4 / 3; width: 100%; position: relative; }
      .pos-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
      .pos-thumb .kosong { width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; }
      .pos-scroll { max-height: 70vh; overflow-y: auto; }
      .keranjang-baris + .keranjang-baris { border-top: 1px solid rgba(0, 0, 0, .08); }
      .metode-bayar { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 5px; border-radius: 16px; background: rgba(var(--u-rgb, 249, 115, 22), .1); }
      .metode-opsi { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 11px 8px; border: 0; border-radius: 12px; background: transparent; color: inherit; font-weight: 800; transition: background .2s ease, color .2s ease, box-shadow .2s ease, transform .15s ease; }
      .metode-opsi i { font-size: 1.4rem; }
      .metode-opsi:hover { transform: translateY(-1px); }
      .metode-opsi.aktif { color: #fff; background: var(--u-grad, linear-gradient(135deg, #fb923c, #ea580c)); box-shadow: 0 10px 20px -8px rgba(var(--u-rgb, 249, 115, 22), .85); }
      .qris-kotak { padding: 14px; text-align: center; color: #1c1917; background: #fff; border: 2px dashed rgba(var(--u-rgb, 249, 115, 22), .4); border-radius: 18px; }
      .qris-kepala { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
      .qris-logo { padding: 2px 10px; font-weight: 900; letter-spacing: .1em; color: #fff; background: #e11d48; border-radius: 6px; }
      .qris-merchant { font-size: .74rem; font-weight: 700; color: #57534e; text-align: right; }
      .qris-qr { width: 220px; max-width: 100%; margin: 8px auto; aspect-ratio: 1; display: grid; place-items: center; }
      .qris-qr svg { display: block; width: 100%; height: 100%; }
      .qris-kosong { font-size: .82rem; color: #78716c; padding: 0 18px; }
      .qris-nominal { font-size: 1.6rem; font-weight: 800; line-height: 1.2; }
      .qris-demo { display: inline-block; margin-top: 8px; padding: 3px 10px; font-size: .7rem; font-weight: 700; color: #92400e; background: #fef3c7; border-radius: 8px; }
    </style>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card">
          <div class="card-header">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
              <h5 class="mb-0">Pilih Barang</h5>
              <input type="search" class="form-control" id="cariBarang" style="max-width:260px"
                placeholder="Cari nama atau kode..." autocomplete="off" />
            </div>
          </div>
          <div class="card-body pos-scroll">
            <div class="row g-3" id="gridBarang"></div>
            <div class="empty-state d-none" id="kosongBarang"><i class="bx bx-package"></i>Barang tidak ditemukan.</div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <form method="post" action="penjualan.php" id="formJual" class="card" autocomplete="off">
          <input type="hidden" name="aksi" value="simpan">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Keranjang <span class="badge bg-label-primary ms-2 d-none" id="jumlahItem">0</span></h5>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="kosongkan">Kosongkan</button>
          </div>
          <div class="card-body p-0">
            <div id="isiKeranjang"></div>
            <div class="empty-state py-4" id="keranjangKosong"><i class="bx bx-cart"></i>Klik barang untuk menambahkannya.</div>
          </div>
          <div class="card-body border-top">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="form-section-title">Total</span>
              <span class="fs-4 fw-bold" id="totalBelanja">Rp 0</span>
            </div>
            <div class="metode-bayar mb-3" id="pilihMetode" role="group" aria-label="Metode pembayaran">
              <input type="hidden" name="metode_bayar" id="metodeBayar" value="tunai">
              <button type="button" class="metode-opsi aktif" data-metode="tunai"><i class="bx bx-money"></i><span>Tunai</span></button>
              <button type="button" class="metode-opsi" data-metode="qris"><i class="bx bx-qr-scan"></i><span>QRIS</span></button>
            </div>

            <div id="panelTunai">
              <label class="form-label" for="bayar">Nominal Bayar</label>
              <input type="number" class="form-control form-control-lg mb-2" id="bayar" name="bayar" min="0" step="1"
                placeholder="0" required />
              <div class="d-flex flex-wrap gap-2 mb-3" id="tombolUang">
                <button type="button" class="btn btn-sm btn-outline-primary" data-uang="pas">Uang pas</button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-uang="20000">20.000</button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-uang="50000">50.000</button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-uang="100000">100.000</button>
              </div>
              <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted">Kembalian</span>
                <span class="fs-5 fw-semibold" id="kembalian">Rp 0</span>
              </div>
            </div>

            <div id="panelQris" class="d-none mb-3">
              <div class="qris-kotak">
                <div class="qris-kepala">
                  <span class="qris-logo">QRIS</span>
                  <span class="qris-merchant" id="qrisMerchant"></span>
                </div>
                <div class="qris-qr" id="qrisGambar"></div>
                <div class="qris-nominal" id="qrisNominal">Rp 0</div>
                <div class="small" style="color:#78716c">Scan dengan e-wallet atau m-banking</div>
                <?php if ($qris['demo']): ?>
                  <span class="qris-demo">Mode simulasi &middot; QRIS belum terhubung ke merchant asli</span>
                <?php endif; ?>
              </div>
              <label class="form-label mt-3" for="refBayar">No. referensi (opsional)</label>
              <input type="text" class="form-control" id="refBayar" name="ref_bayar" maxlength="60"
                placeholder="Contoh: 4 digit akhir ID transaksi" />
            </div>

            <button type="submit" class="btn btn-primary w-100" id="tombolSimpan" disabled>
              <i class="bx bx-printer me-1"></i><span id="teksSimpan">Simpan &amp; Cetak Nota</span>
            </button>
          </div>
        </form>
      </div>
    </div>
    <?php
    $extra_js = '<script src="assets/vendor/qrcode/qrcode.js"></script><script>var DATA_BARANG = '
        . json_encode($barangJual, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        . ';var QRIS = ' . json_encode($qris, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        . ';</script>' . <<<'JS'
<script>
  (function () {
    var keranjang = {};
    var grid = document.getElementById("gridBarang");
    var kosongBarang = document.getElementById("kosongBarang");
    var isi = document.getElementById("isiKeranjang");
    var kosongKeranjang = document.getElementById("keranjangKosong");
    var totalEl = document.getElementById("totalBelanja");
    var jumlahItemEl = document.getElementById("jumlahItem");
    var idBaruDitambah = null;
    var bayarEl = document.getElementById("bayar");
    var kembalianEl = document.getElementById("kembalian");
    var simpan = document.getElementById("tombolSimpan");
    var metode = "tunai";
    var metodeInput = document.getElementById("metodeBayar");
    var panelTunai = document.getElementById("panelTunai");
    var panelQris = document.getElementById("panelQris");
    var qrisGambar = document.getElementById("qrisGambar");
    var teksSimpan = document.getElementById("teksSimpan");
    var qrTerakhir = "";

    function esc(t) {
      return String(t).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    }
    function rp(n) {
      return "Rp " + Math.round(n).toLocaleString("id-ID");
    }
    function cari(id) {
      for (var i = 0; i < DATA_BARANG.length; i++) {
        if (DATA_BARANG[i].id === id) return DATA_BARANG[i];
      }
      return null;
    }

    function gambarGrid(b) {
      var gambar = b.gambar
        ? '<img src="' + esc(b.gambar) + '" alt="" loading="lazy" />'
        : '<div class="kosong"><i class="bx bx-package"></i></div>';
      return gambar;
    }

    function renderGrid() {
      var kata = document.getElementById("cariBarang").value.trim().toLowerCase();
      var html = "";
      var jumlah = 0;
      DATA_BARANG.forEach(function (b) {
        if (kata && (b.nama + " " + b.kode).toLowerCase().indexOf(kata) === -1) return;
        jumlah++;
        var habis = b.stok <= 0;
        html += '<div class="col-6 col-md-4 col-xl-3">'
          + '<div class="card pos-card h-100' + (habis ? " habis" : "") + '" data-id="' + b.id + '">'
          + '<div class="pos-thumb bg-label-secondary">' + gambarGrid(b) + '</div>'
          + '<div class="card-body p-2">'
          + '<div class="small fw-semibold text-truncate" title="' + esc(b.nama) + '">' + esc(b.nama) + '</div>'
          + '<div class="d-flex justify-content-between align-items-center mt-1">'
          + '<span class="small fw-semibold">' + rp(b.harga) + '</span>'
          + '<span class="badge ' + (habis ? "bg-label-danger" : "bg-label-success") + '">' + b.stok + '</span>'
          + '</div></div></div></div>';
      });
      grid.innerHTML = html;
      kosongBarang.classList.toggle("d-none", jumlah > 0);
    }

    function tambah(id, kartuEl) {
      var b = cari(id);
      if (!b || b.stok <= 0) return;
      var sekarang = keranjang[id] || 0;
      if (sekarang >= b.stok) return;
      var baruMasuk = sekarang === 0;
      keranjang[id] = sekarang + 1;
      idBaruDitambah = baruMasuk ? id : null;
      renderKeranjang();
      if (window.neroMotion) {
        if (kartuEl) window.neroMotion.flashCard(kartuEl);
        window.neroMotion.pop(totalEl);
        window.neroMotion.pop(jumlahItemEl);
      }
    }

    function crc16(teks) {
      var crc = 0xFFFF;
      for (var i = 0; i < teks.length; i++) {
        crc ^= teks.charCodeAt(i) << 8;
        for (var b = 0; b < 8; b++) {
          crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) : (crc << 1);
          crc &= 0xFFFF;
        }
      }
      return ("0000" + crc.toString(16).toUpperCase()).slice(-4);
    }

    // Ubah QRIS statis menjadi dinamis: tag 01 = 12, sisipkan tag 54 (nominal), hitung ulang CRC16.
    function qrisDinamis(statis, nominal) {
      var isi = statis.slice(0, -4).replace("010211", "010212");
      var angka = String(Math.round(nominal));
      var tag54 = "54" + ("0" + angka.length).slice(-2) + angka;
      var pos = isi.indexOf("5802ID");
      isi = isi.slice(0, pos) + tag54 + isi.slice(pos);
      return isi + crc16(isi);
    }

    function gambarQris(total) {
      document.getElementById("qrisNominal").textContent = rp(total);
      document.getElementById("qrisMerchant").textContent = QRIS.merchant;
      if (total <= 0) {
        qrTerakhir = "";
        qrisGambar.innerHTML = '<div class="qris-kosong">Tambahkan barang ke keranjang untuk menampilkan kode QR.</div>';
        return;
      }
      var payload = qrisDinamis(QRIS.payload, total);
      if (payload === qrTerakhir) return;
      qrTerakhir = payload;
      var qr = qrcode(0, "M");
      qr.addData(payload);
      qr.make();
      qrisGambar.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    }

    function hitung() {
      var total = 0;
      Object.keys(keranjang).forEach(function (k) {
        var b = cari(parseInt(k, 10));
        total += b.harga * keranjang[k];
      });
      totalEl.textContent = rp(total);
      if (metode === "qris") {
        gambarQris(total);
        simpan.disabled = !(total > 0);
        return total;
      }
      var bayar = parseFloat(bayarEl.value);
      if (isNaN(bayar)) bayar = 0;
      var selisih = bayar - total;
      kembalianEl.textContent = selisih >= 0 ? rp(selisih) : "Kurang " + rp(-selisih);
      kembalianEl.className = "fs-5 fw-semibold " + (selisih >= 0 ? "" : "text-danger");
      simpan.disabled = !(total > 0 && selisih >= 0);
      return total;
    }

    function aturMetode(m) {
      metode = m;
      metodeInput.value = m;
      Array.prototype.forEach.call(document.querySelectorAll(".metode-opsi"), function (tombol) {
        tombol.classList.toggle("aktif", tombol.getAttribute("data-metode") === m);
      });
      panelTunai.classList.toggle("d-none", m === "qris");
      panelQris.classList.toggle("d-none", m !== "qris");
      bayarEl.required = m === "tunai";
      bayarEl.disabled = m === "qris";
      teksSimpan.textContent = m === "qris" ? "Pembayaran Diterima \u00b7 Simpan & Cetak Nota" : "Simpan & Cetak Nota";
      hitung();
    }

    function renderKeranjang() {
      var html = "";
      var ids = Object.keys(keranjang);
      var totalQty = 0;
      ids.forEach(function (k) {
        var id = parseInt(k, 10);
        var b = cari(id);
        totalQty += keranjang[k];
        var clsMasuk = id === idBaruDitambah ? " nm-keranjang-masuk" : "";
        html += '<div class="keranjang-baris px-3 py-2' + clsMasuk + '" data-id="' + id + '">'
          + '<input type="hidden" name="id_barang[]" value="' + id + '" />'
          + '<div class="d-flex justify-content-between align-items-start gap-2">'
          + '<div class="min-w-0"><div class="small fw-semibold text-truncate">' + esc(b.nama) + '</div>'
          + '<div class="small text-muted">' + rp(b.harga) + ' / ' + esc(b.satuan) + '</div></div>'
          + '<button type="button" class="btn btn-sm btn-icon btn-outline-danger hapus-item"><i class="bx bx-x"></i></button>'
          + '</div>'
          + '<div class="d-flex justify-content-between align-items-center mt-1">'
          + '<div class="input-group input-group-sm" style="width:130px">'
          + '<button type="button" class="btn btn-outline-secondary kurang">-</button>'
          + '<input type="number" name="jumlah[]" class="form-control text-center input-qty" min="1" max="' + b.stok + '" value="' + keranjang[k] + '" />'
          + '<button type="button" class="btn btn-outline-secondary lebih">+</button>'
          + '</div>'
          + '<span class="fw-semibold sub-total">' + rp(b.harga * keranjang[k]) + '</span>'
          + '</div></div>';
      });
      isi.innerHTML = html;
      idBaruDitambah = null;
      if (jumlahItemEl) {
        jumlahItemEl.textContent = totalQty + " item";
        jumlahItemEl.classList.toggle("d-none", totalQty <= 0);
      }
      kosongKeranjang.style.display = ids.length ? "none" : "";
      hitung();
    }

    function setQty(id, nilai) {
      var b = cari(id);
      nilai = parseInt(nilai, 10);
      if (isNaN(nilai) || nilai < 1) nilai = 1;
      if (nilai > b.stok) nilai = b.stok;
      keranjang[id] = nilai;
    }

    grid.addEventListener("click", function (e) {
      var kartu = e.target.closest(".pos-card");
      if (kartu) tambah(parseInt(kartu.dataset.id, 10), kartu);
    });

    isi.addEventListener("click", function (e) {
      var baris = e.target.closest(".keranjang-baris");
      if (!baris) return;
      var id = parseInt(baris.dataset.id, 10);
      if (e.target.closest(".hapus-item")) {
        delete keranjang[id];
        renderKeranjang();
      } else if (e.target.closest(".lebih")) {
        setQty(id, keranjang[id] + 1);
        renderKeranjang();
      } else if (e.target.closest(".kurang")) {
        if (keranjang[id] <= 1) { delete keranjang[id]; } else { setQty(id, keranjang[id] - 1); }
        renderKeranjang();
      }
    });

    isi.addEventListener("input", function (e) {
      if (!e.target.classList.contains("input-qty")) return;
      var baris = e.target.closest(".keranjang-baris");
      var id = parseInt(baris.dataset.id, 10);
      setQty(id, e.target.value);
      baris.querySelector(".sub-total").textContent = rp(cari(id).harga * keranjang[id]);
      hitung();
    });

    document.getElementById("cariBarang").addEventListener("input", renderGrid);
    bayarEl.addEventListener("input", hitung);
    document.getElementById("kosongkan").addEventListener("click", function () {
      keranjang = {};
      renderKeranjang();
    });
    document.getElementById("tombolUang").addEventListener("click", function (e) {
      var tombol = e.target.closest("[data-uang]");
      if (!tombol) return;
      var total = hitung();
      bayarEl.value = tombol.dataset.uang === "pas" ? total : tombol.dataset.uang;
      hitung();
    });

    document.getElementById("pilihMetode").addEventListener("click", function (e) {
      var tombol = e.target.closest("[data-metode]");
      if (tombol) aturMetode(tombol.getAttribute("data-metode"));
    });
    document.getElementById("formJual").addEventListener("submit", function (e) {
      if (metode === "qris" && !confirm("Pastikan pembayaran QRIS sebesar " + rp(hitung()) + " sudah masuk. Simpan transaksi?")) {
        e.preventDefault();
      }
    });

    renderGrid();
    renderKeranjang();
  })();
</script>
JS;
    require __DIR__ . '/includes/footer.php';
    return;
}

// ---------------------------------------------------------------- DAFTAR TRANSAKSI
$hariIni = date('Y-m-d');
$dari = $_GET['dari'] ?? $hariIni;
$sampai = $_GET['sampai'] ?? $hariIni;
if (!DateTime::createFromFormat('Y-m-d', $dari)) {
    $dari = $hariIni;
}
if (!DateTime::createFromFormat('Y-m-d', $sampai)) {
    $sampai = $hariIni;
}
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}
$status = $_GET['status'] ?? 'semua';
if (!in_array($status, ['semua', 'selesai', 'retur'], true)) {
    $status = 'semua';
}
$cari = trim($_GET['cari'] ?? '');
$metodeFilter = $_GET['metode'] ?? 'semua';
if (!in_array($metodeFilter, ['semua', 'tunai', 'qris'], true)) {
    $metodeFilter = 'semua';
}

$kondisi = ['DATE(p.tanggal_penjualan) BETWEEN ? AND ?'];
$tipe = 'ss';
$params = [$dari, $sampai];
if (!$owner) {
    $kondisi[] = 'p.id_user = ?';
    $tipe .= 'i';
    $params[] = $idSaya;
}
if ($status !== 'semua') {
    $kondisi[] = 'p.status = ?';
    $tipe .= 's';
    $params[] = $status;
}
if ($metodeFilter !== 'semua') {
    $kondisi[] = 'p.metode_bayar = ?';
    $tipe .= 's';
    $params[] = $metodeFilter;
}
if ($cari !== '') {
    $kondisi[] = '(p.no_nota LIKE ? OR u.nama_lengkap LIKE ?)';
    $tipe .= 'ss';
    $params[] = '%' . $cari . '%';
    $params[] = '%' . $cari . '%';
}

$stmt = $koneksi->prepare('SELECT p.*, u.nama_lengkap AS kasir,
    (SELECT COALESCE(SUM(d.jumlah), 0) FROM detail_penjualan d WHERE d.id_penjualan = p.id_penjualan) AS item
  FROM penjualan p JOIN users u ON u.id_user = p.id_user
  WHERE ' . implode(' AND ', $kondisi) . '
  ORDER BY p.tanggal_penjualan DESC, p.id_penjualan DESC');
$stmt->bind_param($tipe, ...$params);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$totalSelesai = 0.0;
$jumlahSelesai = 0;
$jumlahRetur = 0;
$nilaiRetur = 0.0;
$totalTunai = 0.0;
$totalQris = 0.0;
foreach ($daftar as $d) {
    if ($d['status'] === 'retur') {
        $jumlahRetur++;
        $nilaiRetur += (float) $d['total'];
    } else {
        $jumlahSelesai++;
        $totalSelesai += (float) $d['total'];
        if ($d['metode_bayar'] === 'qris') {
            $totalQris += (float) $d['total'];
        } else {
            $totalTunai += (float) $d['total'];
        }
    }
}

$judul = 'Penjualan';
$active = 'penjualan';
$ikon = 'bx-receipt';
$aksi_tombol = '<a href="penjualan.php?aksi=baru" class="btn btn-primary"><i class="bx bx-plus me-1"></i>Transaksi Baru</a>';
require __DIR__ . '/includes/header.php';
?>

<div class="card mb-4">
  <div class="card-body">
    <form method="get" action="penjualan.php" class="row g-2 align-items-end">
      <div class="col-md-2">
        <label class="form-label" for="dari">Dari Tanggal</label>
        <input type="date" class="form-control" id="dari" name="dari" value="<?= h($dari) ?>" />
      </div>
      <div class="col-md-2">
        <label class="form-label" for="sampai">Sampai Tanggal</label>
        <input type="date" class="form-control" id="sampai" name="sampai" value="<?= h($sampai) ?>" />
      </div>
      <div class="col-md-2">
        <label class="form-label" for="status">Status</label>
        <select class="form-select" id="status" name="status">
          <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua</option>
          <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
          <option value="retur" <?= $status === 'retur' ? 'selected' : '' ?>>Retur</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="metode">Metode</label>
        <select class="form-select" id="metode" name="metode">
          <option value="semua" <?= $metodeFilter === 'semua' ? 'selected' : '' ?>>Semua</option>
          <option value="tunai" <?= $metodeFilter === 'tunai' ? 'selected' : '' ?>>Tunai</option>
          <option value="qris" <?= $metodeFilter === 'qris' ? 'selected' : '' ?>>QRIS</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="cari">Cari</label>
        <input type="search" class="form-control" id="cari" name="cari" value="<?= h($cari) ?>"
          placeholder="No. nota<?= $owner ? ' atau kasir' : '' ?>..." />
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary text-nowrap"><i class="bx bx-search me-1"></i>Cari</button>
        <a href="penjualan.php" class="btn btn-outline-secondary">Hari ini</a>
      </div>
    </form>
    <?php if (!$owner): ?>
      <div class="small text-muted mt-3"><i class="bx bx-info-circle me-1"></i>Kasir hanya melihat transaksi miliknya sendiri.</div>
    <?php endif; ?>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-green mb-3"><i class="bx bx-money"></i></div>
      <div class="kpi-value fs-5"><?= rupiah($totalSelesai) ?></div>
      <div class="kpi-label">Total penjualan</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-amber mb-3"><i class="bx bx-receipt"></i></div>
      <div class="kpi-value"><?= $jumlahSelesai ?></div>
      <div class="kpi-label">Transaksi selesai</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-red mb-3"><i class="bx bx-undo"></i></div>
      <div class="kpi-value"><?= $jumlahRetur ?></div>
      <div class="kpi-label">Transaksi retur</div>
    </div></div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card kpi-card h-100"><div class="card-body">
      <div class="kpi-icon kpi-orange mb-3"><i class="bx bx-minus-circle"></i></div>
      <div class="kpi-value fs-5"><?= rupiah($nilaiRetur) ?></div>
      <div class="kpi-label">Nilai retur (tidak dihitung)</div>
    </div></div>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <div>
      <h5 class="mb-0">Daftar Transaksi</h5>
      <small class="text-muted"><?= tanggal_id($dari) ?> &ndash; <?= tanggal_id($sampai) ?></small>
    </div>
    <div class="d-flex flex-wrap justify-content-end gap-2">
      <span class="badge bg-label-success">Tunai <?= rupiah($totalTunai) ?></span>
      <span class="badge bg-label-info">QRIS <?= rupiah($totalQris) ?></span>
      <span class="badge bg-label-warning"><?= count($daftar) ?> transaksi</span>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>No. Nota</th>
          <th>Waktu</th>
          <?php if ($owner): ?><th>Kasir</th><?php endif; ?>
          <th class="text-center">Item</th>
          <th class="text-center">Metode</th>
          <th class="text-end">Total</th>
          <th class="text-end">Bayar</th>
          <th class="text-end">Kembalian</th>
          <th class="text-center">Status</th>
          <th class="text-end" style="width:110px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($daftar) === 0): ?>
          <tr><td colspan="<?= $owner ? 10 : 9 ?>" class="empty-state"><i class="bx bx-receipt"></i>Tidak ada transaksi pada filter ini.</td></tr>
        <?php else: ?>
          <?php foreach ($daftar as $d): ?>
            <?php $retur = $d['status'] === 'retur'; ?>
            <tr>
              <td><a href="penjualan.php?detail=<?= (int) $d['id_penjualan'] ?>" class="table-kode text-decoration-none"><?= h($d['no_nota']) ?></a></td>
              <td class="small text-nowrap"><?= date('d/m/Y H:i', strtotime($d['tanggal_penjualan'])) ?></td>
              <?php if ($owner): ?><td class="small"><?= h($d['kasir']) ?></td><?php endif; ?>
              <td class="text-center"><?= (int) $d['item'] ?></td>
              <td class="text-center">
                <span class="badge <?= $d['metode_bayar'] === 'qris' ? 'bg-label-info' : 'bg-label-success' ?>">
                  <?= $d['metode_bayar'] === 'qris' ? 'QRIS' : 'Tunai' ?>
                </span>
              </td>
              <td class="text-end text-nowrap <?= $retur ? 'text-decoration-line-through text-muted' : 'fw-semibold' ?>"><?= rupiah($d['total']) ?></td>
              <td class="text-end text-nowrap small"><?= rupiah($d['bayar']) ?></td>
              <td class="text-end text-nowrap small"><?= rupiah($d['kembalian']) ?></td>
              <td class="text-center">
                <span class="badge <?= $retur ? 'bg-label-danger' : 'bg-label-success' ?>"><?= $retur ? 'Retur' : 'Selesai' ?></span>
              </td>
              <td class="text-end">
                <a href="penjualan.php?detail=<?= (int) $d['id_penjualan'] ?>" class="btn btn-sm btn-outline-primary btn-icon" title="Detail">
                  <i class="bx bx-show"></i>
                </a>
                <a href="penjualan.php?nota=<?= (int) $d['id_penjualan'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary btn-icon" title="Cetak nota">
                  <i class="bx bx-printer"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="<?= $owner ? 5 : 4 ?>" class="text-end">Total penjualan (tanpa retur)</th>
          <th class="text-end text-nowrap"><?= rupiah($totalSelesai) ?></th>
          <th colspan="4"></th>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>