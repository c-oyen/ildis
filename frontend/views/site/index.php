<?php

use backend\models\FrontendConfig;
use common\components\GambarKecil;
use common\components\LazyImage;
use common\components\SiteProfile;
use common\components\TerjemahanMesin;
use common\components\Agency;
use frontend\models\Dokumen;
use frontend\components\Taksonomi;
use frontend\components\Terjemahan;
use frontend\models\DokumenSearch;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $berita frontend\models\Berita[] */
/* @var $totals array<string, int> */
/* @var $statuses array<string, int> */
/* @var $perTahun array<int, array{berlaku: int, tidak: int}> */
/* @var $latest Dokumen[] */
/* @var $popular Dokumen[] */
/* @var $topik array[] nama, kata, ikon, jumlah */
/* @var $perubahan array<int, array{dokumen: Dokumen, mencabut: Dokumen[], mengubah: Dokumen[]}> */
/* @var $rancangan Dokumen[] */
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
TerjemahanMesin::muat(array_merge(array_column($latest, 'judul'), array_column($popular, 'judul'), array_column(array_column($perubahan, 'dokumen'), 'judul'), array_column($rancangan, 'judul'), array_column($berita ?? [], 'judul')));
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
    ['putusan', 'bi-bank', Yii::t('app', 'Putusan Pengadilan'), Yii::t('app', 'Putusan yang terkait produk hukum daerah')],
];
$statusLabels = ['Berlaku' => Yii::t('app', 'Berlaku'), 'Tidak Berlaku' => Yii::t('app', 'Tidak Berlaku')];
// The first topics have a translated name in the messages; names staff add are translated like other data
$namaTopik = static fn (string $nama) => Yii::t('app', $nama) === $nama ? Terjemahan::sebaris($nama) : Html::encode(Yii::t('app', $nama));
$tautan = static fn (Dokumen $d) => ['/dokumen/view', 'id' => $d->id, 'slug' => $d->slug ?: null];
// "Peraturan Bupati Nomor 40 Tahun 2022": enough to recognise a regulation next to its successor
$singkat = static fn (Dokumen $d) => Html::a(Yii::t('app', '{jenis} Nomor {nomor} Tahun {tahun}', [
    'jenis' => Taksonomi::label($d->jenis_peraturan), 'nomor' => Html::encode($d->nomor_peraturan), 'tahun' => Html::encode($d->tahun_terbit),
]), $tautan($d));
// UU 12/2011 Pasal 7 ayat (1), highest first
$tataUrutan = [
    Yii::t('app', 'UUD 1945'), Yii::t('app', 'Ketetapan MPR'), Yii::t('app', 'Undang-Undang / Perppu'), Yii::t('app', 'Peraturan Pemerintah'),
    Yii::t('app', 'Peraturan Presiden'), Yii::t('app', 'Perda Provinsi'), Yii::t('app', 'Perda Kabupaten/Kota'),
];
$tanya = [
    Yii::t('app', 'Apa beda Perda, Perbup, dan Keputusan?') => Yii::t('app', 'Peraturan Daerah (Perda) dibentuk DPRD bersama bupati. Peraturan Bupati (Perbup) ditetapkan bupati, antara lain untuk melaksanakan Perda. Keduanya berlaku umum, sedangkan Keputusan menetapkan hal tertentu, misalnya susunan sebuah tim.'),
    Yii::t('app', 'Bagaimana mengetahui peraturan masih berlaku?') => Yii::t('app', 'Lihat label Berlaku atau Tidak Berlaku di halaman peraturan. Bagian Status dan hubungan peraturan menunjukkan peraturan yang mencabut atau mengubahnya. Label ini diisi petugas; bila berbeda, naskah resmi yang berlaku.'),
    Yii::t('app', 'Apa arti dicabut dan diubah?') => Yii::t('app', 'Dicabut berarti peraturan tidak berlaku lagi, kecuali yang dicabut hanya sebagian pasalnya. Diubah berarti peraturan tetap berlaku, tetapi sebagian isinya diganti. Bacalah bersama peraturan perubahannya.'),
    Yii::t('app', 'Bagaimana jika dokumen tidak ditemukan?') => Yii::t('app', 'Coba kata kunci yang lebih pendek, atau cari dengan nomor dan tahunnya. Jika tetap tidak ada, hubungi kami.') . ' ' . Html::a(Yii::t('app', 'Hubungi Kami'), ['/site/kontak']),
];
$lists = array_filter([
    'terbaru' => [Yii::t('app', 'Produk hukum terbaru'), $latest],
    'populer' => [Yii::t('app', 'Paling banyak diakses'), $popular],
], static fn ($list) => $list[1] !== []);
// The newest regulations as sheets: laid out as on paper, always in Indonesian
$lembaran = array_slice(array_values(array_filter($latest, static fn (Dokumen $d) => (int) $d->tipe_dokumen === Dokumen::TYPE_PERATURAN && (string) $d->nomor_peraturan !== '')), 0, 5);
$logo = FrontendConfig::value(FrontendConfig::LOGO);
$terbanyak = max(1, ...array_map('array_sum', array_values($perTahun) ?: [[0]]));
?>
<section class="hero" style="--hero-image: url('<?= Html::encode($hero) ?>')">
    <canvas class="hero__laut" data-laut aria-hidden="true"></canvas>
    <div class="container hero__grid">
        <div>
            <h1>JDIH <span><?= Html::encode($agency) ?></span></h1>
            <p><?= Yii::t('app', 'Cari peraturan, naskah akademik, dan putusan.') ?></p>

            <form action="<?= Url::to(['/dokumen/index']) ?>" method="get" class="hero-search" role="search">
                <div class="hero-search__main">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="DokumenSearch[judul]" autocomplete="off"
                           aria-label="<?= Yii::t('app', 'Judul atau kata kunci') ?>" placeholder="<?= Yii::t('app', 'Contoh: perbup 38 2026') ?>">
                    <button type="submit" class="btn btn--accent"><?= Yii::t('app', 'Cari') ?></button>
                </div>
                <details class="hero-search__more">
                    <summary><i class="bi bi-sliders" aria-hidden="true"></i> <?= Yii::t('app', 'Pencarian lanjutan') ?> <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                    <div class="hero-search__filters">
                        <label><?= Yii::t('app', 'Jenis') ?>
                            <?= Html::dropDownList('DokumenSearch[jenis_peraturan]', null, Taksonomi::pilihan(DokumenSearch::usedValues('jenis_peraturan')), ['prompt' => Yii::t('app', 'Semua')]) ?>
                        </label>
                        <label><?= Yii::t('app', 'Keberlakuan') ?>
                            <?= Html::dropDownList('DokumenSearch[status]', null, $statusLabels, ['prompt' => Yii::t('app', 'Semua')]) ?>
                        </label>
                        <label><?= Yii::t('app', 'Nomor') ?>
                            <input type="text" name="DokumenSearch[nomor_peraturan]" autocomplete="off">
                        </label>
                        <label><?= Yii::t('app', 'Tahun') ?>
                            <input type="text" name="DokumenSearch[tahun_terbit]" inputmode="numeric" maxlength="4" autocomplete="off">
                        </label>
                    </div>
                </details>
            </form>
        </div>

        <?php if ($lembaran): ?>
            <section class="lembaran" aria-label="<?= Yii::t('app', 'Peraturan terbaru') ?>" data-lembaran>
                <ol>
                    <?php foreach ($lembaran as $i => $document): ?>
                        <?php // Only the front sheet can be reached; site.js moves "inert" along ?>
                        <li class="lembar" data-pos="<?= $i ?>"<?= $i ? ' inert' : '' ?>>
                            <a href="<?= Url::to(['/dokumen/view', 'id' => $document->id, 'slug' => $document->slug ?: null]) ?>" lang="id">
                                <?php if ($logo): ?><?= LazyImage::img(GambarKecil::url($logo, 96), ['alt' => ''], false) ?><?php endif; ?>
                                <span><?= Html::encode($document->jenis_peraturan) ?></span>
                                <span>NOMOR <?= Html::encode($document->nomor_peraturan) ?> TAHUN <?= Html::encode($document->tahun_terbit) ?></span>
                                <span>TENTANG</span>
                                <strong><?= Html::encode(trim(preg_split('/\btentang\b/iu', $document->judul, 2)[1] ?? $document->judul)) ?></strong>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <?php if (count($lembaran) > 1): ?>
                    <div class="lembaran__tombol">
                        <button type="button" data-lembar="-1" aria-label="<?= Yii::t('app', 'Peraturan sebelumnya') ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                        <span data-lembar-ke>1 / <?= count($lembaran) ?></span>
                        <button type="button" data-lembar="1" aria-label="<?= Yii::t('app', 'Peraturan berikutnya') ?>"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                        <span class="visually-hidden" role="status"></span>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</section>

