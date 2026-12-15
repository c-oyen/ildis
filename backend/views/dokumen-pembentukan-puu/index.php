<?php

use backend\models\DokumenJdih;
use common\components\DocumentGroup;
use common\models\DocumentType;
use yii\helpers\ArrayHelper;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\DokumenPembentukanPuuSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

echo $this->render('/document/_list', [
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'title' => 'Dokumen Pembentukan PUU',
    'type' => DokumenJdih::TYPE_MONOGRAFI,
    'kinds' => ArrayHelper::map(DocumentType::findByGroup(DocumentGroup::LEGISLATION_FORMATION), 'name', 'name'),
    'note' => '/catatan-verifikasi/monografi',
]);
