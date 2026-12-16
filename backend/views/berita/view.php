<?php

use backend\components\Ui;
use common\components\HtmlSanitizer;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\Berita */

$this->title = $model->judul;
$this->params['breadcrumbs'][] = ['label' => 'Berita', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Rincian';
$public = (string) $model->status !== '0';
?>
<section class="box">
    <div class="box-header with-border head-actions">
        <span><?= Ui::state($public, 'Terbit', 'Tidak terbit') ?> <span class="text-muted"><?= Yii::$app->formatter->asDate($model->tanggal, 'd MMMM y') ?></span></span>
        <?= Html::a('<i class="fa fa-mail-reply" aria-hidden="true"></i> Kembali', ['index'], ['class' => 'btn btn-default']) ?>
        <?php if ($public): ?><?= Html::a('Lihat di portal', '/berita/view?id=' . $model->id, ['class' => 'btn btn-default', 'target' => '_blank']) ?><?php endif; ?>
        <?php if (Helper::checkRoute('update')): ?><?= Html::a('Ubah', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?><?php endif; ?>
        <?php if (Helper::checkRoute('delete')): ?>
            <?= Html::a('Hapus', ['delete', 'id' => $model->id], ['class' => 'btn btn-danger', 'data-method' => 'post', 'data-confirm' => 'Hapus berita ini? Tindakan ini tidak dapat dibatalkan.']) ?>
        <?php endif; ?>
    </div>
    <div class="box-body article">
        <?php if ($model->image): ?><?= Html::img('/common/dokumen/' . rawurlencode($model->image), ['alt' => 'Foto berita', 'class' => 'article-cover']) ?><?php endif; ?>
        <?= HtmlSanitizer::purify($model->isi) ?>
    </div>
</section>
