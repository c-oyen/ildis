<?php

/**
 * Google Analytics (GA4) metadata hook for JDIH satker deployments.
 *
 * Strictly opt-in: does NOT connect to googletagmanager.com until the visitor
 * grants analytics consent in site.js. Set GA_MEASUREMENT_ID in .env (e.g. G-ABC123XYZ).
 *
 * @var yii\web\View $this
 */

use yii\helpers\Html;

$gaId = trim((string) (Yii::$app->params['ga.measurementId'] ?? ''));

$isPlaceholder = $gaId === ''
    || strcasecmp($gaId, 'ISI_MEASUREMENT_ID_DI_SINI') === 0
    || preg_match('/^G-X+$/i', $gaId);

if ($isPlaceholder) {
    return;
}
?>
<meta name="jdih-ga-id" content="<?= Html::encode($gaId) ?>">
