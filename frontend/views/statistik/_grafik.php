<?php

use common\components\StatistikService;
use yii\helpers\Html;
use yii\helpers\Json;

/* @var $this \yii\web\View */
/* @var $id string */
/* @var $title string chart name, also the table caption */
/* @var $type string 'kolom' (columns, one series) or 'garis' (lines) */
/* @var $labels array<string|int, string> x key => shown label */
/* @var $series array[] each ['name' => string, 'slot' => int 1-4, 'values' => array<x key, int>] */
/* @var $maxLabels int how many x labels fit */
/* @var $xHeading string heading of the first table column */

$number = static fn ($n) => Yii::$app->formatter->asInteger($n);
$keys = array_keys($labels);
$count = count($keys);
$max = 0;
foreach ($series as $s) {
    $max = max($max, ...array_values($s['values'] ?: [0]));
}
$ticks = StatistikService::skala($max);
$top = end($ticks);
$y = static fn (int $value) => round($value / $top * 100, 3); // percent of the plot height
$every = max(1, (int) ceil($count / max(1, $maxLabels ?? 8)));

// What a screen reader hears instead of the picture: highest and latest value of every series
$summary = [];
foreach ($series as $s) {
    $peak = array_search(max($s['values']), $s['values'], true);
    $summary[] = Yii::t('app', '{series}: tertinggi {max} ({at}), terakhir {last} ({lastAt}).', [
        'series' => $s['name'],
        'max' => $number($s['values'][$peak]),
        'at' => $labels[$peak],
        'last' => $number(end($s['values'])),
        'lastAt' => $labels[array_key_last($s['values'])],
    ]);
}
$peakKey = $type === 'kolom' ? array_search(max($series[0]['values']), $series[0]['values'], true) : null;
?>
<figure class="viz" id="<?= $id ?>">
    <?php if (count($series) > 1): ?>
        <ul class="viz-legend">
            <?php foreach ($series as $i => $s): ?>
                <li data-series="<?= $i ?>"><span class="viz-key viz-key--line viz-s<?= (int) $s['slot'] ?>" aria-hidden="true"></span><?= Html::encode($s['name']) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <div class="viz-chart">
        <div class="viz-y" aria-hidden="true">
            <?php foreach ($ticks as $tick): ?>
                <span style="--y: <?= $y($tick) ?>%"><?= $number($tick) ?></span>
            <?php endforeach; ?>
        </div>
        <div class="viz-plot viz-plot--<?= $type ?>" role="img" data-chart
             aria-label="<?= Html::encode($title . '. ' . implode(' ', $summary)) ?>" style="--n: <?= $count ?>">
            <?php foreach ($ticks as $tick): ?>
                <span class="viz-grid<?= $tick === 0 ? ' viz-grid--base' : '' ?>" style="--y: <?= $y($tick) ?>%"></span>
            <?php endforeach; ?>
            <?php if ($type === 'garis'): ?>
                <svg class="viz-lines" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                    <defs>
                        <?php foreach ($series as $i => $s): ?>
                            <linearGradient id="<?= Html::encode($id . '-grad-' . $i) ?>" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="currentColor" stop-opacity="0.22"/>
                                <stop offset="100%" stop-color="currentColor" stop-opacity="0.01"/>
                            </linearGradient>
                        <?php endforeach; ?>
                    </defs>
                    <?php foreach ($series as $i => $s): ?>
                        <?php
                        $points = [];
                        $firstX = null;
                        $lastX = null;
                        foreach ($keys as $n => $key) {
                            $px = round(($n + .5) / $count * 100, 3);
                            $py = round(100 - $y((int) ($s['values'][$key] ?? 0)), 3);
                            $firstX ??= $px;
                            $lastX = $px;
                            $points[] = "{$px} {$py}";
                        }
                        ?>
                        <g class="viz-s<?= (int) $s['slot'] ?>" data-series="<?= $i ?>">
                            <?php if ($count > 1 && $firstX !== null && $lastX !== null): ?>
                                <path class="viz-area" d="M<?= $firstX ?> 100 L<?= implode(' L', $points) ?> L<?= $lastX ?> 100 Z" fill="url(#<?= Html::encode($id . '-grad-' . $i) ?>)"/>
                            <?php endif; ?>
                            <path class="viz-line" d="M<?= implode(' L', $points) ?>"/>
                            <?php if ($count <= 31): ?>
                                <path class="viz-dot-ring" d="M<?= implode(' h0 M', $points) ?> h0"/>
                                <path class="viz-dot" d="M<?= implode(' h0 M', $points) ?> h0"/>
                            <?php endif; ?>
                        </g>
                    <?php endforeach; ?>
                </svg>
                <span class="viz-cross" hidden></span>
            <?php endif; ?>
            <div class="viz-slots">
                <?php foreach ($keys as $key): ?>
                    <?php
                    $rows = [];
                    foreach ($series as $s) {
                        $rows[] = [$s['name'], $number($s['values'][$key] ?? 0), (int) $s['slot']];
                    }
                    ?>
                    <span class="viz-slot" data-tip="<?= Html::encode(Json::encode(['t' => (string) $labels[$key], 'r' => $rows])) ?>">
                        <?php if ($type === 'kolom'): ?>
                            <?php $value = (int) ($series[0]['values'][$key] ?? 0); ?>
                            <span class="viz-bar viz-s<?= (int) $series[0]['slot'] ?>" style="--h: <?= $y($value) ?>%"></span>
                            <?php if ($key === $peakKey || $key === array_key_last($labels)): ?>
                                <span class="viz-val" style="--h: <?= $y($value) ?>%"><?= $number($value) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="viz-x" aria-hidden="true" style="--n: <?= $count ?>">
            <?php foreach ($keys as $n => $key): ?>
                <?php $shown = $n % $every === 0; ?>
                <span<?= $shown ? (intdiv($n, $every) % 2 ? ' class="viz-x--minor"' : '') : ' class="viz-x--off"' ?>><?= Html::encode($labels[$key]) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <details class="viz-table">
        <summary><?= Yii::t('app', 'Lihat tabel data') ?></summary>
        <div class="table-wrap" tabindex="0" role="region" aria-label="<?= Html::encode($title) ?>">
            <table>
                <caption class="visually-hidden"><?= Html::encode($title) ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= Html::encode($xHeading) ?></th>
                        <?php foreach ($series as $s): ?><th scope="col"><?= Html::encode($s['name']) ?></th><?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($keys as $key): ?>
                        <tr>
                            <th scope="row"><?= Html::encode($labels[$key]) ?></th>
                            <?php foreach ($series as $s): ?><td><?= $number($s['values'][$key] ?? 0) ?></td><?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </details>
</figure>
