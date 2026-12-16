<?php

use yii\helpers\Html;

$versionPath = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'VERSION';
$appVersion = file_exists($versionPath) ? trim(file_get_contents($versionPath)) : 'dev';
$roles = Yii::$app->user->isGuest ? [] : Yii::$app->authManager->getAssignments(Yii::$app->user->id);
?>
<footer class="app-footer">
    <span>
        <?php foreach ($roles as $role): ?>
            <span class="label label-default"><?= Html::encode(ucfirst($role->roleName)) ?></span>
        <?php endforeach; ?>
    </span>
    <span>ILDIS <?= Html::encode($appVersion) ?></span>
</footer>
