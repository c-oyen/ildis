<?php

namespace backend\controllers;

use backend\components\AsistenKinerja;
use backend\components\KelengkapanReport;
use backend\components\KinerjaReport;
use backend\components\SaranSubjek;
use backend\models\LaporanKinerja;
use common\components\JdihnFeed;
use common\components\LogService;
use Yii;
use yii\data\ArrayDataProvider;
use kartik\mpdf\Pdf;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Document completeness, the JDIHN feed, and the yearly JDIHN performance report.
 */
class LaporanController extends Controller
{
    public function actionKoleksi($masalah = null)
    {
        $report = new KelengkapanReport();

        return $this->render('kelengkapan', [
            'report' => $report,
            'masalah' => $masalah,
            'feed' => JdihnFeed::status(),
            'dataProvider' => new ArrayDataProvider([
                'allModels' => $report->documents($masalah),
                'key' => 'id',
                'pagination' => ['pageSize' => 25],
                'sort' => ['attributes' => ['judul', 'tahun']],
            ]),
        ]);
    }

    public function actionGenerateFeed()
    {
        try {
            $count = JdihnFeed::generate();
        } catch (\Throwable $e) {
            Yii::error('[feed] Gagal generate dari admin: ' . $e->getMessage(), 'feed');
            Yii::$app->session->setFlash('error', 'Feed JDIHN gagal dibuat. Detail ada di log aplikasi.');

            return $this->redirect(['koleksi']);
        }

        if ($count === 0) {
            Yii::$app->session->setFlash('error', 'Belum ada dokumen yang dipublikasikan. Feed lama tidak diubah.');
        } else {
            LogService::log(null, 'Laporan', 'Generate Feed JDIHN');
            Yii::$app->session->setFlash('success', "Feed JDIHN diperbarui: {$count} dokumen.");
        }

        return $this->redirect(['koleksi']);
    }

    /** Where each PDF goes in e-Report */
    public const USES = [
        'puu' => 'Variabel 1, Id 1: PUU yang ditetapkan pada tahun pelaporan.',
        'lain' => 'Variabel 1, Id 1: dokumen hukum lain.',
        'metadata' => 'Variabel 1, Id 2: metadata dan abstrak PUU.',
        'diseminasi' => 'Variabel 1, Id 2: diseminasi produk hukum.',
        'tautan' => 'Variabel 2-4: buka tiap tautan, ambil tangkapan layar, lalu gabungkan dalam satu PDF.',
    ];

    /** The PDFs staff upload to e-Report: key => title */
    private const PDF = [
        'puu' => 'Daftar Inventarisasi Peraturan Perundang-undangan',
        'lain' => 'Daftar Inventarisasi Dokumen Hukum Lain',
        'metadata' => 'Daftar Inventarisasi Metadata dan Abstrak Peraturan Perundang-undangan',
        'diseminasi' => 'Daftar Inventarisasi Diseminasi Produk Hukum',
        'tautan' => 'Daftar Tautan Layanan Website JDIH',
    ];

    /**
     * The report page; on POST it stores the numbers and answers staff enter.
     */
    public function actionKinerja($tahun = null)
    {
        $tahun = $this->year($tahun);
        $request = Yii::$app->request;
        if ($request->isPost) {
            $values = [];
            foreach ((array) $request->post('ditetapkan', []) as $jenis => $number) {
                if (in_array($jenis, KinerjaReport::PUU_JENIS, true)) {
                    $number = trim((string) $number);
                    $values[KinerjaReport::DITETAPKAN . $jenis] = ctype_digit($number) ? (string) (int) $number : '';
                }
            }
            $answers = (array) $request->post('v4', []);
            foreach (array_merge(array_keys(KinerjaReport::PENGEMBANGAN), ['itsa']) as $key) {
                $values["v4.$key"] = empty($answers[$key]) ? '' : '1';
                $values["v4.$key.catatan"] = mb_substr(trim((string) ($answers["$key.catatan"] ?? '')), 0, 1000);
            }
            LaporanKinerja::store($tahun, $values);
            LogService::log(null, 'Laporan', 'Ubah Isian Laporan Kinerja ' . $tahun);
            Yii::$app->session->setFlash('success', 'Isian laporan kinerja tahun ' . $tahun . ' disimpan.');

            return $this->redirect(['kinerja', 'tahun' => $tahun]);
        }

        return $this->render('kinerja', [
            'report' => new KinerjaReport($tahun, LaporanKinerja::values($tahun)),
            'pdfs' => self::PDF,
        ]);
    }

