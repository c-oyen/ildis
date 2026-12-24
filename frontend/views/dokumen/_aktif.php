<?php

use frontend\components\Taksonomi;
use yii\helpers\Html;

/**
 * What the search box was read as, and one tag per active filter that removes it.
 *
 * @var frontend\models\DokumenSearch $model
 * @var array<string, string> $aktif
 * @var array $halaman address of the list without filters
 */

$nama = [
    'judul' => Yii::t('app', 'Kata kunci'),
    'subyek' => Yii::t('app', 'Subjek'),
    'pemrakarsa' => Yii::t('app', 'Pemrakarsa / TEU Badan'),
    'tipe_dokumen' => Yii::t('app', 'Tipe dokumen'),
    'jenis_peraturan' => Yii::t('app', 'Jenis dokumen'),
    'status' => Yii::t('app', 'Keberlakuan'),
    'status_terakhir' => Yii::t('app', 'Perubahan status'),
    'bidang_hukum' => Yii::t('app', 'Bidang hukum'),
    'urusan_pemerintahan' => Yii::t('app', 'Urusan pemerintahan'),
    'nomor_peraturan' => Yii::t('app', 'Nomor'),
    'tahun_terbit' => Yii::t('app', 'Tahun'),
    'tahun_dari' => Yii::t('app', 'Dari tahun'),
    'tahun_sampai' => Yii::t('app', 'Sampai tahun'),
    'singkatan_jenis' => Yii::t('app', 'Jenis dokumen'),
    'bentuk_peraturan' => Yii::t('app', 'Jenis dokumen'),
];
$pintar = $model->pintar;
$dibaca = $pintar === null ? [] : array_filter([
    $pintar['jenis'] === null ? '' : Taksonomi::nama($pintar['jenis']),
    $pintar['nomor'] === null ? '' : Yii::t('app', 'Nomor') . ' ' . $pintar['nomor'],
    $pintar['tahun'] === null ? '' : Yii::t('app', 'Tahun') . ' ' . $pintar['tahun'],
]);
$hapus = array_map(static fn ($kunci) => $halaman + ['DokumenSearch' => array_diff_key($aktif, [$kunci => 0])], array_combine(array_keys($aktif), array_keys($aktif)));
?>
<?php if ($model->mendekati): ?>
    <p class="muted"><?= Yii::t('app', 'Tidak ada yang cocok persis. Ini hasil yang paling dekat.') ?></p>
<?php elseif ($dibaca): ?>
    <p class="muted"><?= Yii::t('app', 'Dibaca sebagai:') ?> <strong><?= Html::encode(implode(' · ', $dibaca)) ?></strong></p>
<?php endif; ?>
<?php if ($model->diIsi): ?>
    <p class="muted cakupan-info"><i class="bi bi-info-circle" aria-hidden="true"></i> <span><?= Yii::t('app', 'Kutipan dibaca mesin dan bisa salah baca. Acuannya tetap PDF.') ?></span></p>
<?php elseif (isset($aktif['isi'])): ?>
    <p class="muted cakupan-info"><i class="bi bi-info-circle" aria-hidden="true"></i> <span><?= Yii::t('app', 'Kata ini tidak ditemukan di isi peraturan.') ?></span></p>
<?php elseif (isset($aktif['judul']) && $model->bisaIsi): ?>
    <div class="cakupan-ajakan">
        <p><?= Yii::t('app', 'Belum menemukan yang dicari?') ?></p>
        <?= Html::a('<i class="bi bi-file-earmark-text" aria-hidden="true"></i> ' . Yii::t('app', 'Cari juga di isi peraturan'), $halaman + ['DokumenSearch' => $aktif + ['isi' => 1]], ['data-saring' => true, 'rel' => 'nofollow', 'class' => 'btn btn--small']) ?>
    </div>
<?php endif; ?>
<ul class="tags tags--aktif" aria-label="<?= Yii::t('app', 'Filter aktif') ?>">
    <?php foreach ($aktif as $kunci => $nilai): ?>
        <?php $teks = $kunci === 'isi' ? Yii::t('app', 'Termasuk isi peraturan') : $nama[$kunci] . ': ' . $model->namaPilihan($kunci, $nilai); ?>
        <li><?= Html::a(
            Html::encode($teks) . ' <i class="bi bi-x-lg" aria-hidden="true"></i>',
            $hapus[$kunci],
            ['data-saring' => true, 'rel' => 'nofollow', 'aria-label' => Yii::t('app', 'Hapus filter') . ' ' . $teks]
        ) ?></li>
    <?php endforeach; ?>
    <?php if (count($aktif) > 1): ?>
        <li><?= Html::a(Yii::t('app', 'Hapus semua filter'), $halaman, ['data-saring' => true, 'class' => 'tags__semua']) ?></li>
    <?php endif; ?>
</ul>
