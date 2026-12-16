<?php

use backend\components\TemporaryPassword;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $form backend\models\PenggunaForm */

$this->title = 'Tambah pengguna';
$this->params['breadcrumbs'][] = ['label' => 'Pengguna', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<?php $active = ActiveForm::begin() ?>
<section class="box form-narrow">
    <div class="box-body">
        <?= $active->field($form, 'username')->textInput(['autocomplete' => 'off', 'maxlength' => 50, 'autofocus' => true])->hint('Dipakai untuk masuk dan tercatat di audit. Tidak dapat diubah nanti.') ?>
        <?= $active->field($form, 'email')->input('email', ['autocomplete' => 'off'])->hint('Satu email untuk satu orang, jangan akun bersama.') ?>
        <?= $this->render('_pilih-peran', ['form' => $form, 'disabled' => false]) ?>
        <p class="text-muted">Sistem membuat kata sandi sementara. Pengguna harus menggantinya saat pertama kali masuk, paling lambat <?= TemporaryPassword::DAYS ?> hari.</p>
    </div>
    <div class="box-footer">
        <?= Html::submitButton('Buat akun', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Batal', ['index'], ['class' => 'btn btn-default']) ?>
    </div>
</section>
<?php ActiveForm::end() ?>
