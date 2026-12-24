<?php

use kartik\grid\GridView;
use yii\data\ArrayDataProvider;
use yii\helpers\Html;

/**
 * What a list looks like once it has rows. The rows live in the view that calls this and never in the database:
 * made-up public input or survey answers would count in the reports.
 *
 * @var yii\web\View $this
 * @var array $columns
 * @var array $rows
 */
?>
<section class="box contoh" aria-labelledby="contoh-judul">
    <div class="box-header with-border">
        <h2 class="box-title" id="contoh-judul">Contoh tampilan</h2>
        <span class="kinerja-sub">Bukan data sungguhan dan tidak tersimpan. Contoh ini hilang sendiri setelah ada data.</span>
    </div>
    <div inert>
        <?= GridView::widget([
            'dataProvider' => new ArrayDataProvider(['allModels' => $rows, 'sort' => false]),
            'bordered' => false,
            'striped' => false,
            'responsiveWrap' => false,
            'layout' => '{items}',
            'export' => false,
            'columns' => array_values(array_filter($columns, static fn ($column) => ($column['label'] ?? '') !== 'Aksi')),
        ]) ?>
    </div>
</section>