<div class="container home">
    <section class="card koleksi" aria-labelledby="koleksi-judul">
        <div>
            <h2 id="koleksi-judul"><?= Yii::t('app', 'Koleksi') ?></h2>
            <ul class="koleksi__daftar">
                <?php foreach ($collections as [$key, $icon, $label, $text]): ?>
                    <li><a href="<?= Url::to(["/dokumen/$key"]) ?>">
                        <i class="bi <?= $icon ?>" aria-hidden="true"></i>
                        <span><?= $label ?><small><?= $text ?></small></span>
                        <strong><?= $number($totals[$key]) ?></strong>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php if ($perTahun): ?>
            <div>
                <div class="koleksi__kepala">
                    <h2><?= Yii::t('app', 'Peraturan per tahun') ?> <small><?= array_key_first($perTahun) ?>–<?= array_key_last($perTahun) ?></small></h2>
                    <p class="status-row">
                        <?php foreach ($statusLabels as $status => $label): ?>
                            <a class="status status--<?= $status === 'Berlaku' ? 'on' : 'off' ?>" href="<?= Url::to(['/dokumen/index', 'DokumenSearch' => ['tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'status' => $status]]) ?>">
                                <?= $label ?>: <?= $number($statuses[$status] ?? 0) ?>
                            </a>
                        <?php endforeach; ?>
                    </p>
                </div>
                <ol class="tahun" data-tahun>
                    <?php foreach ($perTahun as $tahun => ['berlaku' => $berlaku, 'tidak' => $tidak]): ?>
                        <li><a href="<?= Url::to(['/dokumen/peraturan', 'DokumenSearch' => ['tahun_terbit' => $tahun]]) ?>">
                            <span class="visually-hidden"><?= Yii::t('app', '{tahun}: {n, number} peraturan, {b, number} berlaku', ['tahun' => (string) $tahun, 'n' => $berlaku + $tidak, 'b' => $berlaku]) ?></span>
                            <span class="tahun__batang" aria-hidden="true">
                                <b><?= $berlaku + $tidak ?></b>
                                <?php foreach (['tidak' => $tidak, 'berlaku' => $berlaku] as $bagian => $n): ?>
                                    <?php if ($n): ?><i class="tahun__<?= $bagian ?>" style="--h: <?= round($n / $terbanyak * 100, 1) ?>%"></i><?php endif; ?>
                                <?php endforeach; ?>
                            </span>
                            <span aria-hidden="true">’<?= substr((string) $tahun, -2) ?></span>
                        </a></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($topik): ?>
        <section aria-labelledby="topik-judul">
            <h2 class="section-title" id="topik-judul"><?= Yii::t('app', 'Cari menurut topik') ?></h2>
            <ul class="topik">
                <?php foreach ($topik as $t): ?>
                    <li><?= Html::a(
                        '<i class="bi bi-' . Html::encode($t['ikon']) . '" aria-hidden="true"></i> ' . $namaTopik($t['nama']) . ' <span>' . $number($t['jumlah']) . '<span class="visually-hidden"> ' . Yii::t('app', 'dokumen') . '</span></span>',
                        ['/dokumen/index', 'DokumenSearch' => ['judul' => $t['kata']]]
                    ) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <div class="split split--end">
        <section class="card tab" data-tab aria-label="<?= Yii::t('app', 'Dokumen Hukum') ?>">
            <div class="tab__baris" role="tablist">
                <?php foreach (array_keys($lists) as $i => $key): ?>
                    <button type="button" role="tab" id="tab-<?= $key ?>" aria-controls="panel-<?= $key ?>" aria-selected="<?= $i ? 'false' : 'true' ?>"<?= $i ? ' tabindex="-1"' : '' ?>><?= $lists[$key][0] ?></button>
                <?php endforeach; ?>
            </div>
            <?php foreach ($lists as $key => [$heading, $documents]): ?>
                <div role="tabpanel" id="panel-<?= $key ?>" aria-labelledby="tab-<?= $key ?>"<?= $key === array_key_first($lists) ? '' : ' data-tutup' ?>>
                    <h2><?= $heading ?></h2>
                    <ol class="rows">
                        <?php foreach (array_slice($documents, 0, 5) as $document): ?>
                            <li>
                                <?= Html::a(Terjemahan::sebaris($document->judul), ['/dokumen/view', 'id' => $document->id, 'slug' => $document->slug ?: null]) ?>
                                <?= Terjemahan::asli($document->judul) ?>
                                <p class="doc__meta">
                                    <span><?= Taksonomi::label($document->jenis_peraturan) ?></span>
                                    <span><?= Html::encode($document->tahun_terbit) ?></span>
                                    <?php if ($document->status === 'Tidak Berlaku'): ?>
                                        <span class="status status--off"><?= Yii::t('app', 'Tidak Berlaku') ?></span>
                                    <?php endif; ?>
                                </p>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endforeach; ?>
            <?= Html::a(Yii::t('app', 'Lihat semua dokumen'), ['/dokumen/index'], ['class' => 'btn']) ?>
        </section>

        <section aria-labelledby="layanan-judul">
            <h2 class="section-title" id="layanan-judul"><?= Yii::t('app', 'Layanan') ?></h2>
            <ul class="services">
                <?php foreach ([
                    ['bi-diagram-3', Yii::t('app', 'Pembentukan Peraturan'), Yii::t('app', 'Program penyusunan, rancangan, naskah akademik, dan risalah pembahasan.'), ['/dokumen/legislation-formation']],
                    ['bi-chat-square-text', Yii::t('app', 'Partisipasi Publik'), Yii::t('app', 'Sampaikan masukan atas rancangan peraturan.'), ['/dokumen/partisipasi']],
                    ['bi-bar-chart-line', Yii::t('app', 'Statistik'), Yii::t('app', 'Peraturan per jenis, tahun, dan status, serta data terbuka.'), ['/statistik/index']],
                    ['bi-images', Yii::t('app', 'Infografis'), Yii::t('app', 'Peraturan dalam gambar ringkas, lengkap dengan versi teks.'), ['/infografis/index']],
                    ['bi-emoji-smile', Yii::t('app', 'Survei Kepuasan'), Yii::t('app', 'Nilai layanan kami dalam satu menit.'), ['/site/survey']],
                    ['bi-universal-access', Yii::t('app', 'Aksesibilitas'), Yii::t('app', 'Teks besar, kontras, huruf mudah dibaca, dan bacakan halaman.'), ['/site/aksesibilitas']],
                ] as [$icon, $title, $text, $route]): ?>
                    <li><a class="service" href="<?= Url::to($route) ?>">
                        <i class="bi <?= $icon ?>" aria-hidden="true"></i>
                        <span class="service__body"><strong><?= $title ?></strong><small><?= $text ?></small></span>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <?php if ($perubahan || $rancangan): ?>
        <div class="columns">
            <?php if ($perubahan): ?>
                <section class="card">
                    <h2><?= Yii::t('app', 'Perubahan status terbaru') ?></h2>
                    <p class="muted card__lead"><?= Yii::t('app', 'Peraturan baru yang mencabut atau mengubah peraturan sebelumnya.') ?></p>
                    <ol class="rows">
                        <?php foreach ($perubahan as $p): ?>
                            <li>
                                <?= Html::a(Terjemahan::sebaris($p['dokumen']->judul), $tautan($p['dokumen'])) ?>
                                <?= Terjemahan::asli($p['dokumen']->judul) ?>
                                <?php foreach (['mencabut' => Yii::t('app', 'Mencabut'), 'mengubah' => Yii::t('app', 'Mengubah')] as $jenis => $label): ?>
                                    <?php if ($p[$jenis]): ?>
                                        <p class="ubah ubah--<?= $jenis ?>"><b><?= $label ?></b> <span><?= implode(', ', array_map($singkat, $p[$jenis])) ?></span></p>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endif; ?>
            <?php if ($rancangan): ?>
                <section class="card">
                    <h2><?= Yii::t('app', 'Sampaikan masukan') ?></h2>
                    <p class="muted card__lead"><?= Yii::t('app', 'Baca rancangan dan naskahnya, lalu tulis pendapat Anda di halaman dokumen.') ?></p>
                    <ol class="rows">
                        <?php foreach ($rancangan as $document): ?>
                            <li>
                                <?= Html::a(Terjemahan::sebaris($document->judul), $tautan($document)) ?>
                                <?= Terjemahan::asli($document->judul) ?>
                                <p class="doc__meta"><span><?= Taksonomi::label($document->jenis_peraturan) ?></span><span><?= Html::encode($document->tahun_terbit) ?></span></p>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                    <?= Html::a(Yii::t('app', 'Semua rancangan dan naskah'), ['/dokumen/partisipasi'], ['class' => 'btn card__kaki']) ?>
                </section>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($infografis): ?>
        <section>
            <div class="section-head">
                <h2><?= Yii::t('app', 'Infografis terbaru') ?></h2>
                <?= Html::a(Yii::t('app', 'Semua infografis'), ['/infografis/index']) ?>
            </div>
            <div class="infographic-grid infographic-grid--home">
                <?php foreach ($infografis as $item): ?>
                    <article class="card infographic-card">
                        <div class="infographic-card__image"><?= LazyImage::img('@web/common/dokumen/' . rawurlencode($item->kecil()), ['alt' => '', 'width' => 432, 'height' => 540]) ?></div>
                        <div class="infographic-card__body">
                            <h3><?= Html::a(Terjemahan::sebaris($item->judul), ['/infografis/view', 'id' => $item->id]) ?></h3>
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

    <section class="card paham" aria-labelledby="paham-judul">
        <div>
            <h2 id="paham-judul"><?= Yii::t('app', 'Memahami peraturan') ?></h2>
            <?php foreach ($tanya as $soal => $jawab): ?>
                <details class="tanya" name="tanya">
                    <summary><?= $soal ?> <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                    <p><?= $jawab ?></p>
                </details>
            <?php endforeach; ?>
        </div>
        <div>
            <h3><?= Yii::t('app', 'Tata urutan peraturan') ?></h3>
            <p class="muted"><?= Yii::t('app', 'Peraturan di bawah tidak boleh bertentangan dengan yang di atasnya.') ?></p>
            <ol class="jenjang">
                <?php foreach ($tataUrutan as $i => $nama): ?>
                    <li style="--i: <?= $i ?>"><?= $i === count($tataUrutan) - 1 ? Html::a($nama, ['/dokumen/peraturan', 'DokumenSearch' => ['jenis_peraturan' => 'PERATURAN DAERAH KABUPATEN']]) : $nama ?></li>
                <?php endforeach; ?>
            </ol>
            <p class="muted"><?= Yii::t('app', 'Menurut UU 12/2011 Pasal 7. Peraturan DPRD dan peraturan bupati diakui menurut Pasal 8.') ?></p>
        </div>
    </section>
</div>
