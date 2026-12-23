<?php

use backend\components\Berkas;
use kartik\widgets\FileInput;

/**
 * File fields of every "Tambah" document form; BerkasActions::berkasBaru() stores what is picked.
 *
 * @var yii\widgets\ActiveForm $form
 * @var backend\models\DataLampiran $lampiran
 */
?>
<?= $form->field($lampiran, 'dokumen_lampiran[]')->widget(FileInput::class, Berkas::picker(true, true))->label('Berkas')
    ->hint('Boleh beberapa berkas sekaligus (' . Berkas::batas() . '). PDF, gambar, Word, Excel, atau PowerPoint. PDF pertama dikirim ke JDIHN; berkas bisa ditambah atau diganti nanti di tab Berkas.') ?>
<?= $form->field($lampiran, 'judul_lampiran')->textInput(['maxlength' => true])->label('Judul berkas')
    ->hint('Kosongkan untuk memakai nama berkas.') ?>
