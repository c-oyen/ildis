<?php

use backend\models\FrontendConfig;
use common\components\SiteProfile;
use common\components\TerjemahanMesin;
use common\components\Agency;
use frontend\models\Dokumen;
use frontend\components\Terjemahan;
use frontend\models\DokumenSearch;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $berita frontend\models\Berita[] */
/* @var $totals array<string, int> */
/* @var $statuses array<string, int> */
/* @var $latest Dokumen[] */
/* @var $popular Dokumen[] */
/* @var $infografis common\models\Infografis[] */

$this->title = Yii::t('app', 'Beranda');
$hero = Url::to('@web/images/hero-bg.webp');
$this->registerLinkTag(['rel' => 'preload', 'as' => 'image', 'href' => $hero, 'type' => 'image/webp']);

$portal = Agency::portalName();
$agency = trim(substr($portal, 4));
$address = FrontendConfig::text(FrontendConfig::ALAMAT);
$email = FrontendConfig::text(FrontendConfig::EMAIL);
$phone = FrontendConfig::text(FrontendConfig::TELEPON);
$social = array_values(array_filter(array_column(SiteProfile::socialLinks(), 'url'), static fn ($url) => $url !== '#'));
$homeUrl = Url::to(['/site/index'], true);
$searchTemplate = Url::to(['/dokumen/index'], true) . '?DokumenSearch[judul]={search_term_string}';
// Machine translations of everything listed below, in two queries
TerjemahanMesin::muat(array_merge(array_column($latest, 'judul'), array_column($popular, 'judul'), array_column($latest, 'jenis_peraturan'), array_column($popular, 'jenis_peraturan'), array_column($berita ?? [], 'judul')));
TerjemahanMesin::muat(array_column($berita ?? [], 'isi'), 'html');
?>
<?= Html::script(Json::htmlEncode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebSite',
            'name' => $portal,
            'url' => $homeUrl,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => $searchTemplate,
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ],
        array_filter([
            '@type' => 'GovernmentOrganization',
            'logo' => Agency::icon('icon-512.png', true),
            'name' => $portal,
            'url' => $homeUrl,
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
            'telephone' => $phone ?: null,
            'sameAs' => $social ?: null,
            'address' => $address !== '' ? ['@type' => 'PostalAddress', 'streetAddress' => $address, 'addressCountry' => 'ID'] : null,
        ]),
    ],
]), ['type' => 'application/ld+json']) ?>
<?php

$number = static fn ($n) => Yii::$app->formatter->asInteger((int) $n);
$collections = [
    ['peraturan', 'bi-file-earmark-text', Yii::t('app', 'Peraturan'), Yii::t('app', 'Perda, Perbup, keputusan, dan instruksi')],
    ['monografi', 'bi-book', Yii::t('app', 'Monografi Hukum'), Yii::t('app', 'Naskah akademik, kajian, dan risalah')],
    ['artikel', 'bi-journal-text', Yii::t('app', 'Artikel Hukum'), Yii::t('app', 'Artikel dan majalah hukum')],
    ['putusan', 'bi-bank', Yii::t('app', 'Putusan'), Yii::t('app', 'Putusan pengadilan terkait')],
];
$statusLabels = ['Berlaku' => Yii::t('app', 'Berlaku'), 'Tidak Berlaku' => Yii::t('app', 'Tidak Berlaku')];
$lists = array_filter([
    Yii::t('app', 'Produk hukum terbaru') => $latest,
    Yii::t('app', 'Paling banyak diakses') => $popular,
]);
?>
<section class="hero" style="--hero-image: url('<?= Html::encode($hero) ?>')">
    <div class="container">
        <h1>JDIH <span><?= Html::encode($agency) ?></span></h1>
        <p><?= Yii::t('app', 'Cari peraturan, naskah akademik, dan putusan.') ?></p>

        <form action="<?= Url::to(['/dokumen/index']) ?>" method="get" class="hero-search" role="search">
            <div class="hero-search__main">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" name="DokumenSearch[judul]" autocomplete="off"
                       aria-label="<?= Yii::t('app', 'Judul atau kata kunci') ?>" placeholder="<?= Yii::t('app', 'Judul atau kata kunci') ?>">
                <button type="submit" class="btn btn--accent"><?= Yii::t('app', 'Cari') ?></button>
            </div>
            <div class="hero-search__filters">
                <label><?= Yii::t('app', 'Jenis') ?>
                    <?= Html::dropDownList('DokumenSearch[jenis_peraturan]', null, DokumenSearch::usedValues('jenis_peraturan'), ['prompt' => Yii::t('app', 'Semua')]) ?>
                </label>
                <label><?= Yii::t('app', 'Nomor') ?>
                    <input type="text" name="DokumenSearch[nomor_peraturan]" autocomplete="off">
                </label>
                <label><?= Yii::t('app', 'Tahun') ?>
                    <input type="text" name="DokumenSearch[tahun_terbit]" inputmode="numeric" maxlength="4" autocomplete="off">
                </label>
                <label><?= Yii::t('app', 'Keberlakuan') ?>
                    <?= Html::dropDownList('DokumenSearch[status]', null, $statusLabels, ['prompt' => Yii::t('app', 'Semua')]) ?>
                </label>
            </div>
        </form>
    </div>
