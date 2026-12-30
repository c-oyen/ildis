<?php
namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\db\Query;
use common\components\VisitorCounter;
use common\models\VisitorStats;

/**
 * Rebuilds, prunes, and cleans bot traffic from visitor_log / visitor_stats.
 *
 * Usage:
 *   php yii visitor/aggregate [--days=7]
 *   php yii visitor/prune [days=90]
 *   php yii visitor/clean-bots [--dry-run=1] [--max-daily-hits=50] [--access-log=/var/log/nginx/access.log]
 */
class VisitorController extends Controller
{
    public bool $dryRun = false;
    public int $maxDailyHits = 50;
    public string $accessLog = '';

    public function options($actionID)
    {
        return array_merge(parent::options($actionID), $actionID === 'clean-bots'
            ? ['dryRun', 'maxDailyHits', 'accessLog']
            : []);
    }
    public function actionAggregate($days = 7)
    {
        $this->acquireLock();
        $this->stdout("Starting aggregation for last {$days} days...\n");

        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        $aggregates = [];

        // Only wipe daily rows in the window — never wipe week/month/year by date alone.
        VisitorStats::deleteAll([
            'and',
            ['stat_type' => VisitorStats::TYPE_DAILY],
            ['>=', 'stat_date', $startDate],
        ]);

        $aggregates = array_merge($aggregates, $this->buildDailyAggregates($startDate));

        // Rebuild calendar rollups from raw logs so week/month/year stay consistent.
        $periods = $this->periodsToRebuild();
        foreach ($periods as $period) {
            VisitorStats::deleteAll([
                'stat_type' => $period['type'],
                'stat_date' => $period['stat_date'],
            ]);
            $aggregates = array_merge(
                $aggregates,
                $this->buildRangeAggregates(
                    $period['type'],
                    $period['stat_date'],
                    $period['from'],
                    $period['to']
                )
            );
        }

        // Full all-time rebuild (single bucket per document_id / site)
        VisitorStats::deleteAll(['stat_type' => VisitorStats::TYPE_ALL_TIME]);
        $aggregates = array_merge(
            $aggregates,
            $this->buildRangeAggregates(
                VisitorStats::TYPE_ALL_TIME,
                '1970-01-01',
                null,
                null
            )
        );

        $this->insertAggregates($aggregates);

        $this->stdout('Aggregation complete. Inserted ' . count($aggregates) . " stat rows.\n");
        $this->releaseLock();
    }

    /**
     * Deletes old raw rows from visitor_log in small batches without touching visitor_stats aggregates.
     *
     * Usage: php yii visitor/prune [days=90]
     */
    public function actionPrune(int $days = 90): int
    {
        $days = max(30, $days);
        $cutoff = date('Y-m-d', strtotime("-{$days} days"));
        $this->acquireLock();
        try {
            $total = 0;
            $db = Yii::$app->db;
            do {
                $deleted = $db->createCommand(
                    'DELETE FROM {{%visitor_log}} WHERE visit_date < :cutoff LIMIT 5000',
                    [':cutoff' => $cutoff]
                )->execute();
                $total += $deleted;
            } while ($deleted === 5000);
            $this->stdout("[visitor] Menghapus {$total} baris visitor_log sebelum {$cutoff} (visitor_stats tetap utuh).\n");
        } finally {
            $this->releaseLock();
        }

        return 0;
    }

