<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $user common\models\User */
/* @var $link string|null */
/* @var $code string */
/* @var $minutes int */
?>
<div style="font-family: Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #16224a; max-width: 480px;">
    <p>Halo <?= Html::encode($user->username) ?>,</p>
    <?php if ($link): ?>
        <p>Klik tombol ini <strong>di komputer tempat Anda mengetik kata sandi</strong>:</p>
        <p><a href="<?= Html::encode($link) ?>" style="background: #16224a; border-radius: 8px; color: #ffffff; display: inline-block; font-weight: bold; padding: 12px 24px; text-decoration: none;">Masuk ke Administrasi JDIH</a></p>
        <p>Membaca email ini di HP? Ketik kode ini di komputer:</p>
    <?php else: ?>
        <p>Kode untuk mengaktifkan login dengan tautan email:</p>
    <?php endif; ?>
    <p style="font-size: 28px; font-weight: bold; letter-spacing: 6px; margin: 8px 0;"><?= $code ?></p>
    <p>Berlaku <?= $minutes ?> menit dan hanya sekali.</p>
    <p style="color: #525c74; font-size: 14px;">Bukan Anda yang masuk? Kata sandi Anda mungkin diketahui orang lain. Jangan klik tombol, jangan berikan kode kepada siapa pun, dan segera ganti kata sandi.</p>
</div>
