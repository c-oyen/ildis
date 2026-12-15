<?php

use backend\components\KelengkapanReport;
use backend\models\DokumenJdih;
use common\components\JdihnFeed;
use mdm\admin\components\Helper;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $report KelengkapanReport */

$this->title = 'Dashboard';
$number = [Yii::$app->formatter, 'asInteger'];

$cards = [
    'peraturan' => ['Peraturan', DokumenJdih::TYPE_PERATURAN, 'fa-gavel'],
    'monografi' => ['Monografi', DokumenJdih::TYPE_MONOGRAFI, 'fa-book'],
    'artikel' => ['Artikel', DokumenJdih::TYPE_ARTIKEL, 'fa-file-text-o'],
    'putusan' => ['Putusan', DokumenJdih::TYPE_PUTUSAN, 'fa-balance-scale'],
];
$totals = DokumenJdih::find()->select(['COUNT(*)', 'tipe_dokumen'])->groupBy('tipe_dokumen')->indexBy('tipe_dokumen')->column();
$published = $report->typeCounts();

// Only what this user can act on
$tasks = [];
if (Helper::checkRoute('/verifikasi/index')) {
    $tasks[] = ['Dokumen menunggu verifikasi', array_sum($totals) - array_sum($published), ['/verifikasi/index']];
}
if (Helper::checkRoute('/laporan/koleksi')) {
    foreach ($report->issueCounts() as $issue => $count) {
        $tasks[] = [KelengkapanReport::ISSUES[$issue], $count, ['/laporan/koleksi', 'masalah' => $issue]];
    }
}
$tasks = array_filter($tasks, static fn ($task) => $task[1] > 0);

$types = array_keys(array_filter(KelengkapanReport::ROUTES, static fn ($route) => Helper::checkRoute("/$route/view")));
$recent = DokumenJdih::find()->where(['tipe_dokumen' => $types])->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])->limit(6)->all();
?>
<div class="stat-grid">
    <?php foreach ($cards as $route => [$label, $type, $icon]): ?>
        <div class="stat-card">
            <span class="stat-label"><?= $label ?> <i class="fa <?= $icon ?>" aria-hidden="true"></i></span>
            <a class="stat-value" href="<?= Url::to(["/$route/index"]) ?>"><?= $number($totals[$type] ?? 0) ?></a>
            <span class="stat-note"><?= $number($published[$type] ?? 0) ?> terbit di portal</span>
            <?php if (Helper::checkRoute("/$route/create")): ?>
                <?= Html::a('<i class="fa fa-plus" aria-hidden="true"></i> Tambah ' . mb_strtolower($label), ["/$route/create"], ['class' => 'stat-add']) ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<div class="dash-split">
    <section class="box">
        <div class="box-header with-border"><h2 class="box-title">Perlu ditangani</h2></div>
        <?php if ($tasks): ?>
            <ul class="task-list">
                <?php foreach ($tasks as [$label, $count, $url]): ?>
                    <li><a href="<?= Html::encode(Url::to($url)) ?>"><span><?= Html::encode($label) ?></span> <strong><?= $number($count) ?></strong></a></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="box-body text-muted">Tidak ada. Semua dokumen sudah terbit dan lengkap.</div>
        <?php endif; ?>
    </section>
    <section class="box">
        <div class="box-header with-border"><h2 class="box-title">Terakhir diubah</h2></div>
        <?= $this->render('/document/_rows', ['documents' => $recent]) ?>
    </section>
</div>

<?= $this->render('/laporan/_feed', ['feed' => JdihnFeed::status()]) ?>
