<?php

/* @var $this yii\web\View */
/* @var $stats array */

$this->title = Yii::t('app', 'Statistik');
$lead = Yii::t('app', 'Ringkasan dokumen hukum dan pengunjung.');
$this->registerMetaTag(['name' => 'description', 'content' => $lead], 'description');

$number = static fn ($n) => Yii::$app->formatter->asInteger((int) $n);
$types = [
    Yii::t('app', 'Peraturan') => $stats['byType']['peraturan'],
    Yii::t('app', 'Monografi Hukum') => $stats['byType']['monografi'],
    Yii::t('app', 'Artikel Hukum') => $stats['byType']['artikel'],
    Yii::t('app', 'Putusan') => $stats['byType']['putusan'],
];
$statuses = [];
foreach ($stats['peraturanByStatus'] as $status => $total) {
    $statuses[Yii::t('app', $status)] = $total;
}
$tiles = [
    ['bi-files', Yii::t('app', 'Dokumen Hukum'), $stats['totalDokumen']],
    ['bi-journal-text', Yii::t('app', 'Pembentukan PUU'), $stats['totalPuu']],
    ['bi-people', Yii::t('app', 'Pengunjung situs'), $stats['siteVisitors']],
    ['bi-eye', Yii::t('app', 'Pengunjung dokumen'), $stats['documentVisitors']],
];
?>
<div class="container page">
    <?= $this->render('/layouts/_page-header', ['title' => $this->title, 'lead' => $lead]) ?>
    <div class="tiles">
        <?php foreach ($tiles as [$icon, $label, $value]): ?>
            <div class="card tile">
                <span class="icon-box"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                <strong><?= $number($value) ?></strong>
                <span><?= $label ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="columns">
        <section class="card"><h2><?= Yii::t('app', 'Dokumen menurut tipe') ?></h2><?= $this->render('/layouts/_bars', ['rows' => $types]) ?></section>
        <section class="card"><h2><?= Yii::t('app', 'Keberlakuan peraturan') ?></h2><?= $this->render('/layouts/_bars', ['rows' => $statuses]) ?></section>
    </div>
    <section class="card"><h2><?= Yii::t('app', 'Peraturan menurut jenis') ?></h2><?= $this->render('/layouts/_bars', ['rows' => $stats['peraturanByJenis']]) ?></section>
</div>
