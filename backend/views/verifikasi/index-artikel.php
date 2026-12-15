<?php

use backend\models\DokumenJdih;
use backend\models\JenisPeraturan;
use yii\helpers\ArrayHelper;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\search\DokumenJdihSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

echo $this->render('/document/_list', [
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'title' => 'Verifikasi Artikel Hukum',
    'type' => DokumenJdih::TYPE_ARTIKEL,
    'kinds' => ArrayHelper::map(JenisPeraturan::find()->where(['parent_id' => 3])->orderBy('name')->all(), 'name', 'name'),
    'verify' => true,
]);
