<?php

use frontend\models\DokumenHukum;
use frontend\models\DokumenSearch;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model DokumenSearch */

$text = static function (string $name, string $label, string $placeholder, array $options = []) use ($model): string {
    $error = $model->getFirstError($name);

    return Html::tag(
        'div',
        Html::activeLabel($model, $name, ['label' => $label])
        . Html::activeTextInput($model, $name, $options + ['placeholder' => $placeholder, 'aria-invalid' => $error ? 'true' : null])
        . ($error ? Html::tag('p', Html::encode($error), ['class' => 'field__error']) : ''),
        ['class' => 'field']
    );
};
$select = static function (string $name, string $label, array $values, string $prompt, array $options = []) use ($model): string {
    return Html::tag(
        'div',
        Html::activeLabel($model, $name, ['label' => $label])
        . Html::activeDropDownList($model, $name, $values, $options + ['prompt' => $prompt]),
        ['class' => 'field']
    );
};
$all = Yii::t('app', 'Semua');
$year = ['inputmode' => 'numeric', 'maxlength' => 4];
$types = static fn ($parent) => DokumenHukum::find()->where(['parent_id' => $parent])->asArray()->all();
?>
<?= Html::beginForm(['/dokumen/index'], 'get', ['role' => 'search']) ?>
    <?= $text('judul', Yii::t('app', 'Judul'), Yii::t('app', 'Judul atau kata kunci')) ?>
    <?= $text('subyek', Yii::t('app', 'Subjek'), Yii::t('app', 'Contoh: retribusi daerah')) ?>
    <?= $text('pemrakarsa', Yii::t('app', 'Pemrakarsa / TEU Badan'), Yii::t('app', 'Contoh: Bagian Hukum')) ?>

    <?= $select('tipe_dokumen', Yii::t('app', 'Tipe dokumen'), ArrayHelper::map($types(0), 'id', 'name'), $all, ['data-jenis-url' => Url::to(['/dokumen/jenis'])]) ?>
    <?= $select('jenis_peraturan', Yii::t('app', 'Jenis dokumen'), ArrayHelper::map($types($model->tipe_dokumen), 'name', 'name'), $all) ?>
    <?= $select('status', Yii::t('app', 'Keberlakuan'), ['Berlaku' => Yii::t('app', 'Berlaku'), 'Tidak Berlaku' => Yii::t('app', 'Tidak Berlaku')], $all) ?>
    <?php foreach ([
        'status_terakhir' => Yii::t('app', 'Perubahan status'),
        'bidang_hukum' => Yii::t('app', 'Bidang hukum'),
        'urusan_pemerintahan' => Yii::t('app', 'Urusan pemerintahan'),
    ] as $column => $label): ?>
        <?php if ($values = DokumenSearch::usedValues($column)): ?>
            <?= $select($column, $label, $values, $all) ?>
        <?php endif; ?>
    <?php endforeach; ?>

    <?= $text('nomor_peraturan', Yii::t('app', 'Nomor'), '') ?>
    <div class="field-row">
        <?= $text('tahun_dari', Yii::t('app', 'Dari tahun'), '2016', $year) ?>
        <?= $text('tahun_sampai', Yii::t('app', 'Sampai tahun'), date('Y'), $year) ?>
    </div>

    <div class="actions">
        <button type="submit" class="btn btn--primary"><i class="bi bi-search" aria-hidden="true"></i> <?= Yii::t('app', 'Terapkan') ?></button>
        <?= Html::a(Yii::t('app', 'Hapus filter'), ['/dokumen/index'], ['class' => 'btn']) ?>
    </div>
<?= Html::endForm() ?>
