<?php

use common\components\HtmlSanitizer;
use common\components\LazyImage;

/* @var $this yii\web\View */
/* @var $title string */
/* @var $html string|null text written in the admin */
/* @var $image string|null file name in common/dokumen */

$this->title = $title;
?>
<div class="container page page--narrow">
    <?= $this->render('/layouts/_page-header', ['title' => $title]) ?>
    <article class="card prose">
        <?php if (!empty($image)): ?>
            <?= LazyImage::img('@web/common/dokumen/' . rawurlencode($image), ['alt' => $title]) ?>
        <?php elseif (trim(strip_tags((string) ($html ?? ''), '<img>')) !== ''): ?>
            <?= HtmlSanitizer::purify($html) ?>
        <?php else: ?>
            <p class="empty"><?= Yii::t('app', 'Halaman ini belum diisi.') ?></p>
        <?php endif; ?>
    </article>
</div>
