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
    'title' => 'Verifikasi Peraturan',
    'type' => DokumenJdih::TYPE_PERATURAN,
    'kinds' => ArrayHelper::map(JenisPeraturan::find()->where(['parent_id' => 1])->orderBy('name')->all(), 'name', 'name'),
    'verify' => true,
]);
