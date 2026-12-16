<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $files string[] */
/* @var $abstract string|null */
/* @var $title string */

$isPdf = static fn ($file) => (bool) preg_match('/\.pdf$/i', (string) $file);
$previews = array_filter([
    Yii::t('app', 'Pratinjau dokumen') => current(array_filter($files, $isPdf)) ?: null,
    Yii::t('app', 'Pratinjau abstrak') => $isPdf($abstract) ? $abstract : null,
]);
?>
<?php foreach ($previews as $label => $file): ?>
    <?php $url = Url::to('@web/common/dokumen/') . rawurlencode($file) ?>
    <?php // A closed <details> does not load the lazy iframe, so the PDF costs nothing until it is opened ?>
    <details class="card preview">
        <summary><i class="bi bi-eye" aria-hidden="true"></i> <?= $label ?> <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
        <?php // Phones: Android shows no PDF inside a page (site.js removes the iframe there), iOS only the first page ?>
        <p class="preview__open"><?= Html::a('<i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> ' . Yii::t('app', 'Buka PDF'), $url, ['class' => 'btn', 'target' => '_blank', 'rel' => 'noopener']) ?></p>
        <iframe src="<?= Html::encode($url) ?>" title="<?= $label ?>: <?= Html::encode($title) ?>" loading="lazy"></iframe>
    </details>
<?php endforeach; ?>
