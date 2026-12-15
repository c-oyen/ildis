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
];
?>
<div class="tools">
    <div class="dropdown">
        <button type="button" class="tool" data-toggle-menu aria-expanded="false" aria-controls="menu-lang"
                aria-label="<?= Yii::t('app', 'Pilih bahasa') ?>">
            <i class="bi bi-translate" aria-hidden="true"></i> <span><?= $short[$language] ?? 'ID' ?></span>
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
            <li>
                <button type="button" data-read-aloud aria-pressed="false">
                    <i class="bi bi-volume-up" aria-hidden="true"></i> <?= Yii::t('app', 'Bacakan halaman') ?>
                </button>
            </li>
        </ul>
    </div>
    <button type="button" class="tool tool--nav" id="nav-toggle" aria-expanded="false" aria-controls="site-nav"
            aria-label="<?= Yii::t('app', 'Menu') ?>">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>
</div>
