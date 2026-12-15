<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\LoginForm */

use common\components\Agency;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

$this->title = 'Masuk';
?>
<main class="login-box">
    <img class="login-logo" src="<?= Html::encode(Agency::logo()) ?>" alt="<?= Html::encode(Agency::portalName()) ?>">

    <div class="login-card">
        <h1>Administrasi JDIH</h1>
        <p>Masuk dengan akun pengelola Anda.</p>

        <?php $form = ActiveForm::begin(['id' => 'login-form', 'enableClientValidation' => true, 'enableAjaxValidation' => false]); ?>

        <?= $form->field($model, 'username')->label('Nama pengguna')->textInput(['autocomplete' => 'username', 'autofocus' => true]) ?>
        <?= $form->field($model, 'password')->label('Kata sandi')->passwordInput(['autocomplete' => 'current-password']) ?>

        <?php if (!empty(Yii::$app->params['recaptcha.enabled'])): ?>
            <?= $form->field($model, 'reCaptcha', ['template' => '{input}'])->widget(
                \himiklab\yii2\recaptcha\ReCaptcha3::className(),
                [
                    'siteKey' => Yii::$app->params['recaptcha.siteKey'],
                    'action' => 'login',
                ]
            ) ?>
        <?php endif; ?>
        <?= Html::submitButton('Masuk', ['class' => 'btn btn-primary btn-block', 'name' => 'login-button']) ?>

        <?php ActiveForm::end(); ?>
    </div>
</main>
