<?php

use yii\helpers\Html;
use kartik\grid\GridView;
/* @var $this yii\web\View */
/* @var $model backend\models\Peraturan */

$this->title = 'Detail Dokumen';
$this->params['breadcrumbs'][] = ['label' => 'Dokumen Pembentukan PUU', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<?= $this->render('/document/_head', ['model' => $model]) ?>

<div class="nav-tabs-custom">
    <ul class="nav nav-tabs dashboard_tabs_cl">
        <li class="active"><a href="#tab_1" data-toggle="tab">Data Utama</a></li>
        <li><a href="#tab_2" data-toggle="tab">Pengarang (T.E.U.)</a></li>
        <li><a href="#tab_3" data-toggle="tab">Subjek</a></li>
        <li><a href="#tab_4" data-toggle="tab">Berkas</a></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane active" id="tab_1">
            <?= $this->render('_detail', ['model' => $model]) ?>
        </div>
        <div class="tab-pane" id="tab_2">
            <?= $this->render('../monografi/teu/_teu', ['teu' => $teu, 'id' => $model->id]) ?>
        </div>
        <div class="tab-pane" id="tab_3">
            <?= $this->render('../monografi/subyek/_subyek', ['subyek' => $subyek, 'id' => $model->id]) ?>
        </div>

        <div class="tab-pane" id="tab_4">
            <?= $this->render('../monografi/lampiran/_lampiran', ['lampiran' => $lampiran, 'id' => $model->id]) ?>
        </div>

    </div>
</div>
