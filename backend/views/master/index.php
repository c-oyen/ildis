<?php

use backend\components\Ui;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel yii\db\ActiveRecord */
/* @var $dataProvider yii\data\ActiveDataProvider */

['title' => $title, 'one' => $one, 'name' => $name, 'columns' => $more, 'fields' => $fields] = $this->context->master();
[$canEdit, $canDelete] = array_map([Helper::class, 'checkRoute'], ['update', 'delete']);
$parents = in_array('parent_id', $more, true)
    ? $searchModel::find()->select(['name', 'id'])->where(['id' => array_unique(array_column($dataProvider->getModels(), 'parent_id'))])->indexBy('id')->column()
    : [];

$columns = [[
    'attribute' => $name,
    'format' => 'raw',
    'contentOptions' => ['class' => 'doc-cell'],
    'value' => static fn ($row) => Html::a(Html::encode((string) $row->$name !== '' ? $row->$name : '(tanpa nama)'), ['view', 'id' => $row->id])
        . (in_array('status', $fields, true) && $row->status === 'Tidak Publish' ? ' <span class="label label-default">Tidak terbit</span>' : ''),
]];
foreach ($more as $attribute) {
    $columns[] = $attribute === 'parent_id'
        ? ['attribute' => $attribute, 'label' => 'Kelompok', 'value' => static fn ($row) => $parents[$row->parent_id] ?? '-']
        : $attribute;
}
$columns[] = [
    'label' => 'Aksi',
    'format' => 'raw',
    'hiddenFromExport' => true,
    'contentOptions' => ['class' => 'row-actions'],
    'value' => static fn ($row) => ($canEdit ? Ui::action('fa-pencil', 'Ubah', ['update', 'id' => $row->id]) : '')
        . ($canDelete ? Ui::delete(['delete', 'id' => $row->id], "Hapus \"{$row->$name}\"? Tindakan ini tidak dapat dibatalkan.") : ''),
];

echo $this->render('_list', [
    'title' => $title,
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'search' => $name,
    'placeholder' => "Cari $one",
    'add' => "Tambah $one",
    'columns' => $columns,
]);
