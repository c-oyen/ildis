<?php

use backend\models\FrontendConfig;
use common\components\LazyImage;
use common\models\FooterSection;
use common\models\VisitorStats;
use yii\helpers\Html;

/* @var $this \yii\web\View */

$agency = FrontendConfig::text(FrontendConfig::NAMA) ?: 'JDIH';
$contacts = array_filter([
    'bi-building' => FrontendConfig::text(FrontendConfig::UNIT),
    'bi-geo-alt' => FrontendConfig::text(FrontendConfig::ALAMAT),
    'bi-telephone' => FrontendConfig::text(FrontendConfig::TELEPON),
    'bi-printer' => FrontendConfig::text(FrontendConfig::FAKS),
    'bi-envelope' => FrontendConfig::text(FrontendConfig::EMAIL),
]);

$periods = [
    Yii::t('app', 'hari ini') => [VisitorStats::TYPE_DAILY, date('Y-m-d')],
    Yii::t('app', 'bulan ini') => [VisitorStats::TYPE_MONTHLY, date('Y-m-01')],
    Yii::t('app', 'tahun ini') => [VisitorStats::TYPE_YEARLY, date('Y-01-01')],
];

// Links without a real address are placeholders of the seed data, and so is its "Beranda": the emblem leads there
$sections = FooterSection::getActiveSections();
$links = static fn ($section) => array_filter($section->activeLinks, static fn ($l) => preg_match('~^(https?://|/.|mailto:)~', $l->url));
$versionPath = dirname(__DIR__, 3) . '/VERSION';
?>
<footer class="site-footer">
    <div class="container site-footer__grid">
        <section>
            <h2><?= Yii::t('app', 'Jaringan Dokumentasi dan Informasi Hukum') ?></h2>
            <p><?= Html::encode($agency) ?></p>
            <ul class="icon-list">
                <?php foreach ($contacts as $icon => $text): ?>
                    <li><i class="bi <?= $icon ?>" aria-hidden="true"></i> <span><?= Html::encode($text) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php foreach ([
            Yii::t('app', 'Dokumen Hukum') => [
                [Yii::t('app', 'Peraturan'), '/dokumen/peraturan'],
                [Yii::t('app', 'Monografi Hukum'), '/dokumen/monografi'],
                [Yii::t('app', 'Artikel Hukum'), '/dokumen/artikel'],
                [Yii::t('app', 'Putusan Pengadilan'), '/dokumen/putusan'],
                [Yii::t('app', 'Pembentukan Peraturan'), '/dokumen/legislation-formation'],
            ],
            Yii::t('app', 'Layanan') => [
                [Yii::t('app', 'Partisipasi Publik'), '/dokumen/partisipasi'],
                [Yii::t('app', 'Statistik'), '/statistik/index'],
                [Yii::t('app', 'Umpan peraturan terbaru (Atom)'), '/dokumen/atom'],
                [Yii::t('app', 'Survei Kepuasan'), '/site/survey'],
                [Yii::t('app', 'Hubungi Kami'), '/site/kontak'],
            ],
        ] as $heading => $items): ?>
            <section>
                <h2><?= $heading ?></h2>
                <ul>
                    <?php foreach ($items as [$label, $route]): ?>
                        <li><?= Html::a($label, [$route]) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
        <section>
            <h2><?= Yii::t('app', 'Ketentuan situs') ?></h2>
            <ul>
                <li><?= Html::a(Yii::t('app', 'Aksesibilitas'), ['/site/aksesibilitas']) ?></li>
                <li><?= Html::a(Yii::t('app', 'Kebijakan Privasi'), ['/site/privasi']) ?></li>
                <li><button type="button" class="footer-link-btn" data-consent-manage><?= Yii::t('app', 'Pengaturan Cookie') ?></button></li>
                <?php // site.js shows this where the browser can install the portal as an app ?>
                <li data-install hidden>
                    <button type="button" class="footer-link-btn" aria-expanded="false" aria-controls="install-ios">
                        <i class="bi bi-phone" aria-hidden="true"></i> <?= Yii::t('app', 'Pasang aplikasi') ?>
                    </button>
                    <p id="install-ios" class="install-help" hidden><?= Yii::t('app', 'Di iPhone atau iPad: buka situs ini di Safari, ketuk tombol Bagikan, lalu pilih "Tambah ke Layar Utama".') ?></p>
                </li>
            </ul>
        </section>
        <?php foreach ($sections as $section): ?>
            <?php if ($section->type === FooterSection::TYPE_NAV && $items = $links($section)): ?>
                <section>
                    <h2><?= Html::encode($section->title) ?></h2>
                    <ul>
                        <?php foreach ($items as $item): ?>
                            <li><?= Html::a(Html::encode($item->label), $item->url, $item->open_in_new_tab ? ['target' => '_blank', 'rel' => 'noopener noreferrer'] : []) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
        <section>
            <h2><?= Yii::t('app', 'Pengunjung') ?></h2>
            <dl class="visitor-counts">
                <?php foreach ($periods as $label => [$type, $date]): ?>
                    <?php $stat = VisitorStats::find()->where(['stat_type' => $type, 'stat_date' => $date, 'document_id' => null])->one(); ?>
                    <div><dt><?= $label ?></dt><dd><?= Yii::$app->formatter->asInteger($stat->unique_visits ?? 0) ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </section>
    </div>
    <div class="container site-footer__bottom">
        <p>&copy; <?= date('Y') ?> <?= Html::encode($agency) ?>.
            <a href="https://ildis.bphn.go.id" target="_blank" rel="noopener noreferrer">ILDIS</a> <?= is_file($versionPath) ? Html::encode(trim(file_get_contents($versionPath))) : '' ?></p>
        <a class="jdihn-badge" href="https://jdihn.go.id" target="_blank" rel="noopener noreferrer"><?= LazyImage::img('@web/common/dokumen/logo_jdihn.png', ['alt' => '']) ?> <?= Yii::t('app', 'Anggota JDIHN') ?></a>
        <ul class="social">
            <?php foreach ($sections as $section): ?>
                <?php foreach ($section->type === FooterSection::TYPE_SOCIAL ? $links($section) : [] as $item): ?>
                    <li><?= Html::a(
                        Html::tag('i', '', ['class' => $item->icon_class ?: 'bi bi-link-45deg', 'aria-hidden' => 'true']),
                        $item->url,
                        ['aria-label' => $item->label, 'target' => '_blank', 'rel' => 'noopener noreferrer']
                    ) ?></li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
        <a href="#top"><i class="bi bi-arrow-up" aria-hidden="true"></i> <?= Yii::t('app', 'Kembali ke atas') ?></a>
    </div>
</footer>
