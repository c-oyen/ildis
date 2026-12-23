<?php

use common\components\GambarKecil;
use common\components\LazyImage;
use common\components\TerjemahanMesin;
use frontend\components\Terjemahan;
use yii\helpers\Html;
use yii\helpers\StringHelper;

/* @var $this yii\web\View */
/* @var $model frontend\models\Berita */

$translated = TerjemahanMesin::cari($model->isi, 'html');
$excerpt = html_entity_decode(strip_tags((string) ($translated ?? $model->isi)), ENT_QUOTES | ENT_HTML5);
?>
<article class="card news">
    <div class="news__image">
        <?php if ($model->image): ?>
            <?= LazyImage::img(GambarKecil::url($model->image, 640), ['alt' => '']) ?>
        <?php endif; ?>
    </div>
    <div class="news__body">
        <time datetime="<?= Html::encode($model->tanggal) ?>"><?= $model->tanggal ? Yii::$app->formatter->asDate(substr($model->tanggal, 0, 10), 'long') : '' ?></time>
        <h3><?= Html::a(Terjemahan::sebaris($model->judul), ['/berita/view', 'id' => $model->id]) ?></h3>
        <?= Terjemahan::asli($model->judul) ?>
        <p<?= Yii::$app->language === 'id' ? '' : ' lang="' . ($translated === null ? 'id' : Yii::$app->language) . '"' ?>><?= Html::encode(StringHelper::truncateWords($excerpt, 22)) ?></p>
    </div>
</article>
