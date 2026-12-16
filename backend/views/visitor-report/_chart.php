<?php

use dosamigos\chartjs\ChartJsAsset;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */

ChartJsAsset::register($this);
?>
<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Pengunjung 30 hari terakhir</h2></div>
    <div class="box-body chart-box"><canvas id="visitorTrendChart" role="img" aria-label="Grafik jumlah pengunjung per hari selama 30 hari terakhir"></canvas></div>
</section>
<script>
window.addEventListener('load', () => fetch(<?= Json::htmlEncode(Url::to(['ajax-chart'])) ?>)
    .then(res => res.json())
    .then(data => new Chart(document.getElementById('visitorTrendChart'), {
        type: 'line',
        data: data,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: { display: false },
            scales: {
                yAxes: [{ ticks: { beginAtZero: true, precision: 0, maxTicksLimit: 6 }, gridLines: { color: 'rgba(22,34,74,.08)', drawBorder: false } }],
                xAxes: [{ gridLines: { display: false }, ticks: { maxTicksLimit: 10, maxRotation: 0 } }]
            }
        }
    })));
</script>
