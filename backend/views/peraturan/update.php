<?php

/* @var $this yii\web\View */
/* @var $model backend\models\Peraturan */

$this->title = 'Ubah peraturan';
$this->params['breadcrumbs'][] = ['label' => 'Peraturan', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => "Nomor {$model->nomor_peraturan} Tahun {$model->tahun_terbit}", 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = 'Ubah';
?>
<?= $this->render('_form', [
        'model' => $model,
        'lampiran' => $lampiran,
    ]) ?>