    /**
     * Surgically removes bot, crawler, exploit, and error rows from visitor_log while keeping
     * genuine human visits intact, then rebuilds visitor_stats from the cleaned log.
     *
     * Examples:
     *   php yii visitor/clean-bots --dry-run=1 --access-log=/var/log/nginx/access.log
     *   php yii visitor/clean-bots --access-log=/var/log/nginx/access.log
     */
    public function actionCleanBots(): int
    {
        $db = Yii::$app->db;
        $this->acquireLock();
        try {
            $beforeRows = (int) (new Query())->from('{{%visitor_log}}')->count();
            $beforeDaily = (new Query())
                ->select(['visit_date', 'hits' => 'COUNT(*)', 'uniques' => 'COUNT(DISTINCT CASE WHEN document_id IS NULL THEN visitor_fingerprint END)'])
                ->from('{{%visitor_log}}')
                ->groupBy('visit_date')
                ->orderBy(['visit_date' => SORT_ASC])
                ->indexBy('visit_date')
                ->all();

            // 1) Non-page, exploit, and download URLs that should never count as human page views
            $badUrlPatterns = [
                '%gridview/%', '%.php%', '%wp-login%', '%wp-admin%', '%wp-content%', '%xmlrpc%',
                '%dokumen/download%', '%/braille%', '%sitemap.xml%', '%peraturan.atom%',
                '%sw.js%', '%manifest.webmanifest%', '%robots.txt%',
            ];
            $urlOr = ['or'];
            foreach ($badUrlPatterns as $pat) {
                $urlOr[] = ['like', 'page_url', $pat, false];
            }
            $badUrlCount = (int) (new Query())->from('{{%visitor_log}}')->where($urlOr)->count();

            // 2) Exact bot/error fingerprints extracted from Nginx access log(s), if supplied
            $logBotPairs = []; // "visit_date|fingerprint" => true
            $logFilesRead = 0;
            if ($this->accessLog !== '') {
                $feKey = (string) getenv('COOKIE_VALIDATION_KEY_FE');
                if ($feKey === '') {
                    $this->stderr("Peringatan: COOKIE_VALIDATION_KEY_FE kosong, pencocokan log Nginx dilewati.\n");
                } else {
                    foreach (array_filter(array_map('trim', explode(',', $this->accessLog))) as $pattern) {
                        $files = glob($pattern) ?: (is_file($pattern) ? [$pattern] : []);
                        foreach ($files as $file) {
                            $logFilesRead++;
                            $this->collectBotFingerprintsFromLog($file, $feKey, $logBotPairs);
                        }
                    }
                }
            }

            // 3) High-velocity single-fingerprint crawlers (>= maxDailyHits site page hits in one day)
            $crawlerPairs = [];
            if ($this->maxDailyHits > 0) {
                $rows = (new Query())
                    ->select(['visit_date', 'visitor_fingerprint'])
                    ->from('{{%visitor_log}}')
                    ->where(['document_id' => null])
                    ->andWhere(['not', $urlOr])
                    ->groupBy(['visit_date', 'visitor_fingerprint'])
                    ->having(['>=', 'COUNT(*)', $this->maxDailyHits])
                    ->all();
                foreach ($rows as $row) {
                    $crawlerPairs[$row['visit_date'] . '|' . $row['visitor_fingerprint']] = true;
                }
            }

            // Build per-date fingerprint sets for fast SQL deletion/counting
            $byDate = [];
            foreach (array_keys($logBotPairs + $crawlerPairs) as $pair) {
                [$d, $fp] = explode('|', $pair, 2);
                $byDate[$d][$fp] = true;
            }

            // Dry-run report without modifying any table
            if ($this->dryRun) {
                $matchedFpRows = 0;
                $perDateRemoved = [];
                foreach ($byDate as $date => $fps) {
                    $c = 0;
                    foreach (array_chunk(array_keys($fps), 500) as $chunk) {
                        $c += (int) (new Query())->from('{{%visitor_log}}')
                            ->where(['visit_date' => $date, 'visitor_fingerprint' => $chunk])
                            ->count();
                    }
                    $matchedFpRows += $c;
                    $perDateRemoved[$date] = $c;
                }
                $this->stdout("[visitor] DRY-RUN (tidak ada data diubah):\n");
                $this->stdout("  Total baris visitor_log saat ini    : {$beforeRows}\n");
                $this->stdout("  Baris URL non-halaman / probe       : {$badUrlCount}\n");
                $this->stdout("  Berkas log Nginx dibaca             : {$logFilesRead} (" . count($logBotPairs) . " sidik bot/galat)\n");
                $this->stdout("  Crawler frekuensi tinggi (>={$this->maxDailyHits}/hr) : " . count($crawlerPairs) . " pasangan sidik/hari\n");
                $this->stdout("  Total baris cocok sidik bot/crawler : {$matchedFpRows}\n");
                foreach ($beforeDaily as $date => $info) {
                    $rem = $perDateRemoved[$date] ?? 0;
                    $this->stdout(sprintf("  %s : %6d baris (%5d unik situs) | cocok hapus ~%6d baris\n", $date, $info['hits'], $info['uniques'], $rem));
                }

                return 0;
            }

            // Apply deletions in safe batches
            $deletedUrl = 0;
            if ($badUrlCount > 0) {
                $deletedUrl = $db->createCommand()->delete('{{%visitor_log}}', $urlOr)->execute();
            }

            $deletedFp = 0;
            foreach ($byDate as $date => $fps) {
                foreach (array_chunk(array_keys($fps), 500) as $chunk) {
                    $deletedFp += $db->createCommand()->delete('{{%visitor_log}}', [
                        'visit_date' => $date,
                        'visitor_fingerprint' => $chunk,
                    ])->execute();
                }
            }

            $afterRows = (int) (new Query())->from('{{%visitor_log}}')->count();
            $this->rebuildAllStats();

            if (Yii::$app->has('cache')) {
                Yii::$app->cache->flush();
            }

            $this->stdout("[visitor] Pembersihan bot selesai:\n");
            $this->stdout("  Baris sebelum  : {$beforeRows}\n");
            $this->stdout("  Hapus URL bot  : {$deletedUrl}\n");
            $this->stdout("  Hapus sidik bot: {$deletedFp} (dari {$logFilesRead} log Nginx + crawler >={$this->maxDailyHits}/hari)\n");
            $this->stdout("  Baris manusia  : {$afterRows}\n");
            $this->stdout("  visitor_stats telah dihitung ulang sepenuhnya dari sisa baris manusia.\n");
        } finally {
            $this->releaseLock();
        }

        return 0;
    }

