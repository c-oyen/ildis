<?php

namespace backend\controllers;

use Yii;
use backend\models\LogPustakawanSearch;
use yii\web\Controller;

/**
 * LogPustakawanController implements the CRUD actions for LogPustakawan model.
 */
class LogPustakawanController extends Controller
{
    /**
     * Lists all LogPustakawan models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new LogPustakawanSearch();
        /*
        $searchModel = new LogPustakawanSearch(['id'=>\Yii::$app->user->identity->direktorat_id]);
        $dataProvider->query->andWhere(['id'=>[2,3,4]]);
        */
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
}
