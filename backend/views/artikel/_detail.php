<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
?>

<div>
    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            [
                'attribute' => 'jenis_peraturan',
                'label' => 'Jenis Artikel',
            ],


            [
                'attribute' => 'tahun_terbit',
                'label' => 'Tahun',
            ],

            [
                'attribute' => 'judul',
                'label' => 'Judul',
            ],


            'sumber:ntext',
            'bahasa:ntext',
            'bidang_hukum:ntext',

            [
                'label' => 'Dokumen Lampiran',
                'format' => 'html',
                'value' => function ($data) {
                    if (empty($data->dokumen?->dokumen_lampiran)) {
                        return '-';
                    } else {
                        //return Html::a($data->dokumen?->dokumen_lampiran, ['download-peraturan', 'id' => $data->id], ['target' => '_blank']);
                        return Html::a($data->dokumen?->dokumen_lampiran, ['../common/dokumen/' . $data->dokumen?->dokumen_lampiran], ['target' => '_blank', 'title' => 'Lihat berkas']);
                    }
                }
            ],


            [
                'attribute' => 'created_at',
                'value' => function ($data) {
                    return \common\components\DateHelper::formatIndonesian($data->created_at);
                },
            ],

            [
                'attribute' => 'created_by', 'label' => 'Dibuat oleh',
                'value' => function ($data) {
                    return $data->getUserInput($data->_created_by);
                },
            ],
            [
                'attribute' => 'updated_at',
                'value' => function ($data) {
                    return \common\components\DateHelper::formatIndonesian($data->updated_at);
                },
            ],
            [
                'attribute' => 'updated_by', 'label' => 'Diubah oleh',
                'value' => function ($data) {
                    return $data->getUserInput($data->_updated_by);
                },
            ],
        ],
    ]) ?>
</div>
