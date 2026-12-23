<?php

use common\components\LazyImage;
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
$this->title = $model->judul;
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
        <p class="doc__meta">
            <span><?= Html::encode($model->jenis_peraturan ?: $listName) ?></span>
            <?php if ($type === Dokumen::TYPE_PERATURAN && in_array($model->status, ['Berlaku', 'Tidak Berlaku'], true)): ?>
                <span class="status status--<?= $model->status === 'Berlaku' ? 'on' : 'off' ?>">
                    <?= $model->status === 'Berlaku' ? Yii::t('app', 'Berlaku') : Yii::t('app', 'Tidak Berlaku') ?>
                </span>
            <?php endif; ?>
        </p>
        <h1><?= Html::encode($model->judul) ?></h1>
        <?= $this->render('_counts', $documentStats) ?>
    </header>

    <div class="split split--end">
        <div class="stack">
            <section class="card">
                <h2><?= Yii::t('app', 'Rincian') ?></h2>
                <dl class="facts">
                    <?php foreach ($facts as $label => $value): ?>
                        <div><dt><?= $label ?></dt><dd><?= Html::encode($value ?? '-') ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <?= $this->render('_pdf-preview', ['files' => $downloads, 'abstract' => $model->abstrak, 'title' => $model->judul]) ?>

            <?php if ($type === Dokumen::TYPE_PERATURAN): ?>
                <?= $this->render('_status-matrix', ['model' => $model]) ?>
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
                                <li><?= Html::a(Html::encode($subject), ['/dokumen/index', 'DokumenSearch' => ['subyek' => $subject]]) ?></li>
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
            </ul>
        </aside>
    </div>
</article>
