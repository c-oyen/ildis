<?php

use backend\components\Berkas;
use backend\components\Ui;
use backend\models\PenyimpananSearch;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var PenyimpananSearch $searchModel
 * @var yii\data\ArrayDataProvider $dataProvider
 * @var array $files every file, from Penyimpanan::daftar()
 */

$all = $files;
$unused = array_filter($all, static fn (array $file) => $file['uses'] === []);
$size = static fn (array $files) => Yii::$app->formatter->asShortSize(array_sum(array_column($files, 'size')), 1);
$canDelete = Helper::checkRoute('/penyimpanan/hapus');
?>
<p class="doc-meta storage-summary">
    <?= count($all) ?> berkas, <?= $size($all) ?>.
    <?php if ($unused): ?>
        <?= Html::a(count($unused) . ' tidak dipakai (' . $size($unused) . ')', ['index', 'status' => 'tidak']) ?>: berkas yang dilepas dari dokumen atau diganti. Berkas yang dipakai tidak dapat dihapus.
    <?php endif; ?>
</p>
<?= $this->render('/master/_list', [
    'title' => 'Penyimpanan Berkas',
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'search' => 'nama',
    'placeholder' => 'Cari nama berkas',
    'filters' => ['status' => ['Semua berkas', PenyimpananSearch::STATUS]],
    'empty' => 'Belum ada berkas.',
    'columns' => [
        [
            'attribute' => 'name',
            'label' => 'Berkas',
            'format' => 'raw',
            'contentOptions' => ['class' => 'doc-cell berkas-name'],
            'value' => static fn (array $file) => '<i class="fa ' . Berkas::ikon($file['name']) . '" aria-hidden="true"></i> '
                . Html::a(Html::encode($file['name']), ['download', 'id' => $file['name']], ['target' => '_blank', 'rel' => 'noopener']),
        ],
        [
            'label' => 'Dipakai di',
            'format' => 'raw',
            'contentOptions' => ['class' => 'storage-uses'],
            'value' => static fn (array $file) => $file['uses'] === []
                ? Ui::state(false, '', 'Tidak dipakai')
                : implode('', array_map(static fn (array $use) => Html::tag('span', $use['url'] ? Html::a(Html::encode($use['label']), $use['url']) : Html::encode($use['label']), ['class' => 'doc-meta']), $file['uses'])),
        ],
        ['attribute' => 'size', 'label' => 'Ukuran', 'contentOptions' => ['class' => 'nowrap'], 'value' => static fn (array $file) => Yii::$app->formatter->asShortSize($file['size'], 1)],
        ['attribute' => 'time', 'label' => 'Diunggah', 'contentOptions' => ['class' => 'nowrap'], 'value' => static fn (array $file) => Yii::$app->formatter->asDate($file['time'], 'php:d-m-Y')],
        [
            'label' => 'Aksi',
            'format' => 'raw',
            'contentOptions' => ['class' => 'row-actions'],
            'value' => static fn (array $file) => $canDelete && $file['uses'] === []
                ? Ui::delete(['hapus', 'id' => $file['name']], "Hapus \"{$file['name']}\" dari server? Berkas yang dihapus tidak dapat dikembalikan.")
                : '',
        ],
    ],
]) ?>
