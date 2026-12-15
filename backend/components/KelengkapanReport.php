<?php

namespace backend\components;

use backend\models\DokumenJdih;
use common\components\JdihnFeed;
use Yii;
use yii\helpers\ArrayHelper;

/**
 * Finds published documents that reach JDIHN with missing metadata or files.
 */
class KelengkapanReport
{
    public const ISSUES = [
        'tanggal' => 'Tanggal belum diisi',
        'schema' => 'Tidak sesuai schema JDIHN',
        'pdf' => 'Tanpa PDF',
        'file' => 'File tidak ada di server',
        'abstrak' => 'Tanpa abstrak',
        'subjek' => 'Tanpa subjek',
        'bidang' => 'Tanpa bidang hukum',
    ];

    public const ROUTES = [
        DokumenJdih::TYPE_PERATURAN => 'peraturan',
        DokumenJdih::TYPE_MONOGRAFI => 'monografi',
        DokumenJdih::TYPE_ARTIKEL => 'artikel',
        DokumenJdih::TYPE_PUTUSAN => 'putusan',
    ];

    /** @var array[] */
    private array $documents = [];

    public function __construct()
    {
        $types = ArrayHelper::map(
            DokumenJdih::find()->select(['id', 'tipe_dokumen'])->where(['is_publish' => 1])->asArray()->all(),
            'id',
            'tipe_dokumen'
        );
        $onDisk = array_flip(scandir(Yii::getAlias('@common/dokumen')) ?: []);

        foreach (JdihnFeed::rows(JdihnFeed::query()) as $row) {
            $type = (int) ($types[$row['idData']] ?? 0);

            $this->documents[] = [
                'id' => $row['idData'],
                'judul' => $row['judul'],
                'jenis' => $row['jenis'],
                'tahun' => $row['tahun_pengundangan'],
                'tipe' => $type,
            ] + self::check($row, $type, static fn (string $file) => isset($onDisk[$file]));
        }
    }

    /**
     * Also works for a document that is not published yet.
     *
     * @return array{schema: string, issues: string[]}
     */
    public static function ofDocument(int $id): array
    {
        $type = (int) DokumenJdih::find()->select('tipe_dokumen')->where(['id' => $id])->scalar();
        $rows = JdihnFeed::rows(JdihnFeed::query()->where(['d.id' => $id]));
        $folder = Yii::getAlias('@common/dokumen/');

        return self::check($rows[0], $type, static fn (string $file) => is_file($folder . $file));
    }

    /**
     * @param callable(string): bool $exists
     * @return array{schema: string, issues: string[]}
     */
    private static function check(array $row, int $type, callable $exists): array
    {
        // Missing dates have their own entry
        $schema = preg_grep('/^(' . implode('|', JdihnFeed::DATES) . '):/', JdihnFeed::schemaErrors($row), PREG_GREP_INVERT);
        $hasFile = $row['fileDownload'] !== '-';

        return [
            'schema' => implode('; ', $schema),
            'issues' => array_keys(array_filter([
                'tanggal' => self::missesDate($row, $type),
                'schema' => $schema !== [],
                'pdf' => !$hasFile,
                'file' => ($hasFile && !$exists($row['fileDownload'])) || ($row['abstrak'] !== '' && !$exists($row['abstrak'])),
                'abstrak' => $row['abstrak'] === '' && $type === DokumenJdih::TYPE_PERATURAN,
                'subjek' => $row['subjek'] === '',
                'bidang' => $row['bidangHukum'] === '',
            ])),
        ];
    }

    /** Only dates staff can look up: decrees and agreements are not promulgated, and a monograph has no legal dates. */
    private static function missesDate(array $row, int $type): bool
    {
        if ($type === DokumenJdih::TYPE_MONOGRAFI) {
            return false;
        }
        $promulgated = $type === DokumenJdih::TYPE_PERATURAN && !preg_match('/^(KEPUTUSAN|PERJANJIAN)/i', $row['jenis']);

        return $row['tanggal_penetapan'] === '-' || ($promulgated && $row['tanggal_pengundangan'] === '-');
    }

    /**
     * @return array[] documents with the given issue, or with any issue
     */
    public function documents(?string $issue = null): array
    {
        return array_values(array_filter(
            $this->documents,
            static fn ($d) => isset(self::ISSUES[$issue]) ? in_array($issue, $d['issues'], true) : $d['issues'] !== []
        ));
    }

    /** @return array<string, int> */
    public function issueCounts(): array
    {
        $found = array_count_values(array_merge([], ...array_column($this->documents, 'issues')));

        return array_merge(array_fill_keys(array_keys(self::ISSUES), 0), $found);
    }

    /** @return array<int, int> */
    public function typeCounts(): array
    {
        return array_count_values(array_column($this->documents, 'tipe')) + array_fill_keys(array_keys(self::ROUTES), 0);
    }
}
