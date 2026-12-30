<?php

use common\components\GambarKecil;
use common\components\LazyImage;
use common\components\TerjemahanMesin;
use frontend\components\Terjemahan;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model frontend\models\Berita */

$this->title = TerjemahanMesin::cari($model->judul) ?? $model->judul;
$summary = mb_strimwidth(html_entity_decode(strip_tags((string) $model->isi), ENT_QUOTES | ENT_HTML5), 0, 160, '...') ?: $model->judul;
$image = $model->image ? '@web/common/dokumen/' . rawurlencode($model->image) : null;
$canonicalUrl = Url::to(['/berita/view', 'id' => $model->id], true);
$this->params['canonical'] = $canonicalUrl;
$this->registerMetaTag(['name' => 'description', 'content' => $summary], 'description');
$social = ['og:title' => $model->judul, 'og:description' => $summary, 'og:type' => 'article', 'og:url' => $canonicalUrl];
if ($image) {
    $social['og:image'] = Url::to($image, true);
}
foreach ($social as $property => $value) {
    $this->registerMetaTag(['property' => $property, 'content' => $value], $property);
}
?>
<?= Html::script(Json::htmlEncode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => $model->judul,
    'description' => $summary,
    'datePublished' => $model->tanggal ? substr((string) $model->tanggal, 0, 10) : null,
    'dateModified' => $model->updated_at ? date('c', strtotime((string) $model->updated_at)) : null,
    'image' => $image ? Url::to($image, true) : null,
    'mainEntityOfPage' => $canonicalUrl,
])), ['type' => 'application/ld+json']) ?>
<?= Html::script(Json::htmlEncode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => Yii::t('app', 'Beranda'), 'item' => Url::to(['/site/index'], true)],
        ['@type' => 'ListItem', 'position' => 2, 'name' => Yii::t('app', 'Berita'), 'item' => Url::to(['/berita/index'], true)],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $model->judul, 'item' => $canonicalUrl],
    ],
]), ['type' => 'application/ld+json']) ?>
<article class="container page page--narrow">
    <?= $this->render('/layouts/_page-header', [
        'title' => $model->judul,
        'titleHtml' => Terjemahan::sebaris($model->judul),
        'lead' => $model->tanggal ? Yii::$app->formatter->asDate(substr($model->tanggal, 0, 10), 'long') : null,
        'trail' => [Yii::t('app', 'Berita') => ['/berita/index']],
    ]) ?>
    <?= Terjemahan::asli($model->judul) ?>
    <div class="actions doc-actions">
        <?= Html::a(
            '<i class="bi bi-universal-access" aria-hidden="true"></i> ' . Yii::t('app', 'Unduh Braille (.brf)'),
            ['/berita/braille', 'id' => $model->id],
            ['class' => 'btn btn--small btn--braille', 'type' => 'text/plain', 'aria-label' => Yii::t('app', 'Unduh Braille (.brf)') . ' — ' . $model->judul]
        ) ?>
    </div>
    <div class="card prose">
        <?php if ($image): ?><?= LazyImage::img(GambarKecil::url($model->image, 1200), ['class' => 'cover', 'alt' => ''], false) ?><?php endif; ?>
        <?= Terjemahan::blok($model->isi) ?>
    </div>
</article>
