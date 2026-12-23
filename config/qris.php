<?php
// QRIS untuk metode pembayaran kasir.
// QRIS statis milik merchant disimpan di tabel pengaturan. Saat transaksi, aplikasi mengubahnya menjadi
// QRIS dinamis (nominal sudah terisi) dengan cara standar: tag 01 menjadi 12, menyisipkan tag 54
// (nominal), lalu menghitung ulang CRC16.

// QRIS contoh untuk simulasi (BUKAN merchant asli, tidak bisa dipakai membayar).
const QRIS_DEMO_PAYLOAD = '00020101021151440014ID.CO.QRIS.WWW0215ID10200000000010303UME5204541153033605802ID5918NERO KOPERASI ULBI6007BANDUNG61054026462070703A0163044E5A';

function qris_crc16($teks)
{
    $crc = 0xFFFF;
    $panjang = strlen($teks);
    for ($i = 0; $i < $panjang; $i++) {
        $crc ^= ord($teks[$i]) << 8;
        for ($b = 0; $b < 8; $b++) {
            $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
            $crc &= 0xFFFF;
        }
    }

    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}

// Payload QRIS valid bila diawali 000201, berisi negara ID, dan CRC-nya cocok.
function qris_valid($payload)
{
    $payload = trim($payload);
    if (strlen($payload) < 40 || strpos($payload, '000201') !== 0 || strpos($payload, '5802ID') === false) {
        return false;
    }
    $isi = substr($payload, 0, -4);

    return substr($isi, -4) === '6304' && strtoupper(substr($payload, -4)) === qris_crc16($isi);
}

function pengaturan_ambil($koneksi, $kunci, $bawaan = '')
{
    try {
        $stmt = $koneksi->prepare('SELECT nilai FROM pengaturan WHERE kunci = ?');
        $stmt->bind_param('s', $kunci);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_row();

        return $baris ? (string) $baris[0] : $bawaan;
    } catch (mysqli_sql_exception $e) {
        return $bawaan;
    }
}

function pengaturan_simpan($koneksi, $kunci, $nilai)
{
    $stmt = $koneksi->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
    $stmt->bind_param('ss', $kunci, $nilai);
    $stmt->execute();
}

function pengaturan_hapus($koneksi, $kunci)
{
    $stmt = $koneksi->prepare('DELETE FROM pengaturan WHERE kunci = ?');
    $stmt->bind_param('s', $kunci);
    $stmt->execute();
}

// ['payload' => string, 'merchant' => string, 'demo' => bool]
function qris_pengaturan($koneksi)
{
    $payload = trim(pengaturan_ambil($koneksi, 'qris_payload'));
    if ($payload !== '' && qris_valid($payload)) {
        return [
            'payload' => $payload,
            'merchant' => pengaturan_ambil($koneksi, 'qris_merchant', 'NERO Koperasi ULBI'),
            'demo' => false,
        ];
    }

    return ['payload' => QRIS_DEMO_PAYLOAD, 'merchant' => 'NERO Koperasi ULBI (simulasi)', 'demo' => true];
}
