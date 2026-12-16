<?php

use common\components\PasswordPolicy;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $form backend\models\SandiForm */
/* @var $temporary bool */

$this->title = 'Ganti kata sandi';
$this->params['breadcrumbs'][] = ['label' => 'Akun Saya', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<?php $active = ActiveForm::begin() ?>
<section class="box form-narrow">
    <div class="box-body">
        <?php if ($temporary): ?><p class="doc-note">Anda masuk dengan kata sandi sementara. Buat kata sandi Anda sendiri untuk melanjutkan.</p><?php endif; ?>
        <?= $active->field($form, 'lama')->passwordInput(['autocomplete' => 'current-password'])->label($temporary ? 'Kata sandi sementara' : null) ?>
        <?= $active->field($form, 'baru')->passwordInput(['autocomplete' => 'new-password'])->hint('Paling sedikit ' . PasswordPolicy::MIN_LENGTH . ' karakter. Beberapa kata yang mudah Anda ingat lebih aman daripada satu kata rumit.') ?>
        <?= $active->field($form, 'ulangi')->passwordInput(['autocomplete' => 'new-password']) ?>
    </div>
    <div class="box-footer"><?= Html::submitButton('Simpan kata sandi', ['class' => 'btn btn-primary']) ?></div>
</section>
<?php ActiveForm::end() ?>
