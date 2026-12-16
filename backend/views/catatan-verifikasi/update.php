<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\CatatanVerifikasi */

$this->title = 'Ubah catatan verifikasi #' . $model->id;
$this->params['breadcrumbs'][] = ['label' => 'Catatan Verifikasi', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Ubah';
?>
<div class="catatan-verifikasi-update">

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>
