<?php

namespace common\components;

use backend\components\KinerjaReport;
use common\models\DocumentType;
use common\models\VisitorStats;
use frontend\models\Dokumen;
use Yii;
use yii\db\Expression;

/**
 * Figures of the public statistics page. Everything is counted in SQL over published documents and the
 * visitor_stats rollups (never the raw visitor log), and cached per filter for ten minutes.
 */
class StatistikService
{
    public const CACHE_SECONDS = 600;
    public const TIPE = [
        Dokumen::TYPE_PERATURAN => 'Peraturan',
        Dokumen::TYPE_MONOGRAFI => 'Monografi Hukum',
        Dokumen::TYPE_ARTIKEL => 'Artikel Hukum',
        Dokumen::TYPE_PUTUSAN => 'Putusan Pengadilan',
    ];
    /** Known legal statuses first, so each keeps its colour whatever the counts; others follow by name */
    public const STATUS_URUT = ['Berlaku', 'Tidak Berlaku', 'Dicabut', 'Diubah'];
    public const HARI = 30;
    public const BULAN = 12;

    /**
     * Keeps only filter values that exist: anything else (unknown type, typed-in text, arrays) means "all".
     *
     * @return array{dari: ?int, sampai: ?int, tipe: ?int, jenis: ?string, status: ?string}
     */
    public static function saring(array $input, ?array $pilihan = null): array
    {
        $pilihan ??= self::pilihan();
        $text = static fn (string $key) => isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
        $year = static fn (string $value): ?int => self::isYear($value) ? (int) $value : null;

        // Years outside the documents show the same and would each fill the cache
        $batas = static fn (?int $y): ?int => $y === null || $pilihan['tahun'] === [] ? $y : max(min($pilihan['tahun']), min(max($pilihan['tahun']), $y));
        $dari = $batas($year($text('dari')));
        $sampai = $batas($year($text('sampai')));
        if ($dari !== null && $sampai !== null && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        $tipe = ctype_digit($text('tipe')) && isset(self::TIPE[(int) $text('tipe')]) ? (int) $text('tipe') : null;
        $jenis = $text('jenis');
        $status = $text('status');

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'tipe' => $tipe,
            'jenis' => in_array($jenis, array_merge([], ...array_values($pilihan['jenis'])), true) ? $jenis : null,
            'status' => in_array($status, $pilihan['status'], true) ? $status : null,
        ];
    }

    /** Query string of a filter, without the empty values: the shareable address of the page. */
    public static function query(array $filter): array
    {
        return array_filter($filter, static fn ($value) => $value !== null);
    }

    /**
     * Values the filter form offers, taken from published documents.
     *
     * @return array{tahun: int[], jenis: array<int, string[]>, status: string[]}
     */
    public static function pilihan(): array
    {
        return Yii::$app->cache->getOrSet(['statistik.pilihan'], static function () {
            $published = Dokumen::find()->where(['is_publish' => 1]);
            $years = (clone $published)->select('tahun_terbit')->distinct()->column();
            $years = array_map('intval', array_filter($years, static fn ($y) => self::isYear((string) $y)));
            rsort($years);

            $jenis = [];
            $rows = (clone $published)->select(['tipe_dokumen', 'jenis_peraturan'])->distinct()
                ->andWhere(['<>', 'jenis_peraturan', ''])->orderBy(['tipe_dokumen' => SORT_ASC, 'jenis_peraturan' => SORT_ASC])->asArray()->all();
            foreach ($rows as $row) {
                if (isset(self::TIPE[(int) $row['tipe_dokumen']])) {
                    $jenis[(int) $row['tipe_dokumen']][] = $row['jenis_peraturan'];
                }
            }
            $status = (clone $published)->select('status')->distinct()->andWhere(['<>', 'status', ''])->column();

            return ['tahun' => $years, 'jenis' => $jenis, 'status' => self::urutStatus($status)];
        }, self::CACHE_SECONDS);
    }

    /** Everything the page shows for one filter, cached. */
    public static function ringkasan(array $filter): array
    {
        return Yii::$app->cache->getOrSet(['statistik', $filter], static fn () => self::hitung($filter), self::CACHE_SECONDS);
    }

