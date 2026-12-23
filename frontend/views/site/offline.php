<?php

use yii\helpers\Html;

/* @var $this yii\web\View */

// The service worker shows this page when a page cannot be loaded without a connection
$this->title = Yii::t('app', 'Anda sedang luring');
$this->registerMetaTag(['name' => 'robots', 'content' => 'noindex, nofollow'], 'robots');
?>
<div class="container page page--narrow">
    <div class="card error">
        <p class="error__code"><i class="bi bi-wifi-off" aria-hidden="true"></i></p>
        <h1><?= Html::encode($this->title) ?></h1>
        <p><?= Yii::t('app', 'Halaman ini tidak dapat dibuka karena perangkat Anda tidak terhubung ke internet. Periksa koneksi Anda, lalu coba lagi.') ?></p>
        <div class="actions">
            <?php // Reloads the address the visitor asked for: the service worker shows this page in its place ?>
            <button type="button" class="btn btn--primary" data-reload><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> <?= Yii::t('app', 'Coba lagi') ?></button>
            <?= Html::a(Yii::t('app', 'Beranda'), ['/site/index'], ['class' => 'btn']) ?>
        </div>
    </div>
</div>
