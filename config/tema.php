<?php
// Tema event tahunan NERO.
// Tema ditentukan otomatis dari tanggal server (Asia/Jakarta). Pengguna juga dapat memilih
// manual lewat tombol "Tema" di pojok kanan bawah; pilihannya disimpan di cookie nero_tema.

const TEMA_COOKIE = 'nero_tema';

function tema_definisi()
{
    return [
        'natal' => ['nama' => 'Natal', 'emoji' => '🎄', 'g' => 'linear-gradient(135deg,#b71c1c,#14532d)', 'a' => '#f4c430'],
        'tahunbaru' => ['nama' => 'Tahun Baru', 'emoji' => '🎆', 'g' => 'linear-gradient(135deg,#0f172a,#1e3a8a 60%,#7c3aed)', 'a' => '#fcd34d'],
        'imlek' => ['nama' => 'Imlek', 'emoji' => '🏮', 'g' => 'linear-gradient(135deg,#d90429,#7a0419)', 'a' => '#ffd700'],
        'ramadan' => ['nama' => 'Ramadan', 'emoji' => '🌙', 'g' => 'linear-gradient(135deg,#1e1b4b,#4338ca)', 'a' => '#fbbf24'],
        'idulfitri' => ['nama' => 'Idul Fitri', 'emoji' => '🕌', 'g' => 'linear-gradient(135deg,#14532d,#15803d 60%,#ca8a04)', 'a' => '#fcd34d'],
        'iduladha' => ['nama' => 'Idul Adha', 'emoji' => '🐐', 'g' => 'linear-gradient(135deg,#134e4a,#0f766e 60%,#b45309)', 'a' => '#fbbf24'],
        'kemerdekaan' => ['nama' => 'Kemerdekaan RI', 'emoji' => '🇮🇩', 'g' => 'linear-gradient(135deg,#d90429,#9b0620)', 'a' => '#ffffff'],
    ];
}

// Tanggal 1 Ramadan, 1 Syawal (Idul Fitri), dan 10 Dzulhijjah (Idul Adha) yang sudah ditetapkan resmi.
// Tahun yang tidak tercantum dihitung dengan kalender Hijriah tabular (selisih paling jauh 1 hari).
function tema_tanggal_resmi()
{
    return [
        1447 => ['ramadan' => '2026-02-19', 'fitri' => '2026-03-21', 'adha' => '2026-05-27'],
        1448 => ['ramadan' => '2027-02-08', 'fitri' => '2027-03-10', 'adha' => '2027-05-17'],
    ];
}

// Tahun Baru Imlek (tanggal Masehi), karena mengikuti kalender lunar.
function tema_tanggal_imlek()
{
    return [
        2026 => '2026-02-17', 2027 => '2027-02-06', 2028 => '2028-01-26', 2029 => '2029-02-13',
        2030 => '2030-02-03', 2031 => '2031-01-23', 2032 => '2032-02-11', 2033 => '2033-01-31',
        2034 => '2034-02-19', 2035 => '2035-02-08',
    ];
}

function tema_hijriah_ke_masehi($tahunH, $bulan, $hari)
{
    $jd = $hari + (int) ceil(29.5 * ($bulan - 1)) + ($tahunH - 1) * 354
        + (int) floor((3 + 11 * $tahunH) / 30) + 1948439.5 - 1;
    $hariUnix = (int) floor($jd - 2440587.5 + 0.5);

    return (new DateTimeImmutable('1970-01-01', new DateTimeZone('UTC')))->modify(sprintf('%+d days', $hariUnix));
}

function tema_geser($tanggal, $hari)
{
    return (new DateTimeImmutable($tanggal, new DateTimeZone('UTC')))->modify(sprintf('%+d days', $hari))->format('Y-m-d');
}