</section>

<div class="container home">
    <section class="tiles" aria-label="<?= Yii::t('app', 'Dokumen Hukum') ?>">
        <?php foreach ($collections as [$key, $icon, $label, $text]): ?>
            <a class="card tile" href="<?= Url::to(["/dokumen/$key"]) ?>">
                <span class="icon-box"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                <strong><?= $number($totals[$key]) ?></strong>
                <span><?= $label ?></span>
                <small><?= $text ?></small>
            </a>
        <?php endforeach; ?>
    </section>

    <p class="status-row">
        <?php foreach ($statusLabels as $status => $label): ?>
            <a class="status status--<?= $status === 'Berlaku' ? 'on' : 'off' ?>" href="<?= Url::to(['/dokumen/index', 'DokumenSearch' => ['tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'status' => $status]]) ?>">
                <?= $label ?>: <?= Yii::t('app', '{n, number} peraturan', ['n' => (int) ($statuses[$status] ?? 0)]) ?>
            </a>
        <?php endforeach; ?>
    </p>

    <section aria-labelledby="layanan-judul">
        <h2 class="section-title" id="layanan-judul"><?= Yii::t('app', 'Layanan') ?></h2>
        <div class="services">
            <?php foreach ([
                ['bi-diagram-3', Yii::t('app', 'Pembentukan PUU'), Yii::t('app', 'Program penyusunan, rancangan, naskah akademik, dan risalah pembahasan.'), ['/dokumen/legislation-formation']],
                ['bi-chat-square-text', Yii::t('app', 'Partisipasi Publik'), Yii::t('app', 'Sampaikan masukan atas rancangan peraturan.'), ['/dokumen/partisipasi']],
                ['bi-bar-chart-line', Yii::t('app', 'Statistik'), Yii::t('app', 'Peraturan per jenis, tahun, dan status, serta data terbuka.'), ['/statistik/index']],
                ['bi-images', Yii::t('app', 'Infografis'), Yii::t('app', 'Peraturan dalam gambar ringkas, lengkap dengan versi teks.'), ['/infografis/index']],
                ['bi-emoji-smile', Yii::t('app', 'Survei Kepuasan'), Yii::t('app', 'Nilai layanan kami dalam satu menit.'), ['/site/survey']],
                ['bi-universal-access', Yii::t('app', 'Aksesibilitas'), Yii::t('app', 'Teks besar, kontras, huruf mudah dibaca, dan bacakan halaman.'), ['/site/aksesibilitas']],
            ] as [$icon, $title, $text, $route]): ?>
                <a class="card service" href="<?= Url::to($route) ?>">
                    <span class="icon-box"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                    <span class="service__body"><strong><?= $title ?></strong><small><?= $text ?></small></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="columns">
        <?php foreach ($lists as $heading => $documents): ?>
            <section class="card">
                <h2><?= $heading ?></h2>
                <ol class="rows">
                    <?php foreach ($documents as $document): ?>
                        <li>
                            <?= Html::a(Terjemahan::sebaris($document->judul), ['/dokumen/view', 'id' => $document->id, 'slug' => $document->slug ?: null]) ?>
                            <?= Terjemahan::asli($document->judul) ?>
                            <p class="doc__meta">
                                <span><?= Terjemahan::sebaris($document->jenis_peraturan) ?></span>
                                <span><?= Html::encode($document->tahun_terbit) ?></span>
                                <?php if ($document->status === 'Tidak Berlaku'): ?>
                                    <span class="status status--off"><?= Yii::t('app', 'Tidak Berlaku') ?></span>
                                <?php endif; ?>
                            </p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
        <?php endforeach; ?>
    </div>

    <?php if ($infografis): ?>
        <section>
            <div class="section-head">
                <h2><?= Yii::t('app', 'Infografis terbaru') ?></h2>
                <?= Html::a(Yii::t('app', 'Semua infografis'), ['/infografis/index']) ?>
            </div>
            <div class="infographic-grid infographic-grid--home">
                <?php foreach ($infografis as $item): ?>
                    <article class="card infographic-card">
                        <div class="infographic-card__image"><?= \common\components\LazyImage::img('@web/common/dokumen/' . rawurlencode($item->kecil()), ['alt' => '', 'width' => 432, 'height' => 540]) ?></div>
                        <div class="infographic-card__body">
                            <h3><?= Html::a(Html::encode($item->judul), ['/infografis/view', 'id' => $item->id]) ?></h3>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($berita): ?>
        <section>
            <div class="section-head">
                <h2><?= Yii::t('app', 'Berita terbaru') ?></h2>
                <?= Html::a(Yii::t('app', 'Semua berita'), ['/berita/index']) ?>
            </div>
            <div class="news-grid">
                <?php foreach ($berita as $item): ?>
                    <?= $this->render('/berita/_data', ['model' => $item]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
