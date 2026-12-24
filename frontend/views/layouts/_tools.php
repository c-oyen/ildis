<?php

use frontend\components\Language;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */

$language = Yii::$app->language;
$isError = Yii::$app->errorHandler->exception !== null; // an error page has no address of its own
$short = ['id' => 'ID', 'en' => 'EN', 'zh-CN' => '中文'];
$settings = [
    'a11y-large' => ['bi-type', Yii::t('app', 'Perbesar teks')],
    'a11y-contrast' => ['bi-circle-half', Yii::t('app', 'Kontras tinggi')],
    'a11y-grayscale' => ['bi-palette', Yii::t('app', 'Mode abu-abu')],
    'a11y-links' => ['bi-link-45deg', Yii::t('app', 'Sorot tautan')],
    'a11y-readable' => ['bi-fonts', Yii::t('app', 'Huruf mudah dibaca')],
    'a11y-focus' => ['bi-bullseye', Yii::t('app', 'Sorot fokus keyboard')],
    'a11y-still' => ['bi-pause-circle', Yii::t('app', 'Hentikan animasi')],
    'a11y-cursor' => ['bi-cursor', Yii::t('app', 'Kursor besar')],
];
?>
<div class="tools">
    <?php // Opens the quick search; without JavaScript it is a link to the full search ?>
    <a class="tool tool--cari" href="<?= Url::to(['/dokumen/index']) ?>" data-cari-buka aria-keyshortcuts="Control+K Meta+K" title="<?= Yii::t('app', 'Cari dokumen') ?> (Ctrl+K)">
        <i class="bi bi-search" aria-hidden="true"></i><span class="tool__teks"><?= Yii::t('app', 'Cari') ?></span> <kbd aria-hidden="true">Ctrl K</kbd>
    </a>
    <div class="dropdown bahasa">
        <?php // The visible code is part of the name (WCAG 2.5.3), so voice control finds the button by what it shows ?>
        <button type="button" class="tool" data-toggle-menu aria-expanded="false" aria-controls="menu-lang">
            <i class="bi bi-translate" aria-hidden="true"></i>
            <span class="visually-hidden"><?= Yii::t('app', 'Pilih bahasa') ?>:</span> <span><?= $short[$language] ?? 'ID' ?></span>
        </button>
        <ul class="menu menu--end" id="menu-lang">
            <?php foreach (Language::ALL as $code => $name): ?>
                <li><?= Html::a($name, $isError ? ['/site/index', 'lang' => $code] : Url::current(['lang' => $code]), [
                    'lang' => $code,
                    'hreflang' => $code,
                    'aria-current' => $code === $language ? 'true' : null,
                ]) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="dropdown tema">
        <button type="button" class="tool" data-toggle-menu aria-expanded="false" aria-controls="menu-tema"
                aria-label="<?= Yii::t('app', 'Tema tampilan') ?>">
            <i class="bi bi-sun" aria-hidden="true"></i><i class="bi bi-moon-stars" aria-hidden="true"></i>
        </button>
        <ul class="menu menu--end" id="menu-tema">
            <?php foreach ([
                'terang' => ['bi-brightness-high', Yii::t('app', 'Terang')],
                'gelap' => ['bi-moon', Yii::t('app', 'Gelap')],
                'sistem' => ['bi-display', Yii::t('app', 'Ikuti perangkat')],
            ] as $tema => [$icon, $label]): ?>
                <li>
                    <button type="button" data-tema="<?= $tema ?>" aria-pressed="false">
                        <i class="bi <?= $icon ?>" aria-hidden="true"></i> <?= $label ?>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="dropdown">
        <button type="button" class="tool" data-toggle-menu aria-expanded="false" aria-controls="menu-a11y"
                aria-label="<?= Yii::t('app', 'Aksesibilitas') ?>">
            <i class="bi bi-universal-access" aria-hidden="true"></i>
        </button>
        <ul class="menu menu--end" id="menu-a11y">
            <?php foreach ($settings as $class => [$icon, $label]): ?>
                <li>
                    <button type="button" data-a11y="<?= $class ?>" aria-pressed="false">
                        <i class="bi <?= $icon ?>" aria-hidden="true"></i> <?= $label ?>
                    </button>
                </li>
            <?php endforeach; ?>
            <li data-speech hidden>
                <button type="button" data-read-aloud aria-pressed="false">
                    <i class="bi bi-volume-up" aria-hidden="true"></i> <?= Yii::t('app', 'Bacakan halaman') ?>
                </button>
            </li>
            <li class="menu__split">
                <button type="button" data-a11y-reset>
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> <?= Yii::t('app', 'Atur ulang tampilan') ?>
                </button>
            </li>
            <li><?= Html::a('<i class="bi bi-info-circle" aria-hidden="true"></i> ' . Yii::t('app', 'Tentang aksesibilitas'), ['/site/aksesibilitas']) ?></li>
        </ul>
    </div>
    <?php // Read by screen readers when a setting changes ?>
    <p class="visually-hidden" id="a11y-status" role="status" data-on="<?= Yii::t('app', 'aktif') ?>" data-off="<?= Yii::t('app', 'nonaktif') ?>"
       data-reset="<?= Yii::t('app', 'Tampilan dikembalikan ke bawaan.') ?>" data-tab="<?= Yii::t('app', 'membuka tab baru') ?>"></p>
    <button type="button" class="tool tool--nav" id="nav-toggle" aria-expanded="false" aria-controls="site-nav"
            aria-label="<?= Yii::t('app', 'Menu') ?>">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>
</div>
