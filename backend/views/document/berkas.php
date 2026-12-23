<?php

use backend\components\Berkas;
use kartik\widgets\FileInput;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/**
 * Adds files to a document (several at once), or edits one file.
 *
 * @var yii\web\View $this
 * @var backend\models\DataLampiran $model
 * @var backend\models\DokumenJdih $dokumen
 */

$adding = $model->isNewRecord;
$this->title = $adding ? 'Unggah berkas' : 'Ubah berkas';
$this->params['breadcrumbs'][] = ['label' => Yii::$app->controller->id === 'dokumen-pembentukan-puu' ? 'Pembentukan PUU' : ucfirst(Yii::$app->controller->id), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => mb_strimwidth(html_entity_decode((string) $dokumen->judul, ENT_QUOTES | ENT_HTML5), 0, 60, '...'), 'url' => ['view', 'id' => $dokumen->id]];
$this->params['breadcrumbs'][] = $this->title;
$hasFiles = !$adding || $model::find()->where(['id_dokumen' => $dokumen->id])->exists();

$form = ActiveForm::begin([
    'layout' => 'horizontal',
    'options' => ['enctype' => 'multipart/form-data'],
    'fieldConfig' => ['horizontalCssClasses' => ['label' => '', 'wrapper' => '', 'offset' => '', 'hint' => '']],
]);
?>
<?= $form->errorSummary($model) ?>

<section class="box">
    <div class="box-header with-border"><h2 class="box-title"><?= Html::encode($this->title) ?></h2></div>
    <div class="box-body">
        <?php if ($adding): ?>
            <?= $form->field($model, 'dokumen_lampiran[]')->widget(FileInput::class, Berkas::picker())->label('Berkas')
                ->hint('Boleh memilih beberapa berkas sekaligus (' . Berkas::batas() . '). '
                    . ($hasFiles ? 'Berkas ditambahkan setelah berkas yang sudah ada.' : 'PDF pertama dikirim ke JDIHN; bisa diganti nanti di tab Berkas.')) ?>
            <?= $form->field($model, 'judul_lampiran')->textInput(['maxlength' => true])->label('Judul berkas')
                ->hint('Kosongkan untuk memakai nama berkas. Bila memilih beberapa berkas, tiap berkas memakai namanya sendiri.') ?>
        <?php else: ?>
            <p class="doc-meta">Sekarang: <?= Html::encode($model->dokumen_lampiran) ?></p>
            <?= $form->field($model, 'dokumen_lampiran')->widget(FileInput::class, Berkas::picker(false))->label('Ganti dengan berkas lain')
                ->hint('Kosongkan bila berkas tidak diganti (' . Berkas::batas() . ').') ?>
            <?= $form->field($model, 'judul_lampiran')->textInput(['maxlength' => true])->label('Judul berkas') ?>
        <?php endif; ?>
        <?= $form->field($model, 'deskripsi_lampiran')->textInput(['maxlength' => true])->label('Keterangan')->hint('Contoh: Lampiran I, salinan bertanda tangan.') ?>
    </div>
</section>

<div class="form-actions">
    <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
    <?= Html::a('Batal', ['view', 'id' => $dokumen->id], ['class' => 'btn btn-default']) ?>
</div>
<?php ActiveForm::end(); ?>
