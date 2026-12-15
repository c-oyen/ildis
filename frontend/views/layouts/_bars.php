<?php

use yii\helpers\Html;

/* @var $this \yii\web\View */
/* @var $rows array<string, int> */

$max = max(1, ...array_values($rows ?: [0]));
?>
<dl class="bars">
    <?php foreach ($rows as $label => $value): ?>
        <div>
            <dt><?= Html::encode($label) ?></dt>
            <dd>
                <span class="bars__bar" style="--size: <?= round($value / $max * 100, 2) ?>%" aria-hidden="true"></span>
                <?= Yii::$app->formatter->asInteger($value) ?>
            </dd>
        </div>
    <?php endforeach; ?>
</dl>
