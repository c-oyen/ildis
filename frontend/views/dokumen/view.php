<?php

use backend\models\Diseminasi;
use backend\models\DokumenTerkait;
use common\components\LazyImage;
use common\models\Infografis;
use common\components\TerjemahanMesin;
use common\models\MasukanPublik;
use common\models\TerjemahanDokumen;
use frontend\components\Terjemahan;
use frontend\models\DataLampiran;
use frontend\models\DataPengarang;
use frontend\models\DataSubyek;
use frontend\models\Dokumen;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model Dokumen */
/* @var $keywords string[] */
/* @var $documentStats array{views: int, downloads: int} */

$type = (int) $model->tipe_dokumen;
$date = static fn ($value) => $value ? Yii::$app->formatter->asDate(substr($value, 0, 10), 'long') : null;

$lists = [
    Dokumen::TYPE_PERATURAN => [Yii::t('app', 'Peraturan'), '/dokumen/peraturan'],
    Dokumen::TYPE_MONOGRAFI => [Yii::t('app', 'Monografi Hukum'), '/dokumen/monografi'],
    Dokumen::TYPE_ARTIKEL => [Yii::t('app', 'Artikel Hukum'), '/dokumen/artikel'],
    Dokumen::TYPE_PUTUSAN => [Yii::t('app', 'Putusan'), '/dokumen/putusan'],
];
[$listName, $listRoute] = $lists[$type] ?? [Yii::t('app', 'Dokumen Hukum'), '/dokumen/index'];

// Facts per type; empty ones are left out
$legalDates = $type === Dokumen::TYPE_PERATURAN ? [Yii::t('app', 'Tanggal penetapan'), Yii::t('app', 'Tanggal pengundangan')] : [];
$facts = match ($type) {
    Dokumen::TYPE_PERATURAN => [
        Yii::t('app', 'Nomor') => $model->nomor_peraturan,
        Yii::t('app', 'Tahun') => $model->tahun_terbit,
        Yii::t('app', 'Tanggal penetapan') => $date($model->tanggal_penetapan),
        Yii::t('app', 'Tanggal pengundangan') => $date($model->tanggal_pengundangan),
        Yii::t('app', 'Tempat penetapan') => $model->tempat_terbit,
        Yii::t('app', 'Penanda tangan') => $model->penandatanganan,
        Yii::t('app', 'Pemrakarsa / TEU Badan') => $model->pemrakarsa ?: $model->teu,
        Yii::t('app', 'Sumber') => $model->sumber,
    ],
    Dokumen::TYPE_MONOGRAFI => [
        Yii::t('app', 'Tahun') => $model->tahun_terbit,
        Yii::t('app', 'Penerbit') => $model->penerbit,
        Yii::t('app', 'Tempat terbit') => $model->tempat_terbit,
        'ISBN' => $model->isbn,
        Yii::t('app', 'Nomor panggil') => $model->nomor_panggil,
        Yii::t('app', 'Deskripsi fisik') => $model->deskripsi_fisik,
        Yii::t('app', 'Anotasi') => $model->sumber,
    ],
    Dokumen::TYPE_PUTUSAN => [
        Yii::t('app', 'Nomor putusan') => $model->nomor_peraturan,
        Yii::t('app', 'Lembaga peradilan') => $model->lembaga_peradilan,
        Yii::t('app', 'Tingkat proses') => $model->sub_klasifikasi,
        Yii::t('app', 'Klasifikasi perkara') => $model->klasifikasi,
        Yii::t('app', 'Amar putusan') => $model->amar_status,
        Yii::t('app', 'Tanggal musyawarah') => $date($model->tanggal_penetapan),
        Yii::t('app', 'Tanggal dibacakan') => $date($model->tanggal_dibacakan),
    ],
    default => [
        Yii::t('app', 'Tahun') => $model->tahun_terbit,
        Yii::t('app', 'Tempat terbit') => $model->tempat_terbit,
        Yii::t('app', 'Sumber') => $model->sumber,
    ],
} + [
    Yii::t('app', 'Bidang hukum') => $model->bidang_hukum,
    Yii::t('app', 'Bahasa') => $model->bahasa,
];
// Legal dates of a regulation always show; "-" says the date is not known
$facts = array_filter(
    $facts,
    static fn ($value, $label) => (trim((string) $value) !== '' && $value !== '-') || in_array($label, $legalDates, true),
    ARRAY_FILTER_USE_BOTH
);

