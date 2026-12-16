<?php

use backend\components\Ui;
use common\models\FooterSection;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\FooterLinkSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

echo $this->render('/master/_list', [
    'title' => 'Link Footer',
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'search' => 'label',
    'placeholder' => 'Cari label',
    'filters' => [
        'section_id' => ['Semua bagian', FooterSection::find()->select(['title', 'id'])->orderBy(['sort_order' => SORT_ASC])->indexBy('id')->column()],
        'status' => ['Semua status', [1 => 'Aktif', 0 => 'Tidak aktif']],
    ],
    'add' => 'Tambah link',
    'columns' => [
        [
            'attribute' => 'label',
            'format' => 'raw',
            'contentOptions' => ['class' => 'doc-cell'],
            'value' => static fn ($row) => ($row->icon_class ? '<i class="' . Html::encode($row->icon_class) . '" aria-hidden="true"></i> ' : '')
                . Html::a(Html::encode($row->label), ['view', 'id' => $row->id])
                . Html::tag('span', $row->url === '#' ? 'Belum diisi, tidak tampil di portal' : Html::encode($row->url), ['class' => 'doc-meta']),
        ],
        ['attribute' => 'section_id', 'label' => 'Bagian', 'value' => static fn ($row) => $row->section->title ?? '-'],
        'sort_order',
        ['attribute' => 'open_in_new_tab', 'label' => 'Tab baru', 'value' => static fn ($row) => $row->open_in_new_tab ? 'Ya' : 'Tidak'],
        ['attribute' => 'status', 'format' => 'raw', 'value' => static fn ($row) => Ui::state((bool) $row->status, 'Aktif', 'Tidak aktif')],
        [
            'label' => 'Aksi',
            'format' => 'raw',
            'hiddenFromExport' => true,
            'contentOptions' => ['class' => 'row-actions'],
            'value' => static fn ($row) => Ui::action('fa-pencil', 'Ubah', ['update', 'id' => $row->id]) . Ui::delete(['delete', 'id' => $row->id], 'Hapus link ini?'),
        ],
    ],
]);
