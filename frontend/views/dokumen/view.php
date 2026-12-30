<?php

use backend\models\Diseminasi;
use backend\models\DokumenTerkait;
use common\components\BrailleDokumen;
use common\components\LazyImage;
use common\models\Infografis;
use common\components\TerjemahanMesin;
use common\models\MasukanPublik;
use common\models\TerjemahanDokumen;
use frontend\components\Taksonomi;
use frontend\components\Terjemahan;
use frontend\models\DataLampiran;
use frontend\models\DataPengarang;
use frontend\models\DataStatus;
use frontend\models\DataSubyek;
use frontend\models\Dokumen;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model Dokumen */
/* @var $keywords string[] */
/* @var $documentStats array{views: int, downloads: int} */
/* @var $masukan MasukanPublik|null input that was refused: shown again with its errors, so nothing has to be typed twice */

$type = (int) $model->tipe_dokumen;
$date = static fn ($value) => $value ? Yii::$app->formatter->asDate(substr($value, 0, 10), 'long') : null;

$lists = [
    Dokumen::TYPE_PERATURAN => [Yii::t('app', 'Peraturan'), '/dokumen/peraturan'],
    Dokumen::TYPE_MONOGRAFI => [Yii::t('app', 'Monografi Hukum'), '/dokumen/monografi'],
    Dokumen::TYPE_ARTIKEL => [Yii::t('app', 'Artikel Hukum'), '/dokumen/artikel'],
    Dokumen::TYPE_PUTUSAN => [Yii::t('app', 'Putusan Pengadilan'), '/dokumen/putusan'],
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
        Yii::t('app', 'Pemrakarsa') => $model->pemrakarsa,
        Yii::t('app', 'T.E.U. Badan') => $model->teu,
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

// Stored in Indonesian whatever the language of the page; dates and numbers are not
$data = array_filter([$model->tempat_terbit, $model->penandatanganan, $model->pemrakarsa, $model->teu, $model->sumber, $model->penerbit, $model->deskripsi_fisik,
    $model->lembaga_peradilan, $model->sub_klasifikasi, $model->klasifikasi, $model->amar_status, $model->bahasa]);
$singkatan = match (strtok((string) $model->sumber, ' ')) {
    'LD' => Yii::t('app', 'LD = Lembaran Daerah, terbitan resmi tempat peraturan daerah diundangkan.'),
    'BD' => Yii::t('app', 'BD = Berita Daerah, terbitan resmi tempat peraturan bupati dan peraturan lain diundangkan.'),
    default => null,
};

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
TerjemahanMesin::muat(array_merge([$model->judul], $subjects, array_column($related, 'judul')));
$firstPdf = current(array_filter($downloads, static fn ($file) => preg_match('/\.pdf$/i', $file))) ?: null;
$translatedPdfs = TerjemahanMesin::berkas((int) $model->id, $firstPdf);
$braille = BrailleDokumen::untukDokumen((int) $model->id);
$hasBraille = $braille !== null && ($braille['brf'] !== null || $braille['pdf'] !== null);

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
// What this regulation repeals or amends, for search engines; only published documents
$hubungan = static fn (string $status) => array_map(
    static fn (Dokumen $d) => ['@type' => 'Legislation', 'name' => $d->judul, 'url' => Url::to(['/dokumen/view', 'id' => $d->id, 'slug' => $d->slug ?: null], true)],
    Dokumen::find()->where(['is_publish' => 1, 'id' => DataStatus::find()->select('id_dokumen_target')
        ->where(['id_dokumen' => $model->id, 'status_peraturan' => $status])->andWhere(['>', 'id_dokumen_target', ''])->column()])->all()
);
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
        'legislationRepeals' => $hubungan('mencabut') ?: null,
        'legislationChanges' => $hubungan('mengubah') ?: null,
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
            <span><?= $model->jenis_peraturan ? Taksonomi::label($model->jenis_peraturan) : $listName ?></span>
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
        <div class="actions doc-actions">
            <?php if ($downloads || $model->abstrak || $hasBraille): ?>
                <?php // The files stand last in the reading order, and below everything else on a phone ?>
                <a class="btn btn--small" href="#unduh"><i class="bi bi-download" aria-hidden="true"></i> <?= Yii::t('app', 'Unduh berkas') ?></a>
            <?php endif; ?>
            <button type="button" class="btn btn--small" data-salin="<?= Html::encode(rtrim($model->judul, '. ') . '.' . (trim((string) $model->sumber, ' -') !== '' ? ' ' . trim($model->sumber) . '.' : '') . ' ' . $url) ?>" data-pesan="<?= Yii::t('app', 'Kutipan disalin') ?>" hidden>
                <i class="bi bi-quote" aria-hidden="true"></i> <?= Yii::t('app', 'Salin kutipan') ?>
            </button>
            <button type="button" class="btn btn--small" data-bagikan="<?= Html::encode($url) ?>" data-judul="<?= Html::encode($this->title) ?>" data-pesan="<?= Yii::t('app', 'Tautan disalin') ?>" hidden>
                <i class="bi bi-share" aria-hidden="true"></i> <?= Yii::t('app', 'Bagikan') ?>
            </button>
            <button type="button" class="btn btn--small" data-simpan="<?= Html::encode(Url::to(['/dokumen/view', 'id' => $model->id, 'slug' => $model->slug ?: null])) ?>" data-judul="<?= Html::encode($model->judul) ?>" data-on="<?= Yii::t('app', 'Disimpan di browser ini') ?>" data-off="<?= Yii::t('app', 'Dihapus dari daftar') ?>" aria-pressed="false" hidden>
                <i class="bi bi-bookmark" aria-hidden="true"></i> <?= Yii::t('app', 'Simpan') ?>
            </button>
            <div class="actions" data-listen hidden>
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
        </div>
        <p class="muted" data-listen-none hidden><?= Yii::t('app', 'Browser ini tidak dapat membacakan teks. Gunakan pembaca layar, atau buka halaman ini di Chrome, Edge, atau Safari.') ?></p>
    </header>

    <div class="split split--end">
        <div class="stack">
            <section class="card" data-listen-text>
                <h2><?= Yii::t('app', 'Rincian') ?></h2>
                <dl class="facts">
                    <?php foreach ($facts as $label => $value): ?>
                        <div><dt><?= $label ?></dt><dd><?= $label === Yii::t('app', 'Bidang hukum') ? Taksonomi::label($value) : (in_array($value, $data, true) ? Terjemahan::sebaris($value) : Html::encode($value ?? '-')) ?><?php if ($singkatan && $value === $model->sumber): ?><small><?= $singkatan ?></small><?php endif; ?></dd></div>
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
                                    . '<br><small class="muted">' . Taksonomi::label($doc->jenis_peraturan) . '</small></span>',
                                    ['/dokumen/view', 'id' => $doc->id, 'slug' => $doc->getUrlSlug()]
                                ) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($spread): ?>
                        <h2><?= Yii::t('app', 'Diseminasi') ?></h2>
                        <?php if ($infographic): ?>
                            <?= Html::a(
                                LazyImage::img('@web/common/dokumen/' . rawurlencode($infographic->kecil()), ['alt' => '', 'class' => 'doc-infographic', 'width' => 432, 'height' => 540]),
                                ['/infografis/view', 'id' => $infographic->id],
                                ['tabindex' => -1, 'aria-hidden' => 'true'] // the list below has the same link with its name
                            ) ?>
                        <?php endif; ?>
                        <ul class="files">
                            <?php foreach ($spread as $item): ?>
                                <li><?= Html::a(
                                    '<i class="bi bi-megaphone" aria-hidden="true"></i> <span>' . Terjemahan::sebaris($item->judul)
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
                    <?php
                    // An error is tied to its field, and the first one takes the focus when the page opens
                    $keliru = array_key_first($masukan?->getErrors() ?? []);
                    $isian = static fn (string $f) => is_string($masukan?->$f) ? Html::encode($masukan->$f) : '';
                    $salah = static fn (string $f, string $ket = '') => Html::renderTagAttributes([
                        'aria-describedby' => trim(($masukan?->hasErrors($f) ? "masukan-$f-salah " : '') . $ket) ?: null,
                        'aria-invalid' => $masukan?->hasErrors($f) ? 'true' : null,
                        'autofocus' => $keliru === $f,
                    ]);
                    $pesan = static fn (string $f) => $masukan?->hasErrors($f)
                        ? Html::tag('p', Html::encode($masukan->getFirstError($f)), ['class' => 'field__error', 'id' => "masukan-$f-salah"]) : '';
                    ?>
                    <?= Html::beginForm(['/dokumen/masukan', 'id' => $model->id], 'post') ?>
                        <div class="field">
                            <label for="masukan-nama"><?= Yii::t('app', 'Nama') ?> <span class="required" aria-hidden="true">*</span></label>
                            <input type="text" id="masukan-nama" name="MasukanPublik[nama]" maxlength="100" required autocomplete="name" value="<?= $isian('nama') ?>"<?= $salah('nama') ?>>
                            <?= $pesan('nama') ?>
                        </div>
                        <div class="field">
                            <label for="masukan-email"><?= Yii::t('app', 'E-mail (opsional)') ?></label>
                            <input type="email" id="masukan-email" name="MasukanPublik[email]" maxlength="255" autocomplete="email" value="<?= $isian('email') ?>"<?= $salah('email') ?>>
                            <?= $pesan('email') ?>
                        </div>
                        <div class="field">
                            <label for="masukan-isi"><?= Yii::t('app', 'Masukan') ?> <span class="required" aria-hidden="true">*</span></label>
                            <textarea id="masukan-isi" name="MasukanPublik[isi]" rows="6" minlength="10" maxlength="5000" required<?= $salah('isi', 'masukan-isi-hint masukan-note') ?>><?= "\n" . $isian('isi') ?></textarea>
                            <?= $pesan('isi') ?>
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

        <aside class="card sticky" id="unduh" tabindex="-1" aria-labelledby="unduh-judul">
            <?php if ($model->gambar_sampul): ?>
                <?= LazyImage::img('@web/common/dokumen/' . rawurlencode($model->gambar_sampul), ['class' => 'cover', 'alt' => '']) ?>
            <?php endif; ?>
            <h2 id="unduh-judul"><?= Yii::t('app', 'Unduh berkas') ?></h2>
            <?php if (!$downloads && !$model->abstrak && !$hasBraille): ?>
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
            <?php if ($hasBraille): ?>
                <?php
                $brfSub = match ($braille['brf_sumber']) {
                    'petugas' => Yii::t('app', 'Disiapkan petugas JDIH'),
                    'pdf' => Yii::t('app', 'Otomatis dari teks PDF'),
                    'ocr' => Yii::t('app', 'Otomatis dari pindaian (OCR)'),
                    default => Yii::t('app', 'Ringkasan metadata dokumen'),
                };
                $brfLabel = $braille['brf_sumber'] === 'meta'
                    ? Yii::t('app', 'Unduh ringkasan Braille (.brf)')
                    : Yii::t('app', 'Unduh Braille (.brf)');
                ?>
                <div class="braille-box">
                    <h3 class="braille-box__title"><i class="bi bi-universal-access" aria-hidden="true"></i> <?= Yii::t('app', 'Format aksesibel (Braille)') ?></h3>
                    <ul class="files files--braille">
                        <?php if ($braille['brf'] !== null): ?>
                            <li><?= Html::a(
                                '<span class="braille-pill" aria-hidden="true">BRF</span> <span>' . $brfLabel
                                . '<br><small class="muted">' . $brfSub . ' · ' . Yii::$app->formatter->asShortSize((int) $braille['brf_size'], 1) . '</small></span>',
                                ['/dokumen/download', 'id' => $braille['brf'], 'docId' => $model->id],
                                ['type' => 'text/plain', 'aria-label' => $brfLabel . ' — ' . $model->judul]
                            ) ?></li>
                        <?php endif; ?>
                        <?php if ($braille['pdf'] !== null): ?>
                            <li><?= Html::a(
                                '<span class="braille-pill braille-pill--pdf" aria-hidden="true">PDF</span> <span>' . Yii::t('app', 'Unduh PDF Braille')
                                . '<br><small class="muted">' . Yii::t('app', 'Disiapkan petugas JDIH') . ' · ' . Yii::$app->formatter->asShortSize((int) $braille['pdf_size'], 1) . '</small></span>',
                                ['/dokumen/download', 'id' => $braille['pdf'], 'docId' => $model->id],
                                ['type' => 'application/pdf', 'aria-label' => Yii::t('app', 'Unduh PDF Braille') . ' — ' . $model->judul]
                            ) ?></li>
                        <?php endif; ?>
                    </ul>
                    <?php if ($braille['brf'] !== null && $braille['brf_sumber'] !== 'petugas'): ?>
                        <p class="muted braille-box__note">
                            <?= $braille['brf_sumber'] === 'ocr'
                                ? Yii::t('app', 'Berkas .brf dibuat otomatis dari hasil pindaian (OCR) untuk layar atau pencetak Braille dan dapat mengandung kekeliruan ketik. Teks resmi tetap salinan PDF.')
                                : Yii::t('app', 'Berkas .brf dibuat otomatis untuk layar atau pencetak Braille. Teks resmi tetap salinan PDF berbahasa Indonesia.') ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</article>
