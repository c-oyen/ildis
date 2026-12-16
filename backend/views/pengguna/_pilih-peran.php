<?php

use common\components\Access;
use yii\helpers\Html;

/* @var $form backend\models\PenggunaForm */
/* @var $disabled bool */

$error = $form->getFirstError('peran');
?>
<fieldset class="choice-list<?= $error ? ' has-error' : '' ?>"<?= $disabled ? ' disabled' : '' ?>>
    <legend>Peran</legend>
    <?php foreach (Access::roles() as $role): ?>
        <label class="choice">
            <?= Html::radio(Html::getInputName($form, 'peran'), $form->peran === $role->name, ['value' => $role->name, 'required' => true]) ?>
            <span><strong><?= Html::encode(ucfirst($role->name)) ?></strong><small><?= Html::encode($role->description) ?></small></span>
        </label>
    <?php endforeach; ?>
    <?php if ($error): ?><p class="help-block"><?= Html::encode($error) ?></p><?php endif; ?>
</fieldset>
