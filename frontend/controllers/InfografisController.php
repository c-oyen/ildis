<?php

namespace frontend\controllers;

use common\components\Agency;
use common\components\BrailleBrf;
use common\components\DateHelper;
use common\models\Infografis;
use frontend\models\Dokumen;
use Yii;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/** Published infographics: summaries of the portal and of each regulation. */
class InfografisController extends Controller
{
    public function actionIndex()
    {
        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => Infografis::findPublished(),
                'pagination' => ['pageSize' => 24],
                'sort' => false,
            ]),
        ]);
    }

    public function actionView($id)
    {
        $model = Infografis::findPublished()->andWhere(['id' => (int) $id])->one()
            ?? throw new NotFoundHttpException(Yii::t('app', 'Halaman tidak ditemukan.'));

        return $this->render('view', [
            'model' => $model,
            'dokumen' => $model->id_dokumen ? Dokumen::findPublished($model->id_dokumen) : null,
        ]);
    }

    /** Downloads a published infographic's text summary as Indonesian Grade 1 Braille (.brf). */
    public function actionBraille($id)
    {
        $model = Infografis::findPublished()->andWhere(['id' => (int) $id])->one()
            ?? throw new NotFoundHttpException(Yii::t('app', 'Halaman tidak ditemukan.'));
        $dokumen = $model->id_dokumen ? Dokumen::findPublished($model->id_dokumen) : null;
        $header = array_filter([
            Agency::portalName(),
            'INFOGRAFIS JDIH (BRAILLE)',
            '',
            'Judul: ' . (string) $model->judul,
            $model->tanggal ? 'Tanggal: ' . DateHelper::formatIndonesian(substr((string) $model->tanggal, 0, 10)) : null,
            $dokumen ? 'Peraturan terkait: ' . (string) $dokumen->judul : null,
        ], static fn ($v) => $v !== null);
        $brf = BrailleBrf::susun($header, (string) $model->teks);

        return BrailleBrf::kirim($brf, "infografis-{$model->id}.brf");
    }
}
