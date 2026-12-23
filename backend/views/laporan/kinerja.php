<?php

use backend\components\KinerjaReport;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $report KinerjaReport */
/* @var $pdfs array<string, string> */

$this->title = 'Laporan Kinerja JDIHN';
$this->params['breadcrumbs'][] = $this->title;

$tahun = $report->tahun;
$skor = $report->skor();
$puuRows = $report->inventarisPuu();
// Where each weak item is fixed
$lain = array_column(KinerjaReport::LAIN, 0);
$kerjakan = static function (string $item) use ($tahun, $lain) {
    return match (true) {
        str_starts_with($item, 'PUU/peraturan'), in_array($item, array_column(KinerjaReport::PENGEMBANGAN, 0), true) => ['kinerja', 'tahun' => $tahun, '#' => 'isian'],
        in_array($item, [KinerjaReport::LAIN['rancangan'][0], KinerjaReport::LAIN['naskah'][0], KinerjaReport::LAIN['risalah'][0]], true) => ['lengkapi', 'tahun' => $tahun, '#' => 'tautan'],
        in_array($item, $lain, true), str_starts_with($item, 'Menu publikasi') => ['/dokumen-pembentukan-puu/create'],
        str_starts_with($item, 'Metadata') => ['lengkapi', 'tahun' => $tahun, '#' => 'bidang'],
        str_starts_with($item, 'Diseminasi') => ['/infografis/index'],
        str_starts_with($item, 'Integrasi') => ['koleksi'],
        default => null,
    };
};
$fmt = Yii::$app->formatter;
[$predikat, $arti] = $skor['predikat'];
$yes = '<i class="fa fa-check text-success" aria-hidden="true"></i><span class="sr-only">Ada</span>';
$no = '<i class="fa fa-remove text-danger" aria-hidden="true"></i><span class="sr-only">Belum</span>';

