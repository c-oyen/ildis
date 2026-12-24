<?php

use common\components\LazyImage;
use frontend\components\Terjemahan;
use yii\helpers\Html;
use yii\widgets\ListView;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = Yii::t('app', 'Infografis');
$lead = Yii::t('app', 'Peraturan dan data hukum daerah dalam gambar yang ringkas. Setiap infografis disertai versi teks.');
$this->registerMetaTag(['name' => 'description', 'content' => $lead], 'description');
?>
<div class="container page">
    <?= $this->render('/layouts/_page-header', ['title' => $this->title, 'lead' => $lead]) ?>
    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'itemOptions' => ['tag' => false],
        'itemView' => static fn ($model) => '<article class="card infographic-card">'
            . '<div class="infographic-card__image">' . LazyImage::img('@web/common/dokumen/' . rawurlencode($model->kecil()), ['alt' => '', 'width' => 432, 'height' => 540]) . '</div>'
            . '<div class="infographic-card__body"><time datetime="' . Html::encode($model->tanggal) . '">' . Yii::$app->formatter->asDate($model->tanggal, 'long') . '</time>'
            . '<h2>' . Html::a(Terjemahan::sebaris($model->judul), ['/infografis/view', 'id' => $model->id]) . '</h2></div></article>',
        'layout' => "<div class=\"infographic-grid\">{items}</div>\n{pager}",
        'emptyText' => Yii::t('app', 'Belum ada infografis.'),
        'emptyTextOptions' => ['class' => 'empty card'],
        'pager' => require Yii::getAlias('@frontend/views/dokumen/_pager.php'),
    ]) ?>
</div>
