<?php

/* @var $user common\models\User */
/* @var $link string|null */
/* @var $code string */
/* @var $minutes int */
?>
Halo <?= $user->username ?>,

<?php if ($link): ?>
Buka tautan ini di komputer tempat Anda mengetik kata sandi:
<?= $link ?>


Atau ketik kode ini di komputer: <?= $code ?>

<?php else: ?>
Kode untuk mengaktifkan login dengan tautan email: <?= $code ?>

<?php endif; ?>

Berlaku <?= $minutes ?> menit dan hanya sekali.

Bukan Anda yang masuk? Jangan klik tautan, jangan berikan kode kepada siapa pun, dan segera ganti kata sandi.