$files = DataLampiran::find()->where(['id_dokumen' => $model->id])->orderBy(['urutan' => SORT_ASC, 'id' => SORT_ASC])->all();
$downloads = array_filter(array_column($files, 'dokumen_lampiran'));
$authors = DataPengarang::find()->where(['id_dokumen' => $model->id])->all();
$subjects = array_filter(array_unique(DataSubyek::find()->select('subyek')->where(['id_dokumen' => $model->id])->column()));

// Search engines and social media
// Regulation <-> its draft, explanatory text and minutes, linked in the admin (tab Pembentukan & Diseminasi)
$isRegulation = $type === Dokumen::TYPE_PERATURAN;
$relatedIds = $isRegulation
    ? DokumenTerkait::find()->select('id_dokumen_terkait')->where(['id_dokumen' => $model->id])->column()
    : DokumenTerkait::find()->select('id_dokumen')->where(['id_dokumen_terkait' => $model->id])->column();
// Only regulation <-> formation document: the Monografi tab "Dokumen Terkait" writes to the same table
$related = $relatedIds ? Dokumen::find()->where([
    'id' => $relatedIds, 'is_publish' => 1, 'tipe_dokumen' => $isRegulation ? Dokumen::TYPE_MONOGRAFI : Dokumen::TYPE_PERATURAN,
])->orderBy(['jenis_peraturan' => SORT_ASC, 'id' => SORT_ASC])->all() : [];
$spread = $isRegulation ? Diseminasi::find()->where(['id_dokumen' => $model->id])->orderBy(['tanggal' => SORT_DESC, 'id' => SORT_DESC])->all() : [];
$takesInput = MasukanPublik::opensFor($model->jenis_peraturan);
$translations = TerjemahanDokumen::find()->select('bahasa')->where(['id_dokumen' => $model->id, 'terbit' => 1])->column();
$infographic = $isRegulation ? Infografis::findPublished()->andWhere(['id_dokumen' => $model->id])->one() : null;
TerjemahanMesin::muat(array_merge([$model->judul, $model->jenis_peraturan, $model->bidang_hukum], $subjects, array_column($related, 'judul'), array_column($related, 'jenis_peraturan')));
$firstPdf = current(array_filter($downloads, static fn ($file) => preg_match('/\.pdf$/i', $file))) ?: null;
$translatedPdfs = TerjemahanMesin::berkas((int) $model->id, $firstPdf);

$this->title = Terjemahan::teks($model->judul);
$url = Url::to(['/dokumen/view', 'id' => $model->id, 'slug' => $model->getUrlSlug()], true);
$this->params['canonical'] = $url;
$summary = mb_strimwidth($model->judul, 0, 160, '...');
$this->registerMetaTag(['name' => 'description', 'content' => $summary], 'description');
if ($keywords) {
    $this->registerMetaTag(['name' => 'keywords', 'content' => implode(', ', $keywords)]);
}
$social = ['og:title' => $model->judul, 'og:description' => $summary, 'og:type' => 'article', 'og:url' => $url];
if ($model->gambar_sampul) {
    $social['og:image'] = Url::to('@web/common/dokumen/' . rawurlencode($model->gambar_sampul), true);
}
foreach ($social as $property => $value) {
    $this->registerMetaTag(['property' => $property, 'content' => $value], $property);
}
$breadcrumbs = Json::htmlEncode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => Yii::t('app', 'Beranda'), 'item' => Url::to(['/site/index'], true)],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $listName, 'item' => Url::to([$listRoute], true)],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $model->judul, 'item' => $url],
    ],
]);
$mainPdf = $downloads ? Url::to(['/dokumen/download', 'id' => reset($downloads), 'docId' => $model->id], true) : null;
$legalForce = match ($model->status) {
    'Berlaku' => 'https://schema.org/InForce',
    'Tidak Berlaku' => 'https://schema.org/NotInForce',
    default => null,
};
?>
<?= Html::script($breadcrumbs, ['type' => 'application/ld+json']) ?>
<?php if ($type === Dokumen::TYPE_PERATURAN): ?>
    <?= Html::script(Json::htmlEncode(array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Legislation',
        'name' => $model->judul,
        'url' => $url,
        'inLanguage' => 'id', // the document itself, not the interface
        'legislationType' => $model->jenis_peraturan ?: null,
        'legislationIdentifier' => $model->nomor_peraturan,
        'legislationDate' => $model->tanggal_penetapan ? substr($model->tanggal_penetapan, 0, 10) : null,
        'datePublished' => $model->tanggal_pengundangan ? substr($model->tanggal_pengundangan, 0, 10) : null,
        'legislationLegalForce' => $legalForce,
        'legislationResponsible' => ($model->pemrakarsa ?: $model->teu) ? ['@type' => 'GovernmentOrganization', 'name' => $model->pemrakarsa ?: $model->teu] : null,
        'legislationJurisdiction' => ['@type' => 'AdministrativeArea', 'name' => 'Indonesia'],
        'keywords' => $subjects ? implode(', ', $subjects) : null,
        'encoding' => $mainPdf && preg_match('/\.pdf$/i', reset($downloads)) ? ['@type' => 'MediaObject', 'encodingFormat' => 'application/pdf', 'contentUrl' => $mainPdf] : null,
    ])), ['type' => 'application/ld+json']) ?>
