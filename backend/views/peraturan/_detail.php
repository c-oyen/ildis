<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

// use barcode\barcode\BarcodeGenerator as BarcodeGenerator;
// use barcode\barcode\AutoloadExample;
?>

<div>
    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'jenis_peraturan',
            //'bentuk_peraturan',
            [
                'attribute' => 'singkatan_jenis',
                'label' => 'Singkatan Peraturan',
            ],

            'nomor_peraturan',

            [
                'attribute' => 'tahun_terbit',
                'label' => 'Tahun',
                ''
            ],

            [
                'attribute' => 'judul',
                'label' => 'Judul Peraturan',
            ],

            [
                'attribute' => 'tempat_terbit',
                'label' => 'Tempat Penetapan',
            ],
            [
                'label' => 'Tanggal Penetapan',
                'value' => \common\components\DateHelper::formatIndonesian($model->tanggal_penetapan),
            ],
            [
                'label' => 'Tanggal Pengundangan',
                'value' => \common\components\DateHelper::formatIndonesian($model->tanggal_pengundangan),
            ],

            'sumber:ntext',
            'bahasa:ntext',
            'bidang_hukum:ntext',


            // [
            //     'label' => 'Dokumen Lampiran',
            //     'format' => 'html',
            //     'value' => function ($data) {
            //         return Html::a($data->dokumen?->dokumen_lampiran, ['download-peraturan', 'id' => $data->id], ['target' => '_blank']);
            //     }
            // ],


            [
                'label' => 'Dokumen Lampiran',
                'format' => 'raw',
                'value' => function ($data) {
                    return $data->getLampiran($data->dokumen?->dokumen_lampiran);
                    //return Html::a($data->dokumen?->dokumen_lampiran, ['download-peraturan', 'id' => $data->id], ['target' => '_blank']);
                    //return Html::a(Yii::$app->baseUrl.'../common/dokumen/'.$data->dokumen?->dokumen_lampiran, ['class'=>'','target' => '_blank']);
                    // return Html::a($data->dokumen?->dokumen_lampiran, ['../common/dokumen/' . $data->dokumen?->dokumen_lampiran], ['class'=>'', 'target' => '_blank', 'title' => 'Lihat berkas']);
                }
            ],
            [
                'label' => 'Dokumen Abstrak',
                'format' => 'raw',
                'value' => function ($data) {
                    //return Html::a($data->abstrak, ['download-abstrak', 'id' => $data->abstrak], ['target' => '_blank']);
                    return Html::a($data->abstrak, ['../common/dokumen/' . $data->abstrak], ['target' => '_blank', 'title' => 'Lihat berkas']);
                }
            ],
            // [
            //     'label' => 'Judul Lampiran',
            //     'value'=>function($data){
            //         return $data->dokumen?->judul_lampiran;}
            // ], 

            [
                'attribute' => 'status',
                'label' => 'Status Peraturan',
            ],

            [
                'attribute' => 'status_terakhir',
                'label' => 'Keterangan Status',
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

<?php
// echo 'TEST';
// $optionsArray = array(
//     'elementId' => 'showBarcode', /* div or canvas id*/
//     'value' => '4797001018719',  value for EAN 13 be careful to set right values for each barcode type 
//     'type' => 'ean13',/*supported types  ean8, ean13, upc, std25, int25, code11, code39, code93, code128, codabar, msi, datamatrix*/

// );
// echo BarcodeGenerator::widget($optionsArray);
?>

