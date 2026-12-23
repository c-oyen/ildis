<?php

use common\models\Infografis;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var Infografis $model
 * @var array<int, string> $peraturan
 */

$this->title = $model->isNewRecord ? 'Unggah infografis' : 'Ubah infografis';
$this->params['breadcrumbs'][] = ['label' => 'Infografis', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$error = static fn (string $attribute) => $model->hasErrors($attribute) ? Html::tag('p', Html::encode($model->getFirstError($attribute)), ['class' => 'help-block help-block-error']) : '';
?>
<div class="box infografis-form">
    <?= Html::beginForm('', 'post', ['enctype' => 'multipart/form-data']) ?>
    <div class="box-body">
        <?php if ($model->gambar): ?>
            <p><?= Html::img('/common/dokumen/' . rawurlencode($model->gambar), ['alt' => $model->judul, 'class' => 'infografis-preview']) ?></p>
        <?php endif; ?>
        <div class="form-group<?= $model->hasErrors('gambar') ? ' has-error' : '' ?>">
            <label for="inf-gambar"><?= $model->gambar ? 'Ganti gambar (opsional)' : 'Gambar' ?></label>
            <input type="file" id="inf-gambar" name="gambar" accept=".png,.jpg,.jpeg,.webp" class="form-control" <?= $model->gambar ? '' : 'required' ?>>
            <p class="help-block">PNG, JPG, atau WebP. Ukuran yang disarankan 1080 × 1350 piksel (potret, cocok untuk media sosial).</p>
            <?= $error('gambar') ?>
        </div>
        <div class="form-group<?= $model->hasErrors('judul') ? ' has-error' : '' ?>">
            <?= Html::activeLabel($model, 'judul', ['for' => 'inf-judul']) ?>
            <?= Html::activeTextInput($model, 'judul', ['id' => 'inf-judul', 'class' => 'form-control', 'maxlength' => 255, 'required' => true]) ?>
            <?= $error('judul') ?>
        </div>
        <div class="form-group<?= $model->hasErrors('teks') ? ' has-error' : '' ?>">
            <?= Html::activeLabel($model, 'teks', ['for' => 'inf-teks']) ?>
            <?= Html::activeTextarea($model, 'teks', ['id' => 'inf-teks', 'class' => 'form-control', 'rows' => 6, 'maxlength' => 5000, 'required' => true]) ?>
            <p class="help-block">Tuliskan isi gambar dalam kalimat, agar pengunjung tunanetra dapat mengetahuinya lewat pembaca layar.</p>
            <?= $error('teks') ?>
        </div>
        <div class="form-group">
            <label for="inf-dokumen">Peraturan yang dijelaskan (opsional)</label>
            <?= Html::dropDownList('Infografis[id_dokumen]', $model->id_dokumen, $peraturan, ['id' => 'inf-dokumen', 'class' => 'form-control', 'prompt' => 'Bukan tentang satu peraturan']) ?>
            <p class="help-block">Bila dipilih, infografis yang terbit dicatat sebagai diseminasi peraturan itu.</p>
        </div>
        <div class="form-group<?= $model->hasErrors('tanggal') ? ' has-error' : '' ?>">
            <?= Html::activeLabel($model, 'tanggal', ['for' => 'inf-tanggal']) ?>
            <?= Html::activeInput('date', $model, 'tanggal', ['id' => 'inf-tanggal', 'class' => 'form-control', 'required' => true]) ?>
            <?= $error('tanggal') ?>
        </div>
    </div>
    <div class="box-footer">
        <button type="submit" class="btn btn-primary">Simpan</button>
        <?= Html::a('Batal', ['index'], ['class' => 'btn btn-default']) ?>
    </div>
    <?= Html::endForm() ?>
</div>
