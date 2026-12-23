<?php

use backend\models\FrontendConfig;
use common\components\DocumentGroup;
use common\models\DocumentType;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */

// The portal being visited does not need a link to itself
$network = array_filter(Yii::$app->params['jaringanLinks'], static function (string $url) {
    return parse_url($url, PHP_URL_HOST) !== Yii::$app->request->hostName;
});

$formation = [];
foreach (DocumentType::findByGroup(DocumentGroup::LEGISLATION_FORMATION) as $type) {
    $formation[ucwords(strtolower($type->name))] = ['/dokumen/legislation-formation', 'slug' => $type->slug];
}
$formation[Yii::t('app', 'Partisipasi Publik')] = ['/dokumen/partisipasi'];

// Profile pages appear once they are filled in at Profil Instansi
$about = [];
foreach ([
    FrontendConfig::PROFIL => [Yii::t('app', 'Profil'), '/site/profil'],
    FrontendConfig::VISI => [Yii::t('app', 'Visi'), '/site/visi'],
    FrontendConfig::MISI => [Yii::t('app', 'Misi'), '/site/misi'],
    FrontendConfig::TUGAS => [Yii::t('app', 'Tugas dan Fungsi'), '/site/tugas-fungsi'],
    FrontendConfig::STRUKTUR_JDIH => [Yii::t('app', 'Struktur Organisasi JDIH'), '/site/sto'],
    FrontendConfig::STRUKTUR_UNIT => [Yii::t('app', 'Struktur Biro/Bagian Hukum'), '/site/stoinstansi'],
    FrontendConfig::TIM_PENGELOLA => [Yii::t('app', 'Tim Pengelola'), '/site/pengelola'],
    FrontendConfig::SOP => [Yii::t('app', 'Standar Operasional Prosedur'), '/site/sop'],
    FrontendConfig::DASAR_HUKUM => [Yii::t('app', 'Dasar Hukum'), '/site/dasar-hukum'],
    FrontendConfig::SEJARAH => [Yii::t('app', 'Sekilas Sejarah'), '/site/sekilas-sejarah'],
] as $id => [$label, $route]) {
    if (FrontendConfig::value($id) !== null) {
        $about[$label] = [$route];
    }
}
$about[Yii::t('app', 'Survei Kepuasan')] = ['/site/survey'];
$about[Yii::t('app', 'Kontak')] = ['/site/kontak'];

// label => route, or label => [label => route]
$items = [
    Yii::t('app', 'Beranda') => ['/site/index'],
    Yii::t('app', 'Dokumen Hukum') => [
        Yii::t('app', 'Semua Dokumen') => ['/dokumen/index'],
        Yii::t('app', 'Peraturan') => ['/dokumen/peraturan'],
        Yii::t('app', 'Monografi Hukum') => ['/dokumen/monografi'],
        Yii::t('app', 'Artikel Hukum') => ['/dokumen/artikel'],
        Yii::t('app', 'Putusan') => ['/dokumen/putusan'],
    ],
    Yii::t('app', 'Pembentukan PUU') => $formation,
    Yii::t('app', 'Statistik') => ['/statistik/index'],
    Yii::t('app', 'Berita') => ['/berita/index'],
    Yii::t('app', 'Infografis') => ['/infografis/index'],
    Yii::t('app', 'Tentang') => $about,
    Yii::t('app', 'Jaringan') => $network,
];

$current = Yii::$app->controller->route;
$slug = Yii::$app->request->get('slug');
$isCurrent = static function ($route) use ($current, $slug) {
    return is_array($route) && ltrim($route[0], '/') === $current && ($route['slug'] ?? $slug) === $slug;
};
$link = static fn (string $label, $route) => Html::a(
    Html::encode($label),
    Url::to($route),
    ['aria-current' => $isCurrent($route) ? 'page' : null]
);
$number = 0;
?>
<nav class="nav" id="site-nav" aria-label="<?= Yii::t('app', 'Menu utama') ?>">
    <ul class="nav__list">
        <?php foreach ($items as $label => $target): ?>
            <?php if (isset($target[0])): ?>
                <li><?= $link($label, $target) ?></li>
            <?php elseif ($target !== []): ?>
                <?php $id = 'nav-menu-' . ++$number; ?>
                <li class="dropdown<?= array_filter($target, $isCurrent) ? ' is-current' : '' ?>">
                    <button type="button" data-toggle-menu aria-expanded="false" aria-controls="<?= $id ?>">
                        <?= Html::encode($label) ?> <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </button>
                    <ul class="menu" id="<?= $id ?>">
                        <?php foreach ($target as $name => $route): ?>
                            <li><?= $link($name, $route) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
</nav>
