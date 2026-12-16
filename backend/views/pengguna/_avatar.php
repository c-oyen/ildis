<?php

use yii\helpers\Html;

/* @var $user common\models\User */
/* @var $class string|null */

$class = trim('avatar ' . ($class ?? ''));
?>
<?php if (!empty($user->picture) && is_file(Yii::getAlias('@common/dokumen/') . $user->picture)): ?>
    <img class="<?= $class ?>" src="/common/dokumen/<?= rawurlencode($user->picture) ?>" alt="">
<?php else: ?>
    <span class="<?= $class ?>" aria-hidden="true"><?= Html::encode(mb_strtoupper(mb_substr($user->username, 0, 2))) ?></span>
<?php endif; ?>
