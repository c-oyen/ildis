<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $q string */
/* @var $total int */
/* @var $documents backend\models\DokumenJdih[] */

$this->title = 'Pencarian dokumen';
$this->params['breadcrumbs'][] = $this->title;
?>
<section class="box">
    <div class="box-header with-border">
        <h2 class="box-title">
            <?php if (trim($q) === ''): ?>
                Tulis kata dari judul, misalnya "retribusi 2018".
            <?php elseif (!$documents): ?>
                Tidak ada dokumen dengan judul "<?= Html::encode($q) ?>".
            <?php else: ?>
                <?= Yii::$app->formatter->asInteger($total) ?> dokumen<?= $total > count($documents) ? ', ditampilkan ' . count($documents) . ' terbaru' : '' ?>
            <?php endif; ?>
        </h2>
    </div>
    <?= $this->render('/document/_rows', ['documents' => $documents]) ?>
</section>
