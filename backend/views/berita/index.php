<?php

use backend\components\Ui;
use mdm\admin\components\Helper;
use yii\helpers\Html;
use yii\helpers\StringHelper;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\BeritaSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

[$canEdit, $canDelete] = array_map([Helper::class, 'checkRoute'], ['update', 'delete']);

echo $this->render('/master/_list', [
    'title' => 'Berita',
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'search' => 'judul',
    'placeholder' => 'Cari judul berita',
    'filters' => ['status' => ['Semua status', [1 => 'Terbit', 0 => 'Tidak terbit']]],
    'add' => 'Tambah berita',
    'empty' => 'Belum ada berita.',
    'columns' => [
        [
            'attribute' => 'judul',
            'label' => 'Berita',
            'format' => 'raw',
            'contentOptions' => ['class' => 'doc-cell'],
            'value' => static fn ($row) => '<div class="news-cell">'
                . ($row->image ? Html::img('/common/dokumen/' . rawurlencode($row->image), ['alt' => '', 'loading' => 'lazy']) : '<span class="news-blank"><i class="fa fa-image" aria-hidden="true"></i></span>')
                . '<div>' . Html::a(Html::encode($row->judul), ['view', 'id' => $row->id])
                . Html::tag('span', Html::encode(StringHelper::truncateWords(html_entity_decode(strip_tags((string) $row->isi), ENT_QUOTES | ENT_HTML5), 16)), ['class' => 'doc-meta'])
                . '</div></div>',
        ],
        [
            'attribute' => 'status',
            'format' => 'raw',
            // NULL is old news from before this column existed; the portal shows it
            'value' => static fn ($row) => Ui::state((string) $row->status !== '0', 'Terbit', 'Tidak terbit'),
        ],
        ['attribute' => 'tanggal', 'contentOptions' => ['class' => 'nowrap'], 'value' => static fn ($row) => $row->tanggal ? Yii::$app->formatter->asDate($row->tanggal, 'd MMM y') : '-'],
        [
            'label' => 'Aksi',
            'format' => 'raw',
            'hiddenFromExport' => true,
            'contentOptions' => ['class' => 'row-actions'],
            'value' => static fn ($row) => ($canEdit ? Ui::action('fa-pencil', 'Ubah', ['update', 'id' => $row->id]) : '')
                . ((string) $row->status !== '0' ? Ui::action('fa-external-link', 'Lihat di portal publik', '/berita/view?id=' . $row->id, ['target' => '_blank']) : '')
                . ($canDelete ? Ui::delete(['delete', 'id' => $row->id], 'Hapus berita ini? Tindakan ini tidak dapat dibatalkan.') : ''),
        ],
    ],
]);
