<?php

use common\components\DocumentGroup;
use common\models\DocumentType;
use frontend\components\Language;
use frontend\components\Taksonomi;
use frontend\components\Tentang;
use frontend\models\Dokumen;
use frontend\models\DokumenSearch;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */

// Links are [label, route or URL, icon, description]; icon and description are optional.

// Only types that have documents: an empty list helps nobody. The others are under "Semua dokumen pembentukan".
$dipakai = array_map('mb_strtoupper', DokumenSearch::usedValues('jenis_peraturan'));
$pembentukan = [];
foreach (DocumentType::findByGroup(DocumentGroup::LEGISLATION_FORMATION) as $type) {
    if (in_array(mb_strtoupper($type->name), $dipakai, true)) {
        $pembentukan[] = [Taksonomi::nama($type->name), ['/dokumen/legislation-formation', 'slug' => $type->slug]];
    }
}

// Profile pages appear once they are filled in at Profil Instansi
$profil = array_map(static fn ($h) => [$h[0], [$h[1]]], array_values(Tentang::halaman()));

// The portal being visited does not need a link to itself
$jaringan = [];
foreach (Yii::$app->params['jaringanLinks'] as $label => $url) {
    if (parse_url($url, PHP_URL_HOST) !== Yii::$app->request->hostName) {
        $jaringan[] = [$label, $url];
    }
}

