<?php

use frontend\components\Taksonomi;
use frontend\components\Terjemahan;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model frontend\models\DokumenDataSubyek */
/* @var $files array<int, string> PDF names by document id */
/* @var $temuan array[] best page by document id, when the search looks inside documents */
/* @var $kutipan array<int, string> encoded passage of that page, words found in <mark> */

$file = $files[$model->id] ?? null;
?>
<article class="doc">
    <?php // The number people look for, large; the title has it too, so screen readers skip it ?>
    <p class="doc__nomor"><?php if (preg_match('/^\d{1,4}$/', (string) $model->nomor_peraturan)): ?><b aria-hidden="true"><?= $model->nomor_peraturan ?></b><?php endif; ?><span><?= Html::encode($model->tahun_terbit) ?></span></p>
    <div class="doc__isi">
    <p class="doc__meta">
        <span><?= $model->jenis_peraturan ? Taksonomi::label($model->jenis_peraturan) : Yii::t('app', 'Dokumen') ?></span>
        <span class="doc__tahun"><?= Html::encode($model->tahun_terbit) ?></span>
        <?php if ($model->status === 'Tidak Berlaku'): ?>
            <span class="status status--off"><?= Yii::t('app', 'Tidak Berlaku') ?></span>
        <?php endif; ?>
    </p>
    <h2><?= Html::a(Terjemahan::sebaris($model->judul), ['/dokumen/view', 'id' => $model->id, 'slug' => $model->slug ?: null]) ?></h2>
    <?= Terjemahan::asli($model->judul) ?>
    <?php if (isset($kutipan[$model->id])): ?>
        <?php $halaman = $temuan[$model->id]['halaman']; ?>
        <div class="doc__kutipan">
            <p lang="id"><?= $kutipan[$model->id] ?></p>
            <?= Html::a(
                '<i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> ' . Yii::t('app', 'Buka PDF di halaman {n}', ['n' => $halaman]),
                Url::to('@web/common/dokumen/') . rawurlencode($temuan[$model->id]['berkas']) . '#page=' . $halaman,
                ['target' => '_blank', 'rel' => 'noopener', 'aria-label' => Yii::t('app', 'Buka PDF di halaman {n}', ['n' => $halaman]) . ': ' . Terjemahan::teks($model->judul)]
            ) ?>
        </div>
    <?php endif; ?>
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
    </div>
</article>
