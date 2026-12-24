<?php

use backend\models\FrontendConfig;
use frontend\components\Tentang;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $content string */
/* @var $lead string|null */

// The frame of every "Tentang JDIH" page: title, the list of pages, the content, who runs the portal, the next page.
$route = '/' . Yii::$app->controller->route;
$grup = [
    Yii::t('app', 'Profil JDIH') => array_values(Tentang::halaman()),
    Yii::t('app', 'Layanan') => [
        [Yii::t('app', 'Hubungi Kami'), '/site/kontak'],
        [Yii::t('app', 'Survei Kepuasan'), '/site/survey'],
        [Yii::t('app', 'Aksesibilitas'), '/site/aksesibilitas'],
    ],
];
$semua = array_merge(...array_values($grup));
$posisi = array_search($route, array_column($semua, 1), true);
$lanjut = $posisi === false ? null : $semua[$posisi + 1] ?? null;
$unit = FrontendConfig::text(FrontendConfig::UNIT);
$this->registerMetaTag(['name' => 'description', 'content' => $lead ?? $this->title], 'description');
?>
<div class="container page">
    <?= $this->render('/layouts/_page-header', ['title' => $this->title, 'lead' => $lead ?? null]) ?>
    <div class="tentang">
        <nav class="tentang__nav" aria-label="<?= Yii::t('app', 'Halaman Tentang JDIH') ?>">
            <?php foreach (array_filter($grup) as $nama => $halaman): ?>
                <p id="tentang-<?= $n = isset($n) ? $n + 1 : 1 ?>"><?= $nama ?></p>
                <ul aria-labelledby="tentang-<?= $n ?>">
                    <?php foreach ($halaman as [$label, $tujuan]): ?>
                        <li><?= Html::a($label, [$tujuan], ['aria-current' => $tujuan === $route ? 'page' : null]) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </nav>
        <div class="tentang__isi">
            <?= $content ?>
            <?php if ($lanjut !== null): ?>
                <a class="tentang__lanjut" href="<?= \yii\helpers\Url::to([$lanjut[1]]) ?>">
                    <span><small><?= Yii::t('app', 'Berikutnya') ?></small> <?= $lanjut[0] ?></span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php if ($unit !== '' && $route !== '/site/kontak'): ?>
            <section class="tentang__unit" aria-labelledby="tentang-unit">
                <h2 id="tentang-unit"><?= Yii::t('app', 'Dikelola oleh') ?></h2>
                <p><?= Html::encode($unit) ?></p>
                <?= Html::a(Yii::t('app', 'Hubungi Kami'), ['/site/kontak'], ['class' => 'btn']) ?>
            </section>
        <?php endif; ?>
    </div>
</div>
