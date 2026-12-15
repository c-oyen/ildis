<?php

use backend\components\KelengkapanReport;
use kartik\grid\GridView;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $report KelengkapanReport */
/* @var $masalah string|null */
/* @var $feed array */
/* @var $dataProvider yii\data\ArrayDataProvider */

$this->title = 'Kelengkapan Dokumen JDIH';
$this->params['breadcrumbs'][] = $this->title;

$types = $report->typeCounts();
?>
<?= $this->render('_feed', ['feed' => $feed]) ?>

<div class="stat-grid">
    <?php foreach ($report->issueCounts() as $issue => $count): ?>
        <?= Html::a(
            '<span class="stat-label">' . KelengkapanReport::ISSUES[$issue] . '</span>'
            . '<span class="stat-value">' . Yii::$app->formatter->asInteger($count) . '</span>',
            ['koleksi', 'masalah' => $masalah === $issue ? null : $issue],
            ['class' => 'stat-card', 'aria-current' => $masalah === $issue ? 'true' : null]
        ) ?>
    <?php endforeach; ?>
</div>

<p class="text-muted">
    Terpublikasi:
    <?php foreach (KelengkapanReport::ROUTES as $type => $route): ?>
        <?= ucfirst($route) ?> <strong><?= Yii::$app->formatter->asInteger($types[$type]) ?></strong>&ensp;
    <?php endforeach; ?>
</p>

<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'panel' => [
        'type' => GridView::TYPE_PRIMARY,
        'heading' => '<h3 class="panel-title">' . (KelengkapanReport::ISSUES[$masalah] ?? 'Dokumen yang perlu dilengkapi') . '</h3>',
    ],
    'toolbar' => ['{export}', '{toggleData}'],
    'summary' => 'Ditampilkan {begin} - {end} dari {totalCount} Data',
    'emptyText' => 'Tidak ada dokumen dengan masalah ini.',
    'columns' => [
        [
            'attribute' => 'judul',
            'format' => 'raw',
            'value' => static function ($d) {
                $route = KelengkapanReport::ROUTES[$d['tipe']] ?? null;
                $title = Html::encode($d['judul']);

                return $route ? Html::a($title, ["/$route/view", 'id' => $d['id']]) : $title;
            },
        ],
        'jenis',
        'tahun',
        [
            'label' => 'Yang kurang',
            'headerOptions' => ['style' => 'min-width: 260px'],
            'format' => 'raw',
            'value' => static function ($d) {
                return implode(' ', array_map(static fn ($issue) => Html::tag(
                    'span',
                    KelengkapanReport::ISSUES[$issue],
                    [
                        'class' => 'label ' . (in_array($issue, ['tanggal', 'schema', 'file'], true) ? 'label-danger' : 'label-default'),
                        'title' => $issue === 'schema' ? $d['schema'] : null,
                    ]
                ), $d['issues']));
            },
        ],
    ],
]) ?>
