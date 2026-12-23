<?php

namespace backend\controllers;

use backend\components\Berkas;
use backend\models\DokumenJdih;
use common\components\LogService;
use common\components\PdfTeks;
use common\components\TerjemahDokumen;
use common\components\TerjemahanMesin;
use common\models\TerjemahanDokumen;
use common\models\TerjemahanSegmen;
use Yii;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use yii\web\Controller;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;

/**
 * Reviewed translations of documents (TerjemahDokumen): queue a PDF, review it segment by segment, download the
 * draft for Ditjen PP Kemenkum, and publish it as an unofficial translation.
 */
class TerjemahanController extends Controller
{
    /** Segments on one review page */
    private const PER_HALAMAN = 25;

    public function actionIndex($status = null)
    {
        $query = TerjemahanDokumen::find()->alias('t')->select(['t.*', 'judul' => 'd.judul', 'tipe' => 'd.tipe_dokumen'])
            ->innerJoin(DokumenJdih::tableName() . ' d', 'd.id = t.id_dokumen')->asArray();
        if (in_array($status, ['antri', 'proses', 'siap', 'galat'], true)) {
            $query->andWhere(['t.status' => $status]);
        }

        return $this->render('index', [
            'status' => $status,
            'dataProvider' => new ActiveDataProvider(['query' => $query, 'sort' => ['defaultOrder' => ['updated_at' => SORT_DESC], 'attributes' => ['updated_at' => ['asc' => ['t.updated_at' => SORT_ASC], 'desc' => ['t.updated_at' => SORT_DESC]]]], 'pagination' => ['pageSize' => 25]]),
            'siap' => TerjemahanMesin::aktif() && PdfTeks::tersedia(),
        ]);
    }

    /** The translations of one document, and the form to start one */
    public function actionDokumen($id)
    {
        $dokumen = DokumenJdih::findOne((int) $id) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');

        return $this->render('dokumen', [
            'dokumen' => $dokumen,
            'jobs' => TerjemahanDokumen::find()->where(['id_dokumen' => $dokumen->id])->indexBy('bahasa')->all(),
            'pdfs' => array_map('basename', Berkas::pathPdf($dokumen->id)),
            'utama' => Berkas::keJdihn(\backend\models\DataLampiran::ofDocument($dokumen->id)->all())?->dokumen_lampiran,
            'aktif' => TerjemahanMesin::aktif(),
        ]);
    }

    public function actionAntre($id)
    {
        $this->requirePost();
        $dokumen = DokumenJdih::findOne((int) $id) ?? throw new NotFoundHttpException('Dokumen tidak ditemukan.');
        $request = Yii::$app->request;
        $user = Yii::$app->user->identity->username ?? null;
        $done = $errors = [];
        foreach ((array) $request->post('bahasa', []) as $bahasa) {
            $error = TerjemahDokumen::antrekan($dokumen->id, (string) $bahasa, (string) $request->post('sumber'), $user);
            if ($error === null) {
                $done[] = TerjemahDokumen::BAHASA[$bahasa];
            } else {
                $errors[] = $error;
            }
        }
        if ($done) {
            LogService::log($dokumen->id, 'Terjemahan', 'Antrekan Terjemahan ' . implode(', ', $done));
            Yii::$app->session->setFlash('success', 'Terjemahan bahasa ' . implode(' dan ', $done) . ' masuk antrean. Server mengerjakannya dalam beberapa menit; halaman ini menampilkan kemajuannya.');
        }
        if ($errors || !$done) {
            Yii::$app->session->addFlash('error', Html::encode(implode(' ', array_unique($errors)) ?: 'Pilih minimal satu bahasa.'));
        }

        return $this->redirect(['dokumen', 'id' => $dokumen->id]);
    }

    /** Side by side review; POST saves the page */
    public function actionTinjau($id, $saring = '')
    {
        $job = $this->findJob($id);
        $request = Yii::$app->request;
        if ($request->isPost) {
            [$changed, $spread] = TerjemahDokumen::simpan($job, (array) $request->post('hasil', []), (array) $request->post('setuju', []), Yii::$app->user->identity->username ?? null);
            LogService::log($job->id_dokumen, 'Terjemahan', "Tinjau Terjemahan {$job->bahasa}");
            Yii::$app->session->setFlash('success', "$changed segmen disimpan." . ($spread ? " $spread segmen lain dengan teks yang sama ikut terisi dari memori terjemahan." : ''));

            return $this->redirect(['tinjau', 'id' => $job->id, 'saring' => $saring, 'page' => $request->get('page')]);
        }
        $query = TerjemahanSegmen::find()->where(['id_terjemahan' => $job->id])->orderBy('urutan');
        if ($saring === 'belum') {
            $query->andWhere(['status' => 'mesin']);
        } elseif ($saring === 'peringatan') {
            $query->andWhere(['not', ['peringatan' => ['[]', '', null]]])->andWhere(['status' => 'mesin']);
        }
        $job->refresh();

        return $this->render('tinjau', [
            'job' => $job,
            'dokumen' => DokumenJdih::findOne($job->id_dokumen),
            'saring' => $saring,
            'dataProvider' => new ActiveDataProvider(['query' => $query, 'pagination' => ['pageSize' => self::PER_HALAMAN], 'sort' => false]),
        ]);
    }

    public function actionKonsep($id)
    {
        $job = $this->findJob($id);
        if ($job->jumlah === 0) {
            throw new NotFoundHttpException('Terjemahan ini belum siap.');
        }
        $name = 'Konsep-Terjemahan-' . $job->bahasa . '-' . $job->id_dokumen . '.pdf';

        return Yii::$app->response->sendContentAsFile(TerjemahDokumen::pdf($job), $name, ['mimeType' => 'application/pdf']);
    }

    /** POST only (PostOnly) */
    public function actionPublish($id)
    {
        $job = $this->findJob($id);
        $error = TerjemahDokumen::terbitkan($job, true);
        if ($error === null) {
            LogService::log($job->id_dokumen, 'Terjemahan', "Terbitkan Terjemahan {$job->bahasa}");
        }
        Yii::$app->session->setFlash($error ? 'error' : 'success', $error ?? 'Terjemahan terbit di portal sebagai terjemahan tidak resmi.');

        return $this->redirect(['dokumen', 'id' => $job->id_dokumen]);
    }

    /** POST only (PostOnly) */
    public function actionUnpublish($id)
    {
        $job = $this->findJob($id);
        TerjemahDokumen::terbitkan($job, false);
        LogService::log($job->id_dokumen, 'Terjemahan', "Sembunyikan Terjemahan {$job->bahasa}");
        Yii::$app->session->setFlash('success', 'Terjemahan disembunyikan dari portal.');

        return $this->redirect(['dokumen', 'id' => $job->id_dokumen]);
    }

    private function findJob($id): TerjemahanDokumen
    {
        return TerjemahanDokumen::findOne((int) $id) ?? throw new NotFoundHttpException('Terjemahan tidak ditemukan.');
    }

    private function requirePost(): void
    {
        if (!Yii::$app->request->isPost) {
            Yii::$app->response->headers->set('Allow', 'POST');
            throw new MethodNotAllowedHttpException('Aksi ini hanya dapat dijalankan dari tombol di halaman admin.');
        }
    }
}
