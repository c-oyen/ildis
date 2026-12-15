<?php
use dosamigos\chartjs\ChartJsAsset;
use yii\helpers\Json;
use yii\helpers\Url;

ChartJsAsset::register($this);
?>

<div class='card'>
    <div class='card-header'>
        <h3 class='card-title'>Tren Kunjungan (30 Hari)</h3>
    </div>
    <div class='card-body'>
        <canvas id='visitorTrendChart'></canvas>
    </div>
</div>
<script>
window.addEventListener('load', () => fetch(<?= Json::htmlEncode(Url::to(['ajax-chart'])) ?>)
    .then(res => res.json())
    .then(data => {
        new Chart(document.getElementById('visitorTrendChart'), {
            type: 'line',
            data: data,
            options: { responsive: true }
        });
    }));
</script>
