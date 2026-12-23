<?php

use backend\components\Berkas;
use backend\components\KelengkapanReport;
use backend\components\Ui;
use backend\models\DataLampiran;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/**
 * "Berkas" tab of every document page: its files, and which PDF goes to JDIHN.
 *
 * @var yii\web\View $this
 * @var yii\db\ActiveRecord $model the document
 * @var bool $readonly opened from the verification pages
 */

$readonly = $readonly ?? false;
$route = $readonly ? '/' . (KelengkapanReport::ROUTES[(int) $model->tipe_dokumen] ?? 'monografi') : '/' . Yii::$app->controller->uniqueId;
$can = static fn (string $action) => !$readonly && Helper::checkRoute("$route/$action");
$files = DataLampiran::ofDocument((int) $model->id)->all();
$jdihn = Berkas::keJdihn($files);
$pdfs = count(array_filter($files, static fn ($file) => Berkas::isPdf($file->dokumen_lampiran)));
?>
<div class="berkas">
    <div class="berkas-head">
        <p class="doc-meta">
            Semua berkas tampil di portal. JDIHN menerima satu PDF per dokumen: yang bertanda <strong>Dikirim ke JDIHN</strong>.
        </p>
        <?php if ($can('tambah-lampiran')): ?>
            <?= Html::a('<i class="fa fa-upload" aria-hidden="true"></i> Unggah berkas', ["$route/tambah-lampiran", 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?php endif; ?>
    </div>

    <?php if ($files === []): ?>
        <p class="empty">Belum ada berkas. Dokumen tanpa PDF dikirim ke JDIHN tanpa berkas unduhan.</p>
    <?php else: ?>
        <?php if ($pdfs === 0): ?>
            <p class="doc-meta">Belum ada PDF. Tambahkan PDF agar JDIHN menerima dokumen yang dapat dibaca.</p>
        <?php endif; ?>
        <table class="table berkas-list">
            <thead>
                <tr><th scope="col">Berkas</th><th scope="col" class="berkas-date">Diubah</th><th scope="col"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody>
                <?php foreach ($files as $file): ?>
                    <tr>
                        <td class="berkas-name">
                            <i class="fa <?= Berkas::ikon($file->dokumen_lampiran) ?>" aria-hidden="true"></i>
                            <?= Html::a(Html::encode($file->judul_lampiran ?: $file->dokumen_lampiran), ["$route/download", 'id' => $file->dokumen_lampiran], ['target' => '_blank', 'rel' => 'noopener']) ?>
                            <?php if ($file === $jdihn): ?>
                                <span class="label label-success">Dikirim ke JDIHN</span>
                            <?php endif; ?>
                            <span class="doc-meta"><?= Html::encode(implode(' · ', array_filter([$file->dokumen_lampiran, $file->deskripsi_lampiran]))) ?></span>
                        </td>
                        <td class="berkas-date"><?= Html::encode($file->updated_at ? Yii::$app->formatter->asDate($file->updated_at, 'php:d-m-Y') : '-') ?> · <?= Html::encode($file->getUserInput($file->_updated_by ?: $file->_created_by)) ?></td>
                        <td class="row-actions">
                            <?php if ($file !== $jdihn && Berkas::isPdf($file->dokumen_lampiran) && $can('jdihn-lampiran')): ?>
                                <?= Ui::action('fa-paper-plane-o', 'Kirim PDF ini ke JDIHN', ["$route/jdihn-lampiran", 'id' => $file->id], ['data-method' => 'post', 'data-confirm' => 'Kirim PDF ini ke JDIHN, menggantikan PDF yang sekarang dikirim?']) ?>
                            <?php endif; ?>
                            <?php if ($can('ubah-lampiran')): ?>
                                <?= Ui::action('fa-pencil', 'Ubah atau ganti berkas', ["$route/ubah-lampiran", 'id' => $file->id]) ?>
                            <?php endif; ?>
                            <?php if ($can('hapus-lampiran')): ?>
                                <?= Ui::delete(["$route/hapus-lampiran", 'id' => $file->id], $file === $jdihn && $pdfs > 1
                                    ? 'Lepas berkas ini dari dokumen? PDF berikutnya yang akan dikirim ke JDIHN. Salinannya tetap tersimpan di Penyimpanan Berkas.'
                                    : 'Lepas berkas ini dari dokumen? Salinannya tetap tersimpan di Penyimpanan Berkas.') ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <?php if (!$readonly): ?>
        <p class="doc-meta">Batas unggah: <?= Html::encode(Berkas::batas()) ?>.</p>
    <?php endif; ?>
</div>
