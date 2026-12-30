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
$langParam = array_filter(['lang' => $lang]);
$query = StatistikService::query($filter) + $langParam;
// Search page filters for the documents behind a bar
$search = static fn (array $where) => ['/dokumen/index', 'DokumenSearch' => array_filter($where + [
    'status' => $filter['status'],
    'tahun_dari' => $filter['dari'],
    'tahun_sampai' => $filter['sampai'],
])];

$puuTotal = array_sum($stats['puuPerJenis']);
$inForce = $stats['puuPerStatus']['Berlaku'] ?? 0;
$inForceRatio = $puuTotal > 0 ? $inForce / $puuTotal : 0;
$formationTotal = array_sum($stats['pembentukanPerJenis']);
$visitors = $stats['pengunjung'];

// Year insights for Peraturan per tahun
$yearKeys = array_keys($stats['puuPerTahun']);
$yearSpan = $yearKeys ? (count($yearKeys) > 1 ? min($yearKeys) . '–' . max($yearKeys) : (string) $yearKeys[0]) : '-';
$yearAvg = $yearKeys ? (int) round(array_sum($stats['puuPerTahun']) / count($yearKeys)) : 0;
$peakYear = $stats['puuPerTahun'] ? array_search(max($stats['puuPerTahun']), $stats['puuPerTahun'], true) : null;
$peakCount = $peakYear !== null ? (int) $stats['puuPerTahun'][$peakYear] : 0;
$latestYear = $yearKeys ? end($yearKeys) : null;
$latestCount = $latestYear !== null ? (int) $stats['puuPerTahun'][$latestYear] : 0;

// Quick-filter preset pills (progressive enhancement: plain GET links)
$nowYear = (int) date('Y');
$presets = [
    [
        'label' => Yii::t('app', 'Semua'),
        'params' => [],
        'active' => StatistikService::query($filter) === [],
    ],
    [
        'label' => Yii::t('app', '5 tahun terakhir'),
        'params' => ['dari' => $nowYear - 4, 'sampai' => $nowYear],
        'active' => $filter['dari'] === $nowYear - 4 && $filter['sampai'] === $nowYear && $filter['tipe'] === null && $filter['jenis'] === null && $filter['status'] === null,
    ],
    [
        'label' => Yii::t('app', 'Tahun ini'),
        'params' => ['dari' => $nowYear, 'sampai' => $nowYear],
        'active' => $filter['dari'] === $nowYear && $filter['sampai'] === $nowYear && $filter['tipe'] === null && $filter['jenis'] === null && $filter['status'] === null,
    ],
    [
        'label' => Yii::t('app', 'Berlaku saja'),
        'params' => ['status' => 'Berlaku'],
        'active' => $filter['status'] === 'Berlaku' && $filter['dari'] === null && $filter['sampai'] === null && $filter['tipe'] === null && $filter['jenis'] === null,
    ],
];
foreach (array_slice(array_keys($stats['puuPerJenis']), 0, 2) as $topJenis) {
    $presets[] = [
        'label' => Taksonomi::nama($topJenis),
        'params' => ['jenis' => $topJenis],
        'active' => $filter['jenis'] === $topJenis && $filter['dari'] === null && $filter['sampai'] === null && $filter['status'] === null,
    ];
}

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

