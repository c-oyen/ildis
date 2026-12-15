<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\CatatanVerifikasi */

$publish = $publish ?? false; // this form also publishes the document
$this->title = $publish ? 'Terbitkan dokumen dengan catatan' : 'Tambah catatan verifikasi';
$this->params['breadcrumbs'][] = ['label' => 'Catatan Verifikasi', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="catatan-verifikasi-create">

    <?= $this->render('_form', [
        'model' => $model,
        'publish' => $publish,
    ]) ?>

</div>