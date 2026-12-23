<?php

use yii\helpers\Html;

/* @var $this \yii\web\View */
/* @var $title string */
/* @var $titleHtml string|null the title already encoded, e.g. with a machine translation */
/* @var $lead string|null */
/* @var $trail array<string, array> label => route of the pages above this one */
?>
<header class="page-header">
    <nav aria-label="<?= Yii::t('app', 'Posisi halaman') ?>">
        <ol class="breadcrumb">
            <li><?= Html::a(Yii::t('app', 'Beranda'), ['/site/index']) ?></li>
            <?php foreach ($trail ?? [] as $label => $route): ?>
                <li><?= Html::a(Html::encode($label), $route) ?></li>
            <?php endforeach; ?>
        </ol>
    </nav>
    <h1><?= $titleHtml ?? Html::encode($title) ?></h1>
    <?php if (!empty($lead)): ?><p><?= Html::encode($lead) ?></p><?php endif; ?>
</header>
