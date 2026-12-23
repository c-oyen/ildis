<?php

use common\components\TerjemahDokumen;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model frontend\models\Dokumen */
/* @var $job common\models\TerjemahanDokumen */
/* @var $segmen common\models\TerjemahanSegmen[] */

$names = ['en' => Yii::t('app', 'Inggris'), 'zh-CN' => Yii::t('app', 'Mandarin')];
$this->title = Yii::t('app', 'Terjemahan {bahasa}', ['bahasa' => $names[$job->bahasa]]) . ': ' . $model->judul;
$this->registerMetaTag(['name' => 'robots', 'content' => 'noindex'], 'robots'); // the Indonesian page is the one to find
?>
<article class="container page">
    <header class="page-header page-header--doc">
        <nav aria-label="<?= Yii::t('app', 'Posisi halaman') ?>">
            <ol class="breadcrumb">
                <li><?= Html::a(Yii::t('app', 'Beranda'), ['/site/index']) ?></li>
                <li><?= Html::a(Html::encode(mb_strimwidth($model->judul, 0, 60, '…')), ['/dokumen/view', 'id' => $model->id, 'slug' => $model->getUrlSlug()]) ?></li>
            </ol>
        </nav>
        <p class="doc__meta"><span><?= Yii::t('app', 'Terjemahan tidak resmi') ?></span></p>
        <h1 lang="id"><?= Html::encode($model->judul) ?></h1>
    </header>

    <p class="alert alert--info translation-note" role="note">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <?= Yii::t('app', 'Terjemahan ini dibuat dengan bantuan mesin dan ditinjau petugas JDIH. Yang berlaku secara hukum adalah teks resmi berbahasa Indonesia.') ?>
        <?= Html::a(Yii::t('app', 'Unduh PDF'), ['/dokumen/terjemahan-pdf', 'id' => $model->id, 'bahasa' => $job->bahasa]) ?>
    </p>

    <ol class="translation">
        <?php foreach ($segmen as $s): ?>
            <li>
                <p lang="id"><?= nl2br(Html::encode($s->sumber)) ?></p>
                <p lang="<?= Html::encode($job->bahasa) ?>"><?= nl2br(Html::encode((string) $s->hasil)) ?></p>
            </li>
        <?php endforeach; ?>
    </ol>
</article>
