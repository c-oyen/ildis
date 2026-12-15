<?php

use common\components\LoginLink;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $email string masked address */
/* @var $error string|null */

$this->title = 'Periksa email Anda';
?>
<main class="login-box">
    <div class="login-card">
        <h1>Periksa email Anda</h1>
        <p>Kami mengirim tautan ke <strong><?= Html::encode($email) ?></strong>. Klik tautan itu di komputer ini, atau ketik 6 angka dari email. Berlaku 10 menit.</p>
        <?= Html::beginForm(['/site/cek-email'], 'post') ?>
            <div class="form-group<?= $error ? ' has-error' : '' ?>">
                <label class="control-label" for="code">Kode 6 angka</label>
                <input type="text" id="code" name="code" class="form-control login-code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus<?= $error ? ' aria-describedby="code-error"' : '' ?>>
                <?php if ($error): ?><p class="help-block" id="code-error" role="alert"><?= Html::encode($error) ?></p><?php endif; ?>
            </div>
            <div class="checkbox"><label><input type="checkbox" name="trust" value="1"> Percayai komputer ini selama <?= LoginLink::TRUST_DAYS ?> hari</label></div>
            <button type="submit" class="btn btn-primary btn-block">Masuk</button>
        <?= Html::endForm() ?>
        <p class="login-help">Tidak ada email? Periksa folder spam, atau <?= Html::a('masuk ulang', ['/site/login']) ?>.</p>
    </div>
</main>
