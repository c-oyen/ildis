<?php

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;
use kartik\widgets\FileInput;
use kartik\datecontrol\DateControl;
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
        <?= $form->field($model, 'subyek', ['inputOptions' =>

        ['autofocus' => 'autofocus']])->textInput(['maxlength' => true]) ?>

        <?= $form->field($model, 'tipe_subyek')->dropDownList(
            \yii\helpers\ArrayHelper::map(\backend\models\TipeKataKunci::find()->asArray()->all(), 'name', 'name'),
            [
                'prompt' => 'Pilih',
            ]
        )->label('Tipe Subyek');
        ?>



        <?= $form->field($model, 'jenis_subyek')->dropDownList(
            [
                'Primary' => 'Primary',
                'Additional' => 'Additional',

            ],
            ['prompt' => 'Pilih',]
        )->label('Jenis Subyek');
        ?>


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
