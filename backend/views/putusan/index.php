<?php

use backend\models\DokumenJdih;
use backend\models\JenisPeraturan;
use yii\helpers\ArrayHelper;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\PutusanSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

echo $this->render('/document/_list', [
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'title' => 'Putusan',
    'type' => DokumenJdih::TYPE_PUTUSAN,
    'kinds' => ArrayHelper::map(JenisPeraturan::find()->where(['parent_id' => 4])->orderBy('name')->all(), 'name', 'name'),
    'note' => '/catatan-verifikasi/putusan',
]);
