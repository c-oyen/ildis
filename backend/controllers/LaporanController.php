<?php

namespace backend\controllers;

use backend\components\KelengkapanReport;
use common\components\JdihnFeed;
use common\components\LogService;
use Yii;
use yii\data\ArrayDataProvider;
use yii\web\Controller;

/**
 * Document completeness and the JDIHN feed.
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
}
