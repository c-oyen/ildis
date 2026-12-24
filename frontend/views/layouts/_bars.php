<?php

use yii\helpers\Html;

/* @var $this \yii\web\View */
/* @var $rows array<string, int> */
/* @var $nama callable|null label => text shown for it */
/* @var $links array<string, array|string>|null label => address of the documents behind the bar */

$nama ??= static fn ($label) => $label;
$max = max(1, ...array_values($rows ?: [0]));
?>
<dl class="bars">
    <?php foreach ($rows as $label => $value): ?>
        <div>
            <dt><?= isset($links[$label]) ? Html::a(Html::encode($nama($label)), $links[$label]) : Html::encode($nama($label)) ?></dt>
            <dd>
                <?php if ($value > 0): ?><span class="bars__bar" style="--size: <?= round($value / $max * 100, 2) ?>%" aria-hidden="true"></span><?php endif; ?>
                <?= Yii::$app->formatter->asInteger($value) ?>
            </dd>
        </div>
    <?php endforeach; ?>
</dl>
