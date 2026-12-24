<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
?>

<div class="box-header">
    <?= Html::a('<i class="fa fa-mail-reply"></i> Kembali', ['index'], ['class' => 'btn btn-success btn-flat']) ?>
    <?= Html::a('<i class="fa fa-pencil"></i> Ubah Data Utama', ['update', 'id' => $model->id], ['class' => 'btn btn-primary btn-flat']) ?>


    <p></p>
    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [

            [
                'attribute' => 'jenis_peraturan',
                'label' => 'Jenis Monografi',
            ],


            [
                'attribute' => 'judul',
                'label' => 'Judul Monografi',
            ],

            [
                'attribute' => 'tahun_terbit',
                'label' => 'Tahun',
            ],

            [
                'attribute' => 'penerbit',
                'label' => 'Penerbit',
            ],

            [
                'attribute' => 'tempat_terbit',
                'label' => 'Tempat Terbit',
            ],
'isbn',
            'nomor_panggil',
            'deskripsi_fisik',
            'klasifikasi:ntext',
        
[
'label'=>'Anotasi',
'attribute'=>'sumber',
],
            'bahasa:ntext',
'bidang_hukum',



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
                'label' => 'Cover',
                'format' => 'raw',
                'value' => function ($data) {
                    return empty($data->gambar_sampul) ? '-' : Html::img(\Yii::getAlias('@imageurl') . '/common/dokumen/' . rawurlencode($data->gambar_sampul), ['alt' => 'Sampul', 'width' => '300', 'height' => 'auto']);
                },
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