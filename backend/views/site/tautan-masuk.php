<?php

use common\components\LoginLink;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $token string */
/* @var $error string|null */

// A button instead of signing in at once: some mail scanners open every link
$this->title = $error ? 'Tautan tidak berlaku' : 'Masuk ke Administrasi JDIH';
?>
<main class="login-box">
    <div class="login-card">
        <h1><?= Html::encode($this->title) ?></h1>
        <?php if ($error): ?>
            <p role="alert"><?= Html::encode($error) ?></p>
            <?= Html::a('Masuk ulang', ['/site/login'], ['class' => 'btn btn-primary btn-block']) ?>
        <?php else: ?>
            <p>Klik tombol di bawah untuk menyelesaikan login.</p>
            <?= Html::beginForm(['/site/tautan-masuk', 'token' => $token], 'post') ?>
                <div class="checkbox"><label><input type="checkbox" name="trust" value="1"> Percayai komputer ini selama <?= LoginLink::TRUST_DAYS ?> hari</label></div>
                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            <?= Html::endForm() ?>
        <?php endif; ?>
    </div>
</main>
