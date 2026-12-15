<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $exception Exception */
/* @var $message string */

$code = $exception instanceof \yii\web\HttpException ? $exception->statusCode : 500;
$this->title = match ($code) {
    404 => Yii::t('app', 'Halaman tidak ditemukan'),
    403 => Yii::t('app', 'Akses ditolak'),
    default => Yii::t('app', 'Terjadi kesalahan'),
};
$this->registerMetaTag(['name' => 'robots', 'content' => 'noindex, nofollow'], 'robots');
// Messages of unexpected errors are technical; visitors get a plain sentence
$text = $code < 500 && $code !== 404 ? $message : match ($code) {
    404 => Yii::t('app', 'Alamat ini tidak ada, atau dokumennya belum dipublikasikan.'),
    default => Yii::t('app', 'Server sedang bermasalah. Silakan coba lagi beberapa saat lagi.'),
};
?>
<div class="container page page--narrow">
    <div class="card error">
        <p class="error__code"><?= $code ?></p>
        <h1><?= Html::encode($this->title) ?></h1>
        <p><?= Html::encode($text) ?></p>
        <div class="actions">
            <?= Html::a(Yii::t('app', 'Cari dokumen'), ['/dokumen/index'], ['class' => 'btn btn--primary']) ?>
            <?= Html::a(Yii::t('app', 'Beranda'), ['/site/index'], ['class' => 'btn']) ?>
        </div>
    </div>
</div>
