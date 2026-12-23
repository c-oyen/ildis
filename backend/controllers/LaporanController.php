<?php

namespace backend\controllers;

use backend\components\KelengkapanReport;
use backend\components\KinerjaReport;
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
        $title = self::PDF[$jenis] . ' Tahun ' . $tahun;
        $content = $this->renderPartial('kinerja-pdf', ['report' => $report, 'jenis' => $jenis, 'title' => self::PDF[$jenis], 'kop' => KinerjaReport::kop()]);

        $pdf = new Pdf([
            'mode' => Pdf::MODE_UTF8,
            'format' => Pdf::FORMAT_A4,
            'orientation' => $jenis === 'puu' ? Pdf::ORIENT_LANDSCAPE : Pdf::ORIENT_PORTRAIT,
            'destination' => Pdf::DEST_DOWNLOAD,
            'filename' => preg_replace('/[^A-Za-z0-9]+/', '-', $title) . '.pdf',
            'content' => $content,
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
