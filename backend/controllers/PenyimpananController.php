<?php

namespace backend\controllers;

use backend\components\Penyimpanan;
use backend\models\PenyimpananSearch;
use backend\models\LogPustakawan;
use common\components\DateHelper;
use common\components\SafeDownload;
use Yii;
use yii\helpers\Html;
use yii\web\Controller;

/** Penyimpanan Berkas: every file in the public folder, where it is used, and deleting files nothing uses. */
class PenyimpananController extends Controller
{
    public function actionIndex()
    {
        $searchModel = new PenyimpananSearch();
        $files = Penyimpanan::daftar();

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->search(Yii::$app->request->queryParams, $files),
            'files' => $files,
        ]);
    }

    public function actionDownload($id)
    {
        return SafeDownload::sendFile('@common/dokumen', (string) $id);
    }

    /** POST only (PostOnly) */
    public function actionHapus($id)
    {
        $name = (string) $id;
        $error = Penyimpanan::hapus($name);
        if ($error === null) {
            $log = new LogPustakawan(['controller' => 'Penyimpanan', 'aksi' => 'Hapus Berkas']);
            $log->keterangan = 'User ' . Yii::$app->user->identity->username . " menghapus berkas $name dari penyimpanan pada " . DateHelper::formatIndonesian(date('Y-m-d H:i:s'));
            $log->save();
            Yii::$app->session->setFlash('success', Html::encode("Berkas \"$name\" dihapus dari server."));
        } else {
            Yii::$app->session->setFlash('error', Html::encode($error)); // the flash widget prints raw HTML
        }

        return $this->redirect(['index', 'status' => 'tidak']);
    }
}
