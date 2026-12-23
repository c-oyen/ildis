<?php

use backend\components\KelengkapanReport;
use backend\components\KinerjaReport;
use backend\models\LaporanKinerja;
use backend\models\DokumenJdih;
use common\components\JdihnFeed;
use mdm\admin\components\Helper;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $report KelengkapanReport */

$this->title = 'Dashboard';
$this->params['ownHeading'] = true; // the greeting
$hour = (int) date('G');
$greeting = match (true) {
    $hour < 11 => 'Selamat pagi',
    $hour < 15 => 'Selamat siang',
    $hour < 19 => 'Selamat sore',
    default => 'Selamat malam',
};
$number = [Yii::$app->formatter, 'asInteger'];

$cards = [
    'peraturan' => ['Peraturan', DokumenJdih::TYPE_PERATURAN, 'fa-gavel'],
    'monografi' => ['Monografi', DokumenJdih::TYPE_MONOGRAFI, 'fa-book'],
    'artikel' => ['Artikel', DokumenJdih::TYPE_ARTIKEL, 'fa-file-text-o'],
    'putusan' => ['Putusan', DokumenJdih::TYPE_PUTUSAN, 'fa-balance-scale'],
];
$totals = DokumenJdih::find()->select(['COUNT(*)', 'tipe_dokumen'])->groupBy('tipe_dokumen')->indexBy('tipe_dokumen')->column();
$published = $report->typeCounts();

// Only what this user can act on
$tasks = [];
$waiting = 0;
if (Helper::checkRoute('/verifikasi/index')) {
    $waiting = array_sum($totals) - array_sum($published);
    $tasks[] = ['Dokumen menunggu verifikasi', $waiting, ['/verifikasi/index']];
}
if (Helper::checkRoute('/laporan/koleksi')) {
    foreach ($report->issueCounts() as $issue => $count) {
        $tasks[] = [KelengkapanReport::ISSUES[$issue], $count, ['/laporan/koleksi', 'masalah' => $issue]];
    }
}
$tasks = array_filter($tasks, static fn ($task) => $task[1] > 0);

$types = array_keys(array_filter(KelengkapanReport::ROUTES, static fn ($route) => Helper::checkRoute("/$route/view")));
// First-visit tips (site.js shows them until closed); only pages this user can open, '' for a tip without a link
$firstList = $types ? '/' . KelengkapanReport::ROUTES[$types[0]] . '/index' : null;
$tips = array_filter([
    ['fa-upload', 'Unggah berkas ada di tab Berkas pada setiap dokumen', 'Buka dokumen dari daftar, lalu pilih tab Berkas atau tombol Unggah berkas di bagian atas halaman dokumen.', $firstList, 'Buka daftar dokumen'],
    ['fa-eye', 'Lihat hasilnya sebelum menerbitkan', 'Setiap halaman dokumen punya Pratinjau di portal (tampilan bagi pengunjung) dan Pratinjau data JDIHN (data yang diterima JDIHN beserta yang masih kurang).', '', ''],
    ['fa-bar-chart', 'Laporan Kinerja JDIHN', 'Perkiraan nilai e-Report tahun ini dan PDF data dukung yang siap diunduh. Isinya bisa dipratinjau dulu.', '/laporan/kinerja', 'Buka Laporan Kinerja'],
    ['fa-hdd-o', 'Penyimpanan Berkas', 'Semua berkas di server. Berkas yang dilepas dari dokumen tetap tersimpan di sini sampai dihapus.', '/penyimpanan/index', 'Buka Penyimpanan Berkas'],
    ['fa-comment-o', 'Masukan Publik', 'Tanggapan masyarakat atas rancangan peraturan yang dibuka untuk partisipasi publik.', '/masukan-publik/index', 'Buka Masukan Publik'],
], static fn ($tip) => $tip[3] === '' || ($tip[3] !== null && Helper::checkRoute($tip[3])));

// The e-Report estimate of the reporting year, for staff who can work on it
$kinerja = null;
if (Helper::checkRoute('/laporan/kinerja')) {
    $year = KinerjaReport::defaultYear();
    $kinerja = ['tahun' => $year] + (new KinerjaReport($year, LaporanKinerja::values($year)))->skor();
    // Submission closes on 18 January of the next year (Pedoman PHN-HN.03.05-61, masa pelaporan 2026)
    $kinerja['sisa'] = (int) ceil((strtotime(($year + 1) . '-01-18 23:59:59') - time()) / 86400);
}

$recent = DokumenJdih::find()->where(['tipe_dokumen' => $types])->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])->limit(6)->all();
?>
<section class="welcome">
    <div>
        <h1><?= $greeting ?>, <?= Html::encode(Yii::$app->user->identity->username) ?></h1>
        <p><?= Yii::$app->formatter->asDate(time(), 'EEEE, d MMMM y') ?>. <?= $tasks ? $number(array_sum(array_column($tasks, 1))) . ' hal perlu ditangani.' : 'Semua dokumen sudah terbit dan lengkap.' ?></p>
    </div>
    <div class="welcome-actions">
        <?php if ($waiting): ?><?= Html::a('Periksa ' . $number($waiting) . ' dokumen', ['/verifikasi/index'], ['class' => 'btn btn-gold']) ?><?php endif; ?>
        <a class="btn btn-ghost" href="/" target="_blank"><i class="fa fa-external-link" aria-hidden="true"></i> Buka portal</a>
        <button type="button" class="btn btn-ghost" data-petunjuk-buka aria-controls="petunjuk" aria-expanded="false" hidden><i class="fa fa-lightbulb-o" aria-hidden="true"></i> Petunjuk</button>
    </div>
