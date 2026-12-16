<?php

use yii\helpers\ArrayHelper;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $cards array */
/* @var $comparisons array */

$this->title = 'Statistik Pengunjung';
$this->params['breadcrumbs'][] = $this->title;
$number = static fn ($stat, string $key) => (int) ArrayHelper::getValue($stat, $key);
$format = [Yii::$app->formatter, 'asInteger'];
$labels = ['daily' => 'Hari ini', 'weekly' => 'Minggu ini', 'monthly' => 'Bulan ini', 'yearly' => 'Tahun ini', 'all_time' => 'Semua waktu'];
$periods = ['today_vs_yesterday' => 'Hari ini dan kemarin', 'this_week_vs_last_week' => 'Minggu ini dan minggu lalu', 'this_month_vs_last_month' => 'Bulan ini dan bulan lalu'];
?>
<div class="stat-grid">
    <?php foreach ($labels as $key => $label): ?>
        <div class="stat-card">
            <span class="stat-label"><?= $label ?></span>
            <span class="stat-value"><?= $format($number($cards[$key], 'unique_visits')) ?></span>
            <span class="stat-note">pengunjung, <?= $format($number($cards[$key], 'total_visits')) ?> kunjungan</span>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->render('_chart') ?>
<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Bandingkan periode</h2></div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th scope="col">Periode</th><th scope="col">Pengunjung</th><th scope="col">Sebelumnya</th><th scope="col">Perubahan</th></tr></thead>
            <tbody>
            <?php foreach ($comparisons as $key => $item): ?>
                <?php [$now, $before] = [$number($item['current'], 'unique_visits'), $number($item['previous'], 'unique_visits')]; ?>
                <tr>
                    <td><?= Html::encode($periods[$key] ?? $key) ?></td>
                    <td><strong><?= $format($now) ?></strong></td>
                    <td><?= $format($before) ?></td>
                    <td><?php if ($before > 0): ?><span class="label <?= $now >= $before ? 'label-success' : 'label-warning' ?>"><?= sprintf('%+d%%', round(($now - $before) / $before * 100)) ?></span><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