    public function actionKinerjaPdf($tahun, $jenis)
    {
        if (!isset(self::PDF[$jenis])) {
            throw new NotFoundHttpException('Daftar tidak ditemukan.');
        }
        $tahun = $this->year($tahun);
        $report = new KinerjaReport($tahun, LaporanKinerja::values($tahun));

        return Yii::$app->response->sendContentAsFile($this->pdf($report, $jenis), $this->pdfName($jenis, $tahun), ['mimeType' => 'application/pdf']);
    }

    /** Asisten Kelengkapan: bulk bidang hukum and formation links for the PUU of a year, with suggestions */
    public function actionLengkapi($tahun = null)
    {
        $tahun = $this->year($tahun);

        return $this->render('lengkapi', [
            'tahun' => $tahun,
            'bidang' => AsistenKinerja::tanpaBidang($tahun),
            'pilihan' => AsistenKinerja::namaBidang(),
            'tautan' => AsistenKinerja::saranTautan($tahun),
        ]);
    }

    public function actionLengkapiBidang($tahun)
    {
        $tahun = $this->year($tahun);
        $this->requirePost();
        $saved = AsistenKinerja::simpanBidang((array) Yii::$app->request->post('bidang', []));
        LogService::log(null, 'Laporan', "Lengkapi Bidang Hukum $tahun ($saved dokumen)");
        Yii::$app->session->setFlash($saved ? 'success' : 'info', $saved ? "Bidang hukum $saved peraturan disimpan." : 'Tidak ada bidang hukum yang dipilih.');

        return $this->redirect(['lengkapi', 'tahun' => $tahun, '#' => 'bidang']);
    }

    public function actionLengkapiTautan($tahun)
    {
        $tahun = $this->year($tahun);
        $this->requirePost();
        $made = AsistenKinerja::tautkan((array) Yii::$app->request->post('tautan', []));
        LogService::log(null, 'Laporan', "Tautkan Dokumen Pembentukan $tahun ($made tautan)");
        Yii::$app->session->setFlash($made ? 'success' : 'info', $made ? "$made dokumen pembentukan ditautkan." : 'Tidak ada tautan yang dipilih.');

        return $this->redirect(['lengkapi', 'tahun' => $tahun, '#' => 'tautan']);
    }

    /** Subjects for the published regulations that have none, of every year, chosen from suggestions */
    public function actionLengkapiSubjek($tahun = null)
    {
        $tahun = $tahun === null || $tahun === '' ? null : $this->year($tahun);
        $request = Yii::$app->request;
        if ($request->isPost) {
            $saved = SaranSubjek::simpanBanyak((array) $request->post('subjek', []));
            LogService::log(null, 'Laporan', "Lengkapi Subjek ($saved dokumen)");
            Yii::$app->session->setFlash($saved ? 'success' : 'info', $saved ? "Subjek $saved peraturan disimpan." : 'Tidak ada subjek yang dipilih.');

            return $this->redirect(['lengkapi-subjek', 'tahun' => $tahun, 'page' => $request->get('page')]); // saved ones left the list, so this page holds the next
        }
        $semua = SaranSubjek::tanpaSubjek($tahun);
        $usulan = array_values(array_filter($semua, static fn ($row) => $row['saran'] !== []));

        return $this->render('lengkapi-subjek', [
            'tahun' => $tahun,
            'kosong' => count($semua),
            'data' => new ArrayDataProvider(['allModels' => $usulan, 'pagination' => ['pageSize' => 25]]),
        ]);
    }