// Daftar jendela tanggal: [kode, mulai, selesai]. Yang lebih awal di daftar diprioritaskan.
function tema_jendela($tahun)
{
    $jendela = [];
    $resmi = tema_tanggal_resmi();
    $imlek = tema_tanggal_imlek();

    for ($y = $tahun - 1; $y <= $tahun + 1; $y++) {
        $jendela[] = ['natal', "$y-12-01", "$y-12-27"];
        $jendela[] = ['tahunbaru', "$y-12-28", ($y + 1) . '-01-03'];
        $jendela[] = ['kemerdekaan', "$y-08-01", "$y-08-20"];
        if (isset($imlek[$y])) {
            $jendela[] = ['imlek', tema_geser($imlek[$y], -3), tema_geser($imlek[$y], 14)];
        }
    }

    // Tahun Hijriah yang menyentuh tahun Masehi ini (satu tahun sebelum dan sesudahnya sebagai pengaman)
    $perkiraanH = (int) round(($tahun - 622) * 33 / 32);
    for ($h = $perkiraanH - 1; $h <= $perkiraanH + 1; $h++) {
        if (isset($resmi[$h])) {
            $ramadan = $resmi[$h]['ramadan'];
            $fitri = $resmi[$h]['fitri'];
            $adha = $resmi[$h]['adha'];
        } else {
            $ramadan = tema_hijriah_ke_masehi($h, 9, 1)->format('Y-m-d');
            $fitri = tema_hijriah_ke_masehi($h, 10, 1)->format('Y-m-d');
            $adha = tema_hijriah_ke_masehi($h, 12, 10)->format('Y-m-d');
        }
        $jendela[] = ['ramadan', $ramadan, tema_geser($fitri, -2)];
        $jendela[] = ['idulfitri', tema_geser($fitri, -1), tema_geser($fitri, 6)];
        $jendela[] = ['iduladha', tema_geser($adha, -1), tema_geser($adha, 3)];
    }

    return $jendela;
}

// Kode tema event untuk tanggal tertentu, atau '' bila tidak ada event.
// Bila dua event bertabrakan (mis. Imlek dan awal Ramadan), event keagamaan bulanan didahulukan.
function tema_otomatis($tanggal = null)
{
    $tanggal = $tanggal ?: date('Y-m-d');
    $jendela = tema_jendela((int) substr($tanggal, 0, 4));
    $urutan = ['idulfitri', 'ramadan', 'iduladha', 'natal', 'tahunbaru', 'kemerdekaan', 'imlek'];

    foreach ($urutan as $kode) {
        foreach ($jendela as $j) {
            if ($j[0] === $kode && $tanggal >= $j[1] && $tanggal <= $j[2]) {
                return $kode;
            }
        }
    }

    return '';
}

// Tema yang dipakai halaman ini: ['kode' => '', 'nama' => 'Standar', 'emoji' => '🟠', 'mode' => 'auto|manual|polos']
function tema_aktif()
{
    static $hasil = null;
    if ($hasil !== null) {
        return $hasil;
    }

    $daftar = tema_definisi();
    $pilihan = $_COOKIE[TEMA_COOKIE] ?? 'auto';
    if ($pilihan !== 'auto' && $pilihan !== 'polos' && !isset($daftar[$pilihan])) {
        $pilihan = 'auto';
    }

    if ($pilihan === 'polos') {
        $kode = '';
        $mode = 'polos';
    } elseif ($pilihan === 'auto') {
        $kode = tema_otomatis();
        $mode = 'auto';
    } else {
        $kode = $pilihan;
        $mode = 'manual';
    }

    $hasil = [
        'kode' => $kode,
        'nama' => $kode !== '' ? $daftar[$kode]['nama'] : 'Standar',
        'emoji' => $kode !== '' ? $daftar[$kode]['emoji'] : '🟠',
        'mode' => $mode,
        'pilihan' => $pilihan,
    ];

    return $hasil;
}

// Atribut untuk tag <html>, contoh: ' data-event="natal"'
function tema_atribut_html()
{
    $tema = tema_aktif();

    return $tema['kode'] !== '' ? ' data-event="' . htmlspecialchars($tema['kode'], ENT_QUOTES) . '"' : '';
}

function tema_tgl_pendek($ymd)
{
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    return (int) substr($ymd, 8, 2) . ' ' . $bulan[(int) substr($ymd, 5, 2)];
}

// Tanggal berakhirnya jendela event yang sedang berjalan untuk kode tertentu ('' bila tidak ketemu).
function tema_akhir_event($kode, $tanggal = null)
{
    $tanggal = $tanggal ?: date('Y-m-d');
    foreach (tema_jendela((int) substr($tanggal, 0, 4)) as $j) {
        if ($j[0] === $kode && $tanggal >= $j[1] && $tanggal <= $j[2]) {
            return $j[2];
        }
    }

    return '';
}

// Event terdekat yang belum mulai: ['kode' => , 'mulai' => 'Y-m-d', 'hari' => selisih hari] atau null.
function tema_berikutnya($tanggal = null)
{
    $tanggal = $tanggal ?: date('Y-m-d');
    $tahun = (int) substr($tanggal, 0, 4);
    $terdekat = null;
    foreach (array_merge(tema_jendela($tahun), tema_jendela($tahun + 1)) as $j) {
        if ($j[1] > $tanggal && ($terdekat === null || $j[1] < $terdekat[1])) {
            $terdekat = $j;
        }
    }
    if ($terdekat === null) {
        return null;
    }
    $hari = (int) (new DateTime($tanggal))->diff(new DateTime($terdekat[1]))->days;

    return ['kode' => $terdekat[0], 'mulai' => $terdekat[1], 'hari' => $hari];
}

