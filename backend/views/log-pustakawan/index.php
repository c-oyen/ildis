<?php

use common\models\User;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel backend\models\LogPustakawanSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */

$users = User::find()->select(['username', 'id'])->orderBy('username')->indexBy('id')->column();

echo $this->render('/master/_list', [
    'title' => 'Audit Aktivitas',
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'search' => 'keterangan',
    'placeholder' => 'Cari aktivitas',
    'filters' => ['created_by' => ['Semua pengguna', $users]],
    'empty' => 'Belum ada aktivitas.',
    'columns' => [
        [
            'attribute' => 'aksi',
            'label' => 'Aktivitas',
            'format' => 'raw',
            'contentOptions' => ['class' => 'doc-cell'],
            'value' => static fn ($row) => Html::tag('strong', Html::encode($row->aksi ?: $row->controller)) . Html::tag('span', Html::encode(strip_tags((string) $row->keterangan)), ['class' => 'doc-meta']),
        ],
        ['attribute' => 'created_by', 'label' => 'Pengguna', 'value' => static fn ($row) => $users[$row->created_by] ?? '-'],
        ['attribute' => 'created_at', 'label' => 'Waktu', 'contentOptions' => ['class' => 'nowrap'], 'value' => static fn ($row) => $row->created_at ? Yii::$app->formatter->asDatetime($row->created_at . ' Asia/Jakarta', 'd MMM y, HH.mm') : '-'],
    ],
]);
