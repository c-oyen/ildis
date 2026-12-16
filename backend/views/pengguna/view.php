<?php

use backend\components\TemporaryPassword;
use common\models\User;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $user User */
/* @var $form backend\models\PenggunaForm */
/* @var $me bool */
/* @var $roles string[] */
/* @var $password string|null the temporary password, shown once */
/* @var $activity backend\models\LogPustakawan[] */

$this->title = $user->username;
$this->params['breadcrumbs'][] = ['label' => 'Pengguna', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$on = $user->status == User::STATUS_ACTIVE;
$locked = $user->suspended_until && strtotime($user->suspended_until) > time();
$formatter = Yii::$app->formatter;
$button = static fn (string $label, string $action, string $class, string $confirm) => Html::beginForm([$action, 'id' => $user->id], 'post')
    . Html::submitButton($label, ['class' => "btn $class", 'data-confirm' => $confirm]) . Html::endForm();
?>
<?php if ($password !== null): ?>
    <section class="box secret-box" role="status">
        <div class="box-body">
            <h2 class="box-title">Kata sandi sementara untuk <?= Html::encode($user->username) ?></h2>
            <p><code class="secret"><?= Html::encode($password) ?></code></p>
            <p>Catat sekarang: kata sandi ini hanya tampil sekali. Berikan langsung atau lewat telepon, jangan lewat grup. Berlaku <?= TemporaryPassword::DAYS ?> hari dan harus diganti saat masuk.</p>
        </div>
    </section>
<?php endif; ?>
<div class="split-page">
    <div>
        <?php $active = ActiveForm::begin() ?>
        <section class="box">
            <div class="box-header with-border"><h2 class="box-title">Data akun</h2></div>
            <div class="box-body">
                <?= $active->field($form, 'email')->input('email') ?>
                <?php if (count($roles) > 1): ?><p class="doc-note">Akun ini memiliki beberapa peran (<?= Html::encode(implode(', ', $roles)) ?>). Setelah disimpan, hanya peran yang dipilih yang berlaku.</p><?php endif; ?>
                <?= $this->render('_pilih-peran', ['form' => $form, 'disabled' => $me]) ?>
                <?php if ($me): ?><p class="text-muted">Peran Anda sendiri hanya dapat diubah oleh superadmin lain.</p><?php endif; ?>
            </div>
            <div class="box-footer"><?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?></div>
        </section>
        <?php ActiveForm::end() ?>
        <?= $this->render('_aktivitas', ['activity' => $activity]) ?>
    </div>
    <aside>
        <section class="box">
            <div class="box-body user-summary">
                <?= $this->render('_avatar', ['user' => $user, 'class' => 'avatar--large']) ?>
                <p><?= $this->render('_status', ['user' => $user]) ?></p>
                <dl>
                    <div><dt>Terakhir masuk</dt><dd><?= $user->last_login_at ? $formatter->asDatetime($user->last_login_at . ' Asia/Jakarta', 'php:d M Y, H:i') : '-' ?></dd></div>
                    <div><dt>Dibuat</dt><dd><?= $formatter->asDate($user->created_at, 'php:d M Y') ?></dd></div>
                </dl>
            </div>
        </section>
        <section class="box">
            <div class="box-header with-border"><h2 class="box-title">Tindakan</h2></div>
            <div class="box-body stack-actions">
                <?php if ($me): ?>
                    <?= Html::a('Ganti kata sandi saya', ['/akun/sandi'], ['class' => 'btn btn-default']) ?>
                <?php else: ?>
                    <?php if ($locked): ?><?= $button('Buka kunci', 'buka-kunci', 'btn-primary', 'Izinkan akun ini mencoba masuk lagi sekarang?') ?><?php endif; ?>
                    <?php if ($on): ?><?= $button('Buat kata sandi sementara', 'reset-sandi', 'btn-default', 'Kata sandi lama langsung tidak berlaku dan pengguna keluar dari semua perangkat. Lanjutkan?') ?><?php endif; ?>
                    <?= $on
                        ? $button('Nonaktifkan akun', 'status', 'btn-danger', 'Pengguna langsung keluar dan tidak dapat masuk lagi. Riwayatnya tetap tersimpan. Lanjutkan?')
                        : $button('Aktifkan akun', 'status', 'btn-primary', 'Pengguna dapat masuk lagi dengan kata sandinya. Lanjutkan?') ?>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</div>
