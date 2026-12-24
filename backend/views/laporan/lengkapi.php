<?php

use backend\components\KinerjaReport;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $tahun int */
/* @var $bidang array[] see AsistenKinerja::tanpaBidang() */
/* @var $pilihan array<string, string> */
/* @var $tautan array[] see AsistenKinerja::saranTautan() */

$this->title = 'Asisten Kelengkapan';
$this->params['breadcrumbs'][] = ['label' => 'Laporan Kinerja JDIHN', 'url' => ['kinerja', 'tahun' => $tahun]];
$this->params['breadcrumbs'][] = $this->title;

$withSuggestion = array_filter($tautan, static fn ($row) => $row['saran'] !== []);
$ticked = array_sum(array_map(static fn ($row) => count(array_filter(array_column($row['saran'], 'yakin'))), $tautan));
$kinds = array_map(static fn ($item) => $item[0], KinerjaReport::LAIN);
?>
<div class="kinerja asisten">
    <form class="kinerja-year" method="get" action="<?= Html::encode(Url::to(['lengkapi'])) ?>">
        <label for="asisten-tahun">Tahun pelaporan</label>
        <?= Html::dropDownList('tahun', $tahun, array_combine(range((int) date('Y'), 2015), range((int) date('Y'), 2015)), ['id' => 'asisten-tahun', 'class' => 'form-control']) ?>
        <button type="submit" class="btn btn-default">Tampilkan</button>
        <?= Html::a('Kembali ke Laporan Kinerja', ['kinerja', 'tahun' => $tahun], ['class' => 'btn btn-link']) ?>
    </form>

    <p class="doc-meta">
        Halaman ini menyiapkan isian secara massal untuk peraturan tahun <?= $tahun ?>. Semua usulan dibuat dari judul dokumen:
        periksa dulu, ubah yang kurang tepat, lalu simpan. Tidak ada yang tersimpan sebelum tombol simpan diklik.
        Subjek semua tahun diisi di halaman <?= Html::a('Lengkapi Subjek', ['lengkapi-subjek']) ?>.
    </p>

    <?= Html::beginForm(['lengkapi-bidang', 'tahun' => $tahun], 'post', ['class' => 'box', 'id' => 'bidang']) ?>
        <div class="box-header with-border">
            <h2 class="box-title">1. Bidang hukum</h2>
            <span class="kinerja-sub"><?= count($bidang) ?> peraturan belum diisi</span>
        </div>
        <div class="box-body table-responsive">
            <p class="help-block">Bidang hukum adalah bagian dari metadata yang dinilai (Variabel 1, metadata dan abstrak, 15 poin). Usulan diambil dari kata di judul; bila tidak ada kata yang cocok, diusulkan <?= Html::encode(\backend\components\AsistenKinerja::BIDANG_BAWAAN) ?>.</p>
            <?php if ($bidang === []): ?>
                <p class="empty">Semua peraturan tahun <?= $tahun ?> sudah punya bidang hukum.</p>
            <?php else: ?>
                <table class="table kinerja-table">
                    <thead><tr><th scope="col">Peraturan</th><th scope="col">Bidang hukum</th></tr></thead>
                    <tbody>
                    <?php foreach ($bidang as $row): ?>
                        <?php $id = 'bidang-' . $row['id']; ?>
                        <tr>
                            <td>
                                <label for="<?= $id ?>" class="asisten-judul"><?= Html::encode($row['judul']) ?></label>
                                <span class="doc-meta"><?= Html::a('Buka dokumen', ['/peraturan/view', 'id' => $row['id']], ['target' => '_blank', 'rel' => 'noopener']) ?></span>
                            </td>
                            <td class="asisten-pilih">
                                <?= Html::dropDownList("bidang[{$row['id']}]", $row['saran'], $pilihan, ['id' => $id, 'class' => 'form-control', 'prompt' => 'Lewati dulu']) ?>
                                <span class="doc-meta"><?= $row['alasan'] !== '' ? 'Usulan karena kata "' . Html::encode($row['alasan']) . '"' : 'Usulan bawaan' ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php if ($bidang !== []): ?>
            <div class="box-footer"><button type="submit" class="btn btn-primary">Simpan semua bidang hukum</button></div>
        <?php endif; ?>
    <?= Html::endForm() ?>

    <?= Html::beginForm(['lengkapi-tautan', 'tahun' => $tahun], 'post', ['class' => 'box', 'id' => 'tautan']) ?>
        <div class="box-header with-border">
            <h2 class="box-title">2. Dokumen pembentukan</h2>
            <span class="kinerja-sub"><?= count($withSuggestion) ?> dari <?= count($tautan) ?> peraturan punya usulan · <?= $ticked ?> dicentang</span>
        </div>
        <div class="box-body">
            <p class="help-block">
                Rancangan, naskah akademik/penjelasan/urgensi, dan risalah dihitung per peraturan (Variabel 1, dokumen hukum lain).
                Usulan dicari dari kecocokan isi judul. Yang dicentang lebih dulu adalah yang paling yakin; centang atau hapus centang sesuai kenyataan.
            </p>
            <?php foreach ($tautan as $row): ?>
                <fieldset class="asisten-puu">
                    <legend><?= Html::a(Html::encode($row['judul']), ['/peraturan/view', 'id' => $row['id'], '#' => 'tab_6'], ['target' => '_blank', 'rel' => 'noopener']) ?></legend>
                    <?php if ($row['saran'] === []): ?>
                        <p class="doc-meta">Tidak ada usulan. Unggah rancangan atau penjelasannya di menu Dokumen Pembentukan PUU, atau tautkan sendiri di tab Pembentukan &amp; Diseminasi.</p>
                    <?php endif; ?>
                    <?php foreach ($row['saran'] as $saran): ?>
                        <div class="checkbox">
                            <label>
                                <?= Html::checkbox('tautan[]', $saran['yakin'], ['value' => $row['id'] . ':' . $saran['id']]) ?>
                                <span class="label label-default"><?= Html::encode($kinds[$saran['kategori']] ?? $saran['jenis']) ?></span>
                                <?= Html::encode($saran['judul']) ?>
                                <span class="doc-meta">cocok <?= (int) round($saran['skor'] * 100) ?>%</span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <?php if ($tautan === []): ?>
                <p class="empty">Belum ada PUU tahun <?= $tahun ?> yang terpublikasi.</p>
            <?php endif; ?>
        </div>
        <?php if ($withSuggestion !== []): ?>
            <div class="box-footer"><button type="submit" class="btn btn-primary">Tautkan yang dicentang</button></div>
        <?php endif; ?>
    <?= Html::endForm() ?>
</div>
