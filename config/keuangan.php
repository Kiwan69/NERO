<?php
// Modal awal koperasi yang masuk ke kas sebelum transaksi pertama tercatat.
const MODAL_AWAL_KAS = 25000000;

function saldo_awal_kas()
{
    return (float) MODAL_AWAL_KAS;
}

// Buku kas koperasi = seluruh arus kas operasional:
//   Pemasukan  : penjualan berstatus selesai (retur tidak dihitung), tunai maupun QRIS
//   Pengeluaran: pembelian reguler (total termasuk PPN dan ongkir) dan setoran konsinyasi ke supplier
// Pembelian konsinyasi tidak mengurangi kas karena barang hanya dititipkan; bayarnya lewat setoran.
//
// Tiap baris: jenis (pemasukan|pengeluaran), kategori (Penjualan|Pembelian|Setoran konsinyasi),
// tanggal, waktu, no_bukti, keterangan, nominal.
// $kategori boleh diisi salah satu kategori di atas untuk menyaring hasilnya.
function mutasi_keuangan($koneksi, $dari, $sampai, $kategori = null)
{
    $sql = "SELECT * FROM (
        SELECT 'pengeluaran' AS jenis, 'Pembelian' AS kategori, m.tanggal_pembelian AS tanggal,
               CONCAT(m.tanggal_pembelian, ' 00:00:00') AS waktu, m.no_transaksi AS no_bukti,
               CONCAT('Pembelian · ', s.nama_supplier) AS keterangan, m.total_pembelian AS nominal
        FROM pembelian m
        JOIN supplier s ON s.id_supplier = m.id_supplier
        WHERE m.jenis = 'reguler' AND m.tanggal_pembelian BETWEEN ? AND ?
        UNION ALL
        SELECT 'pengeluaran', 'Setoran konsinyasi', z.tanggal,
               CONCAT(z.tanggal, ' 00:00:01'), CONCAT('STR-', LPAD(z.id_setoran, 4, '0')),
               CONCAT('Setoran konsinyasi · ', s.nama_supplier), z.nominal
        FROM setoran_konsinyasi z
        JOIN supplier s ON s.id_supplier = z.id_supplier
        WHERE z.tanggal BETWEEN ? AND ?
        UNION ALL
        SELECT 'pemasukan', 'Penjualan', DATE(p.tanggal_penjualan),
               p.tanggal_penjualan, p.no_nota,
               CONCAT('Penjualan · ', IF(p.metode_bayar = 'qris', 'QRIS', 'Tunai'), ' · ', u.nama_lengkap), p.total
        FROM penjualan p
        JOIN users u ON u.id_user = p.id_user
        WHERE p.status = 'selesai' AND DATE(p.tanggal_penjualan) BETWEEN ? AND ?
    ) x ORDER BY x.tanggal ASC, x.waktu ASC, x.no_bukti ASC";

    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param('ssssss', $dari, $sampai, $dari, $sampai, $dari, $sampai);
    $stmt->execute();
    $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if ($kategori !== null) {
        $baris = array_values(array_filter($baris, function ($b) use ($kategori) {
            return $b['kategori'] === $kategori;
        }));
    }

    return $baris;
}

function total_mutasi($mutasi, $jenis)
{
    $total = 0.0;
    foreach ($mutasi as $m) {
        if ($m['jenis'] === $jenis) {
            $total += (float) $m['nominal'];
        }
    }
    return $total;
}

// Hitung saldo berjalan dan rekap harian dari daftar mutasi.
// Mengembalikan ['mutasi' => baris dengan kolom masuk, keluar, saldo,
//                'harian' => [tanggal => [tanggal, masuk, keluar, saldo]], 'saldo_akhir' => float]
function susun_buku_kas($mutasi, $saldoAwal)
{
    $saldo = (float) $saldoAwal;
    $harian = [];
    foreach ($mutasi as &$m) {
        $nominal = (float) $m['nominal'];
        $m['masuk'] = $m['jenis'] === 'pemasukan' ? $nominal : 0.0;
        $m['keluar'] = $m['jenis'] === 'pengeluaran' ? $nominal : 0.0;
        $saldo += $m['masuk'] - $m['keluar'];
        $m['saldo'] = $saldo;

        $tgl = $m['tanggal'];
        if (!isset($harian[$tgl])) {
            $harian[$tgl] = ['tanggal' => $tgl, 'masuk' => 0.0, 'keluar' => 0.0, 'saldo' => $saldo];
        }
        $harian[$tgl]['masuk'] += $m['masuk'];
        $harian[$tgl]['keluar'] += $m['keluar'];
        $harian[$tgl]['saldo'] = $saldo;
    }
    unset($m);

    return ['mutasi' => $mutasi, 'harian' => $harian, 'saldo_akhir' => $saldo];
}

// Saldo kas sebelum tanggal tertentu:
// modal awal + penjualan selesai - pembelian reguler - setoran konsinyasi (semua sebelum tanggal itu).
function saldo_sebelum($koneksi, $tanggal)
{
    $stmt = $koneksi->prepare("SELECT
        (SELECT COALESCE(SUM(total), 0) FROM penjualan WHERE status = 'selesai' AND DATE(tanggal_penjualan) < ?) AS masuk,
        (SELECT COALESCE(SUM(total_pembelian), 0) FROM pembelian WHERE jenis = 'reguler' AND tanggal_pembelian < ?) AS beli,
        (SELECT COALESCE(SUM(nominal), 0) FROM setoran_konsinyasi WHERE tanggal < ?) AS setor");
    $stmt->bind_param('sss', $tanggal, $tanggal, $tanggal);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();

    return saldo_awal_kas() + (float) $r['masuk'] - (float) $r['beli'] - (float) $r['setor'];
}

// Saldo kas saat ini (termasuk transaksi hari ini).
function saldo_kas_sekarang($koneksi)
{
    return saldo_sebelum($koneksi, date('Y-m-d', strtotime('+1 day')));
}
