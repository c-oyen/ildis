<?php

use yii\helpers\Html;

/* @var $this \yii\web\View */
/* @var $rows array<string, int> */
/* @var $nama callable|null label => text shown for it */
/* @var $links array<string, array|string>|null label => address of the documents behind the bar */
/* @var $showPercent bool|null show share percentage alongside each bar */

$nama ??= static fn ($label) => $label;
$showPercent = !empty($showPercent);
$max = max(1, ...array_values($rows ?: [0]));
$sum = max(1, array_sum($rows));
?>
<dl class="bars<?= $showPercent ? ' bars--rich' : '' ?>">
    <?php foreach ($rows as $label => $value): ?>
        <div>
            <dt>
                <span><?= isset($links[$label]) ? Html::a(Html::encode($nama($label)), $links[$label]) : Html::encode($nama($label)) ?></span>
                <?php if ($showPercent): ?>
                    <span class="bars__meta">
                        <strong><?= Yii::$app->formatter->asInteger($value) ?></strong>
                        <small><?= Yii::$app->formatter->asPercent($value / $sum, 1) ?></small>
                    </span>
                <?php endif; ?>
            </dt>
            <dd>
                <?php if ($showPercent): ?>
                    <span class="bars__track" aria-hidden="true"><span class="bars__bar" style="--size: <?= round($value / $max * 100, 2) ?>%"></span></span>
                <?php else: ?>
                    <?php if ($value > 0): ?><span class="bars__bar" style="--size: <?= round($value / $max * 100, 2) ?>%" aria-hidden="true"></span><?php endif; ?>
                    <?= Yii::$app->formatter->asInteger($value) ?>
                <?php endif; ?>
            </dd>
        </div>
    <?php endforeach; ?>
</dl>
