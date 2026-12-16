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
$this->params['ownHeading'] = true; // the greeting
$hour = (int) date('G');
$greeting = match (true) {
    $hour < 11 => 'Selamat pagi',
    $hour < 15 => 'Selamat siang',
    $hour < 19 => 'Selamat sore',
    default => 'Selamat malam',
};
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
$waiting = 0;
if (Helper::checkRoute('/verifikasi/index')) {
    $waiting = array_sum($totals) - array_sum($published);
    $tasks[] = ['Dokumen menunggu verifikasi', $waiting, ['/verifikasi/index']];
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
<section class="welcome">
    <div>
        <h1><?= $greeting ?>, <?= Html::encode(Yii::$app->user->identity->username) ?></h1>
        <p><?= Yii::$app->formatter->asDate(time(), 'EEEE, d MMMM y') ?>. <?= $tasks ? $number(array_sum(array_column($tasks, 1))) . ' hal perlu ditangani.' : 'Semua dokumen sudah terbit dan lengkap.' ?></p>
    </div>
    <div class="welcome-actions">
        <?php if ($waiting): ?><?= Html::a('Periksa ' . $number($waiting) . ' dokumen', ['/verifikasi/index'], ['class' => 'btn btn-gold']) ?><?php endif; ?>
        <a class="btn btn-ghost" href="/" target="_blank"><i class="fa fa-external-link" aria-hidden="true"></i> Buka portal</a>
    </div>
</section>

<div class="stat-grid">
    <?php foreach ($cards as $route => [$label, $type, $icon]): ?>
        <?php [$all, $live] = [(int) ($totals[$type] ?? 0), (int) ($published[$type] ?? 0)]; ?>
        <div class="stat-card stat-card--<?= $route ?>">
            <span class="stat-icon"><i class="fa <?= $icon ?>" aria-hidden="true"></i></span>
            <span class="stat-label"><?= $label ?></span>
            <a class="stat-value" href="<?= Url::to(["/$route/index"]) ?>"><?= $number($all) ?></a>
            <progress class="stat-bar" max="<?= max($all, 1) ?>" value="<?= $live ?>" aria-label="<?= $label ?> yang terbit"></progress>
            <span class="stat-note"><?= $number($live) ?> terbit di portal</span>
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