$types = [];
$typeLinks = [];
foreach ([Dokumen::TYPE_PERATURAN => 'peraturan', Dokumen::TYPE_MONOGRAFI => 'monografi', Dokumen::TYPE_ARTIKEL => 'artikel', Dokumen::TYPE_PUTUSAN => 'putusan'] as $key => $route) {
    if ($key === Dokumen::TYPE_MONOGRAFI && $formationTotal > 0) {
        $types[Yii::t('app', 'Dokumen pembentukan PUU')] = $formationTotal;
        $typeLinks[Yii::t('app', 'Dokumen pembentukan PUU')] = ['/dokumen/legislation-formation'];
        $otherMonografi = max(0, (int) $stats['perTipe'][$key] - $formationTotal);
        if ($otherMonografi > 0) {
            $types[Yii::t('app', 'Monografi Hukum lainnya')] = $otherMonografi;
            $typeLinks[Yii::t('app', 'Monografi Hukum lainnya')] = $search(['tipe_dokumen' => $key]);
        }
        continue;
    }
    $types[$tipe[$key]] = $stats['perTipe'][$key];
    $typeLinks[$tipe[$key]] = $search(['tipe_dokumen' => $key]);
    if ($key === Dokumen::TYPE_PERATURAN && $stats['terjemahan'] > 0) {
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
$bidangHukum = $stats['bidangHukum'] ?? [];
$bidangLinks = [];
foreach ($bidangHukum as $name => $total) {
    $bidangLinks[$name] = $search(['bidang_hukum' => $name]);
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
    ['name' => Yii::t('app', 'Pembacaan dokumen'), 'slot' => 2, 'values' => array_map(static fn ($row) => $row['dokumen'], $rows)],
];
$thisMonth = $visitors['bulanan'][date('Y-m-01')] ?? ['situs' => 0, 'dokumen' => 0];
$todayVisitors = $visitors['hariIni'] ?? ['situs' => 0, 'dokumen' => 0];
$weekVisitors = $visitors['tujuhHari'] ?? ['situs' => 0, 'dokumen' => 0];
$activeDays = max(1, count($visitors['harian']));
$dailyAvg = (int) round(array_sum(array_column($visitors['harian'], 'situs')) / $activeDays);
$sinceLabel = !empty($visitors['mulai'])
    ? Yii::t('app', 'Sejak {date}', ['date' => $f->asDate($visitors['mulai'], 'd MMM y')])
    : Yii::t('app', 'Sejak pencatatan dimulai');
$monthChartType = count($visitors['bulanan']) < 2 ? 'kolom' : 'garis';
$monthChartSeries = $monthChartType === 'kolom'
    ? [['name' => Yii::t('app', 'Pengunjung situs'), 'slot' => 1, 'values' => array_map(static fn ($row) => $row['situs'], $visitors['bulanan'])]]
    : $visitorSeries($visitors['bulanan']);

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
<div class="container page viz-page">
    <?= $this->render('/layouts/_page-header', ['title' => $this->title, 'lead' => $lead]) ?>
    <?php if (Yii::$app->language === 'id'): ?><p class="muted">PUU = peraturan perundang-undangan, misalnya peraturan daerah dan peraturan bupati.</p><?php endif; ?>

    <form class="card viz-filters" id="statistik-filter" data-hasil="statistik-hasil" data-ikut="statistik-presets" data-status="statistik-status" action="<?= Url::to(['/statistik/index']) ?>" method="get"
          aria-labelledby="statistik-filter-title" data-updated="<?= Html::encode(Yii::t('app', 'Statistik sudah diperbarui.')) ?>">
        <h2 class="visually-hidden" id="statistik-filter-title"><?= Yii::t('app', 'Saring statistik') ?></h2>
        <?php if ($lang !== null): ?><input type="hidden" name="lang" value="<?= Html::encode($lang) ?>"><?php endif; ?>
        <div class="viz-presets" id="statistik-presets" aria-label="<?= Yii::t('app', 'Saring statistik') ?>">
            <span class="viz-presets__label"><?= Yii::t('app', 'Ringkas:') ?></span>
            <?php foreach ($presets as $preset): ?>
                <?= Html::a(
                    Html::encode($preset['label']),
                    ['/statistik/index'] + $preset['params'] + $langParam,
                    ['class' => 'viz-chip' . ($preset['active'] ? ' is-active' : ''), 'aria-current' => $preset['active'] ? 'true' : null, 'data-saring' => '1']
                ) ?>
            <?php endforeach; ?>
        </div>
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
            <?= Html::a(Yii::t('app', 'Atur ulang'), ['/statistik/index'] + $langParam, ['class' => 'btn']) ?>
        </div>
        <p class="muted viz-filters__note" data-auto-note hidden><?= Yii::t('app', 'Angka di bawah langsung diperbarui saat pilihan diubah.') ?></p>
    </form>
    <p class="visually-hidden" role="status" id="statistik-status"></p>

    <div class="stack" id="statistik-hasil">
        <div class="viz-scope">
            <p>
                <span><?= $scope ? Yii::t('app', 'Menampilkan: {scope}', ['scope' => Html::encode(implode(' · ', $scope))]) : Yii::t('app', 'Menampilkan semua dokumen yang dipublikasikan.') ?></span>
                <span class="muted"><?= Yii::t('app', 'Data dokumen terakhir diubah {date}. Angka dihitung ulang paling lama setiap 10 menit.', ['date' => $updated]) ?></span>
            </p>
            <div class="actions viz-scope__actions">
                <a class="btn btn--small" href="<?= Html::encode($csv) ?>" download><i class="bi bi-filetype-csv" aria-hidden="true"></i> <?= Yii::t('app', 'Unduh data (CSV)') ?></a>
                <a class="btn btn--small btn--braille" href="<?= Html::encode($brfUrl) ?>" type="text/plain" download><i class="bi bi-universal-access" aria-hidden="true"></i> <?= Yii::t('app', 'Unduh Braille (.brf)') ?></a>
            </div>
        </div>

        <section class="viz-bento" aria-label="<?= Yii::t('app', 'Ringkasan dokumen') ?>">
            <a class="card viz-kpi viz-kpi--lead" href="<?= Html::encode(Url::to($search([]))) ?>">
                <div class="viz-kpi__top">
                    <span class="icon-box"><i class="bi bi-collection" aria-hidden="true"></i></span>
                    <span class="viz-kpi__tag"><?= Html::encode($yearSpan) ?></span>
                </div>
                <strong class="viz-kpi__num"><?= $number($stats['koleksi']) ?></strong>
                <span class="viz-kpi__label"><?= Yii::t('app', 'Koleksi dokumen') ?></span>
                <small class="viz-kpi__note"><?= Yii::t('app', 'Semua tipe dokumen yang dipublikasikan') ?></small>
                <span class="viz-kpi__cta"><?= Yii::t('app', 'Lihat koleksi') ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
            </a>

            <a class="card viz-kpi viz-kpi--s1" href="<?= Html::encode(Url::to($search(['tipe_dokumen' => Dokumen::TYPE_PERATURAN]))) ?>">
                <div class="viz-kpi__top">
                    <span class="icon-box"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
                    <?php if ($peakYear !== null): ?>
                        <span class="viz-kpi__tag"><?= Yii::t('app', '{n, number} / tahun', ['n' => $yearAvg]) ?></span>
                    <?php endif; ?>
                </div>
                <strong class="viz-kpi__num"><?= $number($puuTotal) ?></strong>
                <span class="viz-kpi__label"><?= Yii::t('app', 'Peraturan (PUU)') ?></span>
                <small class="viz-kpi__note"><?= Yii::t('app', '{n, number} jenis peraturan', ['n' => count($stats['puuPerJenis'])]) ?></small>
            </a>

            <a class="card viz-kpi viz-kpi--s6" href="<?= Html::encode(Url::to($search(['tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'status' => 'Berlaku']))) ?>">
                <div class="viz-kpi__top">
                    <span class="icon-box"><i class="bi bi-check2-circle" aria-hidden="true"></i></span>
                    <?php if ($puuTotal > 0): ?>
                        <span class="viz-kpi__tag"><?= $f->asPercent($inForceRatio, 1) ?></span>
                    <?php endif; ?>
                </div>
                <strong class="viz-kpi__num"><?= $number($inForce) ?></strong>
                <span class="viz-kpi__label"><?= Yii::t('app', 'PUU berlaku') ?></span>
                <?php if ($puuTotal > 0): ?>
                    <span class="viz-kpi__meter" aria-hidden="true"><span style="--size: <?= round($inForceRatio * 100, 1) ?>%"></span></span>
                <?php endif; ?>
                <small class="viz-kpi__note"><?= $puuTotal ? Yii::t('app', '{p} dari seluruh PUU', ['p' => $f->asPercent($inForceRatio, 1)]) : '' ?></small>
            </a>

            <a class="card viz-kpi viz-kpi--s2" href="<?= Html::encode(Url::to(['/dokumen/legislation-formation'])) ?>">
                <div class="viz-kpi__top">
                    <span class="icon-box"><i class="bi bi-pencil-square" aria-hidden="true"></i></span>
                    <span class="viz-kpi__tag"><?= $number(count($stats['pembentukanPerJenis'])) ?></span>
                </div>
                <strong class="viz-kpi__num"><?= $number($formationTotal) ?></strong>
                <span class="viz-kpi__label"><?= Yii::t('app', 'Dokumen pembentukan PUU') ?></span>
                <small class="viz-kpi__note"><?= Yii::t('app', 'Rancangan, naskah akademik, dan lainnya') ?></small>
            </a>
        </section>

        <section class="card viz-card">
            <div class="viz-card__head">
                <div>
                    <h2><?= Yii::t('app', 'Peraturan per tahun') ?></h2>
                    <p class="muted viz-sub"><?= Yii::t('app', 'Jumlah PUU yang dipublikasikan menurut tahun terbit.') ?></p>
                </div>
                <?php if ($stats['puuPerTahun']): ?>
                    <dl class="viz-highlights">
                        <div><dt><?= Yii::t('app', 'Rentang waktu') ?></dt><dd><?= Html::encode($yearSpan) ?></dd></div>
                        <div><dt><?= Yii::t('app', 'Rata-rata per tahun') ?></dt><dd><?= Yii::t('app', '{n, number} / tahun', ['n' => $yearAvg]) ?></dd></div>
                        <div><dt><?= Yii::t('app', 'Tahun terbanyak') ?></dt><dd><?= Yii::t('app', '{year} ({n, number} PUU)', ['year' => $peakYear, 'n' => $peakCount]) ?></dd></div>
                        <div><dt><?= Yii::t('app', 'Tahun terakhir') ?></dt><dd><?= Yii::t('app', '{year} ({n, number} PUU)', ['year' => $latestYear, 'n' => $latestCount]) ?></dd></div>
                    </dl>
                <?php endif; ?>
            </div>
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
            <section class="card viz-card">
                <h2><?= Yii::t('app', 'PUU per jenis') ?></h2>
                <?= $stats['puuPerJenis'] ? $this->render('/layouts/_bars', ['rows' => $stats['puuPerJenis'], 'links' => $jenisLinks, 'nama' => [Taksonomi::class, 'nama'], 'showPercent' => true]) : $empty ?>
            </section>
            <section class="card viz-card viz-card--status">
                <h2><?= Yii::t('app', 'PUU per status keberlakuan') ?></h2>
                <?php if ($stats['puuPerStatus']): ?>
                    <?php
                    $statusTotal = array_sum($stats['puuPerStatus']);
                    $parts = [];
                    foreach ($stats['puuPerStatus'] as $status => $total) {
                        $parts[] = Yii::t('app', $status) . ': ' . $number($total) . ' (' . $f->asPercent($total / $statusTotal, 1) . ')';
                    }
                    $radius = 46;
                    $circ = 2 * M_PI * $radius;
                    $gap = count($stats['puuPerStatus']) > 1 ? 2.2 : 0;
                    $offset = 0.0;
                    ?>
                    <div class="viz-status-layout">
                        <div class="viz-donut" role="img" data-chart aria-label="<?= Html::encode(Yii::t('app', 'PUU per status keberlakuan') . ': ' . implode('; ', $parts)) ?>">
                            <svg class="viz-donut__svg" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
                                <circle class="viz-donut__track" cx="60" cy="60" r="<?= $radius ?>"/>
                                <?php foreach ($stats['puuPerStatus'] as $status => $total): ?>
                                    <?php
                                    $share = $total / $statusTotal;
                                    $seg = $share * $circ;
                                    $dash = max(2.0, $seg - $gap);
                                    $sSlot = $slot($status);
                                    ?>
                                    <circle class="viz-donut__arc viz-s<?= $sSlot ?>"
                                            cx="60" cy="60" r="<?= $radius ?>"
                                            stroke-dasharray="<?= round($dash, 2) ?> <?= round($circ, 2) ?>"
                                            stroke-dashoffset="<?= round(-$offset, 2) ?>"
                                            transform="rotate(-90 60 60)"
                                            data-tip="<?= Html::encode(Json::encode(['t' => Yii::t('app', $status), 'r' => [[Yii::t('app', 'PUU'), $number($total) . ' · ' . $f->asPercent($share, 1), $sSlot]]])) ?>"/>
                                    <?php $offset += $seg; ?>
                                <?php endforeach; ?>
                            </svg>
                            <div class="viz-donut__center" aria-hidden="true">
                                <strong><?= $number($statusTotal) ?></strong>
                                <span><?= Yii::t('app', 'PUU') ?></span>
                            </div>
                        </div>
                        <ul class="viz-legend viz-legend--rows">
                            <?php foreach ($stats['puuPerStatus'] as $status => $total): ?>
                                <?php $share = $total / $statusTotal; ?>
                                <li>
                                    <span class="viz-key viz-s<?= $slot($status) ?>" aria-hidden="true"></span>
                                    <?= Html::a(Yii::t('app', $status), $search(['tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'status' => $status, 'jenis_peraturan' => $filter['jenis']])) ?>
                                    <span class="viz-legend__val">
                                        <strong><?= $number($total) ?></strong>
                                        <small><?= $f->asPercent($share, 1) ?></small>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php else: ?>
                    <?= $empty ?>
                <?php endif; ?>
            </section>
        </div>

        <div class="columns">
            <section class="card viz-card">
                <h2><?= Yii::t('app', 'Koleksi dokumen per tipe') ?></h2>
                <?= $this->render('/layouts/_bars', ['rows' => $types, 'links' => $typeLinks, 'showPercent' => true]) ?>
            </section>
            <section class="card viz-card">
                <h2><?= Yii::t('app', 'Dokumen pembentukan PUU per jenis') ?></h2>
                <?= $stats['pembentukanPerJenis'] ? $this->render('/layouts/_bars', ['rows' => $stats['pembentukanPerJenis'], 'links' => $formationLinks, 'nama' => [Taksonomi::class, 'nama'], 'showPercent' => true]) : $empty ?>
            </section>
        </div>

        <?php if ($bidangHukum): ?>
            <section class="card viz-card">
                <h2><?= Yii::t('app', 'Dokumen per bidang hukum') ?></h2>
                <p class="muted viz-sub"><?= Yii::t('app', '8 bidang hukum dengan koleksi terbanyak.') ?></p>
                <?= $this->render('/layouts/_bars', ['rows' => $bidangHukum, 'links' => $bidangLinks, 'nama' => [Taksonomi::class, 'nama'], 'showPercent' => true]) ?>
            </section>
        <?php endif; ?>

        <div class="columns">
            <?php foreach (['dilihat' => [Yii::t('app', 'Paling banyak dilihat'), 'bi-eye'], 'diunduh' => [Yii::t('app', 'Paling banyak diunduh'), 'bi-download']] as $key => [$heading, $icon]): ?>
                <section class="card viz-card">
                    <h2><?= $heading ?></h2>
                    <?php if ($stats[$key]): ?>
                        <?php $top = max(1, (int) $stats[$key][0]['total']); ?>
                        <ol class="ranks">
                            <?php foreach ($stats[$key] as $doc): ?>
                                <li>
                                    <?= Html::a(Terjemahan::sebaris($doc['judul']), ['/dokumen/view', 'id' => $doc['id'], 'slug' => $doc['slug'] ?: null]) ?>
                                    <span class="doc__meta"><?= Html::encode(trim(Taksonomi::nama($doc['jenis_peraturan']) . ' · ' . $doc['tahun_terbit'], ' ·')) ?></span>
                                    <span class="ranks__value">
                                        <span class="bars__track" aria-hidden="true"><span class="bars__bar" style="--size: <?= round($doc['total'] / $top * 100, 2) ?>%"></span></span>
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

    <section class="stack viz-visitors" aria-labelledby="pengunjung-title">
        <div class="viz-section-head">
            <div class="viz-section-head__row">
                <h2 id="pengunjung-title"><?= Yii::t('app', 'Pengunjung') ?></h2>
                <span class="viz-pill"><i class="bi bi-book" aria-hidden="true"></i> <?= Yii::t('app', 'Total pembacaan dokumen: {n, number}', ['n' => $visitors['dokumen']]) ?></span>
            </div>
            <p class="muted"><?= Yii::t('app', 'Pengunjung situs dihitung unik per hari. Pembacaan dokumen menghitung setiap dokumen berbeda yang dibuka per hari (satu pengunjung dapat membuka beberapa dokumen). Saringan dokumen di atas tidak berlaku untuk bagian ini.') ?></p>
        </div>
        <div class="viz-bento viz-bento--visitors">
            <?php foreach ([
                ['bi-person-check', Yii::t('app', 'Pengunjung hari ini'), $todayVisitors['situs'], $f->asDate(date('Y-m-d'), 'd MMM y'), 's1', null],
                ['bi-calendar-week', Yii::t('app', '7 hari terakhir'), $weekVisitors['situs'], Yii::t('app', 'Rata-rata {n, number} / hari', ['n' => $dailyAvg]), 's3', null],
                ['bi-calendar3', Yii::t('app', 'Bulan ini'), $thisMonth['situs'], $f->asDate(date('Y-m-01'), 'MMMM y'), 's2', null],
                ['bi-people', Yii::t('app', 'Total pengunjung situs'), $visitors['situs'], $sinceLabel, 's7', null],
            ] as [$icon, $label, $value, $note, $tone]): ?>
                <div class="card viz-kpi viz-kpi--<?= $tone ?>">
                    <div class="viz-kpi__top">
                        <span class="icon-box"><i class="bi <?= $icon ?>" aria-hidden="true"></i></span>
                    </div>
                    <strong class="viz-kpi__num"><?= $number($value) ?></strong>
                    <span class="viz-kpi__label"><?= $label ?></span>
                    <small class="viz-kpi__note"><?= $note ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="columns">
            <section class="card viz-card">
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
            <section class="card viz-card">
                <h3><?= Yii::t('app', 'Pengunjung bulanan') ?></h3>
                <p class="muted viz-sub"><?= Yii::t('app', '12 bulan terakhir') ?></p>
                <?= $visitors['bulanan'] ? $this->render('_grafik', [
                    'id' => 'grafik-bulanan',
                    'title' => Yii::t('app', 'Pengunjung bulanan'),
                    'type' => $monthChartType,
                    'labels' => $monthLabels,
                    'series' => $monthChartSeries,
                    'maxLabels' => 6,
                    'xHeading' => Yii::t('app', 'Bulan'),
                ]) : $empty ?>
            </section>
        </div>
    </section>
</div>
