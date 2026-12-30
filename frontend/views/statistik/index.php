<?php

use backend\components\KinerjaReport;
use common\components\Agency;
use common\components\StatistikService;
use frontend\components\Language;
use frontend\components\Taksonomi;
use frontend\components\Terjemahan;
use frontend\models\Dokumen;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $filter array{dari: ?int, sampai: ?int, tipe: ?int, jenis: ?string, status: ?string} */
/* @var $pilihan array{tahun: int[], jenis: array<int, string[]>, status: string[]} */
/* @var $stats array see StatistikService::hitung() */

$this->title = Yii::t('app', 'Statistik');
$lead = Yii::t('app', 'Jumlah peraturan dan dokumen hukum menurut jenis, status, dan tahun, serta jumlah pengunjung portal.');
$this->registerMetaTag(['name' => 'description', 'content' => $lead], 'description');

$f = Yii::$app->formatter;
$number = static fn ($n) => $f->asInteger((int) $n);
$tipe = [
    Dokumen::TYPE_PERATURAN => Yii::t('app', 'Peraturan'),
    Dokumen::TYPE_MONOGRAFI => Yii::t('app', 'Monografi Hukum'),
    Dokumen::TYPE_ARTIKEL => Yii::t('app', 'Artikel Hukum'),
    Dokumen::TYPE_PUTUSAN => Yii::t('app', 'Putusan Pengadilan'),
];
$lang = Yii::$app->request->get('lang');
$lang = is_string($lang) && isset(Language::ALL[$lang]) ? $lang : null;
$query = StatistikService::query($filter) + array_filter(['lang' => $lang]);
// Search page filters for the documents behind a bar
$search = static fn (array $where) => ['/dokumen/index', 'DokumenSearch' => array_filter($where + [
    'status' => $filter['status'],
    'tahun_dari' => $filter['dari'],
    'tahun_sampai' => $filter['sampai'],
])];

$puuTotal = array_sum($stats['puuPerJenis']);
$inForce = $stats['puuPerStatus']['Berlaku'] ?? 0;
$formationTotal = array_sum($stats['pembentukanPerJenis']);
$visitors = $stats['pengunjung'];

// The scope the figures below are for, in words
$scope = [];
if ($filter['dari'] !== null || $filter['sampai'] !== null) {
    $scope[] = $filter['dari'] === $filter['sampai'] ? (string) $filter['dari']
        : ($filter['dari'] ?? '…') . '–' . ($filter['sampai'] ?? '…');
}
if ($filter['tipe'] !== null) {
    $scope[] = $tipe[$filter['tipe']];
}
if ($filter['jenis'] !== null) {
    $scope[] = Taksonomi::nama($filter['jenis']);
}
if ($filter['status'] !== null) {
    $scope[] = Yii::t('app', $filter['status']);
}

$updated = $stats['diperbarui'] ? Yii::t('app', '{date} pukul {time}', [
    'date' => $f->asDate(substr($stats['diperbarui'], 0, 10), 'long'),
    'time' => str_replace(':', '.', substr($stats['diperbarui'], 11, 5)),
]) : '-';

$tiles = [
    ['bi-collection', Yii::t('app', 'Koleksi dokumen'), $stats['koleksi'], Yii::t('app', 'Semua tipe dokumen yang dipublikasikan')],
    ['bi-journal-text', Yii::t('app', 'Peraturan (PUU)'), $puuTotal, Yii::t('app', '{n, number} jenis peraturan', ['n' => count($stats['puuPerJenis'])])],
    ['bi-check2-circle', Yii::t('app', 'PUU berlaku'), $inForce, $puuTotal ? Yii::t('app', '{p} dari seluruh PUU', ['p' => $f->asPercent($inForce / $puuTotal, 1)]) : ''],
    ['bi-pencil-square', Yii::t('app', 'Dokumen pembentukan PUU'), $formationTotal, Yii::t('app', 'Rancangan, naskah akademik, dan lainnya')],
];

