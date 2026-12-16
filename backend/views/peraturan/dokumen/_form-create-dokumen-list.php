<?php

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;
use yii\web\JsExpression;
use kartik\datecontrol\DateControl;
use kartik\select2\Select2;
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


        <?= $form->field($model, 'document_terkait')->widget(Select2::classname(), [

            'options' => [

                'placeholder' => 'Pilih Dokumen...',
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
                    'url' => Url::to(['loaddokumen']),
                    'dataType' => 'json',
                    'data' => new JsExpression('function(params) { return {q:params.term}; }')
                ],


            ],
        ])->label('Pilih Dokumen');
        ?>

        <?= $form->field($model, 'status_docter')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'catatan_docter')->textarea(['placeholder' => 'isi catatan', 'rows' => 6]) ?>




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