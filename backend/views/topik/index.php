<?php

use backend\components\Ui;
use common\components\Topik;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $topik array the topic in the form; id null for a new one */
/* @var $salah array<string, string> field => what is wrong */
/* @var $daftar array[] */
/* @var $jumlah array<string, int> search word => documents the portal finds */

$this->title = 'Topik Beranda';
$this->params['breadcrumbs'][] = $this->title;
$field = static function (string $nama, string $label, string $ket, array $opsi = []) use ($topik, $salah): string {
    $wajib = isset($opsi['required']);

    return Html::tag('div',
        Html::label($label, "topik-$nama", ['class' => 'control-label'])
        . Html::textInput($nama, $topik[$nama], $opsi + ['id' => "topik-$nama", 'class' => 'form-control'])
        . Html::tag('p', $ket, ['class' => 'hint-block'])
        . Html::tag('p', Html::encode($salah[$nama] ?? ''), ['class' => 'help-block']),
        ['class' => 'form-group' . ($wajib ? ' required' : '') . (isset($salah[$nama]) ? ' has-error' : '')]);
};
?>
<p class="doc-meta storage-summary">
    Topik tampil di beranda portal pada bagian "Cari menurut topik". Setiap topik adalah pencarian tersimpan: dokumen baru
    masuk sendiri bila judul atau subjeknya memuat kata yang dicari. Peraturan lama diberi subjek sekaligus di
    <?= Html::a('Lengkapi Subjek', ['/laporan/lengkapi-subjek']) ?>.
</p>
<?= Html::beginForm(['simpan'], 'post', ['class' => 'form-horizontal', 'aria-labelledby' => 'topik-form-judul']) ?>
<div class="box">
    <div class="box-header with-border"><h2 class="box-title" id="topik-form-judul"><?= $topik['id'] ? 'Ubah topik' : 'Tambah topik' ?></h2></div>
    <div class="box-body">
        <?= $topik['id'] ? Html::hiddenInput('id', $topik['id']) : '' ?>
        <?= $field('nama', 'Nama topik', 'Tertulis di beranda, misalnya Pariwisata.', ['maxlength' => 60, 'required' => true]) ?>
        <?= $field('kata', 'Kata yang dicari', 'Satu kata yang khas, misalnya wisata. Kata itu juga cocok di dalam kata lain: "wisata" menemukan "pariwisata".', ['maxlength' => 60, 'minlength' => 3, 'required' => true]) ?>
        <?= $field('kata_kunci', 'Kata kunci lain di judul (opsional)', 'Pisahkan dengan koma, misalnya: destinasi, kebudayaan. Bila judul peraturan memuatnya, formulir menyarankan subjek topik ini.', ['maxlength' => 500]) ?>
        <div class="form-group">
            <label class="control-label" for="topik-ikon">Ikon</label>
            <?= Html::dropDownList('ikon', $topik['ikon'], Topik::IKON, ['id' => 'topik-ikon', 'class' => 'form-control']) ?>
        </div>
        <div class="form-group">
            <label><?= Html::checkbox('tampil', (bool) $topik['tampil'], ['value' => '1']) ?> Tampilkan di beranda</label>
        </div>
    </div>
    <div class="box-footer">
        <button type="submit" class="btn btn-primary">Simpan topik</button>
        <?= $topik['id'] ? Html::a('Batal', ['index'], ['class' => 'btn btn-default']) : '' ?>
    </div>
</div>
<?= Html::endForm() ?>

<div class="box">
    <div class="box-header with-border"><h2 class="box-title">Daftar topik</h2></div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Topik</th><th>Kata yang dicari</th><th>Kata kunci lain</th><th>Dokumen di portal</th><th>Beranda</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($daftar as $t): ?>
                    <?php $n = $jumlah[$t['kata']] ?? 0; ?>
                    <tr>
                        <td><i class="bi bi-<?= Html::encode($t['ikon']) ?>" aria-hidden="true"></i> <strong><?= Html::encode($t['nama']) ?></strong></td>
                        <td><?= Html::encode($t['kata']) ?></td>
                        <td><?= Html::encode($t['kata_kunci'] ?: '-') ?></td>
                        <td><?= Html::a(Yii::$app->formatter->asInteger($n), '/dokumen/index?' . http_build_query(['DokumenSearch' => ['judul' => $t['kata']]]), ['target' => '_blank', 'rel' => 'noopener', 'aria-label' => "$n dokumen, buka di portal"]) ?></td>
                        <td><?= $t['tampil'] ? ($n ? '<span class="label label-success">Tampil</span>' : '<span class="label label-warning">Belum ada dokumen</span>') : '<span class="label label-default">Disembunyikan</span>' ?></td>
                        <td class="row-actions"><?= Ui::action('fa-pencil', 'Ubah', ['index', 'id' => $t['id']]) . Ui::delete(['hapus', 'id' => $t['id']], "Hapus topik \"{$t['nama']}\"? Dokumennya tidak ikut terhapus.") ?></td>
                    </tr>
                <?php endforeach; ?>
                <?= $daftar ? '' : '<tr><td colspan="6">Belum ada topik.</td></tr>' ?>
            </tbody>
        </table>
    </div>
</div>