<?php endif; ?>

<article class="container page">
    <header class="page-header page-header--doc">
        <nav aria-label="<?= Yii::t('app', 'Posisi halaman') ?>">
            <ol class="breadcrumb">
                <li><?= Html::a(Yii::t('app', 'Beranda'), ['/site/index']) ?></li>
                <li><?= Html::a($listName, [$listRoute]) ?></li>
            </ol>
        </nav>
        <p class="doc__meta" data-listen-text>
            <span><?= $model->jenis_peraturan ? Terjemahan::sebaris($model->jenis_peraturan) : $listName ?></span>
            <?php if ($type === Dokumen::TYPE_PERATURAN && in_array($model->status, ['Berlaku', 'Tidak Berlaku'], true)): ?>
                <span class="status status--<?= $model->status === 'Berlaku' ? 'on' : 'off' ?>">
                    <?= $model->status === 'Berlaku' ? Yii::t('app', 'Berlaku') : Yii::t('app', 'Tidak Berlaku') ?>
                </span>
            <?php endif; ?>
        </p>
        <h1 data-listen-text><?= Terjemahan::sebaris($model->judul) ?></h1>
        <?= Terjemahan::asli($model->judul) ?>
        <?= $this->render('_counts', $documentStats) ?>
        <?php // Regulation read aloud for visitors who cannot read the screen; site.js shows it where the browser can speak ?>
        <div class="actions listen" data-listen hidden>
            <button type="button" class="btn btn--primary btn--small" data-listen-play aria-label="<?= Yii::t('app', 'Dengarkan rincian dokumen') ?>">
                <i class="bi bi-volume-up" aria-hidden="true"></i> <?= Yii::t('app', 'Dengarkan') ?>
            </button>
            <button type="button" class="btn btn--small" data-listen-pause disabled>
                <i class="bi bi-pause-fill" aria-hidden="true"></i> <?= Yii::t('app', 'Jeda') ?>
            </button>
            <button type="button" class="btn btn--small" data-listen-stop disabled>
                <i class="bi bi-stop-fill" aria-hidden="true"></i> <?= Yii::t('app', 'Berhenti') ?>
            </button>
        </div>
        <p class="muted" data-listen-none hidden><?= Yii::t('app', 'Browser ini tidak dapat membacakan teks. Gunakan pembaca layar, atau buka halaman ini di Chrome, Edge, atau Safari.') ?></p>
    </header>

    <div class="split split--end">
        <div class="stack">
            <section class="card" data-listen-text>
                <h2><?= Yii::t('app', 'Rincian') ?></h2>
                <dl class="facts">
                    <?php foreach ($facts as $label => $value): ?>
                        <div><dt><?= $label ?></dt><dd><?= $label === Yii::t('app', 'Bidang hukum') ? Terjemahan::sebaris($value) : Html::encode($value ?? '-') ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <?= $this->render('_pdf-preview', ['files' => $downloads, 'abstract' => $model->abstrak, 'title' => $model->judul]) ?>

            <?php if ($type === Dokumen::TYPE_PERATURAN): ?>
                <?= $this->render('_status-matrix', ['model' => $model]) ?>
            <?php endif; ?>

            <?php if ($related || $spread): ?>
                <section class="card">
                    <?php if ($related): ?>
                        <h2><?= $isRegulation ? Yii::t('app', 'Dokumen pembentukan') : Yii::t('app', 'Peraturan yang dibentuk') ?></h2>
                        <ul class="files">
                            <?php foreach ($related as $doc): ?>
                                <li><?= Html::a(
                                    '<i class="bi bi-diagram-3" aria-hidden="true"></i> <span>' . Terjemahan::sebaris($doc->judul)
                                    . '<br><small class="muted">' . Terjemahan::sebaris($doc->jenis_peraturan) . '</small></span>',
                                    ['/dokumen/view', 'id' => $doc->id, 'slug' => $doc->getUrlSlug()]
                                ) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($spread): ?>
                        <h2><?= Yii::t('app', 'Diseminasi') ?></h2>
                        <?php if ($infographic): ?>
                            <?= Html::a(
                                LazyImage::img('@web/common/dokumen/' . rawurlencode($infographic->kecil()), ['alt' => $infographic->judul, 'class' => 'doc-infographic', 'width' => 432, 'height' => 540]),
                                ['/infografis/view', 'id' => $infographic->id]
                            ) ?>
                        <?php endif; ?>
                        <ul class="files">
                            <?php foreach ($spread as $item): ?>
                                <li><?= Html::a(
                                    '<i class="bi bi-megaphone" aria-hidden="true"></i> <span>' . Html::encode($item->judul)
                                    . '<br><small class="muted">' . Html::encode(Yii::t('app', $item->bentuk)) . ' · ' . Yii::$app->formatter->asDate($item->tanggal, 'medium') . '</small></span>',
                                    $item->url,
                                    ['target' => '_blank', 'rel' => 'noopener noreferrer nofollow']
                                ) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($translations): ?>
                <section class="card">
                    <h2><?= Yii::t('app', 'Terjemahan tidak resmi') ?></h2>
                    <ul class="files">
                        <?php foreach ($translations as $bahasa): ?>
                            <li><?= Html::a(
                                '<i class="bi bi-translate" aria-hidden="true"></i> <span>' . ($bahasa === 'en' ? 'English' : '中文') . '<br><small class="muted">' . Yii::t('app', 'Ditinjau petugas JDIH; teks resmi tetap berbahasa Indonesia.') . '</small></span>',
                                ['/dokumen/terjemahan', 'id' => $model->id, 'bahasa' => $bahasa],
                                ['hreflang' => $bahasa]
                            ) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if ($takesInput): ?>
                <section class="card" id="masukan">
                    <h2><?= Yii::t('app', 'Sampaikan masukan') ?></h2>
                    <p class="muted" id="masukan-note">
                        <?= Yii::t('app', 'Masukan Anda dibaca tim pembentukan peraturan. Nama dan e-mail tidak ditampilkan dan hanya dipakai untuk menanggapi.') ?>
                        <?= Html::a(Yii::t('app', 'Kebijakan Privasi'), ['/site/privasi']) ?>.
                    </p>
                    <p class="muted"><?= Yii::t('app', 'Kolom bertanda * wajib diisi.') ?></p>
                    <?= Html::beginForm(['/dokumen/masukan', 'id' => $model->id], 'post') ?>
                        <div class="field">
                            <label for="masukan-nama"><?= Yii::t('app', 'Nama') ?> <span class="required" aria-hidden="true">*</span></label>
                            <input type="text" id="masukan-nama" name="MasukanPublik[nama]" maxlength="100" required autocomplete="name">
                        </div>
                        <div class="field">
                            <label for="masukan-email"><?= Yii::t('app', 'E-mail (opsional)') ?></label>
                            <input type="email" id="masukan-email" name="MasukanPublik[email]" maxlength="255" autocomplete="email">
                        </div>
                        <div class="field">
                            <label for="masukan-isi"><?= Yii::t('app', 'Masukan') ?> <span class="required" aria-hidden="true">*</span></label>
                            <textarea id="masukan-isi" name="MasukanPublik[isi]" rows="6" minlength="10" maxlength="5000" required aria-describedby="masukan-isi-hint masukan-note"></textarea>
                            <p class="muted" id="masukan-isi-hint"><?= Yii::t('app', 'Minimal 10 karakter, maksimal 5.000 karakter.') ?></p>
                        </div>
                        <div class="hp" aria-hidden="true">
                            <label for="masukan-website">Website</label>
                            <input type="text" id="masukan-website" name="MasukanPublik[website]" tabindex="-1" autocomplete="off">
                        </div>
                        <button type="submit" class="btn btn--primary"><?= Yii::t('app', 'Kirim masukan') ?></button>
                    <?= Html::endForm() ?>
                </section>
            <?php endif; ?>

            <?php if ($authors || $subjects): ?>
                <section class="card">
                    <?php if ($authors): ?>
                        <h2><?= Yii::t('app', 'Tajuk entri utama') ?></h2>
                        <dl class="facts">
                            <?php foreach ($authors as $author): ?>
                                <div>
                                    <dt><?= Html::encode($author->tipePengarang?->name) ?></dt>
                                    <dd><?= Html::encode($author->namaPengarang?->name) ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php endif; ?>
                    <?php if ($subjects): ?>
                        <h2><?= Yii::t('app', 'Subjek') ?></h2>
                        <ul class="tags">
                            <?php foreach ($subjects as $subject): ?>
                                <li><?= Html::a(Terjemahan::sebaris($subject), ['/dokumen/index', 'DokumenSearch' => ['subyek' => $subject]]) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>

        <aside class="card sticky">
            <?php if ($model->gambar_sampul): ?>
                <?= LazyImage::img('@web/common/dokumen/' . rawurlencode($model->gambar_sampul), ['class' => 'cover', 'alt' => '']) ?>
            <?php endif; ?>
            <h2><?= Yii::t('app', 'Unduh berkas') ?></h2>
            <?php if (!$downloads && !$model->abstrak): ?>
                <p class="empty"><?= Yii::t('app', 'Berkas belum tersedia.') ?></p>
            <?php endif; ?>
            <ul class="files">
                <?php foreach ($downloads as $file): ?>
                    <li><?= Html::a(
                        '<i class="bi bi-file-earmark' . match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
                            'pdf' => '-pdf', 'jpg', 'jpeg', 'png', 'webp' => '-image', 'docx', 'odt' => '-word', 'xlsx', 'xls', 'ods' => '-excel', 'pptx' => '-ppt', default => '',
                        } . '" aria-hidden="true"></i> <span>' . Html::encode($file) . '</span>',
                        ['/dokumen/download', 'id' => $file, 'docId' => $model->id]
                    ) ?></li>
                <?php endforeach; ?>
                <?php if ($model->abstrak): ?>
                    <li><?= Html::a(
                        '<i class="bi bi-file-earmark-text" aria-hidden="true"></i> <span>' . Yii::t('app', 'Abstrak') . '</span>',
                        ['/dokumen/download', 'id' => $model->abstrak, 'docId' => $model->id]
                    ) ?></li>
                <?php endif; ?>
                <?php foreach ($translatedPdfs as $language => $file): ?>
                    <li><?= Html::a(
                        '<i class="bi bi-translate" aria-hidden="true"></i> <span>' . Yii::t('app', 'Unduh terjemahan mesin ({bahasa})', ['bahasa' => strtoupper(TerjemahanMesin::BAHASA[$language] ?? $language)]) . '</span>',
                        ['/dokumen/download', 'id' => $file, 'docId' => $model->id],
                        ['hreflang' => $language, 'type' => 'application/pdf']
                    ) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($translatedPdfs): ?>
                <p class="muted"><?= Yii::t('app', 'Terjemahan mesin dapat keliru. Teks yang sah adalah dokumen berbahasa Indonesia.') ?></p>
            <?php endif; ?>
        </aside>
    </div>
</article>
