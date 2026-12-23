<?php

use backend\components\KinerjaReport;
use yii\helpers\Html;

/**
 * The table of one evidence PDF, in the guide's columns: in the PDF (all rows) and as its preview on the report page.
 *
 * @var KinerjaReport $report
 * @var string $jenis puu|lain|metadata|diseminasi|tautan
 * @var int|null $limit rows shown (per group for tautan); null for the PDF
 */

$pdf = $limit === null;
$class = $pdf ? 'data' : 'table table-bordered table-condensed';
// Column widths only for mPDF; the page needs none
$w = static fn (int $percent) => $pdf ? " style=\"width: {$percent}%\"" : '';
// A link as text the reviewer can click and read: the guide asks for active links to the JDIH website
$links = static fn (array $urls) => $urls ? implode('<br>', array_map(static fn ($u) => Html::a(Html::encode($u), $u), $urls)) : '-';
$link = static fn (?string $url) => $links($url ? [$url] : []);
$rows = match ($jenis) {
    'puu' => $report->inventarisPuu(),
    'lain' => $report->inventarisLain(),
    'metadata' => $report->inventarisMetadata(),
    'diseminasi' => $report->inventarisDiseminasi(),
    default => $report->tautan(),
};
$total = $jenis === 'tautan' ? array_sum(array_map('count', $rows)) : count($rows);
$cut = static fn (array $items) => array_slice($items, 0, $limit, true);
?>
<?php if (!$pdf): ?>
    <p class="pratinjau-catatan">
        <?= $total === 0 ? 'Belum ada baris: PDF-nya hanya berisi kop, judul, dan kolom tanda tangan.' : ($total > $limit ? "Menampilkan $limit baris pertama dari $total baris." : "Semua $total baris.") ?>
    </p>
<?php endif; ?>
<?php if ($jenis === 'puu'): ?>
    <table class="<?= $class ?>">
        <thead>
        <tr>
            <th class="no"<?= $w(4) ?>>Nomor</th><th<?= $w(17) ?>>Judul</th><th<?= $w(12) ?>>Tautan Laman Detail (Metadata)</th>
            <th<?= $w(12) ?>>Tautan Abstrak</th><th<?= $w(11) ?>>Tautan Diseminasi</th><th<?= $w(11) ?>>Tautan Laman Detail Risalah</th>
            <th<?= $w(11) ?>>Tautan Laman Detail Rancangan</th><th<?= $w(12) ?>>Tautan Laman Detail Naskah Akademik/Keterangan/Penjelasan/Naskah Urgensi</th>
            <th<?= $w(10) ?>>Keterangan</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($cut($rows) as $i => $row): ?>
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
    <table class="<?= $class ?>">
        <thead><tr><th class="no"<?= $w(6) ?>>Nomor</th><th<?= $w(16) ?>>Jenis Dokumen</th><th<?= $w(30) ?>>Judul</th><th<?= $w(7) ?>>Tahun</th><th<?= $w(19) ?>>Tautan Laman Detail</th><th<?= $w(22) ?>>Peraturan Terkait</th></tr></thead>
        <tbody>
        <?php foreach ($cut($rows) as $i => $row): ?>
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
    <table class="<?= $class ?>">
        <thead><tr><th class="no"<?= $w(6) ?>>Nomor</th><th<?= $w(34) ?>>Judul</th><th<?= $w(20) ?>>Tautan Metadata</th><th<?= $w(22) ?>>Tautan Abstrak</th><th<?= $w(18) ?>>Keterangan</th></tr></thead>
        <tbody>
        <?php foreach ($cut($rows) as $i => $row): ?>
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
    <table class="<?= $class ?>">
        <thead><tr><th class="no"<?= $w(6) ?>>Nomor</th><th<?= $w(12) ?>>Bentuk Diseminasi</th><th<?= $w(28) ?>>Judul Konten</th><th<?= $w(20) ?>>Tautan/URL Konten</th><th<?= $w(10) ?>>Tanggal</th><th<?= $w(24) ?>>Peraturan</th></tr></thead>
        <tbody>
        <?php foreach ($cut($rows) as $i => $row): ?>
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
    <?php foreach ($rows as $group => $items): ?>
        <?= $pdf ? '<h2>' . Html::encode($group) . '</h2>' : '<h3 class="pratinjau-judul">' . Html::encode($group) . '</h3>' ?>
        <table class="<?= $class ?>">
            <thead><tr><th class="no"<?= $w(8) ?>>Nomor</th><th<?= $w(42) ?>>Layanan</th><th<?= $w(50) ?>>Tautan</th></tr></thead>
            <tbody>
            <?php $i = 0; foreach ($cut($items) as $label => $url): ?>
                <tr><td class="no"><?= ++$i ?></td><td><?= Html::encode($label) ?></td><td><?= $link($url) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endforeach; ?>
<?php endif; ?>
