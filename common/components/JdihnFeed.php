<?php

namespace common\components;

use backend\models\DataLampiran;
use backend\models\DataSubyek;
use backend\models\DokumenJdih;
use Yii;
use yii\db\ActiveQuery;
use yii\helpers\FileHelper;
use yii\helpers\Json;
use yii\web\UrlManager;

/**
 * Builds feed/document.json, the file connect.jdihn.go.id pulls.
 * The contract is schema/document-schema.json: do not rename or drop keys here.
 */
class JdihnFeed
{
    public const FILE = '@feed/document.json';

    /** Keys the contract allows to be null; every other key except the dates must be a string. */
    private const NULLABLE = ['noPanggil', 'penerbit', 'deskripsiFisik', 'isbn', 'teuBadan', 'nomorIndukBuku'];
    public const DATES = ['tanggal_penetapan', 'tanggal_pengundangan'];

    public static function query(): ActiveQuery
    {
        return DokumenJdih::find()
            ->alias('d')
            ->select([
                'd.id AS idData',
                'd.tahun_terbit AS tahun_pengundangan',
                'd.tanggal_penetapan',
                'd.tanggal_pengundangan',
                'd.jenis_peraturan AS jenis',
                'd.nomor_peraturan AS noPeraturan',
                'd.judul',
                'd.nomor_panggil AS noPanggil',
                'd.singkatan_jenis AS singkatanJenis',
                'd.tempat_terbit AS tempatTerbit',
                'd.penerbit',
                'd.deskripsi_fisik AS deskripsiFisik',
                'd.sumber',
                'd.isbn',
                'd.status',
                'd.bahasa',
                'd.bidang_hukum AS bidangHukum',
                'd.teu AS teuBadan',
                'd.nomor_induk_buku AS nomorIndukBuku',
                'd.abstrak',
                'd.updated_at AS last_updated',
            ])
            ->where(['d.is_publish' => 1]);
    }

    /**
     * @return array[] feed rows, ready to be written as JSON
     */
    public static function rows(ActiveQuery $query): array
    {
        $documents = $query->asArray()->all();
        $ids = array_column($documents, 'idData');
        $files = self::mainFiles($ids);
        $subjects = self::subjects($ids);

        $domain = self::domain();
        $urls = self::publicUrls();

        $rows = [];
        foreach ($documents as $row) {
            $id = $row['idData'];
            $file = $files[$id] ?? null;

            $row['urlAbstrak'] = empty($row['abstrak']) ? '' : self::fileUrl($domain, $row['abstrak']);
            $row['urlDetailPeraturan'] = $urls->createAbsoluteUrl(['dokumen/view', 'id' => $id]);
            $row['fileDownload'] = $file['dokumen_lampiran'] ?? '-';
            $row['urlDownload'] = $file === null ? '-' : self::downloadUrl($domain, $file);
            $row['subjek'] = implode(', ', $subjects[$id] ?? []);
            $row['operasi'] = '4';
            $row['display'] = '1';

            $rows[] = self::normalize($row);
        }

        return $rows;
    }

    /** e.g. https://jdih.example.go.id, without the trailing slash */
    public static function domain(): string
    {
        return rtrim((string) getenv('PUBLIC_DOMAIN'), '/');
    }

    /** Builds the public URLs, also from the admin or the console: createAbsoluteUrl(['dokumen/view', 'id' => 1]) */
    public static function publicUrls(): UrlManager
    {
        return Yii::createObject([
            'class' => UrlManager::class,
            'baseUrl' => self::domain(),
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => require Yii::getAlias('@common/config/document-url-rules.php'),
        ]);
    }

    /**
     * Writes through a temporary file, so JDIHN never reads a half-written feed.
     */
    public static function write(string $path, array $rows): int
    {
        FileHelper::createDirectory(dirname($path));
        $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $temp = $path . '.tmp.' . getmypid();

        $bytes = file_put_contents($temp, $json);
        if ($bytes !== strlen($json) || !rename($temp, $path)) {
            @unlink($temp);
            throw new \RuntimeException("Gagal menulis {$path}");
        }

        return $bytes;
    }

    /**
     * @return int number of exported documents; 0 means the old file was kept
     */
    public static function generate(): int
    {
        $rows = self::rows(self::query());
        if ($rows !== []) {
            self::write(Yii::getAlias(self::FILE), $rows);
        }

        return count($rows);
    }

    /**
     * @return array{generatedAt: ?int, exported: int, published: int}
     */
    public static function status(): array
    {
        $path = Yii::getAlias(self::FILE);
        $rows = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return [
            'generatedAt' => is_array($rows) ? filemtime($path) : null,
            'exported' => is_array($rows) ? count($rows) : 0,
            'published' => (int) DokumenJdih::find()->where(['is_publish' => 1])->count(),
        ];
    }