    /** Uncached counts for one filter (see ringkasan()). */
    public static function hitung(array $filter): array
    {
        $byType = array_fill_keys(array_keys(self::TIPE), 0);
        $translations = 0;
        $rows = self::dokumen($filter)
            ->select(['tipe_dokumen', 'terjemahan' => self::isTranslation(), 'total' => new Expression('COUNT(*)')])
            ->groupBy(['tipe_dokumen', 'terjemahan'])->asArray()->all();
        foreach ($rows as $row) {
            if ($row['terjemahan']) {
                $translations += (int) $row['total'];
            } elseif (isset($byType[(int) $row['tipe_dokumen']])) {
                $byType[(int) $row['tipe_dokumen']] += (int) $row['total'];
            }
        }

        $formation = DocumentType::groupTypeNames(DocumentGroup::LEGISLATION_FORMATION);
        $perTahun = self::count(self::puu($filter), 'tahun_terbit');
        $perTahun = array_filter($perTahun, static fn ($year) => self::isYear((string) $year), ARRAY_FILTER_USE_KEY);
        ksort($perTahun);

        return [
            'dihitung' => date('Y-m-d H:i:s'),
            'diperbarui' => Dokumen::find()->where(['is_publish' => 1])->max('COALESCE(updated_at, created_at)'),
            'koleksi' => array_sum($byType) + $translations,
            'perTipe' => $byType,
            'terjemahan' => $translations,
            'puuPerJenis' => self::sortDesc(self::count(self::puu($filter), 'jenis_peraturan')),
            'puuPerStatus' => self::urutStatus(self::count(self::puu($filter), 'status'), true),
            'puuPerTahun' => self::fillYears($perTahun),
            'pembentukanPerJenis' => self::sortDesc(self::count(
                self::dokumen($filter)->andWhere(['tipe_dokumen' => Dokumen::TYPE_MONOGRAFI, 'jenis_peraturan' => $formation ?: ['']]),
                'jenis_peraturan'
            )),
            'bidangHukum' => array_slice(self::sortDesc(self::count(self::dokumen($filter), 'bidang_hukum')), 0, 8, true),
            'dilihat' => self::top($filter, 'hit_see'),
            'diunduh' => self::top($filter, 'hit_download'),
            'pengunjung' => self::pengunjung(),
        ];
    }

    /** Published documents matching the filter. */
    public static function dokumen(array $filter): \yii\db\ActiveQuery
    {
        return Dokumen::find()
            ->where(['is_publish' => 1])
            ->andFilterWhere([
                'tipe_dokumen' => $filter['tipe'] ?? null,
                'jenis_peraturan' => $filter['jenis'] ?? null,
                'status' => $filter['status'] ?? null,
            ])
            // As strings, so the comparison uses the index on the VARCHAR column; years are always four digits
            ->andFilterWhere(['>=', 'tahun_terbit', isset($filter['dari']) ? (string) $filter['dari'] : null])
            ->andFilterWhere(['<=', 'tahun_terbit', isset($filter['sampai']) ? (string) $filter['sampai'] : null]);
    }

    /** Published regulations matching the filter; an English translation is not a PUU of its own. */
    public static function puu(array $filter): \yii\db\ActiveQuery
    {
        return self::dokumen($filter)
            ->andWhere(['tipe_dokumen' => Dokumen::TYPE_PERATURAN])
            ->andWhere(['or', ['singkatan_jenis' => null], ['<>', 'singkatan_jenis', KinerjaReport::TERJEMAHAN]]);
    }

    /**
     * Daily (last 30 days) and monthly (last 12 months) visitors of the site and of document pages, from the
     * rollups the visitor counter keeps up to date. The range starts where the data starts, not before.
     */
    public static function pengunjung(?int $now = null): array
    {
        $now ??= time();
        $total = static fn (bool $site) => (int) VisitorStats::find()
            ->where(['stat_type' => VisitorStats::TYPE_ALL_TIME, 'stat_date' => '1970-01-01'])
            ->andWhere($site ? ['document_id' => null] : ['not', ['document_id' => null]])
            ->sum('unique_visits');

        $series = static function (string $type, string $from, string $step, string $format) use ($now) {
            $rows = VisitorStats::find()
                ->select(['stat_date', 'situs' => new Expression('document_id IS NULL'), 'total' => new Expression('SUM(unique_visits)')])
                ->where(['stat_type' => $type])
                ->andWhere(['>=', 'stat_date', $from])
                ->groupBy(['stat_date', 'situs'])->orderBy(['stat_date' => SORT_ASC])->asArray()->all();
            if ($rows === []) {
                return [];
            }
            $out = [];
            $end = date($format, $now);
            for ($day = $rows[0]['stat_date']; $day <= $end; $day = date($format, strtotime("$day $step"))) {
                $out[$day] = ['situs' => 0, 'dokumen' => 0];
            }
            foreach ($rows as $row) {
                if (isset($out[$row['stat_date']])) {
                    $out[$row['stat_date']][$row['situs'] ? 'situs' : 'dokumen'] += (int) $row['total'];
                }
            }

            return $out;
        };

        $harian = $series(VisitorStats::TYPE_DAILY, date('Y-m-d', strtotime('-' . (self::HARI - 1) . ' days', $now)), '+1 day', 'Y-m-d');
        $bulanan = $series(VisitorStats::TYPE_MONTHLY, date('Y-m-01', strtotime('first day of -' . (self::BULAN - 1) . ' months', $now)), '+1 month', 'Y-m-01');
        $todayKey = date('Y-m-d', $now);
        $hariIni = $harian[$todayKey] ?? ['situs' => 0, 'dokumen' => 0];
        $tujuhHari = ['situs' => 0, 'dokumen' => 0];
        foreach (array_slice($harian, -7, null, true) as $row) {
            $tujuhHari['situs'] += $row['situs'];
            $tujuhHari['dokumen'] += $row['dokumen'];
        }
        $mulai = VisitorStats::find()
            ->where(['stat_type' => VisitorStats::TYPE_DAILY, 'document_id' => null])
            ->min('stat_date') ?: null;

        return [
            'situs' => $total(true),
            'dokumen' => $total(false),
            'mulai' => $mulai,
            'hariIni' => $hariIni,
            'tujuhHari' => $tujuhHari,
            'harian' => $harian,
            'bulanan' => $bulanan,
        ];
    }

