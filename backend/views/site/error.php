<?php

/* @var $this yii\web\View */
/* @var $exception Exception */
/* @var $message string */

use yii\helpers\Html;

$code = $exception instanceof \yii\web\HttpException ? $exception->statusCode : 500;
$this->title = match ($code) {
    403 => 'Akses ditolak',
    404 => 'Halaman tidak ditemukan',
    405 => 'Aksi tidak diizinkan',
    default => $code < 500 ? 'Permintaan tidak dapat diproses' : 'Terjadi kesalahan',
};
$text = $code < 500 ? $message : 'Server sedang bermasalah. Rinciannya tersimpan di log aplikasi.';
?>
<div class="box">
    <div class="box-body">
        <p><?= nl2br(Html::encode($text)) ?> <span class="text-muted">(<?= $code ?>)</span></p>
        <?= Html::a('Kembali ke Dashboard', ['/site/index'], ['class' => 'btn btn-primary']) ?>
    </div>
</div>
