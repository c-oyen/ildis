<?php

use yii\helpers\Html;

/* @var $user common\models\User */

$roles = Yii::$app->authManager->getRolesByUser($user->id);
?>
<?php foreach ($roles as $role): ?>
    <span class="label label-role"><?= Html::encode(ucfirst($role->name)) ?></span>
<?php endforeach; ?>
<?php if (!$roles): ?><span class="label label-warning">Belum punya peran</span><?php endif; ?>
