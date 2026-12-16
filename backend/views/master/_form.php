<?php

use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model yii\db\ActiveRecord */

['title' => $title, 'one' => $one, 'name' => $name, 'fields' => $fields] = $this->context->master();
$this->title = ($model->isNewRecord ? 'Tambah ' : 'Ubah ') . $one;
$this->params['breadcrumbs'][] = ['label' => $title, 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->isNewRecord ? 'Tambah' : 'Ubah';

$states = ['Publish' => 'Terbit', 'Tidak Publish' => 'Tidak terbit'];
if (in_array('status', $fields, true) && !isset($states[$model->status]) && !$model->hasErrors('status')) {
    $model->status = 'Publish'; // old rows hold "", "-" or "1"
}
?>
<?php $form = ActiveForm::begin() ?>
<section class="box form-narrow">
    <div class="box-body">
        <?php foreach ($fields as $i => $attribute): ?>
            <?php
            $field = $form->field($model, $attribute);
            echo match ($attribute) {
                'status' => $field->dropDownList($states),
                'parent_id' => $field->dropDownList(
                    [0 => 'Kelompok utama'] + $model::find()->select(['name', 'id'])->where(['parent_id' => 0])->indexBy('id')->column()
                        + ($model->parent_id ? $model::find()->select(['name', 'id'])->where(['id' => $model->parent_id])->indexBy('id')->column() : []),
                    ['prompt' => 'Pilih kelompok']
                )->label('Kelompok'),
                'second_id' => $field->textInput(['maxlength' => true])->label('Kode urut')->hint('Nomor kelompok, titik dua, lalu nomor jenis. Contoh: 1:150.'),
                'singkatan' => $field->textInput(['maxlength' => true])->hint('Dipakai pada alamat halaman dan feed JDIHN. Contoh: PERDA.'),
                default => $field->textInput(['maxlength' => true, 'autofocus' => $i === 0]),
            };
            ?>
        <?php endforeach; ?>
    </div>
    <div class="box-footer">
        <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Batal', ['index'], ['class' => 'btn btn-default']) ?>
    </div>
</section>
<?php ActiveForm::end() ?>
