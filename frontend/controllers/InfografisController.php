<?php

namespace frontend\controllers;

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
}
