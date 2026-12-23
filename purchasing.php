<?php
require_once __DIR__ . '/config/auth.php';
require_owner();

$user = current_user();

const BATAS_GAMBAR = 2097152; // 2 MB

// Hitung PPN / ongkir dari nilai yang diisi, bisa persen atau rupiah.
function hitung_tambahan($nilai, $tipe, $dasar)
{
    $nilai = max(0.0, (float) $nilai);
    if ($tipe === 'persen') {
        $persen = min(100.0, $nilai);
        return ['persen' => $persen, 'nominal' => round($dasar * $persen / 100, 2)];
    }
    return ['persen' => 0.0, 'nominal' => round($nilai, 2)];
}

function file_ke($files, $i)
{
    return [
        'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
        'size' => $files['size'][$i] ?? 0,
        'tmp_name' => $files['tmp_name'][$i] ?? '',
    ];
}

// Mengembalikan path relatif, null bila tidak ada file, false bila gagal (pesan di $pesan).
function simpan_gambar($file, &$pesan)
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $pesan = 'Gambar barang gagal diunggah.';
        return false;
    }
    if ($file['size'] > BATAS_GAMBAR) {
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

function baris_detail($post)
{
    $hasil = [];
    foreach (($post['jumlah'] ?? []) as $i => $nilai) {
        $pilihan = (string) ($post['barang_id'][$i] ?? '');
        $jumlah = (int) $nilai;
        if ($pilihan === '' || $jumlah <= 0) {
            continue;
        }
        $baris = [
            'idx' => $i,
            'jumlah' => $jumlah,
            'harga' => (float) ($post['harga_beli'][$i] ?? 0),
            'baru' => false,
            'id_barang' => 0,
        ];
        if ($pilihan === 'baru') {
            $baris['baru'] = true;
            $baris['kode'] = trim($post['baru_kode'][$i] ?? '');
            $baris['nama'] = trim($post['baru_nama'][$i] ?? '');
            $baris['kategori'] = (int) ($post['baru_kategori'][$i] ?? 0);
            $baris['satuan'] = trim($post['baru_satuan'][$i] ?? '');
            $baris['harga_jual'] = (float) ($post['baru_harga_jual'][$i] ?? 0);
            $baris['stok_min'] = (int) ($post['baru_stok_min'][$i] ?? 0);
        } else {
            $baris['id_barang'] = (int) $pilihan;
            if ($baris['id_barang'] <= 0) {
                continue;
            }
        }
        $hasil[] = $baris;
    }
    return $hasil;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $tanggal = $_POST['tanggal_pembelian'] ?? '';
        $idSupplier = (int) ($_POST['id_supplier'] ?? 0);
        $keterangan = trim($_POST['keterangan'] ?? '');
        $jenis = ($_POST['jenis'] ?? 'reguler') === 'konsinyasi' ? 'konsinyasi' : 'reguler';
        $detail = baris_detail($_POST);

        $tanggalValid = DateTime::createFromFormat('Y-m-d', $tanggal);

        if (!$tanggalValid || $idSupplier <= 0) {
            set_flash('danger', 'Tanggal dan supplier wajib diisi dengan benar.');
            redirect('purchasing.php?aksi=tambah');
        }
        if (count($detail) === 0) {
            set_flash('danger', 'Tambahkan minimal satu barang pada detail transaksi.');
            redirect('purchasing.php?aksi=tambah');
        }

        $subtotal = 0.0;
        foreach ($detail as $d) {
            $subtotal += $d['jumlah'] * $d['harga'];
        }

        // PPN dan ongkir hanya untuk pembelian reguler; konsinyasi tidak memakainya.
        if ($jenis === 'reguler') {
            $tipePpn = ($_POST['ppn_tipe'] ?? '') === 'persen' ? 'persen' : 'rupiah';
            $tipeOngkir = ($_POST['ongkir_tipe'] ?? '') === 'persen' ? 'persen' : 'rupiah';
            $ppn = hitung_tambahan($_POST['ppn_nilai'] ?? 0, $tipePpn, $subtotal);
            $ongkir = hitung_tambahan($_POST['ongkir_nilai'] ?? 0, $tipeOngkir, $subtotal);
        } else {
            $ppn = ['persen' => 0.0, 'nominal' => 0.0];
            $ongkir = ['persen' => 0.0, 'nominal' => 0.0];
        }
        $totalPembelian = round($subtotal + $ppn['nominal'] + $ongkir['nominal'], 2);

        $fileBaru = [];
        try {
            $koneksi->begin_transaction();

            // Validasi baris: barang lama harus cocok dengan jenis, barang baru harus lengkap.
            $stmtCek = $koneksi->prepare('SELECT nama_barang, tipe, id_supplier FROM barang WHERE id_barang = ? FOR UPDATE');
            foreach ($detail as $k => $d) {
                if ($d['baru']) {
                    if ($d['nama'] === '' || $d['satuan'] === '' || $d['kategori'] <= 0) {
                        throw new RuntimeException('Barang baru wajib memiliki nama, kategori, dan satuan.');
                    }
                    if ($d['harga_jual'] < 0 || $d['stok_min'] < 0 || $d['harga'] < 0) {
                        throw new RuntimeException('Harga dan stok minimum tidak boleh negatif.');
                    }
                    $pesanGambar = '';
                    $path = simpan_gambar(file_ke($_FILES['gambar_baru'] ?? [], $d['idx']), $pesanGambar);
                    if ($path === false) {
                        throw new RuntimeException($pesanGambar);
                    }
                    if ($path !== null) {
                        $fileBaru[] = $path;
                    }
                    $detail[$k]['gambar'] = $path;
                } else {
                    $stmtCek->bind_param('i', $d['id_barang']);
                    $stmtCek->execute();
                    $barang = $stmtCek->get_result()->fetch_assoc();
                    if (!$barang) {
                        throw new RuntimeException('Barang pada detail transaksi tidak ditemukan.');
                    }
                    if ($barang['tipe'] !== $jenis) {
                        throw new RuntimeException('Barang "' . $barang['nama_barang'] . '" bertipe ' . $barang['tipe']
                            . ', tidak cocok dengan jenis pembelian ' . $jenis . '.');
                    }
                    if ($jenis === 'konsinyasi' && (int) $barang['id_supplier'] !== $idSupplier) {
                        throw new RuntimeException('Barang konsinyasi "' . $barang['nama_barang'] . '" milik supplier lain.');
                    }
                }
            }

            $sementara = 'TMP-' . uniqid();
            $stmt = $koneksi->prepare('INSERT INTO pembelian
              (no_transaksi, tanggal_pembelian, id_supplier, id_user, keterangan, jenis,
               subtotal, ppn_persen, ppn_nominal, ongkir_persen, ongkir, total_pembelian)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $idUser = (int) $user['id_user'];
            $ppnPersen = $ppn['persen'];
            $ppnNominal = $ppn['nominal'];
            $ongkirPersen = $ongkir['persen'];
            $ongkirNominal = $ongkir['nominal'];
            $stmt->bind_param(
                'ssiissdddddd',
                $sementara, $tanggal, $idSupplier, $idUser, $keterangan, $jenis,
                $subtotal, $ppnPersen, $ppnNominal, $ongkirPersen, $ongkirNominal, $totalPembelian
            );
            $stmt->execute();
            $idMasuk = $koneksi->insert_id;

            $noTransaksi = ($jenis === 'konsinyasi' ? 'KS-' : 'PO-') . date('ymd') . '-' . str_pad((string) $idMasuk, 3, '0', STR_PAD_LEFT);
            $stmt = $koneksi->prepare('UPDATE pembelian SET no_transaksi = ? WHERE id_pembelian = ?');
            $stmt->bind_param('si', $noTransaksi, $idMasuk);
            $stmt->execute();

            $stmtBaru = $koneksi->prepare('INSERT INTO barang
              (kode_barang, id_kategori, nama_barang, gambar, satuan, harga_beli, harga_jual, stok, stok_minimum, tipe, id_supplier)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmtKode = $koneksi->prepare('UPDATE barang SET kode_barang = ? WHERE id_barang = ?');
            $stmtDetail = $koneksi->prepare('INSERT INTO detail_pembelian (id_pembelian, id_barang, jumlah, harga_beli, subtotal)
              VALUES (?, ?, ?, ?, ?)');
            $stmtStok = $koneksi->prepare('UPDATE barang SET stok = stok + ?, harga_beli = ? WHERE id_barang = ?');

            foreach ($detail as $d) {
                $jumlah = $d['jumlah'];
                $harga = $d['harga'];
                $subtotalBaris = $jumlah * $harga;

                if ($d['baru']) {
                    $otomatis = $d['kode'] === '';
                    $kode = $otomatis ? 'TMP-' . uniqid() : $d['kode'];
                    $kategori = $d['kategori'];
                    $nama = $d['nama'];
                    $gambar = $d['gambar'] ?? null;
                    $satuan = $d['satuan'];
                    $hargaJual = $d['harga_jual'];
                    $stokMin = $d['stok_min'];
                    $idPemilik = $jenis === 'konsinyasi' ? $idSupplier : null;
                    $stmtBaru->bind_param(
                        'issssddiisi',
                        $kode, $kategori, $nama, $gambar, $satuan, $harga, $hargaJual, $jumlah, $stokMin, $jenis, $idPemilik
                    );
                    $stmtBaru->execute();
                    $idBarang = $koneksi->insert_id;
                    if ($otomatis) {
                        $kodeFinal = 'BRG-' . str_pad((string) $idBarang, 4, '0', STR_PAD_LEFT);
                        $stmtKode->bind_param('si', $kodeFinal, $idBarang);
                        $stmtKode->execute();
                    }
                } else {
                    $idBarang = $d['id_barang'];
                    $stmtStok->bind_param('idi', $jumlah, $harga, $idBarang);
                    $stmtStok->execute();
                }

                $stmtDetail->bind_param('iiidd', $idMasuk, $idBarang, $jumlah, $harga, $subtotalBaris);
                $stmtDetail->execute();
            }

            $koneksi->commit();
            set_flash('success', 'Transaksi ' . $noTransaksi . ' berhasil disimpan dan stok diperbarui.');
            redirect('purchasing.php?detail=' . $idMasuk);
        } catch (Throwable $e) {
            $koneksi->rollback();
            foreach ($fileBaru as $f) {
                @unlink(__DIR__ . '/' . $f);
            }
            if ($e instanceof mysqli_sql_exception && (int) $e->getCode() === 1062) {
                $pesan = 'Kode barang baru sudah dipakai barang lain.';
            } elseif ($e instanceof mysqli_sql_exception && (int) $e->getCode() === 1452) {
                $pesan = 'Kategori atau supplier tidak valid.';
            } else {
                $pesan = $e->getMessage();
            }
            set_flash('danger', 'Transaksi gagal disimpan: ' . $pesan);
            redirect('purchasing.php?aksi=tambah');
        }
    }

    if ($aksi === 'hapus') {
        if (!is_owner()) {
            set_flash('danger', 'Hanya Owner yang dapat menghapus transaksi.');
            redirect('purchasing.php');
        }
        $id = (int) ($_POST['id_pembelian'] ?? 0);
        try {
            $koneksi->begin_transaction();
            $stmt = $koneksi->prepare('SELECT id_barang, jumlah FROM detail_pembelian WHERE id_pembelian = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            if (count($detail) === 0) {
                throw new RuntimeException('Transaksi tidak ditemukan.');
            }

            $cek = $koneksi->prepare('SELECT stok FROM barang WHERE id_barang = ? FOR UPDATE');
            $kurangi = $koneksi->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?');
            foreach ($detail as $d) {
                $cek->bind_param('i', $d['id_barang']);
                $cek->execute();
                $stokSekarang = (int) ($cek->get_result()->fetch_row()[0] ?? 0);
                if ($stokSekarang < (int) $d['jumlah']) {
                    throw new RuntimeException('Stok barang sudah terpakai pada transaksi keluar sehingga transaksi ini tidak dapat dihapus.');
                }
                $kurangi->bind_param('ii', $d['jumlah'], $d['id_barang']);
                $kurangi->execute();
            }

            $stmt = $koneksi->prepare('DELETE FROM pembelian WHERE id_pembelian = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();

            $koneksi->commit();
            set_flash('success', 'Transaksi purchasing berhasil dihapus dan stok dikembalikan.');
        } catch (Throwable $e) {
            $koneksi->rollback();
            set_flash('danger', $e->getMessage());
        }
        redirect('purchasing.php');
    }
}

$lihatDetail = (int) ($_GET['detail'] ?? 0);
$modeTambah = ($_GET['aksi'] ?? '') === 'tambah';

if ($modeTambah) {
    $supplierOpsi = $koneksi->query('SELECT * FROM supplier ORDER BY nama_supplier')->fetch_all(MYSQLI_ASSOC);
    $kategoriOpsi = $koneksi->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetch_all(MYSQLI_ASSOC);
    $barangOpsi = $koneksi->query('SELECT id_barang, kode_barang, nama_barang, satuan, harga_beli, stok, tipe, id_supplier
      FROM barang ORDER BY nama_barang')->fetch_all(MYSQLI_ASSOC);

    $judul = 'Catat Purchasing';
    $active = 'purchasing';
    $ikon = 'bx-cart';
    $aksi_tombol = '<a href="purchasing.php" class="btn btn-outline-secondary"><i class="bx bx-arrow-back me-1"></i>Kembali</a>';
    require __DIR__ . '/includes/header.php';
    ?>
    <form method="post" action="purchasing.php" enctype="multipart/form-data">
      <input type="hidden" name="aksi" value="simpan">
      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Informasi Transaksi</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-3">
              <label class="form-label" for="tanggal">Tanggal Pembelian</label>
              <input type="date" class="form-control" id="tanggal" name="tanggal_pembelian"
                value="<?= date('Y-m-d') ?>" required />
            </div>
            <div class="col-md-3">
              <label class="form-label" for="supplier">Supplier</label>
              <select class="form-select" id="supplier" name="id_supplier" required>
                <option value="">Pilih supplier</option>
                <?php foreach ($supplierOpsi as $s): ?>
                  <option value="<?= (int) $s['id_supplier'] ?>"><?= h($s['nama_supplier']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label d-block">Jenis Pembelian</label>
              <div class="d-flex flex-wrap gap-3 pt-1">
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="jenis" id="jenisReguler" value="reguler" checked />
                  <label class="form-check-label" for="jenisReguler">Reguler</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="jenis" id="jenisKons" value="konsinyasi" />
                  <label class="form-check-label" for="jenisKons">Konsinyasi (titip jual)</label>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <label class="form-label" for="keterangan">Keterangan</label>
              <input type="text" class="form-control" id="keterangan" name="keterangan" placeholder="Opsional" />
            </div>
          </div>
          <div class="small text-muted mt-3" id="infoKons" style="display:none">
            <i class="bx bx-info-circle me-1"></i>Konsinyasi: barang dititipkan supplier dan tidak mengurangi kas.
            Pembayaran dilakukan lewat setoran setelah barang terjual. Hanya barang konsinyasi milik supplier
            terpilih yang dapat dipilih, dan PPN serta ongkir tidak dipakai.
          </div>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-0">Detail Barang</h5>
            <small class="text-muted">Barang baru ditambahkan lewat pilihan "+ Barang baru" pada baris.</small>
          </div>
          <button type="button" class="btn btn-sm btn-outline-primary" id="btnTambahBaris">
            <i class="bx bx-plus me-1"></i>Tambah Baris
          </button>
        </div>
        <div class="table-responsive">
          <table class="table tabel-nero mb-0">
            <thead>
              <tr>
                <th>Barang</th>
                <th style="width:120px">Jumlah</th>
                <th style="width:170px">Harga Beli</th>
                <th class="text-end" style="width:150px">Subtotal</th>
                <th style="width:60px"></th>
              </tr>
            </thead>
            <tbody id="bodyDetail"></tbody>
          </table>
        </div>
        <div class="card-body border-top">
          <div class="row justify-content-end">
            <div class="col-lg-6">
              <div class="d-flex justify-content-between mb-3">
                <span class="text-muted">Subtotal</span>
                <span id="subtotalEl">Rp 0</span>
              </div>
              <div id="blokTambahan">
                <div class="row g-2 align-items-center mb-1">
                  <div class="col-3 text-muted">PPN</div>
                  <div class="col-5">
                    <input type="number" class="form-control form-control-sm" name="ppn_nilai" id="ppnNilai"
                      min="0" step="0.01" value="0" />
                  </div>
                  <div class="col-4">
                    <select class="form-select form-select-sm" name="ppn_tipe" id="ppnTipe">
                      <option value="persen">%</option>
                      <option value="rupiah">Rp</option>
                    </select>
                  </div>
                  <div class="col-12 text-end small text-muted" id="ppnHasil">Rp 0</div>
                </div>
                <div class="row g-2 align-items-center mb-3">
                  <div class="col-3 text-muted">Ongkir</div>
                  <div class="col-5">
                    <input type="number" class="form-control form-control-sm" name="ongkir_nilai" id="ongkirNilai"
                      min="0" step="0.01" value="0" />
                  </div>
                  <div class="col-4">
                    <select class="form-select form-select-sm" name="ongkir_tipe" id="ongkirTipe">
                      <option value="rupiah">Rp</option>
                      <option value="persen">%</option>
                    </select>
                  </div>
                  <div class="col-12 text-end small text-muted" id="ongkirHasil">Rp 0</div>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center border-top pt-3">
                <span class="form-section-title">Total Pembelian</span>
                <span class="fs-5 transaksi-total" id="totalTransaksi">Rp 0</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Simpan Transaksi</button>
        <a href="purchasing.php" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>

    <template id="tplBaris">
      <tr>
        <td>
          <select name="barang_id[]" class="form-select form-select-sm pilih-barang" required>
            <option value="">Pilih barang</option>
            <option value="baru">+ Barang baru</option>
            <?php foreach ($barangOpsi as $b): ?>
              <option value="<?= (int) $b['id_barang'] ?>" data-harga="<?= (float) $b['harga_beli'] ?>"
                data-tipe="<?= h($b['tipe']) ?>" data-supplier="<?= (int) $b['id_supplier'] ?>">
                <?= h($b['kode_barang'] . ' - ' . $b['nama_barang'] . ' (' . $b['stok'] . ' ' . $b['satuan'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-baru mt-2" style="display:none">
            <div class="row g-2">
              <div class="col-sm-6">
                <input type="text" name="baru_kode[]" class="form-control form-control-sm"
                  placeholder="Kode (kosong = otomatis)" maxlength="20" />
              </div>
              <div class="col-sm-6">
                <input type="text" name="baru_nama[]" class="form-control form-control-sm f-wajib"
                  placeholder="Nama barang" maxlength="120" />
              </div>
              <div class="col-sm-6">
                <select name="baru_kategori[]" class="form-select form-select-sm f-wajib">
                  <option value="">Kategori</option>
                  <?php foreach ($kategoriOpsi as $k): ?>
                    <option value="<?= (int) $k['id_kategori'] ?>"><?= h($k['nama_kategori']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-sm-3">
                <input type="text" name="baru_satuan[]" class="form-control form-control-sm f-wajib"
                  placeholder="Satuan" maxlength="20" />
              </div>
              <div class="col-sm-3">
                <input type="number" name="baru_stok_min[]" class="form-control form-control-sm"
                  min="0" value="5" title="Stok minimum" />
              </div>
              <div class="col-sm-6">
                <input type="number" name="baru_harga_jual[]" class="form-control form-control-sm f-wajib"
                  min="0" step="1" placeholder="Harga jual" />
              </div>
              <div class="col-sm-6">
                <input type="file" name="gambar_baru[]" class="form-control form-control-sm"
                  accept="image/jpeg,image/png,image/webp" />
              </div>
            </div>
          </div>
        </td>
        <td><input type="number" name="jumlah[]" class="form-control form-control-sm input-jumlah" min="1" value="1" required /></td>
        <td><input type="number" name="harga_beli[]" class="form-control form-control-sm input-harga" min="0" step="1" value="0" required /></td>
        <td class="text-end subtotal-cell">Rp 0</td>
        <td class="text-end">
          <button type="button" class="btn btn-sm btn-outline-danger btn-icon hapus-baris"><i class="bx bx-trash"></i></button>
        </td>
      </tr>
    </template>

    <?php
    $extra_js = <<<'JS'
<script>
  var bodyDetail = document.getElementById("bodyDetail");
  var tpl = document.getElementById("tplBaris");
  var supplierEl = document.getElementById("supplier");
  var blokTambahan = document.getElementById("blokTambahan");
  var infoKons = document.getElementById("infoKons");

  function rupiahJs(angka) {
    return "Rp " + Math.round(angka).toLocaleString("id-ID");
  }

  function jenisSekarang() {
    var r = document.querySelector("input[name=jenis]:checked");
    return r ? r.value : "reguler";
  }

  function tambahan(nilai, tipe, dasar) {
    var n = Math.max(0, parseFloat(nilai || "0"));
    if (tipe === "persen") {
      n = Math.min(100, n);
      return dasar * n / 100;
    }
    return n;
  }

  function aturBaris(tr) {
    var sel = tr.querySelector(".pilih-barang");
    var baru = sel.value === "baru";
    tr.querySelector(".form-baru").style.display = baru ? "" : "none";
    tr.querySelectorAll(".f-wajib").forEach(function (el) {
      el.required = baru;
    });
  }

  function saring() {
    var jenis = jenisSekarang();
    var sup = supplierEl.value;
    bodyDetail.querySelectorAll(".pilih-barang").forEach(function (sel) {
      Array.prototype.forEach.call(sel.options, function (o) {
        if (!o.dataset.tipe) { return; }
        var cocok = o.dataset.tipe === jenis && (jenis === "reguler" || o.dataset.supplier === sup);
        o.hidden = !cocok;
        o.disabled = !cocok;
      });
      var cur = sel.selectedOptions[0];
      if (cur && cur.disabled) {
        sel.value = "";
        aturBaris(sel.closest("tr"));
      }
    });
  }

  function hitungTotal() {
    var sub = 0;
    bodyDetail.querySelectorAll("tr").forEach(function (tr) {
      var jumlah = parseInt(tr.querySelector(".input-jumlah").value || "0", 10);
      var harga = parseFloat(tr.querySelector(".input-harga").value || "0");
      var subtotal = jumlah * harga;
      tr.querySelector(".subtotal-cell").textContent = rupiahJs(subtotal);
      sub += subtotal;
    });
    var kons = jenisSekarang() === "konsinyasi";
    blokTambahan.style.display = kons ? "none" : "";
    infoKons.style.display = kons ? "" : "none";
    var ppn = kons ? 0 : tambahan(document.getElementById("ppnNilai").value, document.getElementById("ppnTipe").value, sub);
    var ong = kons ? 0 : tambahan(document.getElementById("ongkirNilai").value, document.getElementById("ongkirTipe").value, sub);
    document.getElementById("subtotalEl").textContent = rupiahJs(sub);
    document.getElementById("ppnHasil").textContent = rupiahJs(ppn);
    document.getElementById("ongkirHasil").textContent = rupiahJs(ong);
    document.getElementById("totalTransaksi").textContent = rupiahJs(sub + ppn + ong);
  }

  function barisBaru() {
    var baris = tpl.content.firstElementChild.cloneNode(true);
    bodyDetail.appendChild(baris);
    saring();
    hitungTotal();
  }

  document.getElementById("btnTambahBaris").addEventListener("click", barisBaru);
  bodyDetail.addEventListener("input", hitungTotal);

  ["ppnNilai", "ppnTipe", "ongkirNilai", "ongkirTipe"].forEach(function (id) {
    document.getElementById(id).addEventListener("input", hitungTotal);
    document.getElementById(id).addEventListener("change", hitungTotal);
  });

  document.querySelectorAll("input[name=jenis]").forEach(function (r) {
    r.addEventListener("change", function () { saring(); hitungTotal(); });
  });
  supplierEl.addEventListener("change", saring);

  bodyDetail.addEventListener("change", function (e) {
    if (e.target.classList.contains("pilih-barang")) {
      var tr = e.target.closest("tr");
      var opsi = e.target.selectedOptions[0];
      var harga = opsi ? opsi.dataset.harga : 0;
      if (harga) {
        tr.querySelector(".input-harga").value = harga;
      }
      aturBaris(tr);
      hitungTotal();
    }
  });

  bodyDetail.addEventListener("click", function (e) {
    var tombol = e.target.closest(".hapus-baris");
    if (tombol && bodyDetail.querySelectorAll("tr").length > 1) {
      tombol.closest("tr").remove();
      hitungTotal();
    }
  });

  barisBaru();
</script>
JS;
    require __DIR__ . '/includes/footer.php';
    return;
}

if ($lihatDetail > 0) {
    $stmt = $koneksi->prepare('SELECT m.*, s.nama_supplier, u.nama_lengkap
      FROM pembelian m
      JOIN supplier s ON s.id_supplier = m.id_supplier
      JOIN users u ON u.id_user = m.id_user
      WHERE m.id_pembelian = ?');
    $stmt->bind_param('i', $lihatDetail);
    $stmt->execute();
    $transaksi = $stmt->get_result()->fetch_assoc();

    if (!$transaksi) {
        set_flash('danger', 'Transaksi tidak ditemukan.');
        redirect('purchasing.php');
    }

    $stmt = $koneksi->prepare('SELECT d.*, b.kode_barang, b.nama_barang, b.satuan
      FROM detail_pembelian d JOIN barang b ON b.id_barang = d.id_barang
      WHERE d.id_pembelian = ? ORDER BY d.id_detail');
    $stmt->bind_param('i', $lihatDetail);
    $stmt->execute();
    $detail = $stmt->get_result();

    $konsinyasi = $transaksi['jenis'] === 'konsinyasi';

    $judul = 'Detail Purchasing';
    $active = 'purchasing';
    $ikon = 'bx-cart';
    $aksi_tombol = '<button type="button" class="btn btn-primary no-print" onclick="window.print()">
        <i class="bx bx-printer me-1"></i>Cetak Bukti</button>
      <a href="purchasing.php" class="btn btn-outline-secondary no-print"><i class="bx bx-arrow-back me-1"></i>Kembali</a>';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="print-only mb-4">
      <img src="assets/img/logo-nero.svg?v=3" alt="NERO" style="height:56px" class="mb-2" />
      <h5 class="fw-bold mb-1">Bukti Purchasing - NERO Koperasi ULBI</h5>
      <div class="small"><?= h($transaksi['no_transaksi']) ?> &middot; <?= tanggal_id($transaksi['tanggal_pembelian']) ?>
        &middot; Supplier <?= h($transaksi['nama_supplier']) ?> &middot; Petugas <?= h($transaksi['nama_lengkap']) ?></div>
    </div>
    <div class="row g-4 detail-grid">
      <div class="col-lg-4">
        <div class="card h-100">
          <div class="card-header"><h5 class="mb-0">Informasi Transaksi</h5></div>
          <div class="card-body">
            <dl class="row mb-0 small">
              <dt class="col-5 text-muted fw-normal">No. Transaksi</dt>
              <dd class="col-7 table-kode"><?= h($transaksi['no_transaksi']) ?></dd>
              <dt class="col-5 text-muted fw-normal">Jenis</dt>
              <dd class="col-7">
                <span class="badge <?= $konsinyasi ? 'bg-label-warning' : 'bg-label-primary' ?>">
                  <?= $konsinyasi ? 'Konsinyasi' : 'Reguler' ?>
                </span>
              </dd>
              <dt class="col-5 text-muted fw-normal">Tanggal</dt>
              <dd class="col-7"><?= tanggal_id($transaksi['tanggal_pembelian']) ?></dd>
              <dt class="col-5 text-muted fw-normal">Supplier</dt>
              <dd class="col-7"><?= h($transaksi['nama_supplier']) ?></dd>
              <dt class="col-5 text-muted fw-normal">Petugas</dt>
              <dd class="col-7"><?= h($transaksi['nama_lengkap']) ?></dd>
              <dt class="col-5 text-muted fw-normal">Keterangan</dt>
              <dd class="col-7 mb-0"><?= h($transaksi['keterangan'] ?: '-') ?></dd>
            </dl>
          </div>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="card h-100">
          <div class="card-header"><h5 class="mb-0">Daftar Barang</h5></div>
          <div class="table-responsive">
            <table class="table tabel-nero mb-0">
              <thead>
                <tr>
                  <th>Kode</th>
                  <th>Nama Barang</th>
                  <th class="text-center">Jumlah</th>
                  <th class="text-end">Harga Beli</th>
                  <th class="text-end">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <?php $jumlahSubtotal = 0; while ($d = $detail->fetch_assoc()): ?>
                  <?php $subtotal = (int) $d['jumlah'] * (float) $d['harga_beli']; $jumlahSubtotal += $subtotal; ?>
                  <tr>
                    <td class="table-kode"><?= h($d['kode_barang']) ?></td>
                    <td class="fw-semibold"><?= h($d['nama_barang']) ?></td>
                    <td class="text-center"><?= (int) $d['jumlah'] ?> <?= h($d['satuan']) ?></td>
                    <td class="text-end text-nowrap small"><?= rupiah($d['harga_beli']) ?></td>
                    <td class="text-end text-nowrap"><?= rupiah($subtotal) ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
              <tfoot>
                <tr>
                  <td colspan="4" class="text-end">Subtotal</td>
                  <td class="text-end text-nowrap"><?= rupiah($jumlahSubtotal) ?></td>
                </tr>
                <?php if ((float) $transaksi['ppn_nominal'] > 0): ?>
                  <tr>
                    <td colspan="4" class="text-end">PPN<?= (float) $transaksi['ppn_persen'] > 0 ? ' (' . rtrim(rtrim(number_format((float) $transaksi['ppn_persen'], 2, ',', '.'), '0'), ',') . '%)' : '' ?></td>
                    <td class="text-end text-nowrap"><?= rupiah($transaksi['ppn_nominal']) ?></td>
                  </tr>
                <?php endif; ?>
                <?php if ((float) $transaksi['ongkir'] > 0): ?>
                  <tr>
                    <td colspan="4" class="text-end">Ongkir<?= (float) $transaksi['ongkir_persen'] > 0 ? ' (' . rtrim(rtrim(number_format((float) $transaksi['ongkir_persen'], 2, ',', '.'), '0'), ',') . '%)' : '' ?></td>
                    <td class="text-end text-nowrap"><?= rupiah($transaksi['ongkir']) ?></td>
                  </tr>
                <?php endif; ?>
                <tr>
                  <th colspan="4" class="text-end">Total</th>
                  <th class="text-end text-nowrap transaksi-total"><?= rupiah($transaksi['total_pembelian']) ?></th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="print-only mt-4">
      <div class="row">
        <div class="col-6 small text-muted">Dicetak dari NERO &middot; Sistem Informasi Koperasi ULBI</div>
        <div class="col-6 text-end small">Petugas: <?= h($transaksi['nama_lengkap']) ?> &middot; ____________________</div>
      </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    return;
}

$cari = trim($_GET['cari'] ?? '');
$dari = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
$filterJenis = $_GET['jenis'] ?? '';
if (!in_array($filterJenis, ['reguler', 'konsinyasi'], true)) {
    $filterJenis = '';
}

if (!DateTime::createFromFormat('Y-m-d', $dari)) {
    $dari = '';
}
if (!DateTime::createFromFormat('Y-m-d', $sampai)) {
    $sampai = '';
}
if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

$kondisi = [];
$params = [];
$tipe = '';
if ($dari !== '') {
    $kondisi[] = 'm.tanggal_pembelian >= ?';
    $params[] = $dari;
    $tipe .= 's';
}
if ($sampai !== '') {
    $kondisi[] = 'm.tanggal_pembelian <= ?';
    $params[] = $sampai;
    $tipe .= 's';
}
if ($filterJenis !== '') {
    $kondisi[] = 'm.jenis = ?';
    $params[] = $filterJenis;
    $tipe .= 's';
}
if ($cari !== '') {
    $kondisi[] = '(m.no_transaksi LIKE ? OR s.nama_supplier LIKE ? OR u.nama_lengkap LIKE ? OR m.keterangan LIKE ?)';
    $like = '%' . $cari . '%';
    array_push($params, $like, $like, $like, $like);
    $tipe .= 'ssss';
}
$where = $kondisi ? ' WHERE ' . implode(' AND ', $kondisi) : '';

$stmt = $koneksi->prepare('SELECT m.id_pembelian, m.no_transaksi, m.tanggal_pembelian, m.keterangan, m.jenis,
  m.total_pembelian AS total_nilai, s.nama_supplier, u.nama_lengkap,
  COALESCE(SUM(d.jumlah), 0) AS total_item
  FROM pembelian m
  JOIN supplier s ON s.id_supplier = m.id_supplier
  JOIN users u ON u.id_user = m.id_user
  LEFT JOIN detail_pembelian d ON d.id_pembelian = m.id_pembelian' . $where . '
  GROUP BY m.id_pembelian, m.no_transaksi, m.tanggal_pembelian, m.keterangan, m.jenis, m.total_pembelian,
    s.nama_supplier, u.nama_lengkap
  ORDER BY m.tanggal_pembelian DESC, m.id_pembelian DESC');
if ($tipe !== '') {
    $stmt->bind_param($tipe, ...$params);
}
$stmt->execute();
$daftar = $stmt->get_result();
$adaFilter = $dari !== '' || $sampai !== '' || $cari !== '' || $filterJenis !== '';

$judul = 'Purchasing';
$active = 'purchasing';
$ikon = 'bx-cart';
$aksi_tombol = '<a href="purchasing.php?aksi=tambah" class="btn btn-primary"><i class="bx bx-plus me-1"></i>Catat Transaksi</a>';
require __DIR__ . '/includes/header.php';
?>

<div class="card mb-4">
  <div class="card-body">
    <form method="get" action="purchasing.php" class="row g-2 align-items-end">
      <div class="col-md-2">
        <label class="form-label" for="dari">Dari Tanggal</label>
        <input type="date" class="form-control" id="dari" name="dari" value="<?= h($dari) ?>" />
      </div>
      <div class="col-md-2">
        <label class="form-label" for="sampai">Sampai Tanggal</label>
        <input type="date" class="form-control" id="sampai" name="sampai" value="<?= h($sampai) ?>" />
      </div>
      <div class="col-md-2">
        <label class="form-label" for="jenis">Jenis</label>
        <select class="form-select" id="jenis" name="jenis">
          <option value="">Semua</option>
          <option value="reguler" <?= $filterJenis === 'reguler' ? 'selected' : '' ?>>Reguler</option>
          <option value="konsinyasi" <?= $filterJenis === 'konsinyasi' ? 'selected' : '' ?>>Konsinyasi</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="cari">Cari</label>
        <input type="search" class="form-control" id="cari" name="cari" value="<?= h($cari) ?>"
          placeholder="No. transaksi, supplier, petugas..." />
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary text-nowrap"><i class="bx bx-search me-1"></i>Cari</button>
        <a href="purchasing.php" class="btn btn-outline-secondary">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table tabel-nero mb-0">
      <thead>
        <tr>
          <th>No. Transaksi</th>
          <th>Tanggal</th>
          <th>Jenis</th>
          <th>Supplier</th>
          <th>Petugas</th>
          <th class="text-center">Total Item</th>
          <th class="text-end">Total Nilai</th>
          <th class="text-end" style="width:120px">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($daftar->num_rows === 0): ?>
          <tr><td colspan="8" class="empty-state"><i class="bx bx-cart"></i><?= $adaFilter ? 'Tidak ada transaksi purchasing yang cocok dengan filter.' : 'Belum ada transaksi purchasing.' ?></td></tr>
        <?php else: ?>
          <?php while ($m = $daftar->fetch_assoc()): ?>
            <tr>
              <td><a href="purchasing.php?detail=<?= (int) $m['id_pembelian'] ?>" class="table-kode text-decoration-none"><?= h($m['no_transaksi']) ?></a></td>
              <td class="small"><?= tanggal_id($m['tanggal_pembelian']) ?></td>
              <td>
                <span class="badge <?= $m['jenis'] === 'konsinyasi' ? 'bg-label-warning' : 'bg-label-primary' ?>">
                  <?= $m['jenis'] === 'konsinyasi' ? 'Konsinyasi' : 'Reguler' ?>
                </span>
              </td>
              <td class="small"><?= h($m['nama_supplier']) ?></td>
              <td class="small"><?= h($m['nama_lengkap']) ?></td>
              <td class="text-center"><?= (int) $m['total_item'] ?></td>
              <td class="text-end"><?= rupiah($m['total_nilai']) ?></td>
              <td class="text-end">
                <a href="purchasing.php?detail=<?= (int) $m['id_pembelian'] ?>" class="btn btn-sm btn-outline-primary btn-icon">
                  <i class="bx bx-show"></i>
                </a>
                <?php if (is_owner()): ?>
                <form method="post" action="purchasing.php" class="d-inline"
                  onsubmit="return confirm('Hapus transaksi ini? Stok akan dikembalikan.')">
                  <input type="hidden" name="aksi" value="hapus">
                  <input type="hidden" name="id_pembelian" value="<?= (int) $m['id_pembelian'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"><i class="bx bx-trash"></i></button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>