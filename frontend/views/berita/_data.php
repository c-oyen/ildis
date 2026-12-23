<?php

use common\components\LazyImage;
use yii\helpers\Html;
use yii\helpers\StringHelper;

/* @var $this yii\web\View */
/* @var $model frontend\models\Berita */

$excerpt = html_entity_decode(strip_tags((string) $model->isi), ENT_QUOTES | ENT_HTML5);
?>
<article class="card news">
    <div class="news__image">
        <?php if ($model->image): ?>
            <?= LazyImage::img('@web/common/dokumen/' . rawurlencode($model->image), ['alt' => '']) ?>
        <?php endif; ?>
    </div>
    <div class="news__body">
        <time datetime="<?= Html::encode($model->tanggal) ?>"><?= $model->tanggal ? Yii::$app->formatter->asDate(substr($model->tanggal, 0, 10), 'long') : '' ?></time>
        <h3 lang="id"><?= Html::a(Html::encode($model->judul), ['/berita/view', 'id' => $model->id]) ?></h3>
        <p lang="id"><?= Html::encode(StringHelper::truncateWords($excerpt, 22)) ?></p>
    </div>
</article>
