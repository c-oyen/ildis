<?php

use backend\components\Berkas;
use backend\models\DataLampiran;
use kartik\widgets\FileInput;
use yii\helpers\Html;

/**
 * File fields of every "Tambah" and "Ubah" document form; BerkasActions::berkasBaru() stores what is picked.
 *
 * @var yii\widgets\ActiveForm $form
 * @var backend\models\DataLampiran $lampiran its id_dokumen is set only on "Ubah"
 */

$files = $lampiran->id_dokumen ? DataLampiran::ofDocument((int) $lampiran->id_dokumen)->all() : [];
$adaPdf = array_filter($files, static fn ($file) => Berkas::isPdf($file->dokumen_lampiran)) !== [];
$jenis = 'Boleh beberapa berkas sekaligus (' . Berkas::batas() . '). PDF, gambar, Word, Excel, atau PowerPoint.';
?>
<?php if ($files !== []): ?>
    <div class="form-group">
        <p class="control-label"><strong>Berkas sekarang</strong></p>
        <ul>
            <?php foreach ($files as $file): ?>
                <?php $nama = $file->judul_lampiran ?: $file->dokumen_lampiran; ?>
                <li>
                    <?= Html::encode($nama) ?>
                    <?= Html::a('Ubah atau ganti', ['ubah-lampiran', 'id' => $file->id], [
                        'class' => 'btn btn-default btn-xs',
                        'target' => '_blank',
                        'rel' => 'noopener',
                        'aria-label' => "Ubah atau ganti $nama (tab baru)",
                    ]) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<?= $form->field($lampiran, 'dokumen_lampiran[]')->widget(FileInput::class, Berkas::picker(true, !$adaPdf))->label($files === [] ? 'Berkas' : 'Tambah berkas')
    ->hint($jenis . ($files === []
        ? ' PDF pertama dikirim ke JDIHN; berkas bisa ditambah atau diganti nanti di tab Berkas.'
        : ' Berkas baru ditambahkan, tidak menggantikan yang sudah ada. Kosongkan bila tidak menambah.')) ?>
<?= $form->field($lampiran, 'judul_lampiran')->textInput(['maxlength' => true])->label('Judul berkas')
    ->hint('Kosongkan untuk memakai nama berkas.') ?>
