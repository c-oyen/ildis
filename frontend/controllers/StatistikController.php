<?php

namespace frontend\controllers;

use common\components\Agency;
use common\components\BrailleBrf;
use common\components\StatistikService;
use Yii;
use yii\web\Controller;

class StatistikController extends Controller
{
    public function actionIndex()
    {
        $pilihan = StatistikService::pilihan();
        $filter = StatistikService::saring(Yii::$app->request->get(), $pilihan);

        return $this->render('index', [
            'filter' => $filter,
            'pilihan' => $pilihan,
            'stats' => StatistikService::ringkasan($filter),
        ]);
    }

    /** The filtered figures as CSV: open data, the same numbers as the page. */
    public function actionUnduh()
    {
        $filter = StatistikService::saring(Yii::$app->request->get());
        $stats = StatistikService::ringkasan($filter);
        $tipe = [
            1 => Yii::t('app', 'Peraturan'), 2 => Yii::t('app', 'Monografi Hukum'),
            3 => Yii::t('app', 'Artikel Hukum'), 4 => Yii::t('app', 'Putusan Pengadilan'),
        ];
        $section = Yii::t('app', 'Koleksi dokumen per tipe');
        $rows = [];
        foreach ($stats['perTipe'] as $key => $total) {
            $rows[] = [$section, $tipe[$key], $total];
        }
        $rows[] = [$section, Yii::t('app', 'Terjemahan peraturan'), $stats['terjemahan']];
        foreach ($stats['puuPerJenis'] as $name => $total) {
            $rows[] = [Yii::t('app', 'PUU per jenis'), $name, $total];
        }
        foreach ($stats['puuPerStatus'] as $name => $total) {
            $rows[] = [Yii::t('app', 'PUU per status keberlakuan'), Yii::t('app', $name), $total];
        }
        foreach ($stats['puuPerTahun'] as $name => $total) {
            $rows[] = [Yii::t('app', 'PUU per tahun'), $name, $total];
        }
        foreach ($stats['pembentukanPerJenis'] as $name => $total) {
            $rows[] = [Yii::t('app', 'Dokumen pembentukan PUU per jenis'), $name, $total];
        }
        foreach (($stats['bidangHukum'] ?? []) as $name => $total) {
            $rows[] = [Yii::t('app', 'Dokumen per bidang hukum'), $name, $total];
        }
        $visitors = [
            'harian' => [Yii::t('app', 'Pengunjung situs per hari'), Yii::t('app', 'Pembacaan dokumen per hari')],
            'bulanan' => [Yii::t('app', 'Pengunjung situs per bulan'), Yii::t('app', 'Pembacaan dokumen per bulan')],
        ];
        foreach ($visitors as $key => [$site, $documents]) {
            foreach ($stats['pengunjung'][$key] as $date => $counts) {
                $rows[] = [$site, substr($date, 0, $key === 'harian' ? 10 : 7), $counts['situs']];
                $rows[] = [$documents, substr($date, 0, $key === 'harian' ? 10 : 7), $counts['dokumen']];
            }
        }
        $rows[] = [Yii::t('app', 'Pengunjung sepanjang waktu'), Yii::t('app', 'Pengunjung situs'), $stats['pengunjung']['situs']];
        $rows[] = [Yii::t('app', 'Pengunjung sepanjang waktu'), Yii::t('app', 'Pembacaan dokumen'), $stats['pengunjung']['dokumen']];

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // lets spreadsheet programs read the file as UTF-8
        fputcsv($out, [Yii::t('app', 'Bagian'), Yii::t('app', 'Kategori'), Yii::t('app', 'Jumlah')], ',', '"', '');
        foreach ($rows as $row) {
            // A cell starting with = + - @ would run as a formula in a spreadsheet
            fputcsv($out, array_map(static fn ($cell) => preg_replace('/^([=+\-@\t\r])/', "'$1", (string) $cell), $row), ',', '"', '');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return Yii::$app->response->sendContentAsFile($csv, 'statistik-jdih-' . date('Ymd') . '.csv', [
            'mimeType' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** The filtered figures as Indonesian Grade 1 Braille (.brf). */
    public function actionBraille()
    {
        $filter = StatistikService::saring(Yii::$app->request->get());
        $stats = StatistikService::ringkasan($filter);
        $tipe = [
            1 => 'Peraturan',
            2 => 'Monografi Hukum',
            3 => 'Artikel Hukum',
            4 => 'Putusan Pengadilan',
        ];
        $header = [
            Agency::portalName(),
            'STATISTIK DOKUMEN HUKUM (BRAILLE)',
            '',
            'Tanggal unduh: ' . date('d-m-Y'),
            'Total koleksi terbit: ' . (int) $stats['koleksi'],
        ];
        $bagian = [];
        $baris = ['KOLEKSI DOKUMEN PER TIPE'];
        foreach ($stats['perTipe'] as $key => $total) {
            $baris[] = '- ' . ($tipe[$key] ?? "Tipe $key") . ': ' . (int) $total;
        }
        $baris[] = '- Terjemahan peraturan: ' . (int) $stats['terjemahan'];
        $bagian[] = implode("\n", $baris);

        foreach ([
            'PUU PER JENIS' => $stats['puuPerJenis'],
            'PUU PER STATUS KEBERLAKUAN' => $stats['puuPerStatus'],
            'PUU PER TAHUN' => $stats['puuPerTahun'],
            'DOKUMEN PEMBENTUKAN PUU PER JENIS' => $stats['pembentukanPerJenis'],
            'DOKUMEN PER BIDANG HUKUM' => $stats['bidangHukum'] ?? [],
        ] as $judul => $data) {
            if ($data === []) {
                continue;
            }
            $lines = [$judul];
            foreach ($data as $nama => $total) {
                $lines[] = "- $nama: " . (int) $total;
            }
            $bagian[] = implode("\n", $lines);
        }

        $bagian[] = implode("\n", [
            'PENGUNJUNG SEPANJANG WAKTU',
            '- Pengunjung situs: ' . (int) ($stats['pengunjung']['situs'] ?? 0),
            '- Pembacaan dokumen: ' . (int) ($stats['pengunjung']['dokumen'] ?? 0),
        ]);

        $brf = BrailleBrf::susun($header, implode("\n\n", $bagian));

        return BrailleBrf::kirim($brf, 'statistik-jdih-' . date('Ymd') . '.brf');
    }
}
