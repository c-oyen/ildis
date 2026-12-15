<?php

use mdm\admin\components\Helper;
use yii\helpers\Html;

/* @var $feed array see common\components\JdihnFeed::status() */

$missing = $feed['published'] - $feed['exported'];
// The cron job runs every hour, so two missed runs mean it stopped
$late = $feed['generatedAt'] === null || $feed['generatedAt'] < time() - 7200;
[$class, $state] = match (true) {
    $feed['generatedAt'] === null => ['label-danger', 'Belum dibuat'],
    $late => ['label-danger', 'Terlambat, periksa cron'],
    $missing !== 0 => ['label-warning', 'Menunggu pembaruan'],
    default => ['label-success', 'Terkini'],
};
?>
<section class="box feed-status">
    <div class="box-header with-border">
        <h2 class="box-title">Feed JDIHN</h2>
        <span class="label <?= $class ?>"><?= $state ?></span>
    </div>
    <div class="box-body">
        <dl>
            <div><dt>Terkirim di feed</dt><dd><?= Yii::$app->formatter->asInteger($feed['exported']) ?></dd></div>
            <div><dt>Dokumen terpublikasi</dt><dd><?= Yii::$app->formatter->asInteger($feed['published']) ?></dd></div>
            <div><dt>Terakhir dibuat</dt><dd><?= $feed['generatedAt'] ? date('d-m-Y H:i', $feed['generatedAt']) : '-' ?></dd></div>
        </dl>
        <div class="feed-status-actions">
            <?php if (Helper::checkRoute('/laporan/generate-feed')): ?>
                <?= Html::a('Perbarui feed', ['/laporan/generate-feed'], ['class' => 'btn btn-primary', 'data-method' => 'post']) ?>
            <?php endif; ?>
            <?= Html::a('Buka document.json', rtrim((string) getenv('PUBLIC_DOMAIN'), '/') . '/feed/document.json', ['class' => 'btn btn-default', 'target' => '_blank', 'rel' => 'noopener']) ?>
        </div>
    </div>
</section>
