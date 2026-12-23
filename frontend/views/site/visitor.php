<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $stats array<string, array{unique: int, total: int}> */

$this->title = Yii::t('app', 'Statistik Pengunjung');
$number = static fn ($n) => Yii::$app->formatter->asInteger((int) $n);
$periods = [
    Yii::t('app', 'Hari ini') => ['today', 'yesterday'],
    Yii::t('app', 'Minggu ini') => ['week', 'lastWeek'],
    Yii::t('app', 'Bulan ini') => ['month', 'lastMonth'],
    Yii::t('app', 'Tahun ini') => ['year', 'lastYear'],
    Yii::t('app', 'Semua waktu') => ['allTime', null],
];
?>
<div class="container page">
    <?= $this->render('/layouts/_page-header', ['title' => $this->title, 'trail' => [Yii::t('app', 'Statistik') => ['/statistik/index']]]) ?>
    <div class="card table-wrap">
        <table>
            <caption class="visually-hidden"><?= Html::encode($this->title) ?></caption>
            <thead><tr>
                <th scope="col"><?= Yii::t('app', 'Periode') ?></th>
                <th scope="col"><?= Yii::t('app', 'Pengunjung unik') ?></th>
                <th scope="col"><?= Yii::t('app', 'Periode sebelumnya') ?></th>
                <th scope="col"><?= Yii::t('app', 'Total kunjungan') ?></th>
            </tr></thead>
            <tbody>
                <?php foreach ($periods as $label => [$now, $before]): ?>
                    <tr>
                        <th scope="row"><?= $label ?></th>
                        <td><?= $number($stats[$now]['unique']) ?></td>
                        <td><?= $before ? $number($stats[$before]['unique']) : '–' ?></td>
                        <td><?= $number($stats[$now]['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