    /**
     * Compares one row with schema/document-schema.json.
     *
     * @return string[] one message per broken key
     */
    public static function schemaErrors(array $row): array
    {
        static $schema;
        $schema ??= Json::decode(file_get_contents(dirname(__DIR__, 2) . '/schema/document-schema.json'));

        $errors = [];
        foreach ($schema['required'] as $key) {
            if (!array_key_exists($key, $row)) {
                $errors[] = "{$key}: tidak ada";
            }
        }
        foreach ($schema['properties'] as $key => $rule) {
            if (!array_key_exists($key, $row)) {
                continue;
            }
            $value = $row[$key];
            if ($value === null) {
                if (!in_array('null', (array) $rule['type'], true)) {
                    $errors[] = "{$key}: kosong";
                }
            } elseif (!is_string($value)) {
                $errors[] = "{$key}: harus teks";
            } elseif (($rule['format'] ?? null) === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                $errors[] = "{$key}: belum diisi";
            } elseif (isset($rule['pattern']) && !preg_match('/' . $rule['pattern'] . '/', $value)) {
                $errors[] = "{$key}: format salah";
            }
        }

        return $errors;
    }

    private static function normalize(array $row): array
    {
        foreach ($row as $key => $value) {
            if (in_array($key, self::DATES, true)) {
                // Unknown dates go out as "-", like a missing file; never as a guessed date
                $row[$key] = $value === null || $value === '' || $value === '0000-00-00' ? '-' : $value;
            } elseif ($value !== null || !in_array($key, self::NULLABLE, true)) {
                $row[$key] = (string) $value;
            }
        }

        return $row;
    }

    private static function fileUrl(string $domain, string $file): string
    {
        return $domain . '/common/dokumen/' . rawurlencode($file);
    }

    private static function downloadUrl(string $domain, array $file): string
    {
        $url = (string) $file['url_lampiran'];
        if ($url === '' || str_starts_with($url, $domain . '/common/dokumen/')) {
            return self::fileUrl($domain, $file['dokumen_lampiran']);
        }

        // An external link: only repair characters that are never valid in a URL
        return preg_replace_callback('/[^\x21-\x7E]|["<>\\\\^`{|}]/', static fn ($m) => rawurlencode($m[0]), $url);
    }

    /**
     * Per document the file JDIHN gets: its merged PDF while that matches its PDFs (PdfGabung::sumber), else its first
     * PDF in the admin's order, else its first file (older data).
     */
    private static function mainFiles(array $ids): array
    {
        $files = $others = $pdfs = [];
        $query = DataLampiran::find()
            ->select(['id_dokumen', 'dokumen_lampiran', 'url_lampiran'])
            ->where(['id_dokumen' => $ids])
            ->orderBy(DataLampiran::ORDER)
            ->asArray();
        foreach ($query->all() as $file) {
            if (preg_match('/\.pdf$/i', (string) $file['dokumen_lampiran'])) {
                $files[$file['id_dokumen']] ??= $file;
                $pdfs[$file['id_dokumen']][] = $file['dokumen_lampiran'];
            } elseif (!empty($file['dokumen_lampiran'])) {
                $others[$file['id_dokumen']] ??= $file;
            }
        }

        $folder = Yii::getAlias('@common/dokumen/');
        $merged = DokumenJdih::find()->select(['id', 'jdihn_gabungan', 'jdihn_gabungan_sumber'])
            ->where(['id' => $ids, 'jdihn_gabung' => 1])->andWhere(['not', ['jdihn_gabungan' => null]])->asArray()->all();
        foreach ($merged as $doc) {
            $sources = array_map(static fn ($name) => $folder . $name, array_filter(
                $pdfs[$doc['id']] ?? [],
                static fn ($name) => basename($name) === $name && is_file($folder . $name)
            ));
            if (is_file($folder . $doc['jdihn_gabungan']) && PdfGabung::sumber(array_values($sources)) === $doc['jdihn_gabungan_sumber']) {
                $files[$doc['id']] = ['id_dokumen' => $doc['id'], 'dokumen_lampiran' => $doc['jdihn_gabungan'], 'url_lampiran' => ''];
            }
        }

        return $files + $others;
    }

    private static function subjects(array $ids): array
    {
        $subjects = [];
        $query = DataSubyek::find()
            ->select(['id_dokumen', 'subyek'])
            ->where(['id_dokumen' => $ids])
            ->orderBy(['id' => SORT_ASC])
            ->asArray();
        foreach ($query->all() as $row) {
            $subject = trim((string) $row['subyek']);
            if ($subject !== '') {
                $subjects[$row['id_dokumen']][$subject] = $subject;
            }
        }

        return $subjects;
    }
}
