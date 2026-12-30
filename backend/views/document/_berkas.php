<?php

use backend\components\Berkas;
use backend\components\KelengkapanReport;
use backend\components\Ui;
use backend\models\DataLampiran;
use common\components\BrailleDokumen;
use common\components\PdfGabung;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/**
 * "Berkas" tab of every document page: its files, and which PDF goes to JDIHN, or all of them merged.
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
$gabung = Berkas::statusGabungan((int) $model->id);
$merged = $gabung['state'] !== 'satu';
$fmt = Yii::$app->formatter;
$name = static fn ($file) => '"' . ($file->judul_lampiran ?: $file->dokumen_lampiran) . '"';
$isi = $merged ? [] : Berkas::isiGabungan($files);
$total = array_sum(array_column($isi, 'size'));
?>
<div class="berkas">
    <div class="berkas-head">
        <p class="doc-meta">
            Semua berkas tampil di portal. JDIHN menerima satu berkas per dokumen: PDF yang bertanda <strong>Dikirim ke JDIHN</strong>,
            atau gabungan semua PDF bila dipilih.
        </p>
        <?php if ($can('tambah-lampiran')): ?>
            <?= Html::a('<i class="fa fa-upload" aria-hidden="true"></i> Unggah berkas', ["$route/tambah-lampiran", 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
        <?php endif; ?>
    </div>

    <?php if ($merged || ($gabung['pdfs'] > 1 && $can('jdihn-gabung'))): ?>
        <div class="jdihn-mode" role="status">
            <?php if (!$merged): ?>
                <p class="doc-meta">
                    Ada <?= $gabung['pdfs'] ?> PDF. JDIHN menerima satu berkas per dokumen: pilih satu PDF dengan ikon pesawat kertas,
                    atau kirim semua PDF digabung menjadi satu, sesuai urutan daftar.
                </p>
                <?= Html::a('<i class="fa fa-files-o" aria-hidden="true"></i> Gabungkan semua PDF untuk JDIHN', ["$route/jdihn-gabung", 'id' => $model->id], [
                    'class' => 'btn btn-default',
                    'data-method' => 'post',
                    'data-confirm' => "Gabungkan {$gabung['pdfs']} PDF menjadi satu berkas dan kirim ke JDIHN? Berkas aslinya tetap tampil di portal.",
                ]) ?>
                <details class="pratinjau pratinjau--penuh">
                    <summary>Pratinjau hasil gabungan</summary>
                    <div class="pratinjau-isi">
                        <p class="pratinjau-catatan">
                            Hasilnya satu PDF bernama <code>jdihn-gabungan-<?= (int) $model->id ?>.pdf</code>
                            (diberi nomor bila nama itu sudah dipakai), sekitar <?= $fmt->asShortSize($total, 1) ?>.
                            Halamannya disusun berurutan seperti di bawah. Untuk mengubah urutan, pilih PDF lain sebagai yang dikirim ke JDIHN: PDF itu menjadi yang pertama.
                        </p>
                        <ol class="pratinjau-urutan">
                            <?php foreach ($isi as ['file' => $file, 'size' => $size]): ?>
                                <li>
                                    <i class="fa fa-file-pdf-o" aria-hidden="true"></i>
                                    <?= Html::encode($file->judul_lampiran ?: $file->dokumen_lampiran) ?>
                                    <span class="doc-meta"><?= Html::encode($file->dokumen_lampiran) ?> · <?= $fmt->asShortSize($size, 1) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                        <?php if ($total > PdfGabung::BATAS): ?>
                            <p class="text-danger">Total lebih dari <?= $fmt->asShortSize(PdfGabung::BATAS, 0) ?>: terlalu besar untuk digabung. Kirim satu PDF saja.</p>
                        <?php elseif ($total > PdfGabung::BATAS_WEB): ?>
                            <p class="text-warning">Lebih dari <?= $fmt->asShortSize(PdfGabung::BATAS_WEB, 0) ?>: server menggabungkannya otomatis paling lambat satu jam setelah dipilih. Sementara itu JDIHN menerima PDF pertama.</p>
                        <?php endif; ?>
                    </div>
                </details>
            <?php else: ?>
                <p>
                    <strong>JDIHN menerima gabungan <?= $gabung['pdfs'] ?> PDF</strong> sesuai urutan daftar.
                    <?php if ($gabung['state'] === 'siap'): ?>
                        <span class="label label-success">Siap</span>
                        <?= Html::a(Html::encode($gabung['file']), ["$route/download", 'id' => $gabung['file']], ['target' => '_blank', 'rel' => 'noopener']) ?>
                        <span class="doc-meta">(<?= $fmt->asShortSize($gabung['size'], 1) ?>, dibuat <?= $fmt->asDatetime($gabung['time'], 'php:d-m-Y H:i') ?>)</span>
                    <?php elseif ($gabung['state'] === 'galat'): ?>
                        <span class="label label-danger">Gagal</span>
                        <span class="doc-meta"><?= Html::encode($gabung['galat']) ?> Sementara itu JDIHN menerima PDF pertama.</span>
                    <?php else: ?>
                        <span class="label label-warning">Menunggu</span>
                        <span class="doc-meta">Server menggabungkannya otomatis paling lambat satu jam lagi. Sementara itu JDIHN menerima PDF pertama.</span>
                    <?php endif; ?>
                </p>
                <div class="actions">
                    <?php if ($gabung['state'] !== 'siap' && $can('jdihn-gabung')): ?>
                        <?= Html::a('Coba gabungkan lagi', ["$route/jdihn-gabung", 'id' => $model->id], ['class' => 'btn btn-default', 'data-method' => 'post']) ?>
                    <?php endif; ?>
                    <?php if ($can('jdihn-satu')): ?>
                        <?= Html::a('Kirim satu PDF saja', ["$route/jdihn-satu", 'id' => $model->id], ['class' => 'btn btn-default', 'data-method' => 'post']) ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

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
                            <?php if ($merged && Berkas::isPdf($file->dokumen_lampiran)): ?>
                                <span class="label label-info">Masuk gabungan JDIHN</span>
                            <?php elseif (!$merged && $file === $jdihn): ?>
                                <span class="label label-success">Dikirim ke JDIHN</span>
                            <?php endif; ?>
                            <span class="doc-meta"><?= Html::encode(implode(' · ', array_filter([$file->dokumen_lampiran, $file->deskripsi_lampiran]))) ?></span>
                        </td>
                        <td class="berkas-date"><?= Html::encode($file->updated_at ? Yii::$app->formatter->asDate($file->updated_at, 'php:d-m-Y') : '-') ?> · <?= Html::encode($file->getUserInput($file->_updated_by ?: $file->_created_by)) ?></td>
                        <td class="row-actions">
                            <?php if (($merged || $file !== $jdihn) && Berkas::isPdf($file->dokumen_lampiran) && $can('jdihn-lampiran')): ?>
                                <?= Ui::action('fa-paper-plane-o', $merged ? 'Kirim PDF ini saja ke JDIHN' : 'Kirim PDF ini ke JDIHN', ["$route/jdihn-lampiran", 'id' => $file->id], [
                                    'data-method' => 'post',
                                    'data-confirm' => $merged
                                        ? 'Kirim ' . $name($file) . " saja ke JDIHN, menggantikan gabungan {$gabung['pdfs']} PDF? Berkas gabungannya tetap tersimpan di Penyimpanan Berkas."
                                        : 'Kirim ' . $name($file) . ' ke JDIHN, menggantikan ' . ($jdihn ? $name($jdihn) : 'berkas') . ' yang sekarang dikirim? PDF ini menjadi yang pertama di daftar.',
                                ]) ?>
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

    <?php
    $braille = BrailleDokumen::untukDokumen((int) $model->id);
    $barisBraille = $braille['baris'] ?? null;
    $brfSumberLabel = match ($braille['brf_sumber'] ?? null) {
        'petugas' => ['Diunggah petugas', 'label-success'],
        'pdf' => ['Otomatis · PDF', 'label-info'],
        'ocr' => ['Otomatis · OCR', 'label-info'],
        'meta' => ['Otomatis · Metadata', 'label-default'],
        default => $model->is_publish ? ['Menunggu server', 'label-warning'] : ['Belum terbit', 'label-default'],
    };
    ?>
    <section class="braille-admin" aria-label="Berkas Braille">
        <div class="braille-admin__head">
            <div>
                <strong><i class="fa fa-universal-access" aria-hidden="true"></i> Berkas Braille (aksesibilitas)</strong>
                <p class="doc-meta">Berkas .brf disiapkan otomatis untuk setiap dokumen terbit. Berkas Braille tidak dikirim ke JDIHN.</p>
            </div>
            <?php if ($can('unggah-braille')): ?>
                <?= Html::a('<i class="fa fa-upload" aria-hidden="true"></i> Unggah berkas Braille', ["$route/unggah-braille", 'id' => $model->id], ['class' => 'btn btn-default btn-sm']) ?>
            <?php endif; ?>
        </div>
        <dl class="braille-admin__rows">
            <div>
                <dt>Braille (.brf)</dt>
                <dd>
                    <span class="label <?= $brfSumberLabel[1] ?>"><?= $brfSumberLabel[0] ?></span>
                    <?php if (!empty($braille['brf'])): ?>
                        <?= Html::a(Html::encode($braille['brf']), ["$route/download", 'id' => $braille['brf']], ['target' => '_blank', 'rel' => 'noopener']) ?>
                        <span class="doc-meta">(<?= $fmt->asShortSize((int) $braille['brf_size'], 1) ?>)</span>
                    <?php endif; ?>
                    <?php if (($braille['brf_sumber'] ?? null) === 'petugas' && $can('hapus-braille')): ?>
                        <?= Ui::delete(["$route/hapus-braille", 'id' => $model->id, 'jenis' => 'brf'], 'Lepas berkas .brf petugas? Portal akan kembali memakai versi otomatis. Salinannya tetap tersimpan di Penyimpanan Berkas.') ?>
                    <?php endif; ?>
                    <?php if (!empty($barisBraille['galat'])): ?>
                        <span class="doc-meta text-warning"><?= Html::encode($barisBraille['galat']) ?></span>
                    <?php endif; ?>
                </dd>
            </div>
            <div>
                <dt>PDF Braille</dt>
                <dd>
                    <?php if (!empty($braille['pdf'])): ?>
                        <?= Html::a(Html::encode($braille['pdf']), ["$route/download", 'id' => $braille['pdf']], ['target' => '_blank', 'rel' => 'noopener']) ?>
                        <span class="doc-meta">(<?= $fmt->asShortSize((int) $braille['pdf_size'], 1) ?>)</span>
                        <?php if ($can('hapus-braille')): ?>
                            <?= Ui::delete(["$route/hapus-braille", 'id' => $model->id, 'jenis' => 'pdf'], 'Lepas PDF Braille dari dokumen ini? Salinannya tetap tersimpan di Penyimpanan Berkas.') ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="doc-meta">Belum ada</span>
                    <?php endif; ?>
                </dd>
            </div>
        </dl>
    </section>
</div>