    /**
     * Streams an Nginx access log (plain or .gz) and collects exact bot/error fingerprints per date.
     *
     * @param array<string, bool> $pairs output map "YYYY-MM-DD|fingerprint" => true
     */
    protected function collectBotFingerprintsFromLog(string $file, string $feKey, array &$pairs): void
    {
        $isGz = str_ends_with(strtolower($file), '.gz');
        $fh = $isGz ? @gzopen($file, 'rb') : @fopen($file, 'rb');
        if (!$fh) {
            return;
        }
        $months = ['Jan' => '01', 'Feb' => '02', 'Mar' => '03', 'Apr' => '04', 'May' => '05', 'Jun' => '06',
            'Jul' => '07', 'Aug' => '08', 'Sep' => '09', 'Oct' => '10', 'Nov' => '11', 'Dec' => '12'];
        $re = '/^(\S+) \S+ \S+ \[(\d{2})\/([A-Z][a-z]{2})\/(\d{4}):[^\]]+\] "([A-Z]+) ([^"]*) HTTP\/[^"]+" (\d{3}) \S+ "[^"]*" "([^"]*)"/';
        try {
            while (!($isGz ? gzeof($fh) : feof($fh))) {
                $line = $isGz ? gzgets($fh) : fgets($fh);
                if (!is_string($line) || !preg_match($re, $line, $m)) {
                    continue;
                }
                [, $ip, $day, $mon, $year, $method, $reqPath, $status, $ua] = $m;
                if (!isset($months[$mon])) {
                    continue;
                }
                $isExploitProbe = preg_match('~(?:gridview/|\.php|wp-login|wp-admin|xmlrpc)~i', $reqPath) === 1;
                if ($method !== 'HEAD' && !$isExploitProbe && !VisitorCounter::isBot($ua)) {
                    continue;
                }
                $date = "{$year}-{$months[$mon]}-{$day}";
                $fpDaily = VisitorCounter::fingerprintWithKey("{$date}|{$ip}", $ua, $feKey);
                $fpPerm = VisitorCounter::fingerprintWithKey($ip, $ua, $feKey);
                $pairs["{$date}|{$fpDaily}"] = true;
                $pairs["{$date}|{$fpPerm}"] = true;
            }
        } finally {
            $isGz ? gzclose($fh) : fclose($fh);
        }
    }

