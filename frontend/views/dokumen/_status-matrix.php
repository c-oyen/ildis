<?php

use frontend\models\DataStatus;
use frontend\models\Dokumen;
use frontend\models\HasilUjiMateri;
use frontend\models\PeraturanTerkait;
use frontend\components\SebutanPeraturan;
use frontend\components\Terjemahan;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model Dokumen */

$relations = DataStatus::find()
    ->where(['id_dokumen' => $model->id])
    ->andWhere(['status_peraturan' => ['mencabut', 'dicabut', 'mengubah', 'diubah']])
    ->orderBy(['urutan' => SORT_ASC, 'id' => SORT_ASC])
    ->all();
$related = PeraturanTerkait::find()->where(['id_dokumen' => $model->id])->all();
$reviews = HasilUjiMateri::find()->where(['id_dokumen' => $model->id])->all();

// Drafts are left out here, so their titles do not leak
$ids = array_merge(array_column($relations, 'id_dokumen_target'), array_column($related, 'peraturan_terkait'));
$documents = Dokumen::find()->where(['id' => array_filter($ids), 'is_publish' => 1])->indexBy('id')->all();

$groups = [
    'dicabut' => [Yii::t('app', 'Dicabut dengan'), []],
    'mencabut' => [Yii::t('app', 'Mencabut'), []],
    'diubah' => [Yii::t('app', 'Diubah dengan'), []],
    'mengubah' => [Yii::t('app', 'Mengubah'), []],
    'terkait' => [Yii::t('app', 'Peraturan terkait'), []],
    'uji' => [Yii::t('app', 'Hasil uji materi'), []],
];
// What the legal term means for the reader
$arti = [
    'dicabut' => Yii::t('app', 'Peraturan ini tidak berlaku lagi karena digantikan atau dihapus oleh:'),
    'mencabut' => Yii::t('app', 'Peraturan berikut tidak berlaku lagi karena peraturan ini:'),
    'diubah' => Yii::t('app', 'Sebagian isi peraturan ini diganti. Baca bersama:'),
    'mengubah' => Yii::t('app', 'Peraturan ini mengganti sebagian isi:'),
];
$link = static fn (Dokumen $d) => Html::a(Terjemahan::sebaris($d->judul), ['/dokumen/view', 'id' => $d->id]);

foreach ($relations as $row) {
    $document = $documents[$row->id_dokumen_target] ?? null;
    $note = trim((string) $row->catatan_status_peraturan);
    if ($document === null && $note === '') {
        continue;
    }
    if ($document === null && str_starts_with(mb_strtolower($note), 'dan dinyatakan')) {
        continue; // half a sentence from the old site, not a revocation (listed by php yii kualitas)
    }
    $jenis = strtolower($row->status_peraturan);
    $groups[$jenis][1][] = ($document ? $link($document) : '')
        . ($note !== '' ? Html::tag($document ? 'small' : 'span', $document ? Html::encode($note) : SebutanPeraturan::tautkan($note, $model, str_starts_with($jenis, 'di'))) : '');
}
foreach ($related as $row) {
    if (isset($documents[$row->peraturan_terkait])) {
        $groups['terkait'][1][] = $link($documents[$row->peraturan_terkait]);
    }
}
foreach ($reviews as $row) {
    $groups['uji'][1][] = Html::tag('span', Html::encode($row->hasil_uji_materi))
        . Html::tag('small', Html::encode(trim($row->status_hasum . ' ' . $row->catatan_hasum)));
}
$groups = array_filter($groups, static fn ($group) => $group[1] !== []);
?>
<section class="card">
    <h2><?= Yii::t('app', 'Status dan hubungan peraturan') ?></h2>
    <?php if ($groups === []): ?>
        <p class="empty"><?= Yii::t('app', 'Belum ada catatan perubahan, pencabutan, atau uji materi.') ?></p>
    <?php else: ?>
        <dl class="relations">
            <?php foreach ($groups as $key => [$label, $items]): ?>
                <div class="relations--<?= $key ?>">
                    <dt><?= $label ?></dt>
                    <dd><?php if (isset($arti[$key])): ?><p class="muted"><?= $arti[$key] ?></p><?php endif; ?><ul><?php foreach ($items as $item): ?><li><?= $item ?></li><?php endforeach; ?></ul></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    <?php endif; ?>
</section>
