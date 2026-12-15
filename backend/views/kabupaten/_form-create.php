<?php

use yii\helpers\Html;
use yii\bootstrap\ActiveForm;
use kartik\widgets\FileInput;
use kartik\datecontrol\DateControl;
/* @var $this yii\web\View */
/* @var $model backend\models\Kabupaten */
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
            ]); ?>
    
          <div class="box box-primary box-solid">
            <div class="box-header with-border">
              <b>Form Tambah Data Kabupaten</b>
            
            </div>

            <div class="box-body">
                <?= $form->field($model, 'id')->textInput(['maxlength' => true]) ?>

<?= $form->field($model, 'province_id')->textInput(['maxlength' => true]) ?>

<?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?>

<?= $form->field($model, 'created_at')->textInput() ?>

<?= $form->field($model, 'updated_at')->textInput() ?>

<?= $form->field($model, 'id_kab')->textInput(['maxlength' => true]) ?>

<?= $form->field($model, 'updated_by')->textInput(['maxlength' => true]) ?>

<?= $form->field($model, 'created_by')->textInput(['maxlength' => true]) ?>

            </div>
            <div class="box-footer">
                <?= Html::submitButton('<i class="fa fa-save"></i> Simpan', 
                    [
                        'class' => 'btn btn-success btn-flat',
                        'data' => [
                                    'confirm' => 'Yakin data sudah benar.', 
                                    'method' => 'post', 
                                    'data-pjax' => false],
                    ]) ?>
                <?= \yii\helpers\Html::a('<i class="fa fa-remove"></i> Batal', Yii::$app->request->referrer,['class' => 'btn btn-danger btn-flat'])?>                
            </div>
        </div>
    
    <?php ActiveForm::end(); ?>