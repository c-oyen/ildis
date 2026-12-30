<?php

use frontend\components\Terjemahan;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model common\models\Infografis */
/* @var $dokumen frontend\models\Dokumen|null */

$this->title = $model->judul;
$image = Url::to('@web/common/dokumen/' . rawurlencode($model->gambar), true);
$canonical = Url::to(['/infografis/view', 'id' => $model->id], true);
$summary = mb_strimwidth($model->teks, 0, 160, '...');
$this->params['canonical'] = $canonical;
$this->registerMetaTag(['name' => 'description', 'content' => $summary], 'description');
foreach (['og:title' => $model->judul, 'og:description' => $summary, 'og:type' => 'article', 'og:url' => $canonical, 'og:image' => $image] as $property => $value) {
    $this->registerMetaTag(['property' => $property, 'content' => $value], $property);
}
?>
<?= Html::script(Json::htmlEncode([
    '@context' => 'https://schema.org',
    '@type' => 'ImageObject',
    'name' => $model->judul,
    'description' => $model->teks,
    'contentUrl' => $image,
    'datePublished' => $model->tanggal,
    'inLanguage' => 'id',
]), ['type' => 'application/ld+json']) ?>
<article class="container page">
    <header class="page-header page-header--doc">
        <nav aria-label="<?= Yii::t('app', 'Posisi halaman') ?>">
            <ol class="breadcrumb">
                <li><?= Html::a(Yii::t('app', 'Beranda'), ['/site/index']) ?></li>
                <li><?= Html::a(Yii::t('app', 'Infografis'), ['/infografis/index']) ?></li>
            </ol>
        </nav>
        <h1><?= Terjemahan::sebaris($model->judul) ?></h1>
    </header>
    <div class="split split--end">
        <figure class="card infographic">
            <img src="<?= Html::encode($image) ?>" alt="<?= Html::encode($model->judul) ?>" aria-describedby="infografis-teks" width="1080" height="1350">
            <figcaption>
                <time datetime="<?= Html::encode($model->tanggal) ?>"><?= Yii::$app->formatter->asDate($model->tanggal, 'long') ?></time>
            </figcaption>
        </figure>
        <aside class="card sticky">
            <h2><?= Yii::t('app', 'Versi teks') ?></h2>
            <p id="infografis-teks" lang="id"><?= nl2br(Html::encode($model->teks)) ?></p>
            <ul class="files">
                <?php if ($dokumen): ?>
                    <li><?= Html::a(
                        '<i class="bi bi-file-earmark-text" aria-hidden="true"></i> <span>' . Yii::t('app', 'Baca peraturannya') . '<br><small class="muted">' . Terjemahan::sebaris($dokumen->judul) . '</small></span>',
                        ['/dokumen/view', 'id' => $dokumen->id, 'slug' => $dokumen->getUrlSlug()]
                    ) ?></li>
                <?php endif; ?>
                <li><?= Html::a(
                    '<i class="bi bi-download" aria-hidden="true"></i> <span>' . Yii::t('app', 'Unduh gambar') . '</span>',
                    $image,
                    ['download' => $model->gambar]
                ) ?></li>
                <li><?= Html::a(
                    '<span class="braille-pill" aria-hidden="true">BRF</span> <span>' . Yii::t('app', 'Unduh Braille (.brf)')
                    . '<br><small class="muted">' . Yii::t('app', 'Untuk layar atau pencetak Braille') . '</small></span>',
                    ['/infografis/braille', 'id' => $model->id],
                    ['type' => 'text/plain', 'aria-label' => Yii::t('app', 'Unduh Braille (.brf)') . ' — ' . $model->judul]
                ) ?></li>
            </ul>
        </aside>
    </div>
</article>
