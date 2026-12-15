<?php

use kartik\editors\Summernote;
use kartik\widgets\FileInput;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\FrontendConfig */
/* @var $title string */
/* @var $isImage bool */

$this->title = $title;
$this->params['breadcrumbs'][] = ['label' => 'Profil Instansi', 'url' => ['index']];
$this->params['breadcrumbs'][] = $title;

$form = ActiveForm::begin([
    'layout' => 'horizontal',
    'options' => ['enctype' => 'multipart/form-data'],
    'fieldConfig' => ['horizontalCssClasses' => ['label' => '', 'wrapper' => '', 'offset' => '', 'hint' => '']],
]);
?>
<section class="box">
    <div class="box-body">
        <?php if ($isImage): ?>
            <?php if (!$model->isEmptyOrSample()): ?>
                <img class="profile-image" src="/common/dokumen/<?= rawurlencode($model->isi_konfig) ?>" alt="<?= Html::encode($title) ?> saat ini">
            <?php endif; ?>
            <?= $form->field($model, 'isi_konfig')->widget(FileInput::class, [
                'pluginOptions' => ['allowedFileExtensions' => ['jpg', 'jpeg', 'png'], 'showUpload' => false, 'showPreview' => false],
            ])->label($model->isEmptyOrSample() ? 'Gambar' : 'Ganti gambar')->hint('JPG atau PNG, paling besar 10 MB.') ?>
        <?php else: ?>
            <?= $form->field($model, 'isi_konfig')->widget(Summernote::class)->label('Isi halaman')->hint('Bila dikosongkan, halaman ini tidak tampil di menu portal.') ?>
        <?php endif; ?>
    </div>
</section>
<div class="form-actions">
    <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
    <?= Html::a('Batal', ['index'], ['class' => 'btn btn-default']) ?>
</div>
<?php ActiveForm::end(); ?>
