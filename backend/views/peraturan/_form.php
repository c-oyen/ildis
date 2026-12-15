<?php

use backend\models\Bahasa;
use backend\models\BidangHukum;
use backend\models\Daerah;
use backend\models\JenisPeraturan;
use backend\models\Peraturan;
use backend\models\UrusanPemerintahan;
use kartik\datecontrol\DateControl;
use kartik\widgets\FileInput;
use kartik\widgets\Select2;
use yii\bootstrap\ActiveForm;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model Peraturan */
/* @var $lampiran backend\models\DataLampiran|null only when a new regulation is added */

$lampiran = $lampiran ?? null;
$names = static fn (string $class, string $column = 'name') => ArrayHelper::map($class::find()->orderBy($column)->asArray()->all(), $column, $column);
$date = static fn (string $placeholder) => [
    'type' => 'date',
    'ajaxConversion' => true,
    'displayFormat' => 'php:d-F-Y',
    'saveFormat' => 'php:Y-m-d',
    'widgetOptions' => ['options' => ['placeholder' => $placeholder], 'pluginOptions' => ['autoclose' => true]],
];
$pdf = ['pluginOptions' => ['allowedFileExtensions' => ['pdf'], 'showUpload' => false, 'showPreview' => false]];

$form = ActiveForm::begin([
    'layout' => 'horizontal',
    'options' => ['enctype' => 'multipart/form-data'],
    'fieldConfig' => ['horizontalCssClasses' => ['label' => '', 'wrapper' => '', 'offset' => '', 'hint' => '']],
]);
?>
<?= $form->errorSummary(array_filter([$model, $lampiran])) ?>

<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Identitas</h2></div>
    <div class="box-body">
        <?= $form->field($model, 'judul')->textarea(['rows' => 3, 'placeholder' => 'Contoh: Peraturan Bupati Contoh Nomor 1 Tahun 2026 tentang ...'])->label('Judul lengkap') ?>
        <?= $form->field($model, 'jenis_peraturan')->dropDownList(
            ArrayHelper::map(JenisPeraturan::find()->where(['parent_id' => 1])->orderBy('name')->asArray()->all(), 'name', 'name'),
            ['prompt' => 'Pilih jenis peraturan']
        )->label('Jenis peraturan') ?>
        <?= $form->field($model, 'bentuk_peraturan')->dropDownList(
            $model->bentuk_peraturan ? [$model->bentuk_peraturan => $model->bentuk_peraturan] : [],
            ['prompt' => 'Pilih jenis peraturan dahulu']
        )->label('Bentuk peraturan') ?>
        <?= $form->field($model, 'nomor_peraturan')->textInput(['maxlength' => true])->label('Nomor') ?>
        <?= $form->field($model, 'tahun_terbit')->dropDownList(Peraturan::tahunList(), ['prompt' => 'Pilih tahun'])->label('Tahun') ?>
        <?= $form->field($model, 'status')->dropDownList(['Berlaku' => 'Berlaku', 'Tidak Berlaku' => 'Tidak berlaku'], ['prompt' => 'Pilih status'])
            ->label('Keberlakuan')->hint('Bila peraturan ini dicabut atau diubah, isi lewat tab Status di halaman detail.') ?>
    </div>
</section>

<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Penetapan dan pengundangan</h2></div>
    <div class="box-body">
        <?= $form->field($model, 'tanggal_penetapan')->widget(DateControl::class, $date('Pilih tanggal penetapan'))->label('Tanggal penetapan')->hint($model->isNewRecord ? 'Salin dari dokumen aslinya.' : 'Salin dari dokumen aslinya. Bila belum diketahui, biarkan kosong; jangan mengira-ngira.') ?>
        <?= $form->field($model, 'tanggal_pengundangan')->widget(DateControl::class, $date('Pilih tanggal pengundangan'))
            ->label('Tanggal pengundangan')->hint('Diperlukan JDIHN. Kosongkan untuk keputusan, yang memang tidak diundangkan.') ?>
        <?= $form->field($model, 'tempat_terbit')->widget(Select2::class, [
            'data' => $names(Daerah::class, 'nama'),
            'options' => ['placeholder' => 'Pilih tempat penetapan'],
            'pluginOptions' => ['allowClear' => true],
        ])->label('Tempat penetapan') ?>
        <?= $form->field($model, 'penandatanganan')->textInput(['maxlength' => true])->label('Penanda tangan') ?>
        <?= $form->field($model, 'pemrakarsa')->textInput(['maxlength' => true])->label('Pemrakarsa') ?>
        <?= $form->field($model, 'sumber')->textInput(['placeholder' => 'Contoh: BD Kabupaten Contoh Tahun 2026 Nomor 38'])->label('Sumber (lembaran atau berita daerah)') ?>
    </div>
</section>

<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Klasifikasi</h2></div>
    <div class="box-body">
        <?= $form->field($model, 'bidang_hukum')->dropDownList($names(BidangHukum::class), ['prompt' => 'Pilih bidang hukum'])
            ->label('Bidang hukum')->hint('Dipakai filter pencarian di portal dan JDIHN.') ?>
        <?= $form->field($model, 'urusan_pemerintahan')->dropDownList($names(UrusanPemerintahan::class), ['prompt' => 'Pilih urusan pemerintahan'])->label('Urusan pemerintahan') ?>
        <?= $form->field($model, 'bahasa')->dropDownList($names(Bahasa::class), ['prompt' => 'Pilih bahasa'])->label('Bahasa') ?>
    </div>
</section>

<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Berkas PDF</h2></div>
    <div class="box-body">
        <?php if ($lampiran): ?>
            <?= $form->field($lampiran, 'dokumen_lampiran')->widget(FileInput::class, $pdf)->label('Dokumen peraturan') ?>
            <?= $form->field($lampiran, 'judul_lampiran')->textInput(['maxlength' => true])->label('Judul berkas') ?>
        <?php endif; ?>
        <?= $form->field($model, 'abstrak')->widget(FileInput::class, $pdf)->label('Abstrak')
            ->hint($model->abstrak && is_string($model->abstrak) ? 'Sekarang: ' . Html::encode($model->abstrak) . '. Kosongkan bila tidak diganti.' : 'Ringkasan peraturan, diperlukan JDIHN.') ?>
    </div>
</section>

<div class="form-actions">
    <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
    <?= Html::a('Batal', $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-default']) ?>
</div>
<?php ActiveForm::end(); ?>
<?php
$url = Json::htmlEncode(Url::to(['/peraturan/jenis2']));
$this->registerJs(<<<JS
$('#peraturan-jenis_peraturan').on('change', function () {
    $.get($url, { id: this.value }, function (options) { $('#peraturan-bentuk_peraturan').html(options); });
});
JS);
