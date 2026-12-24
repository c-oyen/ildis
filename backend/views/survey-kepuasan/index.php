<?php

use backend\components\Ui;
use common\models\MasterKepuasan;
use common\models\SurveyKepuasan;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\SurveyKepuasanSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $aggregate array */

$answers = MasterKepuasan::optionList();
$canDelete = Helper::checkRoute('delete');
$stats = [
    'Responden' => [Yii::$app->formatter->asInteger($aggregate['total'] ?? 0), 'jawaban masuk'],
    'Nilai rata-rata' => [$aggregate['average'] ?? 0, 'dari 5'],
    'Indeks kepuasan (IKM)' => [$aggregate['ikmIndex'] ?? 0, 'dari 100'],
];
?>
<div class="stat-grid">
    <?php foreach ($stats as $label => [$value, $note]): ?>
        <div class="stat-card">
            <span class="stat-label"><?= $label ?></span>
            <span class="stat-value"><?= Html::encode((string) $value) ?></span>
            <span class="stat-note"><?= $note ?></span>
        </div>
    <?php endforeach; ?>
</div>
<?= $this->render('/master/_list', [
    'title' => 'Survei Kepuasan',
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'filters' => ['tingkat_kepuasan' => ['Semua jawaban', $answers]],
    'empty' => 'Belum ada jawaban survei.',
    'contoh' => [
        new SurveyKepuasan(['tingkat_kepuasan' => 5, 'isi' => 'Contoh: peraturan yang saya cari cepat ditemukan.', 'ip_address' => '192.0.2.10', 'created_at' => date('Y-m-d 09:15:00')]),
        new SurveyKepuasan(['tingkat_kepuasan' => 3, 'isi' => 'Contoh: beberapa PDF lama masih kurang jelas.', 'ip_address' => '192.0.2.11', 'created_at' => date('Y-m-d 08:00:00', strtotime('-1 day'))]),
    ],
    'columns' => [
        [
            'attribute' => 'tingkat_kepuasan',
            'label' => 'Jawaban',
            'format' => 'raw',
            'contentOptions' => ['class' => 'doc-cell'],
            'value' => static fn ($row) => Html::a(Html::encode($answers[$row->tingkat_kepuasan] ?? $row->tingkat_kepuasan), ['view', 'id' => $row->id])
                . ((string) $row->isi !== '' ? Html::tag('span', Html::encode($row->isi), ['class' => 'doc-meta']) : ''),
        ],
        ['attribute' => 'ip_address', 'label' => 'Alamat IP'],
        ['attribute' => 'created_at', 'label' => 'Waktu', 'contentOptions' => ['class' => 'nowrap'], 'value' => static fn ($row) => $row->created_at ? Yii::$app->formatter->asDatetime($row->created_at, 'd MMM y, HH.mm') : '-'],
        [
            'label' => 'Aksi',
            'format' => 'raw',
            'hiddenFromExport' => true,
            'visible' => $canDelete,
            'contentOptions' => ['class' => 'row-actions'],
            'value' => static fn ($row) => Ui::delete(['delete', 'id' => $row->id], 'Hapus jawaban ini? Nilai rata-rata ikut berubah.'),
        ],
    ],
]) ?>
