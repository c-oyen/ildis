<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\Peraturan */

$this->title = 'Ubah dokumen pembentukan PUU';
$this->params['breadcrumbs'][] = ['label' => 'Dokumen Pembentukan PUU', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->jenis_peraturan, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Ubah';
?>
<div class="box-body no-padding">

    <?= $this->render('_form-update', [
        'model' => $model,
        'lampiran' => $lampiran,
    ]) ?>

</div>