<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $model common\models\SurveyKepuasan */

$this->title = 'Jawaban survei';
$this->params['breadcrumbs'][] = ['label' => 'Survei Kepuasan', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<section class="box">
<div class="box-header with-border head-actions"><?= Html::a('<i class="fa fa-mail-reply" aria-hidden="true"></i> Kembali', ['index'], ['class' => 'btn btn-default']) ?></div>
<?= DetailView::widget([
    'model' => $model,
    'attributes' => [
        'tingkat_kepuasan',
        'isi:ntext',
        'ip_address',
        'created_at',
        'updated_at',
    ],
]) ?>
</section>
