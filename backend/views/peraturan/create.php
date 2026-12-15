<?php

/* @var $this yii\web\View */
/* @var $model backend\models\Peraturan */

$this->title = 'Tambah peraturan';
$this->params['breadcrumbs'][] = ['label' => 'Peraturan', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<?= $this->render('_form', [
    'model' => $model,
    'lampiran' =>$lampiran,
    ]) ?>
