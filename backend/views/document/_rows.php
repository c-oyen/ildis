<?php

use backend\components\KelengkapanReport;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $documents backend\models\DokumenJdih[] */
?>
<ul class="doc-rows">
    <?php foreach ($documents as $document): ?>
        <li>
            <div>
                <?= Html::a(Html::encode($document->judul, false), ['/' . KelengkapanReport::ROUTES[(int) $document->tipe_dokumen] . '/view', 'id' => $document->id]) ?>
                <span class="doc-meta"><?= Html::encode(implode(' · ', array_filter([$document->jenis_peraturan, $document->tahun_terbit])), false) ?></span>
            </div>
            <?php if (!$document->is_publish): ?>
                <span class="label label-warning">Menunggu verifikasi</span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