function tema_kartu($kode, $nama, $emoji, $gradien, $aksen, $aktif, $urut, $lebar = false, $keterangan = '')
{
    ?>
      <button type="button" data-tema="<?= htmlspecialchars($kode, ENT_QUOTES) ?>"
        class="tp-kartu<?= $lebar ? ' tp-lebar' : '' ?><?= $aktif ? ' aktif' : '' ?>"
        style="--g:<?= htmlspecialchars($gradien, ENT_QUOTES) ?>;--a:<?= htmlspecialchars($aksen, ENT_QUOTES) ?>;--i:<?= (int) $urut ?>">
        <span class="tp-swatch"><span class="tp-sw-emoji"><?= $emoji ?></span><i class="tp-sw-titik"></i></span>
        <span class="tp-teks">
          <b><?= htmlspecialchars($nama) ?></b>
          <?php if ($keterangan !== ''): ?><small><?= htmlspecialchars($keterangan) ?></small><?php endif; ?>
        </span>
        <i class="tp-cek" aria-hidden="true">✓</i>
      </button>
    <?php
}

// Elemen dekorasi dan tombol pemilih tema. Dipanggil sebelum penutup </body>.
function tema_widget()
{
    $tema = tema_aktif();
    $daftar = tema_definisi();
    $otomatis = tema_otomatis();
    $berikutnya = tema_berikutnya();

    if ($tema['mode'] === 'auto') {
        if ($tema['kode'] !== '') {
            $akhir = tema_akhir_event($tema['kode']);
            $status = 'Otomatis · ' . $tema['nama'] . ($akhir !== '' ? ' s.d. ' . tema_tgl_pendek($akhir) : '');
        } else {
            $status = 'Otomatis · tidak ada event hari ini';
        }
    } elseif ($tema['mode'] === 'manual') {
        $status = 'Dipilih manual · ' . $tema['nama'];
    } else {
        $status = 'Standar · hiasan dimatikan';
    }

    $ketOtomatis = $otomatis !== '' ? 'Ikuti tanggal · sekarang ' . $daftar[$otomatis]['nama'] : 'Ikuti tanggal · sekarang Standar';
    $gradStandar = 'linear-gradient(135deg,#fb923c,#ea580c)';
    $urut = 0;
    ?>
  <div id="tema-dekor" aria-hidden="true"></div>
  <div class="tema-pilih" id="temaPilih">
    <div class="tema-panel" id="temaMenu" hidden role="dialog" aria-label="Pilih tema tampilan">
      <div class="tp-kepala">
        <div class="tp-judul">🎨 Tema Tampilan</div>
        <div class="tp-status"><?= htmlspecialchars($status) ?></div>
      </div>
      <div class="tp-isi">
        <?php tema_kartu('auto', 'Otomatis', '🗓️', 'linear-gradient(135deg,#475569,#0f172a)', '#38bdf8', $tema['pilihan'] === 'auto', $urut++, true, $ketOtomatis); ?>
        <div class="tp-grid">
          <?php tema_kartu('polos', 'Standar', '🟠', $gradStandar, '#fbbf24', $tema['pilihan'] === 'polos', $urut++, false, 'Bawaan'); ?>
          <?php foreach ($daftar as $kode => $d): ?>
            <?php tema_kartu($kode, $d['nama'], $d['emoji'], $d['g'], $d['a'], $tema['pilihan'] === $kode, $urut++); ?>
          <?php endforeach; ?>
        </div>
      </div>
      <?php if ($berikutnya): ?>
        <div class="tp-kaki">
          <span class="tp-kaki-ikon"><?= $daftar[$berikutnya['kode']]['emoji'] ?></span>
          <span>Berikutnya: <b><?= htmlspecialchars($daftar[$berikutnya['kode']]['nama']) ?></b>
            · <?= $berikutnya['hari'] === 1 ? 'besok' : $berikutnya['hari'] . ' hari lagi' ?>
            <small>(<?= tema_tgl_pendek($berikutnya['mulai']) ?>)</small></span>
        </div>
      <?php endif; ?>
    </div>
    <button type="button" class="tema-pill<?= $tema['mode'] === 'auto' ? ' otomatis' : '' ?>" id="temaPill"
      aria-haspopup="dialog" aria-expanded="false" aria-controls="temaMenu">
      <span class="tp-emoji"><?= $tema['emoji'] ?></span>
      <span class="tp-label"><small>Tema<?= $tema['mode'] === 'auto' ? ' · otomatis' : '' ?></small><b><?= htmlspecialchars($tema['nama']) ?></b></span>
      <span class="tp-panah" aria-hidden="true">▾</span>
    </button>
  </div>
    <?php
}