$uses = \backend\controllers\LaporanController::USES;
?>
<div class="kinerja">
    <form class="kinerja-year" method="get" action="<?= Html::encode(Url::to(['kinerja'])) ?>">
        <label for="kinerja-tahun">Tahun pelaporan</label>
        <?= Html::dropDownList('tahun', $tahun, array_combine(range((int) date('Y'), 2015), range((int) date('Y'), 2015)), ['id' => 'kinerja-tahun', 'class' => 'form-control']) ?>
        <button type="submit" class="btn btn-default">Tampilkan</button>
    </form>

    <section class="box kinerja-total">
        <div class="box-body">
            <div>
                <p class="stat-label">Perkiraan nilai tahun <?= $tahun ?></p>
                <p class="kinerja-score"><?= $fmt->asDecimal($skor['total'], 1) ?> <small>/ 100</small></p>
                <p><span class="label label-primary"><?= $predikat ?></span> <?= $arti ?></p>
            </div>
            <div class="kinerja-notes">
                <p>Laporan tahunan disampaikan di <?= Html::a('e-report.jdihn.go.id', 'https://e-report.jdihn.go.id', ['target' => '_blank', 'rel' => 'noopener']) ?>
                    (Pedoman PHN-HN.03.05-61). Semua data dukung berformat PDF dan memuat tautan ke website JDIH.</p>
                <?php if ($tahun === 2026): ?>
                    <p><strong>Batas akhir: Senin, 18 Januari 2027 pukul 23.59 WIB.</strong> Pusat JDIHN menyarankan submit sebelum 15 Januari 2027.</p>
                <?php endif; ?>
                <p class="text-muted">Nilai ini perkiraan dari data di aplikasi. Butir bertanda ≈ dihitung sebanding jumlah PUU karena pedoman tidak merinci nilai sebagiannya.
                    Nilai resmi ditetapkan Pusat JDIHN setelah penilaian, masa sanggah, dan pleno.</p>
                <?php if (!$skor['lengkap']): ?>
                    <p class="text-warning"><strong>Belum lengkap:</strong> isi jumlah PUU yang ditetapkan di bawah agar semua butir terhitung.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="kinerja-cta">
        <?= Html::a('<i class="fa fa-check-square-o" aria-hidden="true"></i> Buka Asisten Kelengkapan', ['lengkapi', 'tahun' => $tahun], ['class' => 'btn btn-primary']) ?>
        <span class="doc-meta">Isi bidang hukum dan tautkan rancangan, naskah, dan risalah untuk semua peraturan tahun <?= $tahun ?> sekaligus.</span>
    </div>

    <?php foreach ($skor['variabel'] as $kode => [$label, $max, $items]): ?>
        <?php $sum = array_sum(array_column($items, 2)); ?>
        <section class="box">
            <div class="box-header with-border">
                <h2 class="box-title"><?= $kode ?> · <?= Html::encode($label) ?></h2>
                <span class="kinerja-sub"><?= $fmt->asDecimal($sum, 1) ?> / <?= $max ?></span>
            </div>
            <div class="box-body table-responsive">
                <table class="table kinerja-table">
                    <thead><tr><th>Butir</th><th class="num">Bobot</th><th class="num">Perkiraan</th><th>Keterangan</th><th><span class="sr-only">Tindakan</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($items as [$item, $bobot, $nilai, $catatan, $sebagian]): ?>
                        <tr class="<?= $nilai === null ? 'warning' : ($nilai < $bobot ? 'kinerja-kurang' : '') ?>">
                            <td><?= Html::encode($item) ?></td>
                            <td class="num"><?= $bobot ?></td>
                            <td class="num"><?= $nilai === null ? '?' : ($sebagian ? '≈ ' : '') . $fmt->asDecimal($nilai, 1) ?></td>
                            <td><?= Html::encode($catatan) ?></td>
                            <td class="kinerja-aksi">
                                <?php if ($nilai === null || $nilai < $bobot): ?>
                                    <?php $aksi = $kerjakan($item); ?>
                                    <?= $aksi ? Html::a('Kerjakan', $aksi, ['class' => 'btn btn-xs btn-default', 'aria-label' => 'Kerjakan: ' . $item]) : '' ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>

    <?= Html::beginForm(['kinerja', 'tahun' => $tahun], 'post', ['class' => 'box kinerja-form', 'id' => 'isian']) ?>
        <div class="box-header with-border"><h2 class="box-title">Isian staf</h2></div>
        <div class="box-body">
            <fieldset>
                <legend>Jumlah PUU yang ditetapkan pada tahun <?= $tahun ?></legend>
                <p class="help-block">Hitung dari buku register atau lembaran daerah, termasuk yang belum diunggah. Isi 0 bila tidak ada.</p>
                <?php $jenisList = $report->puuPerJenis(); ?>
                <div class="kinerja-grid">
                    <?php foreach (KinerjaReport::PUU_JENIS as $jenis): ?>
                        <?php
                        $row = $jenisList[$jenis] ?? null;
                        // Only the types this portal issues: those with documents or a number, plus the regency types
                        if ($row === null && !preg_match('/KABUPATEN|BUPATI/', $jenis)) {
                            continue;
                        }
                        $id = 'ditetapkan-' . md5($jenis);
                        ?>
                        <div class="form-group">
                            <label for="<?= $id ?>"><?= Html::encode(ucwords(strtolower($jenis))) ?></label>
                            <?= Html::input('number', "ditetapkan[$jenis]", $row['ditetapkan'] ?? '', ['id' => $id, 'class' => 'form-control', 'min' => 0, 'step' => 1, 'aria-describedby' => "$id-hint"]) ?>
                            <span class="help-block" id="<?= $id ?>-hint">Diunggah: <?= $row['diunggah'] ?? 0 ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset>
                <legend>Pengembangan JDIH (Variabel 4)</legend>
                <?php foreach (KinerjaReport::PENGEMBANGAN + ['itsa' => ['Uji keamanan ITSA oleh BSSN sudah dilakukan', 0, 'Bukti untuk butir keamanan website pada pengembangan aplikasi.']] as $key => [$label, $bobot, $hint]): ?>
                    <div class="kinerja-check">
                        <div class="checkbox">
                            <label>
                                <?= Html::checkbox("v4[$key]", $report->isian("v4.$key") === '1') ?>
                                <?= Html::encode($label) ?><?= $bobot ? " ($bobot poin)" : '' ?>
                            </label>
                        </div>
                        <p class="help-block"><?= Html::encode($hint) ?></p>
                        <?= Html::textInput("v4[$key.catatan]", $report->isian("v4.$key.catatan"), [
                            'class' => 'form-control', 'maxlength' => 1000,
                            'placeholder' => 'Narasi singkat dan tautan bukti (opsional)', 'aria-label' => 'Catatan ' . $label,
                        ]) ?>
                    </div>
                <?php endforeach; ?>
            </fieldset>
        </div>
        <div class="box-footer"><button type="submit" class="btn btn-primary">Simpan isian</button></div>
    <?= Html::endForm() ?>

    <section class="box">
        <div class="box-header with-border"><h2 class="box-title">Data dukung (PDF)</h2></div>
        <div class="box-body">
            <p><?= Html::a('<i class="fa fa-download" aria-hidden="true"></i> Unduh semua data dukung (ZIP)', ['kinerja-zip', 'tahun' => $tahun], ['class' => 'btn btn-primary']) ?></p>
            <p class="help-block">Berkas memakai kop dari Profil Instansi. Isi tempat, tanggal, nama, dan NIP penanda tangan di bagian bawah, lalu tanda tangani sebelum diunggah.</p>
            <ul class="kinerja-pdfs">
                <?php foreach ($pdfs as $key => $title): ?>
                    <li>
                        <?= Html::a('<i class="fa fa-file-pdf-o" aria-hidden="true"></i> ' . Html::encode($title), ['kinerja-pdf', 'tahun' => $tahun, 'jenis' => $key], ['class' => 'btn btn-default']) ?>
                        <span class="help-block"><?= $uses[$key] ?></span>
                        <details class="pratinjau pratinjau--penuh">
                            <summary>Pratinjau isi</summary>
                            <div class="pratinjau-isi table-responsive">
                                <?= $this->render('_kinerja-tabel', ['report' => $report, 'jenis' => $key, 'limit' => 5]) ?>
                            </div>
                        </details>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section class="box">
        <div class="box-header with-border">
            <h2 class="box-title">PUU tahun <?= $tahun ?>: yang perlu dilengkapi</h2>
        </div>
        <div class="box-body table-responsive">
            <p class="help-block">Tautkan rancangan, naskah akademik/penjelasan, risalah, dan diseminasi di tab <strong>Pembentukan &amp; Diseminasi</strong> pada tiap peraturan.</p>
            <table class="table table-hover kinerja-table">
                <thead>
                <tr>
                    <th>Peraturan</th><th class="num">Abstrak</th><th class="num">Rancangan</th><th class="num">Naskah</th>
                    <th class="num">Risalah</th><th class="num">Diseminasi</th><th>Yang kurang</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($puuRows as $row): ?>
                    <tr>
                        <td><?= Html::a(Html::encode($row['judul']), ['/peraturan/view', 'id' => $row['id'], '#' => 'tab_6']) ?></td>
                        <td class="num"><?= $row['abstrak'] !== '' ? $yes : $no ?></td>
                        <td class="num"><?= $row['rancangan'] ? $yes : $no ?></td>
                        <td class="num"><?= $row['naskah'] ? $yes : $no ?></td>
                        <td class="num"><?= $row['risalah'] ? $yes : $no ?></td>
                        <td class="num"><?= $row['diseminasi'] ? $yes : $no ?></td>
                        <td><?= Html::encode($row['keterangan']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$puuRows): ?>
                    <tr><td colspan="7" class="text-muted">Belum ada PUU tahun <?= $tahun ?> yang terpublikasi.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="box">
        <div class="box-header with-border"><h2 class="box-title">Sebelum submit di e-Report</h2></div>
        <div class="box-body">
            <ul>
                <li>Variabel 1 wajib diisi. Bila tidak memiliki atau tidak mengolah dokumen, lampirkan surat pernyataan sesuai template, ditandatangani kepala unit kerja minimal eselon III yang menangani dokumen hukum.</li>
                <li>Unggah surat pernyataan pelaporan, ditandatangani pimpinan unit eselon II, di panel Submit, lalu klik "Simpan surat pernyataan".</li>
                <li>Klik "Simpan baris ini" setiap selesai memilih jawaban dan mengunggah berkas.</li>
                <li>Yang dinilai hanya dokumen yang diterbitkan atau diunggah pada tahun pelaporan.</li>
            </ul>
        </div>
    </section>
</div>