    /** Round axis steps for counts up to $max: [0, step, 2 step, ...], the last one at or above $max. */
    public static function skala(int $max, int $steps = 4): array
    {
        $raw = max(1, $max) / $steps;
        $magnitude = 10 ** floor(log10($raw));
        foreach ([1, 2, 2.5, 5, 10] as $nice) {
            if ($raw <= $nice * $magnitude) {
                break;
            }
        }
        $step = max(1, (int) ceil($nice * $magnitude));

        return range(0, (int) ceil(max(1, $max) / $step) * $step, $step);
    }

    /** @return array<string, int> */
    public static function getTotalsByType(): array
    {
        $totals = self::count(Dokumen::find()->where(['is_publish' => 1]), 'tipe_dokumen');

        return [
            'peraturan' => $totals[Dokumen::TYPE_PERATURAN] ?? 0,
            'monografi' => $totals[Dokumen::TYPE_MONOGRAFI] ?? 0,
            'artikel' => $totals[Dokumen::TYPE_ARTIKEL] ?? 0,
            'putusan' => $totals[Dokumen::TYPE_PUTUSAN] ?? 0,
        ];
    }

    /** @return array<string, int> */
    public static function getPeraturanByStatus(): array
    {
        return self::sortDesc(self::count(Dokumen::find()->where(['is_publish' => 1, 'tipe_dokumen' => Dokumen::TYPE_PERATURAN]), 'status'));
    }

    /** @return array<int, array{berlaku: int, tidak: int}> published regulations per year, without gaps between the years */
    public static function peraturanPerTahun(): array
    {
        $rows = Dokumen::find()->where(['is_publish' => 1, 'tipe_dokumen' => Dokumen::TYPE_PERATURAN])
            ->select(['tahun' => 'tahun_terbit', 'berlaku' => new Expression("SUM(status = 'Berlaku')"), 'total' => new Expression('COUNT(*)')])
            ->groupBy('tahun_terbit')->asArray()->all();
        $rows = array_column(array_filter($rows, static fn ($row) => self::isYear((string) $row['tahun'])), null, 'tahun');
        if ($rows === []) {
            return [];
        }
        $perTahun = [];
        foreach (range(min(array_keys($rows)), max(array_keys($rows))) as $tahun) {
            $berlaku = (int) ($rows[$tahun]['berlaku'] ?? 0);
            $perTahun[$tahun] = ['berlaku' => $berlaku, 'tidak' => (int) ($rows[$tahun]['total'] ?? 0) - $berlaku];
        }

        return $perTahun;
    }

    /** @return array<string, int> value of $column => number of rows, empty values left out */
    private static function count(\yii\db\ActiveQuery $query, string $column): array
    {
        return array_map('intval', $query
            ->select(['total' => new Expression('COUNT(*)'), $column])
            ->andWhere(['not', [$column => null]])
            ->andWhere(['<>', $column, ''])
            ->groupBy($column)
            ->indexBy($column)
            ->column());
    }

    private static function isYear(string $value): bool
    {
        return preg_match('/^\d{4}$/', $value) && $value >= 1800 && $value <= (int) date('Y') + 1;
    }

    private static function sortDesc(array $counts): array
    {
        arsort($counts);

        return $counts;
    }

    /** Years without a document show as 0 between the first and the last year, so the trend is not bent. */
    private static function fillYears(array $perYear): array
    {
        if ($perYear === []) {
            return [];
        }
        $years = array_keys($perYear);

        return array_replace(array_fill_keys(range((int) min($years), (int) max($years)), 0), $perYear);
    }

    /** Statuses in the fixed order; with $counts the keys are statuses and the values counts. */
    private static function urutStatus(array $values, bool $counts = false): array
    {
        $order = array_flip(self::STATUS_URUT);
        $rank = static fn ($status) => [$order[$status] ?? count($order), $status];
        if ($counts) {
            uksort($values, static fn ($a, $b) => $rank($a) <=> $rank($b));
        } else {
            usort($values, static fn ($a, $b) => $rank($a) <=> $rank($b));
        }

        return $values;
    }

    private static function isTranslation(): Expression
    {
        return new Expression('COALESCE(singkatan_jenis = :terjemahan, 0)', [':terjemahan' => KinerjaReport::TERJEMAHAN]);
    }

    /** @return array[] five most read or downloaded published documents of the filter */
    private static function top(array $filter, string $column): array
    {
        return self::dokumen($filter)
            ->select(['id', 'judul', 'slug', 'jenis_peraturan', 'tahun_terbit', 'total' => $column])
            ->andWhere(['>', $column, 0])
            ->orderBy([$column => SORT_DESC, 'id' => SORT_DESC])
            ->limit(5)->asArray()->all();
    }
}
