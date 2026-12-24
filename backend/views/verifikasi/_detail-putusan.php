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
                'label' => 'Jenis Putusan',
            ],



            [
                'attribute' => 'judul',
                'label' => 'Judul Putusan',
            ],

            [
                'attribute' => 'nomor_peraturan',
                'label' => 'Nomor Putusan',
            ],
            'pemohon',
            'termohon',
            'lembaga_peradilan',
            [
                'attribute' => 'tahun_terbit',
                'label' => 'Tahun',
            ],

            [
                'attribute' => 'tempat_terbit',
                'label' => 'Tempat Penetapan',
            ],
            'tanggal_penetapan',
            'penandatanganan',
           // 'sumber:ntext',
            ['attribute' => 'klasifikasi', 'label' => 'Klasifikasi Perkara'],
            'bahasa:ntext',
            [
                'attribute' => 'sub_klasifikasi',
                'label' => 'Tingkat Proses',
            ],
            'bidang_hukum:ntext',

            [
                'label' => 'Dokumen Lampiran',
                'format' => 'html',
                'value' => function ($data) {
                    //return Html::a($data->dokumen?->dokumen_lampiran, ['download-peraturan', 'id' => $data->id], ['target' => '_blank']);
                    return Html::a($data->dokumen?->dokumen_lampiran, ['../common/dokumen/' . $data->dokumen?->dokumen_lampiran], ['target' => '_blank', 'title' => 'Lihat berkas']);
                }
            ],

            [
                'label' => 'Dokumen Abstrak',
                'format' => 'html',
                'value' => function ($data) {
                    return (string) $data->abstrak === '' ? '-' : Html::a(Html::encode($data->abstrak), ['download-abstrak', 'id' => $data->abstrak], ['target' => '_blank']);
                }
            ],
            // [
            //     'label' => 'Judul Lampiran',
            //     'value'=>function($data){
            //         return $data->dokumen?->judul_lampiran;}
            // ], 

            [
                'label' => 'Amar Putusan',
                'attribute' => 'amar_status',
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