    /** Every evidence PDF of the year and a guide to where each goes in e-Report, in one ZIP */
    public function actionKinerjaZip($tahun)
    {
        $tahun = $this->year($tahun);
        $report = new KinerjaReport($tahun, LaporanKinerja::values($tahun));
        $path = tempnam(Yii::getAlias('@runtime'), 'datadukung');
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('ZIP data dukung tidak dapat dibuat.');
        }
        try {
            $guide = ["Data dukung Laporan Kinerja JDIHN tahun $tahun", 'Dibuat ' . date('d-m-Y H:i') . ' dari ' . Yii::$app->request->hostInfo . '/administrasi/laporan/kinerja', ''];
            foreach (self::PDF as $jenis => $title) {
                $name = $this->pdfName($jenis, $tahun);
                $zip->addFromString($name, $this->pdf($report, $jenis));
                $guide[] = "$name\n    " . self::USES[$jenis];
            }
            $guide[] = '';
            $guide[] = 'Isi tempat, tanggal, nama, dan NIP penanda tangan pada tiap PDF, tanda tangani, lalu unggah di e-report.jdihn.go.id.';
            $guide[] = 'Variabel 2-4: buka tiap tautan pada daftar tautan, ambil tangkapan layar, dan gabungkan dalam satu PDF beserta narasi singkat.';
            $zip->addFromString('PETUNJUK.txt', implode("\r\n", $guide) . "\r\n");
            $zip->close();
            LogService::log(null, 'Laporan', "Unduh Data Dukung Kinerja $tahun");

            return Yii::$app->response->sendContentAsFile((string) file_get_contents($path), "Data-Dukung-Kinerja-JDIHN-$tahun.zip", ['mimeType' => 'application/zip']);
        } finally {
            @unlink($path);
        }
    }

    private function requirePost(): void
    {
        if (!Yii::$app->request->isPost) {
            Yii::$app->response->headers->set('Allow', 'POST');
            throw new \yii\web\MethodNotAllowedHttpException('Aksi ini hanya dapat dijalankan dari tombol di halaman admin.');
        }
    }

    private function pdfName(string $jenis, int $tahun): string
    {
        return preg_replace('/[^A-Za-z0-9]+/', '-', self::PDF[$jenis] . ' Tahun ' . $tahun) . '.pdf';
    }

    private function pdf(KinerjaReport $report, string $jenis): string
    {
        $title = self::PDF[$jenis] . ' Tahun ' . $report->tahun;
        $pdf = new Pdf([
            'mode' => Pdf::MODE_UTF8,
            'format' => Pdf::FORMAT_A4,
            'orientation' => $jenis === 'puu' ? Pdf::ORIENT_LANDSCAPE : Pdf::ORIENT_PORTRAIT,
            'destination' => Pdf::DEST_STRING,
            'content' => $this->renderPartial('kinerja-pdf', ['report' => $report, 'jenis' => $jenis, 'title' => self::PDF[$jenis], 'kop' => KinerjaReport::kop()]),
            'cssInline' => file_get_contents(Yii::getAlias('@backend/views/laporan/kinerja-pdf.css')),
            'marginTop' => 12,
            'marginBottom' => 14,
            'marginLeft' => 12,
            'marginRight' => 12,
            'options' => ['title' => $title],
            'methods' => ['SetFooter' => [$title . '||Halaman {PAGENO} dari {nbpg}']],
        ]);

        return $pdf->render();
    }

    /** Years staff may report on: from the first year of ILDIS documents to the current year */
    private function year($tahun): int
    {
        $tahun = $tahun === null || $tahun === '' ? KinerjaReport::defaultYear() : (int) $tahun;
        if ($tahun < 1945 || $tahun > (int) date('Y')) {
            throw new NotFoundHttpException('Tahun laporan tidak valid.');
        }

        return $tahun;
    }
}