</section>

<?php if ($kinerja): ?>
    <?php [$predikat, $arti] = $kinerja['predikat']; ?>
    <section class="box kinerja-dash" aria-labelledby="kinerja-dash-judul">
        <div class="kinerja-dash__score">
            <h2 class="stat-label" id="kinerja-dash-judul">Perkiraan nilai e-Report JDIHN <?= $kinerja['tahun'] ?></h2>
            <p class="kinerja-dash__value"><?= Yii::$app->formatter->asDecimal($kinerja['total'], 1) ?> <small>/ 100</small></p>
            <p><span class="label label-primary"><?= $predikat ?></span> <?= $arti ?>
                <?php if ($kinerja['sisa'] > 0 && $kinerja['sisa'] <= 60): ?>
                    <span class="kinerja-dash__sisa">· batas kirim <?= $kinerja['sisa'] ?> hari lagi</span>
                <?php endif; ?>
            </p>
        </div>
        <ul class="kinerja-dash__vars">
            <?php foreach ($kinerja['variabel'] as $kode => [$label, $max, $items]): ?>
                <?php $nilai = array_sum(array_column($items, 2)); ?>
                <li>
                    <span><strong><?= $kode ?></strong> <?= Html::encode($label) ?></span>
                    <progress class="stat-bar" max="<?= $max ?>" value="<?= $nilai ?>" aria-label="<?= $kode ?>: <?= Yii::$app->formatter->asDecimal($nilai, 1) ?> dari <?= $max ?>"></progress>
                    <span class="stat-note"><?= Yii::$app->formatter->asDecimal($nilai, 1) ?> / <?= $max ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="kinerja-dash__aksi">
            <?php if (Helper::checkRoute('/laporan/lengkapi')): ?>
                <?= Html::a('<i class="fa fa-check-square-o" aria-hidden="true"></i> Lengkapi data sekaligus', ['/laporan/lengkapi', 'tahun' => $kinerja['tahun']], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>
            <?= Html::a('Lihat rincian nilai', ['/laporan/kinerja', 'tahun' => $kinerja['tahun']], ['class' => 'btn btn-default']) ?>
        </div>
    </section>
<?php endif; ?>

<section class="box petunjuk" id="petunjuk" aria-labelledby="petunjuk-judul" data-petunjuk hidden>
    <div class="box-header with-border">
        <h2 class="box-title" id="petunjuk-judul" tabindex="-1"><i class="fa fa-lightbulb-o" aria-hidden="true"></i> Petunjuk singkat untuk memulai</h2>
        <button type="button" class="btn btn-default btn-sm" data-petunjuk-tutup>Tutup petunjuk</button>
    </div>
    <ol class="petunjuk-list">
        <?php foreach ($tips as [$icon, $title, $text, $url, $link]): ?>
            <li>
                <span class="petunjuk-ikon"><i class="fa <?= $icon ?>" aria-hidden="true"></i></span>
                <div>
                    <strong><?= Html::encode($title) ?></strong>
                    <p><?= Html::encode($text) ?></p>
                    <?php if ($url): ?>
                        <a href="<?= Html::encode(Url::to([$url])) ?>"><?= Html::encode($link) ?> <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
    <p class="petunjuk-catatan">Petunjuk ini bisa dibuka lagi kapan saja dengan tombol <strong>Petunjuk</strong> di atas.</p>
</section>

<div class="stat-grid">
    <?php foreach ($cards as $route => [$label, $type, $icon]): ?>
        <?php [$all, $live] = [(int) ($totals[$type] ?? 0), (int) ($published[$type] ?? 0)]; ?>
        <div class="stat-card stat-card--<?= $route ?>">
            <span class="stat-icon"><i class="fa <?= $icon ?>" aria-hidden="true"></i></span>
            <span class="stat-label"><?= $label ?></span>
            <a class="stat-value" href="<?= Url::to(["/$route/index"]) ?>"><?= $number($all) ?></a>
            <progress class="stat-bar" max="<?= max($all, 1) ?>" value="<?= $live ?>" aria-label="<?= $label ?> yang terbit"></progress>
            <span class="stat-note"><?= $number($live) ?> terbit di portal</span>
            <?php if (Helper::checkRoute("/$route/create")): ?>
                <?= Html::a('<i class="fa fa-plus" aria-hidden="true"></i> Tambah ' . mb_strtolower($label), ["/$route/create"], ['class' => 'stat-add']) ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<div class="dash-split">
    <section class="box">
        <div class="box-header with-border"><h2 class="box-title">Perlu ditangani</h2></div>
        <?php if ($tasks): ?>
            <ul class="task-list">
                <?php foreach ($tasks as [$label, $count, $url]): ?>
                    <li><a href="<?= Html::encode(Url::to($url)) ?>"><span><?= Html::encode($label) ?></span> <strong><?= $number($count) ?></strong></a></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="box-body text-muted">Tidak ada. Semua dokumen sudah terbit dan lengkap.</div>
        <?php endif; ?>
    </section>
    <section class="box">
        <div class="box-header with-border"><h2 class="box-title">Terakhir diubah</h2></div>
        <?= $this->render('/document/_rows', ['documents' => $recent]) ?>
    </section>
</div>

<?= $this->render('/laporan/_feed', ['feed' => JdihnFeed::status()]) ?>
