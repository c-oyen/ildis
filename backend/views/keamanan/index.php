<?php

use common\components\LoginLink;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $users common\models\User[] */
/* @var $me common\models\User */
/* @var $waiting bool a code for switching on is under way */

$this->title = 'Keamanan Login';
$this->params['breadcrumbs'][] = $this->title;
$on = LoginLink::enabled();
$domains = LoginLink::domains();
?>
<section class="box">
    <div class="box-header with-border">
        <h2 class="box-title">Login dengan tautan email <span class="label <?= $on ? 'label-success' : 'label-warning' ?>"><?= $on ? 'Aktif' : 'Belum aktif' ?></span></h2>
    </div>
    <div class="box-body security-step">
        <p>Setelah kata sandi, pengguna menerima tautan dan kode di email kantornya. Komputer yang dipercaya hanya diminta sekali dalam <?= LoginLink::TRUST_DAYS ?> hari.</p>
        <?php if ($on): ?>
            <?= Html::beginForm(['matikan'], 'post', ['class' => 'inline-form']) ?>
                <label for="off-password">Kata sandi Anda</label>
                <input type="password" id="off-password" name="password" class="form-control" autocomplete="current-password" required>
                <button type="submit" class="btn btn-danger" data-confirm="Semua akun akan masuk hanya dengan kata sandi. Lanjutkan?">Matikan</button>
            <?= Html::endForm() ?>
        <?php else: ?>
            <p>Untuk mengaktifkan, buktikan dahulu bahwa email sampai ke <strong><?= Html::encode($me->email) ?></strong>.</p>
            <?= Html::beginForm(['kirim-kode'], 'post', ['class' => 'inline-form']) ?>
                <button type="submit" class="btn <?= $waiting ? 'btn-default' : 'btn-primary' ?>"><?= $waiting ? 'Kirim ulang kode' : 'Kirim kode uji' ?></button>
            <?= Html::endForm() ?>
            <?php if ($waiting): ?>
                <?= Html::beginForm(['aktifkan'], 'post', ['class' => 'inline-form']) ?>
                    <label for="on-code">Kode dari email</label>
                    <input type="text" id="on-code" name="code" class="form-control" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus>
                    <button type="submit" class="btn btn-primary">Aktifkan</button>
                <?= Html::endForm() ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Domain email yang diizinkan</h2></div>
    <div class="box-body">
        <?= Html::beginForm(['domain'], 'post') ?>
            <div class="form-group">
                <label for="domains">Satu domain per baris</label>
                <?= Html::textarea('domains', implode("\n", $domains), ['id' => 'domains', 'class' => 'form-control', 'rows' => max(3, count($domains) + 1), 'placeholder' => "contoh.go.id\njdih.contoh.go.id", 'aria-describedby' => 'domains-hint']) ?>
                <p class="help-block" id="domains-hint">Harus sama persis: contoh.go.id tidak otomatis mengizinkan jdih.contoh.go.id. Bila kosong, semua domain diizinkan.</p>
            </div>
            <button type="submit" class="btn btn-primary">Simpan domain</button>
        <?= Html::endForm() ?>
    </div>
</section>

<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Email pengguna</h2></div>
    <ul class="doc-rows">
        <?php foreach ($users as $user): ?>
            <?php $problem = LoginLink::emailProblem((string) $user->email); ?>
            <li>
                <div>
                    <strong><?= Html::encode($user->username) ?></strong>
                    <?php if ($problem !== null): ?>
                        <span class="doc-note"><?= $on ? 'Tidak bisa masuk. ' : '' ?><?= Html::encode($problem) ?></span>
                    <?php endif; ?>
                </div>
                <?= Html::beginForm(['email', 'id' => $user->id], 'post', ['class' => 'inline-form']) ?>
                    <input type="email" name="email" class="form-control" value="<?= Html::encode($user->email) ?>" aria-label="Email <?= Html::encode($user->username) ?>" required>
                    <button type="submit" class="btn btn-default">Simpan</button>
                <?= Html::endForm() ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
