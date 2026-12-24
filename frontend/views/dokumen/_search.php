<?php

use frontend\models\DokumenSearch;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model DokumenSearch */
/* @var $halaman array address of the list without filters */

$text = static function (string $name, string $label, string $placeholder, array $options = []) use ($model): string {
    $error = $model->getFirstError($name);
    if ($error && str_starts_with($name, 'tahun')) {
        $error = Yii::t('app', 'Tulis tahun dengan empat angka, misalnya 2016.');
    }
    $errorId = Html::getInputId($model, $name) . '-salah'; // site.js finds it by this name

    return Html::tag(
        'div',
        Html::activeLabel($model, $name, ['label' => $label])
        . Html::activeTextInput($model, $name, $options + ['placeholder' => $placeholder, 'aria-invalid' => $error ? 'true' : null, 'aria-describedby' => $error ? $errorId : null])
        . ($error ? Html::tag('p', Html::encode($error), ['class' => 'field__error', 'id' => $errorId]) : ''),
        ['class' => 'field']
    );
};
// Only choices with documents, each with their number under the other filters
$select = static function (string $name, string $label, array $options = []) use ($model): string {
    $values = [];
    foreach ($model->jumlahPer($name) as $value => $total) {
        $values[$value] = $model->namaPilihan($name, (string) $value) . ' (' . Yii::$app->formatter->asInteger($total) . ')';
    }

    return $values === [] ? '' : Html::tag(
        'div',
        Html::activeLabel($model, $name, ['label' => $label])
        . Html::activeDropDownList($model, $name, $values, $options + ['prompt' => Yii::t('app', 'Semua')]),
        ['class' => 'field']
    );
};
$year = ['inputmode' => 'numeric', 'maxlength' => 4];
?>
<?= Html::beginForm($halaman, 'get', [
    'role' => 'search', 'id' => 'cari-dokumen', 'autocomplete' => 'off',
    'data-hasil' => 'dokumen-hasil', 'data-ikut' => 'dokumen-jumlah', 'data-status' => 'dokumen-status',
]) ?>
    <?php foreach (['singkatan_jenis', 'bentuk_peraturan'] as $name): ?>
        <?php if ((string) $model->$name !== ''): ?><?= Html::activeHiddenInput($model, $name) ?><?php endif; ?>
    <?php endforeach; ?>
    <?= $text('judul', Yii::t('app', 'Judul atau kata kunci'), Yii::t('app', 'Contoh: perbup 38 2026')) ?>
    <?php if ($model->bisaIsi): ?>
        <fieldset class="field cakupan">
            <legend><?= Yii::t('app', 'Cari di') ?></legend>
            <div class="cakupan__pilihan">
                <?php foreach (['' => Yii::t('app', 'Judul saja'), '1' => Yii::t('app', 'Judul dan isi')] as $nilai => $label): ?>
                    <label><?= Html::radio(Html::getInputName($model, 'isi'), (string) $model->isi === (string) $nilai, [
                        'value' => $nilai, 'id' => "cari-isi-$nilai", 'aria-describedby' => $nilai === '' ? null : 'cari-isi-ket',
                    ]) ?><span><?= $label ?></span></label>
                <?php endforeach; ?>
            </div>
            <p class="muted" id="cari-isi-ket"><?= Yii::t('app', 'Teks PDF peraturan ikut dicari, kecuali Keputusan. Untuk frasa yang tepat, pakai tanda kutip: "retribusi pasar".') ?></p>
        </fieldset>
    <?php endif; ?>
    <?= $text('subyek', Yii::t('app', 'Subjek'), Yii::t('app', 'Contoh: retribusi daerah')) ?>
    <?= $text('pemrakarsa', Yii::t('app', 'Pemrakarsa / TEU Badan'), Yii::t('app', 'Contoh: Bagian Hukum'), Yii::$app->language === 'id' ? ['aria-describedby' => 'ket-teu'] : []) ?>
    <?php // "TEU Badan" is a library term; the other languages already say it in plain words ?>
    <?php if (Yii::$app->language === 'id'): ?><p class="muted field__ket" id="ket-teu">Lembaga yang mengusulkan atau menerbitkan dokumen.</p><?php endif; ?>

    <?= $model->tipeTetap ? '' : $select('tipe_dokumen', Yii::t('app', 'Tipe dokumen'), ['data-kosongkan' => Html::getInputId($model, 'jenis_peraturan')]) ?>
    <?= $select('jenis_peraturan', Yii::t('app', 'Jenis dokumen')) ?>
    <?= $select('status', Yii::t('app', 'Keberlakuan')) ?>
    <?= $select('status_terakhir', Yii::t('app', 'Perubahan status')) ?>
    <?= $select('bidang_hukum', Yii::t('app', 'Bidang hukum')) ?>
    <?= $select('urusan_pemerintahan', Yii::t('app', 'Urusan pemerintahan')) ?>

    <?= $text('nomor_peraturan', Yii::t('app', 'Nomor'), '') ?>
    <div class="field-row">
        <?= $text('tahun_dari', Yii::t('app', 'Dari tahun'), '2016', $year) ?>
        <?= $text('tahun_sampai', Yii::t('app', 'Sampai tahun'), date('Y'), $year) ?>
    </div>

    <p class="muted" data-auto-note hidden><?= Yii::t('app', 'Hasil langsung diperbarui saat pilihan diubah.') ?></p>
    <div class="actions">
        <button type="submit" class="btn btn--primary"><i class="bi bi-search" aria-hidden="true"></i> <?= Yii::t('app', 'Terapkan') ?></button>
        <?= Html::a(Yii::t('app', 'Hapus filter'), $halaman, ['class' => 'btn']) ?>
    </div>
<?= Html::endForm() ?>