$types = [];
$typeLinks = [];
foreach ([Dokumen::TYPE_PERATURAN => 'peraturan', Dokumen::TYPE_MONOGRAFI => 'monografi', Dokumen::TYPE_ARTIKEL => 'artikel', Dokumen::TYPE_PUTUSAN => 'putusan'] as $key => $route) {
    $types[$tipe[$key]] = $stats['perTipe'][$key];
    $typeLinks[$tipe[$key]] = $search(['tipe_dokumen' => $key]);
    if ($key === Dokumen::TYPE_PERATURAN) {
        $types[Yii::t('app', 'Terjemahan peraturan')] = $stats['terjemahan'];
        $typeLinks[Yii::t('app', 'Terjemahan peraturan')] = $search(['singkatan_jenis' => KinerjaReport::TERJEMAHAN]);
    }
}
$jenisLinks = [];
foreach ($stats['puuPerJenis'] as $name => $total) {
    $jenisLinks[$name] = $search(['tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'jenis_peraturan' => $name]);
}
$formationLinks = [];
foreach ($stats['pembentukanPerJenis'] as $name => $total) {
    $formationLinks[$name] = $search(['tipe_dokumen' => Dokumen::TYPE_MONOGRAFI, 'jenis_peraturan' => $name]);
}
// A status keeps its colour whatever the filter: its place among every status in use
$slot = static fn (string $status) => min(8, (int) array_search($status, $pilihan['status'], true) + 1);

$empty = '<p class="empty">' . Yii::t('app', 'Tidak ada data untuk pilihan ini.') . '</p>';
$dayLabels = [];
foreach (array_keys($visitors['harian']) as $day) {
    $dayLabels[$day] = $f->asDate($day, 'd MMM');
}
$monthLabels = [];
foreach (array_keys($visitors['bulanan']) as $month) {
    $monthLabels[$month] = $f->asDate($month, 'MMM y');
}
$visitorSeries = static fn (array $rows) => [
    ['name' => Yii::t('app', 'Pengunjung situs'), 'slot' => 1, 'values' => array_map(static fn ($row) => $row['situs'], $rows)],
    ['name' => Yii::t('app', 'Pengunjung dokumen'), 'slot' => 2, 'values' => array_map(static fn ($row) => $row['dokumen'], $rows)],
];
$thisMonth = $visitors['bulanan'][date('Y-m-01')] ?? ['situs' => 0, 'dokumen' => 0];

$csv = Url::to(['/statistik/unduh'] + $query, true);
$brfUrl = Url::to(['/statistik/braille'] + $query, true);
?>
<?= Html::script(Json::htmlEncode([
    '@context' => 'https://schema.org',
    '@type' => 'Dataset',
    'name' => $this->title . ' ' . Agency::portalName(),
    'description' => $lead,
    'url' => Url::to(['/statistik/index'], true),
    'inLanguage' => Yii::$app->language,
    'isAccessibleForFree' => true,
    'dateModified' => $stats['diperbarui'] ? substr($stats['diperbarui'], 0, 10) : null,
    'creator' => ['@type' => 'GovernmentOrganization', 'name' => Agency::portalName()],
    'distribution' => [['@type' => 'DataDownload', 'encodingFormat' => 'text/csv', 'contentUrl' => Url::to(['/statistik/unduh'], true)]],
]), ['type' => 'application/ld+json']) ?>
<div class="container page">
    <?= $this->render('/layouts/_page-header', ['title' => $this->title, 'lead' => $lead]) ?>
    <?php if (Yii::$app->language === 'id'): ?><p class="muted">PUU = peraturan perundang-undangan, misalnya peraturan daerah dan peraturan bupati.</p><?php endif; ?>

    <form class="card viz-filters" id="statistik-filter" data-hasil="statistik-hasil" data-status="statistik-status" action="<?= Url::to(['/statistik/index']) ?>" method="get"
          aria-labelledby="statistik-filter-title" data-updated="<?= Html::encode(Yii::t('app', 'Statistik sudah diperbarui.')) ?>">
        <h2 class="visually-hidden" id="statistik-filter-title"><?= Yii::t('app', 'Saring statistik') ?></h2>
        <?php if ($lang !== null): ?><input type="hidden" name="lang" value="<?= Html::encode($lang) ?>"><?php endif; ?>
        <div class="viz-filters__fields">
            <div class="field">
                <label for="f-dari"><?= Yii::t('app', 'Dari tahun') ?></label>
                <?= Html::dropDownList('dari', $filter['dari'], array_combine($pilihan['tahun'], $pilihan['tahun']) ?: [], ['id' => 'f-dari', 'prompt' => Yii::t('app', 'Semua')]) ?>
            </div>
            <div class="field">
                <label for="f-sampai"><?= Yii::t('app', 'Sampai tahun') ?></label>
                <?= Html::dropDownList('sampai', $filter['sampai'], array_combine($pilihan['tahun'], $pilihan['tahun']) ?: [], ['id' => 'f-sampai', 'prompt' => Yii::t('app', 'Semua')]) ?>
            </div>
            <div class="field">
                <label for="f-tipe"><?= Yii::t('app', 'Tipe dokumen') ?></label>
                <?= Html::dropDownList('tipe', $filter['tipe'], $tipe, ['id' => 'f-tipe', 'prompt' => Yii::t('app', 'Semua')]) ?>
            </div>
            <div class="field">
                <label for="f-jenis"><?= Yii::t('app', 'Jenis') ?></label>
                <?php
                $jenisOptions = [];
                foreach ($pilihan['jenis'] as $key => $names) {
                    $jenisOptions[$tipe[$key]] = Taksonomi::pilihan($names);
                }
                ?>
                <?= Html::dropDownList('jenis', $filter['jenis'], $jenisOptions, ['id' => 'f-jenis', 'prompt' => Yii::t('app', 'Semua')]) ?>
            </div>
            <div class="field">
                <label for="f-status"><?= Yii::t('app', 'Keberlakuan') ?></label>
                <?php
                $statusOptions = [];
                foreach ($pilihan['status'] as $status) {
                    $statusOptions[$status] = Yii::t('app', $status);
                }
                ?>
                <?= Html::dropDownList('status', $filter['status'], $statusOptions, ['id' => 'f-status', 'prompt' => Yii::t('app', 'Semua')]) ?>
            </div>
        </div>
        <div class="actions viz-filters__actions">
            <button type="submit" class="btn btn--primary"><i class="bi bi-funnel" aria-hidden="true"></i> <?= Yii::t('app', 'Terapkan') ?></button>
            <?= Html::a(Yii::t('app', 'Atur ulang'), ['/statistik/index'] + array_filter(['lang' => $lang]), ['class' => 'btn']) ?>
        </div>
        <p class="muted viz-filters__note" data-auto-note hidden><?= Yii::t('app', 'Angka di bawah langsung diperbarui saat pilihan diubah.') ?></p>
    </form>
    <p class="visually-hidden" role="status" id="statistik-status"></p>

    <div class="stack" id="statistik-hasil">
        <div class="viz-scope">
            <p>
                <?= $scope ? Yii::t('app', 'Menampilkan: {scope}', ['scope' => Html::encode(implode(' · ', $scope))]) : Yii::t('app', 'Menampilkan semua dokumen yang dipublikasikan.') ?>
                <span class="muted"><?= Yii::t('app', 'Data dokumen terakhir diubah {date}. Angka dihitung ulang paling lama setiap 10 menit.', ['date' => $updated]) ?></span>
            </p>
            <div class="actions viz-scope__actions">
                <a class="btn btn--small" href="<?= Html::encode($csv) ?>" download><i class="bi bi-filetype-csv" aria-hidden="true"></i> <?= Yii::t('app', 'Unduh data (CSV)') ?></a>
                <a class="btn btn--small btn--braille" href="<?= Html::encode($brfUrl) ?>" type="text/plain" download><i class="bi bi-universal-access" aria-hidden="true"></i> <?= Yii::t('app', 'Unduh Braille (.brf)') ?></a>
            </div>
        </div>

        <section class="tiles" aria-label="<?= Yii::t('app', 'Ringkasan dokumen') ?>">
            <?php foreach ($tiles as [$icon, $label, $value, $note]): ?>
                <div class="card tile">
                    <span class="icon-box"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                    <strong><?= $number($value) ?></strong>
                    <span><?= $label ?></span>
                    <small><?= $note ?></small>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="card">
            <h2><?= Yii::t('app', 'Peraturan per tahun') ?></h2>
            <p class="muted viz-sub"><?= Yii::t('app', 'Jumlah PUU yang dipublikasikan menurut tahun terbit.') ?></p>
            <?= $stats['puuPerTahun'] ? $this->render('_grafik', [
                'id' => 'grafik-tahun',
                'title' => Yii::t('app', 'Peraturan per tahun'),
                'type' => 'kolom',
                'labels' => array_combine(array_keys($stats['puuPerTahun']), array_map('strval', array_keys($stats['puuPerTahun']))),
                'series' => [['name' => Yii::t('app', 'Peraturan (PUU)'), 'slot' => 1, 'values' => $stats['puuPerTahun']]],
                'maxLabels' => 14,
                'xHeading' => Yii::t('app', 'Tahun'),
            ]) : $empty ?>
        </section>

        <div class="columns">
            <section class="card">
                <h2><?= Yii::t('app', 'PUU per jenis') ?></h2>
                <?= $stats['puuPerJenis'] ? $this->render('/layouts/_bars', ['rows' => $stats['puuPerJenis'], 'links' => $jenisLinks, 'nama' => [Taksonomi::class, 'nama']]) : $empty ?>
            </section>
            <section class="card">
                <h2><?= Yii::t('app', 'PUU per status keberlakuan') ?></h2>
                <?php if ($stats['puuPerStatus']): ?>
                    <?php
                    $statusTotal = array_sum($stats['puuPerStatus']);
                    $parts = [];
                    foreach ($stats['puuPerStatus'] as $status => $total) {
                        $parts[] = Yii::t('app', $status) . ': ' . $number($total) . ' (' . $f->asPercent($total / $statusTotal, 1) . ')';
                    }
                    ?>
                    <p class="viz-total"><strong><?= $number($statusTotal) ?></strong> <?= Yii::t('app', 'PUU') ?></p>
                    <div class="viz-split" role="img" data-chart aria-label="<?= Html::encode(Yii::t('app', 'PUU per status keberlakuan') . ': ' . implode('; ', $parts)) ?>">
                        <?php foreach ($stats['puuPerStatus'] as $status => $total): ?>
                            <?php $share = $total / $statusTotal; ?>
                            <span class="viz-split__part viz-s<?= $slot($status) ?>" style="flex-grow: <?= $total ?>"
                                  data-tip="<?= Html::encode(Json::encode(['t' => Yii::t('app', $status), 'r' => [[Yii::t('app', 'PUU'), $number($total) . ' · ' . $f->asPercent($share, 1), $slot($status)]]])) ?>"><?= $share >= .15 ? $f->asPercent($share, 0) : '' ?></span>
                        <?php endforeach; ?>
                    </div>
                    <ul class="viz-legend viz-legend--rows">
                        <?php foreach ($stats['puuPerStatus'] as $status => $total): ?>
                            <li>
                                <span class="viz-key viz-s<?= $slot($status) ?>" aria-hidden="true"></span>
                                <?= Html::a(Yii::t('app', $status), $search(['tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'status' => $status, 'jenis_peraturan' => $filter['jenis']])) ?>
                                <strong><?= $number($total) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <?= $empty ?>
                <?php endif; ?>
            </section>
        </div>

        <div class="columns">
            <section class="card">
                <h2><?= Yii::t('app', 'Koleksi dokumen per tipe') ?></h2>
                <?= $this->render('/layouts/_bars', ['rows' => $types, 'links' => $typeLinks]) ?>
            </section>
            <section class="card">
                <h2><?= Yii::t('app', 'Dokumen pembentukan PUU per jenis') ?></h2>
                <?= $stats['pembentukanPerJenis'] ? $this->render('/layouts/_bars', ['rows' => $stats['pembentukanPerJenis'], 'links' => $formationLinks, 'nama' => [Taksonomi::class, 'nama']]) : $empty ?>
            </section>
        </div>

        <div class="columns">
            <?php foreach (['dilihat' => [Yii::t('app', 'Paling banyak dilihat'), 'bi-eye'], 'diunduh' => [Yii::t('app', 'Paling banyak diunduh'), 'bi-download']] as $key => [$heading, $icon]): ?>
                <section class="card">
                    <h2><?= $heading ?></h2>
                    <?php if ($stats[$key]): ?>
                        <?php $top = max(1, (int) $stats[$key][0]['total']); ?>
                        <ol class="ranks">
                            <?php foreach ($stats[$key] as $doc): ?>
                                <li>
                                    <?= Html::a(Terjemahan::sebaris($doc['judul']), ['/dokumen/view', 'id' => $doc['id'], 'slug' => $doc['slug'] ?: null]) ?>
                                    <span class="doc__meta"><?= Html::encode(trim(Taksonomi::nama($doc['jenis_peraturan']) . ' · ' . $doc['tahun_terbit'], ' ·')) ?></span>
                                    <span class="ranks__value">
                                        <span class="bars__bar" style="--size: <?= round($doc['total'] / $top * 100, 2) ?>%" aria-hidden="true"></span>
                                        <span><i class="bi <?= $icon ?>" aria-hidden="true"></i> <?= $key === 'dilihat'
                                            ? Yii::t('app', '{n, number} dilihat', ['n' => (int) $doc['total']])
                                            : Yii::t('app', '{n, number} diunduh', ['n' => (int) $doc['total']]) ?></span>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <?= $empty ?>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>
    </div>

    <section class="stack" aria-labelledby="pengunjung-title">
        <div class="viz-section-head">
            <h2 id="pengunjung-title"><?= Yii::t('app', 'Pengunjung') ?></h2>
            <p class="muted"><?= Yii::t('app', 'Pengunjung unik menurut hari dan bulan. Pengunjung dokumen dihitung per dokumen yang dibuka. Saringan dokumen di atas tidak berlaku untuk bagian ini.') ?></p>
        </div>
        <div class="tiles">
            <?php foreach ([
                ['bi-people', Yii::t('app', 'Pengunjung situs'), $visitors['situs'], Yii::t('app', 'Sejak pencatatan dimulai')],
                ['bi-file-earmark-text', Yii::t('app', 'Pengunjung dokumen'), $visitors['dokumen'], Yii::t('app', 'Sejak pencatatan dimulai')],
                ['bi-calendar3', Yii::t('app', 'Pengunjung situs'), $thisMonth['situs'], Yii::t('app', 'Bulan ini')],
                ['bi-calendar-check', Yii::t('app', 'Pengunjung dokumen'), $thisMonth['dokumen'], Yii::t('app', 'Bulan ini')],
            ] as [$icon, $label, $value, $note]): ?>
                <div class="card tile">
                    <span class="icon-box"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                    <strong><?= $number($value) ?></strong>
                    <span><?= $label ?></span>
                    <small><?= $note ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="columns">
            <section class="card">
                <h3><?= Yii::t('app', 'Pengunjung harian') ?></h3>
                <p class="muted viz-sub"><?= Yii::t('app', '30 hari terakhir') ?></p>
                <?= $visitors['harian'] ? $this->render('_grafik', [
                    'id' => 'grafik-harian',
                    'title' => Yii::t('app', 'Pengunjung harian'),
                    'type' => 'garis',
                    'labels' => $dayLabels,
                    'series' => $visitorSeries($visitors['harian']),
                    'maxLabels' => 6,
                    'xHeading' => Yii::t('app', 'Tanggal'),
                ]) : $empty ?>
            </section>
            <section class="card">
                <h3><?= Yii::t('app', 'Pengunjung bulanan') ?></h3>
                <p class="muted viz-sub"><?= Yii::t('app', '12 bulan terakhir') ?></p>
                <?= $visitors['bulanan'] ? $this->render('_grafik', [
                    'id' => 'grafik-bulanan',
                    'title' => Yii::t('app', 'Pengunjung bulanan'),
                    'type' => 'garis',
                    'labels' => $monthLabels,
                    'series' => $visitorSeries($visitors['bulanan']),
                    'maxLabels' => 6,
                    'xHeading' => Yii::t('app', 'Bulan'),
                ]) : $empty ?>
            </section>
        </div>
    </section>
</div>
