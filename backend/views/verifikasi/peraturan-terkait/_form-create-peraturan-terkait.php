<?php

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;
use kartik\widgets\FileInput;
use kartik\datecontrol\DateControl;
use kartik\select2\Select2;
use yii\web\JsExpression;
use yii\helpers\Url;
/* @var $this yii\web\View */
/* @var $model backend\models\Program */
/* @var $form yii\widgets\ActiveForm */
?>


<?php $form = ActiveForm::begin([
    'layout' => 'horizontal',
    'options' => ['enctype' => 'multipart/form-data'],
    'fieldConfig' => [
        'template' => "{label}\n{beginWrapper}\n{input}\n{hint}\n{error}\n{endWrapper}",
        'horizontalCssClasses' => [
            'label' => 'col-sm-2',
            'offset' => 'col-sm-offset-4',
            'wrapper' => 'col-sm-8',
            //'error' => '',
            'hint' => '',
        ],
    ],
]);
?>

<div class="box box-primary box-solid">

    <div class="box-body">
        <?= $form->field($model, 'status_perter')->dropDownList(
            ['Melaksanakan' => 'Melaksanakan', 'Dilaksanakan' => 'Dilaksanakan'],
            [
                'prompt' => 'Pilih',
            ]
        )->label('Status'); ?>
        <?php
 /*
            $form->field($model, 'peraturan_terkait')->widget(\kartik\widgets\Select2::classname(), [
                'data' => \yii\helpers\ArrayHelper::map(\backend\models\Peraturan::find()->where(['tipe_dokumen' => 1])->asArray()->all(), 'id', 'judul'),
                'options' => ['placeholder' => 'Pilih Peraturan'],
                'pluginOptions' => [
                    'allowClear' => true
                ]
            ])->label('Peraturan');*/
        ?>

        <?=  $form->field($model, 'peraturan_terkait')->widget(Select2::classname(), [
           
                'options' => [

                    'placeholder' => 'Pilih Peraturan...',
                    //'onchange' =>'return checkStatus(this.value)',
                //'onchange' =>'userAlert();'
                ],
                
                //'onchange'=>'return checkStatus(this.value)', //option

                'pluginOptions' => [
                'allowClear' => false,
                'minimumInputLength' => 2,
                'language' => [
                    'errorLoading' => new JsExpression("function () { return 'Gagal memuat, coba lagi...'; }"),
                ],
                'ajax' => [
                    'url' => Url::to(['loadperaturan']),
                    'dataType' => 'json',
                    'data' => new JsExpression('function(params) { return {q:params.term}; }')
                    ],


                ],
            ]);
        ?>


        <?= $form->field($model, 'catatan_perter')->textInput(['maxlength' => true])->label('Catatan') ?>




    </div>

    <div class="box-footer">
        <?= Html::submitButton(
            'Simpan',
            [
                'class' => 'btn btn-success btn-flat',
            ]
        )
        ?>
        <?= \yii\helpers\Html::a('Batal', Yii::$app->request->referrer, ['class' => 'btn btn-danger btn-flat']) ?>
    </div>
</div>

<?php ActiveForm::end(); ?>
