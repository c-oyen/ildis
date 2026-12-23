<?php

use common\components\TerjemahanMesin;
use yii\helpers\Html;
use yii\widgets\ListView;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $searchModel frontend\models\search\BeritaSearch */

$this->title = Yii::t('app', 'Berita');
$lead = Yii::t('app', 'Kabar dan kegiatan seputar hukum di daerah.');
$this->registerMetaTag(['name' => 'description', 'content' => $lead], 'description');
TerjemahanMesin::muat(array_column($dataProvider->getModels(), 'judul'));
TerjemahanMesin::muat(array_column($dataProvider->getModels(), 'isi'), 'html');
?>
<div class="container page">
    <?= $this->render('/layouts/_page-header', ['title' => $this->title, 'lead' => $lead]) ?>
    <?= Html::beginForm(['/berita/index'], 'get', ['class' => 'inline-search', 'role' => 'search']) ?>
        <?= Html::activeTextInput($searchModel, 'judul', ['type' => 'search', 'placeholder' => Yii::t('app', 'Cari berita'), 'aria-label' => Yii::t('app', 'Cari berita')]) ?>
        <button type="submit" class="btn btn--primary"><i class="bi bi-search" aria-hidden="true"></i> <?= Yii::t('app', 'Cari') ?></button>
    <?= Html::endForm() ?>
    <?= ListView::widget([
        'dataProvider' => $dataProvider,
        'itemOptions' => ['tag' => false],
        'itemView' => '_data',
        'layout' => "<div class=\"news-grid\">{items}</div>\n{pager}",
        'emptyText' => Yii::t('app', 'Belum ada berita.'),
        'emptyTextOptions' => ['class' => 'empty card'],
        'pager' => require Yii::getAlias('@frontend/views/dokumen/_pager.php'),
    ]) ?>
</div>