    /** Rebuilds all visitor_stats rollups (every day, week, month, year, and all-time) from visitor_log. */
    protected function rebuildAllStats(): void
    {
        VisitorStats::deleteAll();
        $minDate = (new Query())->from('{{%visitor_log}}')->min('visit_date');
        $maxDate = (new Query())->from('{{%visitor_log}}')->max('visit_date');
        if (!$minDate || !$maxDate) {
            return;
        }

        $aggregates = $this->buildDailyAggregates($minDate);

        // Every calendar week in range
        $week = date('Y-m-d', strtotime('monday this week', strtotime($minDate)));
        $endTs = strtotime($maxDate);
        while (strtotime($week) <= $endTs) {
            $weekEnd = date('Y-m-d', strtotime('+6 days', strtotime($week)));
            $aggregates = array_merge($aggregates, $this->buildRangeAggregates(VisitorStats::TYPE_WEEKLY, $week, $week, $weekEnd));
            $week = date('Y-m-d', strtotime('+7 days', strtotime($week)));
        }

        // Every calendar month in range
        $month = substr($minDate, 0, 7) . '-01';
        while (strtotime($month) <= $endTs) {
            $monthEnd = date('Y-m-t', strtotime($month));
            $aggregates = array_merge($aggregates, $this->buildRangeAggregates(VisitorStats::TYPE_MONTHLY, $month, $month, $monthEnd));
            $month = date('Y-m-01', strtotime('+1 month', strtotime($month)));
        }

        // Every calendar year in range
        for ($y = (int) substr($minDate, 0, 4); $y <= (int) substr($maxDate, 0, 4); $y++) {
            $aggregates = array_merge($aggregates, $this->buildRangeAggregates(VisitorStats::TYPE_YEARLY, "{$y}-01-01", "{$y}-01-01", "{$y}-12-31"));
        }

        // All-time total
        $aggregates = array_merge($aggregates, $this->buildRangeAggregates(VisitorStats::TYPE_ALL_TIME, '1970-01-01', null, null));

        $this->insertAggregates($aggregates);
    }

    /**
     * Periods that the frontend/backend dashboards read.
     *
     * @return array<int, array{type:string,stat_date:string,from:string,to:string}>
     */
    protected function periodsToRebuild(): array
    {
        $today = date('Y-m-d');

        return [
            [
                'type' => VisitorStats::TYPE_WEEKLY,
                'stat_date' => date('Y-m-d', strtotime('monday this week')),
                'from' => date('Y-m-d', strtotime('monday this week')),
                'to' => $today,
            ],
            [
                'type' => VisitorStats::TYPE_WEEKLY,
                'stat_date' => date('Y-m-d', strtotime('monday last week')),
                'from' => date('Y-m-d', strtotime('monday last week')),
                'to' => date('Y-m-d', strtotime('sunday last week')),
            ],
            [
                'type' => VisitorStats::TYPE_MONTHLY,
                'stat_date' => date('Y-m-01'),
                'from' => date('Y-m-01'),
                'to' => $today,
            ],
            [
                'type' => VisitorStats::TYPE_MONTHLY,
                'stat_date' => date('Y-m-01', strtotime('first day of last month')),
                'from' => date('Y-m-01', strtotime('first day of last month')),
                'to' => date('Y-m-t', strtotime('last day of last month')),
            ],
            [
                'type' => VisitorStats::TYPE_YEARLY,
                'stat_date' => date('Y-01-01'),
                'from' => date('Y-01-01'),
                'to' => $today,
            ],
            [
                'type' => VisitorStats::TYPE_YEARLY,
                'stat_date' => date('Y-01-01', strtotime('first day of January last year')),
                'from' => date('Y-01-01', strtotime('first day of January last year')),
                'to' => date('Y-12-31', strtotime('last day of December last year')),
            ],
        ];
    }

    /**
     * @return array<int, array{stat_type:string,stat_date:string,document_id:?string,total_visits:int,unique_visits:int}>
     */
    protected function buildDailyAggregates(string $startDate): array
    {
        $totals = (new Query())
            ->select([
                'total_visits' => 'COUNT(*)',
                'stat_date' => 'visit_date',
                'document_id',
            ])
            ->from('{{%visitor_log}}')
            ->where(['>=', 'visit_date', $startDate])
            ->groupBy(['visit_date', 'document_id'])
            ->all();

        // Distinct fingerprints per day — closer to "pengunjung unik" than is_unique flag sum.
        $uniques = (new Query())
            ->select([
                'unique_visits' => 'COUNT(DISTINCT visitor_fingerprint)',
                'stat_date' => 'visit_date',
                'document_id',
            ])
            ->from('{{%visitor_log}}')
            ->where(['>=', 'visit_date', $startDate])
            ->groupBy(['visit_date', 'document_id'])
            ->all();

        return $this->mergeTotalAndUnique($totals, $uniques, VisitorStats::TYPE_DAILY);
    }

