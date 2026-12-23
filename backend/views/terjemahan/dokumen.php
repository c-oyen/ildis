<?php

use backend\components\KelengkapanReport;
use backend\components\Ui;
use common\components\TerjemahDokumen;
use common\models\TerjemahanDokumen;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $dokumen backend\models\DokumenJdih */
/* @var $jobs array<string, TerjemahanDokumen> */
/* @var $pdfs string[] */
/* @var $utama string|null */
/* @var $aktif bool */

$route = KelengkapanReport::ROUTES[(int) $dokumen->tipe_dokumen] ?? 'monografi';
$this->title = 'Terjemahan';
$this->params['breadcrumbs'][] = ['label' => 'Terjemahan Dokumen', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$state = static fn (TerjemahanDokumen $j) => match ($j->status) {
    'antri' => Html::tag('span', 'Menunggu server', ['class' => 'label label-warning']),
    'proses' => Html::tag('span', 'Sedang dikerjakan', ['class' => 'label label-info']),
    'galat' => Html::tag('span', 'Gagal', ['class' => 'label label-danger']),
    default => $j->terbit ? Ui::state(true, 'Terbit di portal', '') : Html::tag('span', 'Siap ditinjau', ['class' => 'label label-primary']),
};
?>
<div class="terjemahan">
    <p class="doc-meta"><?= Html::a(Html::encode($dokumen->judul), ["/$route/view", 'id' => $dokumen->id]) ?></p>

    <?php if (!$aktif): ?>
        <p class="alert alert-warning">Terjemahan mesin belum aktif di server ini (LIBRETRANSLATE_URL kosong, runbook Section 8.12).</p>
    <?php endif; ?>

    <div class="terjemahan-bahasa">
        <?php foreach (TerjemahDokumen::BAHASA as $kode => $nama): ?>
            <?php $job = $jobs[$kode] ?? null; ?>
            <section class="box">
                <div class="box-header with-border">
                    <h2 class="box-title">Bahasa <?= $nama ?></h2>
                    <?= $job ? $state($job) : Html::tag('span', 'Belum diterjemahkan', ['class' => 'label label-default']) ?>
                </div>
                <div class="box-body">
                    <?php if ($job === null): ?>
                        <p class="doc-meta">Belum ada terjemahan.</p>
                    <?php elseif ($job->status === 'galat'): ?>
                        <p class="text-danger"><?= Html::encode($job->galat) ?></p>
                    <?php elseif (in_array($job->status, ['antri', 'proses'], true)): ?>
                        <p class="doc-meta">Server membaca <?= Html::encode($job->sumber) ?>, memecahnya per pasal dan ayat, lalu menerjemahkannya. Muat ulang halaman ini beberapa menit lagi.</p>
                    <?php else: ?>
                        <p><strong><?= $job->disetujui ?> dari <?= $job->jumlah ?></strong> segmen sudah ditinjau<?= $job->metode === 'ocr' ? ' · sebagian dibaca dengan OCR, periksa ejaan teks aslinya' : '' ?>.</p>
                        <progress class="stat-bar" max="<?= max(1, $job->jumlah) ?>" value="<?= $job->disetujui ?>" aria-label="Kemajuan tinjauan bahasa <?= $nama ?>"></progress>
                        <p class="doc-meta">Dari <?= Html::encode($job->sumber) ?></p>
                        <div class="actions-row">
                            <?= Html::a('<i class="fa fa-pencil" aria-hidden="true"></i> Tinjau dan koreksi', ['tinjau', 'id' => $job->id, 'saring' => $job->selesai() ? '' : 'belum'], ['class' => 'btn btn-primary']) ?>
                            <?= Html::a('<i class="fa fa-download" aria-hidden="true"></i> Konsep terjemahan (PDF)', ['konsep', 'id' => $job->id], ['class' => 'btn btn-default']) ?>
                            <?php if ($job->terbit): ?>
                                <?= Html::a('Sembunyikan dari portal', ['unpublish', 'id' => $job->id], ['class' => 'btn btn-default', 'data-method' => 'post']) ?>
                            <?php elseif ($job->selesai()): ?>
                                <?= Html::a('Terbitkan di portal', ['publish', 'id' => $job->id], ['class' => 'btn btn-success', 'data-method' => 'post', 'data-confirm' => "Terbitkan terjemahan bahasa $nama sebagai terjemahan tidak resmi di halaman dokumen?"]) ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <?php if ($pdfs === []): ?>
        <p class="alert alert-info">Dokumen ini belum punya PDF. Unggah PDF di tab Berkas dulu.</p>
    <?php else: ?>
        <?= Html::beginForm(['antre', 'id' => $dokumen->id], 'post', ['class' => 'box terjemahan-mulai']) ?>
            <div class="box-header with-border"><h2 class="box-title">Terjemahkan</h2></div>
            <div class="box-body">
                <div class="form-group">
                    <label for="terjemah-sumber">PDF yang diterjemahkan</label>
                    <?= Html::dropDownList('sumber', $utama, array_combine($pdfs, $pdfs), ['id' => 'terjemah-sumber', 'class' => 'form-control']) ?>
                </div>
                <fieldset class="form-group">
                    <legend class="control-label">Bahasa</legend>
                    <?php foreach (TerjemahDokumen::BAHASA as $kode => $nama): ?>
                        <label class="checkbox-inline"><?= Html::checkbox('bahasa[]', $kode === 'en', ['value' => $kode]) ?> <?= $nama ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <p class="help-block">
                    Hasil mesin bukan terjemahan resmi: tinjau setiap segmen sebelum terbit. Segmen yang sudah pernah disetujui di dokumen lain
                    langsung terisi dari memori terjemahan. Menerjemahkan ulang menghapus tinjauan dokumen ini dalam bahasa itu, tetapi memori tetap tersimpan.
                </p>
            </div>
            <div class="box-footer"><button type="submit" class="btn btn-primary" data-confirm="Mulai menerjemahkan? Tinjauan sebelumnya dalam bahasa yang dipilih akan diganti.">Mulai terjemahkan</button></div>
        <?= Html::endForm() ?>
    <?php endif; ?>
</div>
