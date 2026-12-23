<?php

use frontend\components\Terjemahan;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model frontend\models\DokumenDataSubyek */
/* @var $files array<int, string> PDF names by document id */

$file = $files[$model->id] ?? null;
?>
<article class="doc">
    <p class="doc__meta">
        <span><?= $model->jenis_peraturan ? Terjemahan::sebaris($model->jenis_peraturan) : Yii::t('app', 'Dokumen') ?></span>
        <span><?= Html::encode($model->tahun_terbit) ?></span>
        <?php if ($model->status === 'Tidak Berlaku'): ?>
            <span class="status status--off"><?= Yii::t('app', 'Tidak Berlaku') ?></span>
        <?php endif; ?>
    </p>
    <h2><?= Html::a(Terjemahan::sebaris($model->judul), ['/dokumen/view', 'id' => $model->id, 'slug' => $model->slug ?: null]) ?></h2>
    <?= Terjemahan::asli($model->judul) ?>
    <div class="doc__foot">
        <?php if ($file): ?>
            <?= Html::a(
                '<i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> ' . Yii::t('app', 'Unduh'),
                ['/dokumen/download', 'id' => $file, 'docId' => $model->id],
                ['class' => 'btn btn--small', 'aria-label' => Yii::t('app', 'Unduh') . ': ' . Terjemahan::teks($model->judul)]
            ) ?>
        <?php endif; ?>
        <?php if (!empty($model->abstrak)): ?>
            <?= Html::a(
                '<i class="bi bi-file-earmark-text" aria-hidden="true"></i> ' . Yii::t('app', 'Abstrak'),
                ['/dokumen/download', 'id' => $model->abstrak, 'docId' => $model->id],
                ['class' => 'btn btn--small', 'aria-label' => Yii::t('app', 'Abstrak') . ': ' . Terjemahan::teks($model->judul)]
            ) ?>
        <?php endif; ?>
        <?= $this->render('_counts', ['views' => $model->hit_see, 'downloads' => $model->hit_download]) ?>
    </div>
</article>
