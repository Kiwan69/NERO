<?php
function csv_sel($nilai)
{
    $teks = (string) $nilai;
    if ($teks !== '' && strpbrk($teks[0], '=+-@') !== false) {
        return "'" . $teks;
    }
    return $teks;
}

function kirim_csv($namaFile, array $judul, array $baris)
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $namaFile . '"');
    $stream = fopen('php://output', 'w');
    fwrite($stream, "\xEF\xBB\xBF");
    fputcsv($stream, array_map('csv_sel', $judul), ';');
    foreach ($baris as $barisData) {
        fputcsv($stream, array_map('csv_sel', $barisData), ';');
    }
    fclose($stream);
    exit;
}
