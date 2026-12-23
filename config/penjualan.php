<?php
// Fungsi bersama untuk modul penjualan, dashboard, dan konsinyasi.

function penjualan_total($koneksi, $dari, $sampai, $idUser = null)
{
    $sql = "SELECT COUNT(*) AS transaksi, COALESCE(SUM(total), 0) AS total
        FROM penjualan WHERE status = 'selesai' AND DATE(tanggal_penjualan) BETWEEN ? AND ?";
    if ($idUser !== null) {
        $sql .= ' AND id_user = ?';
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param('ssi', $dari, $sampai, $idUser);
    } else {
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param('ss', $dari, $sampai);
    }
    $stmt->execute();
    $hasil = $stmt->get_result()->fetch_assoc();

    return ['transaksi' => (int) $hasil['transaksi'], 'total' => (float) $hasil['total']];
}

function penjualan_retur_hitung($koneksi, $tanggal, $idUser = null)
{
    $sql = "SELECT COUNT(*) FROM penjualan WHERE status = 'retur' AND DATE(tanggal_penjualan) = ?";
    if ($idUser !== null) {
        $sql .= ' AND id_user = ?';
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param('si', $tanggal, $idUser);
    } else {
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param('s', $tanggal);
    }
    $stmt->execute();

    return (int) ($stmt->get_result()->fetch_row()[0] ?? 0);
}

// Hasil: ['2026-12-08' => 125000.0, ...]
function penjualan_per_hari($koneksi, $dari, $sampai, $idUser = null)
{
    return penjualan_peta($koneksi, '%Y-%m-%d', $dari, $sampai, $idUser);
}

// Hasil: ['2026-12' => 3200000.0, ...]
function penjualan_per_bulan($koneksi, $dari, $sampai, $idUser = null)
{
    return penjualan_peta($koneksi, '%Y-%m', $dari, $sampai, $idUser);
}

function penjualan_peta($koneksi, $format, $dari, $sampai, $idUser)
{
    $sql = "SELECT DATE_FORMAT(tanggal_penjualan, '$format') AS k, SUM(total) AS total
        FROM penjualan WHERE status = 'selesai' AND DATE(tanggal_penjualan) BETWEEN ? AND ?";
    if ($idUser !== null) {
        $sql .= ' AND id_user = ? GROUP BY k';
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param('ssi', $dari, $sampai, $idUser);
    } else {
        $sql .= ' GROUP BY k';
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param('ss', $dari, $sampai);
    }
    $stmt->execute();
    $peta = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $peta[$r['k']] = (float) $r['total'];
    }

    return $peta;
}

// Kewajiban setor konsinyasi per supplier = harga beli (harga setor) x unit terjual,
// dikurangi setoran yang sudah dibayarkan. Transaksi retur tidak dihitung.
function konsinyasi_kewajiban($koneksi)
{
    $rows = $koneksi->query("SELECT s.id_supplier, s.nama_supplier,
          SUM(d.jumlah * d.harga_beli) AS wajib, SUM(d.subtotal) AS omzet, SUM(d.jumlah) AS unit
        FROM detail_penjualan d
        JOIN penjualan p ON p.id_penjualan = d.id_penjualan AND p.status = 'selesai'
        JOIN barang b ON b.id_barang = d.id_barang
        JOIN supplier s ON s.id_supplier = b.id_supplier
        WHERE b.tipe = 'konsinyasi'
        GROUP BY s.id_supplier, s.nama_supplier")->fetch_all(MYSQLI_ASSOC);

    $setoran = [];
    foreach ($koneksi->query('SELECT id_supplier, SUM(nominal) AS total FROM setoran_konsinyasi GROUP BY id_supplier')
        ->fetch_all(MYSQLI_ASSOC) as $r) {
        $setoran[(int) $r['id_supplier']] = (float) $r['total'];
    }

    $hasil = ['rows' => [], 'omzet' => 0.0, 'wajib' => 0.0, 'disetor' => 0.0, 'harus' => 0.0];
    foreach ($rows as $r) {
        $disetor = $setoran[(int) $r['id_supplier']] ?? 0.0;
        $harus = (float) $r['wajib'] - $disetor;
        $hasil['rows'][] = [
            'id_supplier' => (int) $r['id_supplier'],
            'supplier' => $r['nama_supplier'],
            'unit' => (int) $r['unit'],
            'omzet' => (float) $r['omzet'],
            'wajib' => (float) $r['wajib'],
            'disetor' => $disetor,
            'harus' => $harus,
        ];
        $hasil['omzet'] += (float) $r['omzet'];
        $hasil['wajib'] += (float) $r['wajib'];
        $hasil['disetor'] += $disetor;
        $hasil['harus'] += $harus;
    }
    usort($hasil['rows'], function ($a, $b) {
        return $b['harus'] <=> $a['harus'];
    });

    return $hasil;
}

function ambil_penjualan($koneksi, $id)
{
    $stmt = $koneksi->prepare('SELECT p.*, u.nama_lengkap AS kasir, ur.nama_lengkap AS peretur
        FROM penjualan p
        JOIN users u ON u.id_user = p.id_user
        LEFT JOIN users ur ON ur.id_user = p.id_user_retur
        WHERE p.id_penjualan = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc();
}

function ambil_detail_penjualan($koneksi, $id)
{
    $stmt = $koneksi->prepare('SELECT d.*, b.kode_barang, b.nama_barang, b.satuan
        FROM detail_penjualan d JOIN barang b ON b.id_barang = d.id_barang
        WHERE d.id_penjualan = ? ORDER BY d.id_detail');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
