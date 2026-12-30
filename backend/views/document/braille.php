<?php

use backend\components\Berkas;
use kartik\widgets\FileInput;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/**
 * Single-button upload page for staff-prepared Braille PDF or verified .brf.
 *
 * @var yii\web\View $this
 * @var backend\models\DokumenJdih $dokumen
 * @var string|null $galat
 */

$this->title = 'Unggah berkas Braille';
$this->params['breadcrumbs'][] = ['label' => Yii::$app->controller->id === 'dokumen-pembentukan-puu' ? 'Pembentukan PUU' : ucfirst(Yii::$app->controller->id), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => mb_strimwidth(html_entity_decode((string) $dokumen->judul, ENT_QUOTES | ENT_HTML5), 0, 60, '...'), 'url' => ['view', 'id' => $dokumen->id]];
$this->params['breadcrumbs'][] = $this->title;

$form = ActiveForm::begin([
    'layout' => 'horizontal',
    'options' => ['enctype' => 'multipart/form-data'],
    'fieldConfig' => ['horizontalCssClasses' => ['label' => '', 'wrapper' => '', 'offset' => '', 'hint' => '']],
]);
?>
<?php if ($galat !== null): ?>
    <div class="alert alert-danger" role="alert"><?= Html::encode($galat) ?></div>
<?php endif; ?>

<section class="box">
    <div class="box-header with-border"><h2 class="box-title"><?= Html::encode($this->title) ?></h2></div>
    <div class="box-body">
        <div class="form-group">
            <label class="control-label" for="berkas-braille">Berkas Braille (.pdf atau .brf)</label>
            <div>
                <?= FileInput::widget([
                    'name' => 'berkas_braille',
                    'options' => ['id' => 'berkas-braille', 'accept' => '.pdf,.brf'],
                    'pluginOptions' => [
                        'allowedFileExtensions' => ['pdf', 'brf'],
                        'showUpload' => false,
                        'showPreview' => false,
                        'browseLabel' => 'Pilih berkas…',
                        'removeLabel' => 'Hapus',
                    ],
                ]) ?>
                <p class="help-block">
                    Pilih <strong>PDF Braille</strong> (tampil sebagai unduhan tambahan di portal) atau <strong>berkas .brf terverifikasi</strong> (menggantikan .brf otomatis).
                    Batas unggah: <?= Html::encode(Berkas::batas()) ?>. Berkas Braille tidak dikirim ke JDIHN.
                </p>
            </div>
        </div>
    </div>
</section>

<div class="form-actions">
    <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
    <?= Html::a('Batal', ['view', 'id' => $dokumen->id], ['class' => 'btn btn-default']) ?>
</div>
<?php ActiveForm::end(); ?>
