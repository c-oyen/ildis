<?php

use backend\components\KinerjaReport;
use yii\helpers\Html;

/* @var $report KinerjaReport */
/* @var $jenis string puu|lain|metadata|diseminasi|tautan */
/* @var $title string */
/* @var $kop array see KinerjaReport::kop() */

$tahun = $report->tahun;
// A link as text the reviewer can click and read: the guide asks for active links to the JDIH website
$links = static fn (array $urls) => $urls ? implode('<br>', array_map(static fn ($u) => Html::a(Html::encode($u), $u), $urls)) : '-';
$link = static fn (?string $url) => $links($url ? [$url] : []);
?>
<table class="kop">
    <tr>
        <?php if ($kop['logo']): ?>
            <td class="kop-logo"><img src="<?= Html::encode($kop['logo']) ?>" alt="" style="height: 20mm; width: auto;"></td>
        <?php endif; ?>
        <td class="kop-text">
            <?php if ($kop['nama'] === '' && $kop['unit'] === ''): ?>
                <div class="kop-name">(KOP INSTANSI)</div>
            <?php else: ?>
                <div class="kop-name"><?= Html::encode($kop['unit'] ?: $kop['nama']) ?></div>
                <?php if ($kop['unit'] !== '' && $kop['nama'] !== ''): ?><div><?= Html::encode($kop['nama']) ?></div><?php endif; ?>
                <?php if ($kop['alamat'] !== ''): ?><div class="kop-address"><?= Html::encode($kop['alamat']) ?></div><?php endif; ?>
            <?php endif; ?>
        </td>
    </tr>
</table>

<h1><?= Html::encode(mb_strtoupper($title)) ?><br>TAHUN <?= $tahun ?></h1>

<?php if ($jenis === 'puu'): ?>
    <table class="data">
        <thead>
        <tr>
            <th class="no" style="width: 4%">Nomor</th><th style="width: 17%">Judul</th><th style="width: 12%">Tautan Laman Detail (Metadata)</th>
            <th style="width: 12%">Tautan Abstrak</th><th style="width: 11%">Tautan Diseminasi</th><th style="width: 11%">Tautan Laman Detail Risalah</th>
            <th style="width: 11%">Tautan Laman Detail Rancangan</th><th style="width: 12%">Tautan Laman Detail Naskah Akademik/Keterangan/Penjelasan/Naskah Urgensi</th>
            <th style="width: 10%">Keterangan</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($report->inventarisPuu() as $i => $row): ?>
            <tr>
                <td class="no"><?= $i + 1 ?></td>
                <td><?= Html::encode($row['judul']) ?></td>
                <td><?= $link($row['detail']) ?></td>
                <td><?= $link($row['abstrak'] ?: null) ?></td>
                <td><?= $links($row['diseminasi']) ?></td>
                <td><?= $links($row['risalah']) ?></td>
                <td><?= $links($row['rancangan']) ?></td>
                <td><?= $links($row['naskah']) ?></td>
                <td><?= Html::encode($row['keterangan']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php elseif ($jenis === 'lain'): ?>
    <table class="data">
        <thead><tr><th class="no">Nomor</th><th>Jenis Dokumen</th><th>Judul</th><th>Tahun</th><th>Tautan Laman Detail</th><th>Peraturan Terkait</th></tr></thead>
        <tbody>
        <?php foreach ($report->inventarisLain() as $i => $row): ?>
            <tr>
                <td class="no"><?= $i + 1 ?></td>
                <td><?= Html::encode($row['kategori']) ?><br><small><?= Html::encode($row['jenis']) ?></small></td>
                <td><?= Html::encode($row['judul']) ?></td>
                <td class="no"><?= Html::encode($row['tahun']) ?></td>
                <td><?= $link($row['detail']) ?></td>
                <td><?= $row['puu'] ? implode('<br>', array_map([Html::class, 'encode'], $row['puu'])) : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php elseif ($jenis === 'metadata'): ?>
    <table class="data">
        <thead><tr><th class="no">Nomor</th><th>Judul</th><th>Tautan Metadata</th><th>Tautan Abstrak</th><th>Keterangan</th></tr></thead>
        <tbody>
        <?php foreach ($report->inventarisMetadata() as $i => $row): ?>
            <tr>
                <td class="no"><?= $i + 1 ?></td>
                <td><?= Html::encode($row['judul']) ?></td>
                <td><?= $link($row['detail']) ?></td>
                <td><?= $link($row['abstrak'] ?: null) ?></td>
                <td><?= $row['kurang'] ? Html::encode(implode(', ', $row['kurang'])) : 'Lengkap' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php elseif ($jenis === 'diseminasi'): ?>
    <table class="data">
        <thead><tr><th class="no">Nomor</th><th>Bentuk Diseminasi</th><th>Judul Konten</th><th>Tautan/URL Konten</th><th>Tanggal</th><th>Peraturan</th></tr></thead>
        <tbody>
        <?php foreach ($report->inventarisDiseminasi() as $i => $row): ?>
            <tr>
                <td class="no"><?= $i + 1 ?></td>
                <td><?= Html::encode($row['bentuk']) ?></td>
                <td><?= Html::encode($row['judul']) ?></td>
                <td><?= $link($row['url']) ?></td>
                <td class="no"><?= Yii::$app->formatter->asDate($row['tanggal'], 'php:d-m-Y') ?></td>
                <td><?= Html::encode($row['puu']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <?php foreach ($report->tautan() as $group => $items): ?>
        <h2><?= Html::encode($group) ?></h2>
        <table class="data">
            <thead><tr><th class="no">Nomor</th><th>Layanan</th><th>Tautan</th></tr></thead>
            <tbody>
            <?php $i = 0; foreach ($items as $label => $url): ?>
                <tr><td class="no"><?= ++$i ?></td><td><?= Html::encode($label) ?></td><td><?= $link($url) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endforeach; ?>
<?php endif; ?>

<table class="sign">
    <tr>
        <td></td>
        <td class="sign-box">
            ............................, ...................... <?= $tahun + 1 ?><br>
            <br><br><br><br>
            Tanda tangan dan cap instansi<br><br>
            Nama: ..................................................<br>
            NIP: ...................................................
        </td>
    </tr>
</table>