    /**
     * @return array<int, array{stat_type:string,stat_date:string,document_id:?string,total_visits:int,unique_visits:int}>
     */
    protected function buildRangeAggregates(string $type, string $statDate, ?string $from, ?string $to): array
    {
        $totalQuery = (new Query())
            ->select([
                'total_visits' => 'COUNT(*)',
                'document_id',
            ])
            ->from('{{%visitor_log}}')
            ->groupBy(['document_id']);

        $uniqueQuery = (new Query())
            ->select([
                'unique_visits' => 'COUNT(DISTINCT visitor_fingerprint)',
                'document_id',
            ])
            ->from('{{%visitor_log}}')
            ->groupBy(['document_id']);

        if ($from !== null) {
            $totalQuery->andWhere(['>=', 'visit_date', $from]);
            $uniqueQuery->andWhere(['>=', 'visit_date', $from]);
        }
        if ($to !== null) {
            $totalQuery->andWhere(['<=', 'visit_date', $to]);
            $uniqueQuery->andWhere(['<=', 'visit_date', $to]);
        }

        $totals = $totalQuery->all();
        $uniques = $uniqueQuery->all();

        return $this->mergeTotalAndUnique($totals, $uniques, $type, $statDate);
    }

    /**
     * @param array $totals
     * @param array $uniques
     * @return array<int, array{stat_type:string,stat_date:string,document_id:?string,total_visits:int,unique_visits:int}>
     */
    protected function mergeTotalAndUnique(array $totals, array $uniques, string $type, ?string $fixedStatDate = null): array
    {
        $aggregates = [];

        foreach ($totals as $row) {
            $statDate = $fixedStatDate ?? $row['stat_date'];
            $key = $type . ':' . $statDate . ':' . ($row['document_id'] ?: 'site');
            $aggregates[$key] = [
                'stat_type' => $type,
                'stat_date' => $statDate,
                'document_id' => $row['document_id'],
                'total_visits' => (int) $row['total_visits'],
                'unique_visits' => 0,
            ];
        }

        foreach ($uniques as $row) {
            $statDate = $fixedStatDate ?? $row['stat_date'];
            $key = $type . ':' . $statDate . ':' . ($row['document_id'] ?: 'site');
            if (!isset($aggregates[$key])) {
                $aggregates[$key] = [
                    'stat_type' => $type,
                    'stat_date' => $statDate,
                    'document_id' => $row['document_id'],
                    'total_visits' => 0,
                    'unique_visits' => 0,
                ];
            }
            $aggregates[$key]['unique_visits'] = (int) $row['unique_visits'];
        }

        return array_values($aggregates);
    }

    protected function insertAggregates(array $aggregates)
    {
        if (empty($aggregates)) {
            return;
        }

        $columns = ['stat_type', 'stat_date', 'document_id', 'total_visits', 'unique_visits'];
        $values = [];

        foreach ($aggregates as $row) {
            $values[] = [
                $row['stat_type'],
                $row['stat_date'],
                $row['document_id'],
                $row['total_visits'],
                $row['unique_visits'],
            ];
        }

        // Insert in chunks to avoid oversized packets
        foreach (array_chunk($values, 500) as $chunk) {
            Yii::$app->db->createCommand()
                ->batchInsert(VisitorStats::tableName(), $columns, $chunk)
                ->execute();
        }
    }

    protected function acquireLock()
    {
        $result = Yii::$app->db->createCommand("SELECT GET_LOCK('visitor_aggregate', 60)")->queryScalar();
        if (!$result) {
            throw new \Exception('Could not acquire aggregation lock. Another process may be running.');
        }
    }

    protected function releaseLock()
    {
        Yii::$app->db->createCommand("SELECT RELEASE_LOCK('visitor_aggregate')")->execute();
    }
}
