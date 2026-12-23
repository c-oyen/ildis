<?php

namespace backend\controllers;

use backend\models\MasukanPublikSearch;
use common\components\LogService;
use common\models\MasukanPublik;
use Yii;
use yii\web\Controller;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;

/** Input the public sent on drafts from the portal (Partisipasi Publik). */
class MasukanPublikController extends Controller
{
    public function actionIndex()
    {
        $searchModel = new MasukanPublikSearch();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->search(Yii::$app->request->queryParams),
        ]);
    }

    /** Marks as read, or as unread again */
    public function actionBaca($id)
    {
        if (!Yii::$app->request->isPost) {
            Yii::$app->response->headers->set('Allow', 'POST');
            throw new MethodNotAllowedHttpException('Aksi ini hanya dapat dijalankan dari tombol di halaman admin.');
        }
        $model = $this->findModel($id);
        $model->dibaca = $model->dibaca ? 0 : 1;
        $model->save(false, ['dibaca']);

        return $this->redirect(['index']);
    }

    /** POST only (PostOnly): for spam */
    public function actionHapus($id)
    {
        $model = $this->findModel($id);
        $model->delete();
        LogService::log($model->id_dokumen, 'Masukan Publik', 'Hapus Masukan Publik');
        Yii::$app->session->setFlash('success', 'Masukan dihapus.');

        return $this->redirect(['index']);
    }

    private function findModel($id): MasukanPublik
    {
        return MasukanPublik::findOne((int) $id) ?? throw new NotFoundHttpException('Masukan tidak ditemukan.');
    }
}
