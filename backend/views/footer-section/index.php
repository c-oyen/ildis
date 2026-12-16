<?php

use backend\components\Ui;
use common\models\FooterSection;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\FooterSectionSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

echo $this->render('/master/_list', [
    'title' => 'Bagian Footer',
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'search' => 'title',
    'placeholder' => 'Cari judul',
    'add' => 'Tambah bagian',
    'columns' => [
        ['attribute' => 'title', 'format' => 'raw', 'contentOptions' => ['class' => 'doc-cell'], 'value' => static fn ($row) => Html::a(Html::encode($row->title), ['view', 'id' => $row->id])],
        ['attribute' => 'type', 'value' => static fn ($row) => $row->type === FooterSection::TYPE_NAV ? 'Navigasi' : 'Media sosial'],
        'sort_order',
        ['label' => 'Link', 'format' => 'raw', 'value' => static fn ($row) => Html::a(count($row->links) . ' link', ['/footer-link/index', 'FooterLinkSearch[section_id]' => $row->id])],
        ['attribute' => 'status', 'format' => 'raw', 'value' => static fn ($row) => Ui::state((bool) $row->status, 'Aktif', 'Tidak aktif')],
        [
            'label' => 'Aksi',
            'format' => 'raw',
            'hiddenFromExport' => true,
            'contentOptions' => ['class' => 'row-actions'],
            'value' => static fn ($row) => Ui::action('fa-pencil', 'Ubah', ['update', 'id' => $row->id]) . Ui::delete(['delete', 'id' => $row->id], 'Hapus bagian ini beserta tampilannya di footer?'),
        ],
    ],
]);