$status = static fn (string $nilai) => ['/dokumen/index', 'DokumenSearch' => ['tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'status' => $nilai]];
// name of the menu => [heading of the column => links]
$menus = [
    Yii::t('app', 'Dokumen Hukum') => [
        Yii::t('app', 'Koleksi') => [
            [Yii::t('app', 'Peraturan'), ['/dokumen/peraturan'], 'bi-file-earmark-text', Yii::t('app', 'Perda, Perbup, keputusan, dan instruksi')],
            [Yii::t('app', 'Monografi Hukum'), ['/dokumen/monografi'], 'bi-book', Yii::t('app', 'Naskah akademik, kajian, dan risalah')],
            [Yii::t('app', 'Artikel Hukum'), ['/dokumen/artikel'], 'bi-journal-text', Yii::t('app', 'Artikel dan majalah hukum')],
            [Yii::t('app', 'Putusan Pengadilan'), ['/dokumen/putusan'], 'bi-bank', Yii::t('app', 'Putusan yang terkait produk hukum daerah')],
        ],
        Yii::t('app', 'Telusuri peraturan') => [
            [Yii::t('app', 'Semua dokumen hukum'), ['/dokumen/index']],
            [Yii::t('app', 'Peraturan yang berlaku'), $status('Berlaku')],
            [Yii::t('app', 'Peraturan yang tidak berlaku'), $status('Tidak Berlaku')],
            [Yii::t('app', 'Paling banyak dilihat'), ['/dokumen/index', 'sort' => 'dilihat']],
            [Yii::t('app', 'Dokumen tersimpan'), ['/dokumen/tersimpan']],
        ],
    ],
    Yii::t('app', 'Pembentukan Peraturan') => [
        Yii::t('app', 'Ikuti prosesnya') => [
            [Yii::t('app', 'Partisipasi Publik'), ['/dokumen/partisipasi'], 'bi-chat-square-text', Yii::t('app', 'Sampaikan masukan atas rancangan peraturan.')],
            [Yii::t('app', 'Semua dokumen pembentukan'), ['/dokumen/legislation-formation'], 'bi-diagram-3', Yii::t('app', 'Dokumen dalam proses pembentukan peraturan perundang-undangan.')],
        ],
        Yii::t('app', 'Menurut jenis dokumen') => $pembentukan,
    ],
    Yii::t('app', 'Informasi') => [
        Yii::t('app', 'Publikasi') => [
            [Yii::t('app', 'Statistik'), ['/statistik/index'], 'bi-bar-chart-line', Yii::t('app', 'Peraturan per jenis, tahun, dan status, serta data terbuka.')],
            [Yii::t('app', 'Infografis'), ['/infografis/index'], 'bi-images', Yii::t('app', 'Peraturan dalam gambar ringkas, lengkap dengan versi teks.')],
            [Yii::t('app', 'Berita'), ['/berita/index'], 'bi-newspaper', Yii::t('app', 'Kegiatan dan pengumuman JDIH.')],
        ],
    ],
    Yii::t('app', 'Tentang JDIH') => [
        Yii::t('app', 'Profil JDIH') => $profil,
        Yii::t('app', 'Layanan') => [
            [Yii::t('app', 'Hubungi Kami'), ['/site/kontak']],
            [Yii::t('app', 'Survei Kepuasan'), ['/site/survey']],
            [Yii::t('app', 'Aksesibilitas'), ['/site/aksesibilitas']],
        ],
        Yii::t('app', 'Jaringan JDIH') => $jaringan,
    ],
];

$current = Yii::$app->controller->route;
$slug = Yii::$app->request->get('slug');
// Shortcuts carry a filter or an order: they are never "this page". News and infographics keep their mark on a detail page.
$isCurrent = static function (array $item) use ($current, $slug) {
    $route = $item[1];
    if (!is_array($route) || isset($route['DokumenSearch']) || isset($route['sort'])) {
        return false;
    }
    $route[0] = ltrim($route[0], '/');

    return $current === $route[0]
        ? $route[0] !== 'dokumen/legislation-formation' || ($route['slug'] ?? null) === ($slug ?: null)
        : in_array($route[0], ['berita/index', 'infografis/index'], true) && strtok($route[0], '/') === strtok((string) $current, '/');
};
$link = static function (array $item) use ($isCurrent) {
    [$label, $route, $icon, $text] = $item + [2 => null, 3 => null];
    $external = is_string($route);
    $html = Html::encode($label) . ($text === null ? '' : Html::tag('small', $text));

    return Html::a(
        ($icon === null ? '' : '<i class="bi ' . $icon . '" aria-hidden="true"></i>') . '<span>' . $html . '</span>'
        . ($external ? '<i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span class="visually-hidden"> (' . Yii::t('app', 'situs lain') . ')</span>' : ''),
        $external ? $route : Url::to($route),
        ['aria-current' => $isCurrent($item) ? 'page' : null, 'rel' => $external ? 'noopener noreferrer' : null]
    );
};
$isError = Yii::$app->errorHandler->exception !== null; // an error page has no address of its own
$number = 0;
?>
<nav class="nav" id="site-nav" aria-label="<?= Yii::t('app', 'Menu utama') ?>">
    <ul class="nav__list">
        <li class="nav__beranda"><?= Html::a('<span>' . Yii::t('app', 'Beranda') . '</span>', ['/site/index'], ['aria-current' => $current === 'site/index' ? 'page' : null]) ?></li>
        <?php foreach ($menus as $label => $columns): ?>
            <?php
            $columns = array_filter($columns);
            $id = 'nav-menu-' . ++$number;
            ?>
            <li class="dropdown<?= array_filter(array_merge(...array_values($columns)), $isCurrent) ? ' is-current' : '' ?>">
                <button type="button" data-toggle-menu aria-expanded="false" aria-controls="<?= $id ?>">
                    <?= Html::encode($label) ?> <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </button>
                <div class="panel panel--<?= count($columns) ?>" id="<?= $id ?>">
                    <?php foreach (array_keys($columns) as $n => $heading): ?>
                        <div<?= isset($columns[$heading][0][2]) ? ' class="panel__utama"' : '' ?>>
                            <p id="<?= $id . '-' . $n ?>"><?= Html::encode($heading) ?></p>
                            <ul aria-labelledby="<?= $id . '-' . $n ?>">
                                <?php foreach ($columns[$heading] as $item): ?>
                                    <li><?= $link($item) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php // On phones language and theme are here, not in the bar ?>
    <div class="nav__kaki">
        <ul class="pilihan" aria-label="<?= Yii::t('app', 'Pilih bahasa') ?>">
            <?php foreach (Language::ALL as $code => $name): ?>
                <li><?= Html::a(Html::encode($name), $isError ? ['/site/index', 'lang' => $code] : Url::current(['lang' => $code]), [
                    'lang' => $code, 'hreflang' => $code, 'aria-current' => $code === Yii::$app->language ? 'true' : null,
                ]) ?></li>
            <?php endforeach; ?>
        </ul>
        <div class="pilihan tema" role="group" aria-label="<?= Yii::t('app', 'Tema tampilan') ?>">
            <?php foreach (['terang' => Yii::t('app', 'Terang'), 'gelap' => Yii::t('app', 'Gelap'), 'sistem' => Yii::t('app', 'Ikuti perangkat')] as $tema => $label): ?>
                <button type="button" data-tema="<?= $tema ?>" aria-pressed="false"><?= $label ?></button>
            <?php endforeach; ?>
        </div>
    </div>
</nav>
