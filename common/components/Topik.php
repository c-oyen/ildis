<?php

namespace common\components;

use Yii;
use yii\db\Query;

/**
 * Topics of the home page, edited by staff at /administrasi/topik. A topic is a saved search for one word. Its keywords
 * recognise the topic in a title that lacks that word ("BPHTB" is about "pajak"), to suggest it as a subject.
 */
class Topik
{
    /** Icons staff may choose (bootstrap-icons) => what it shows */
    public const IKON = [
        'tag' => 'Label (umum)', 'cash-coin' => 'Uang', 'receipt' => 'Kuitansi', 'bank' => 'Gedung pemerintah', 'building' => 'Gedung',
        'house-door' => 'Rumah', 'diagram-3' => 'Bagan organisasi', 'patch-check' => 'Tanda sah', 'person-badge' => 'Kartu pegawai',
        'people' => 'Orang', 'heart-pulse' => 'Kesehatan', 'mortarboard' => 'Pendidikan', 'flower1' => 'Tanaman', 'tree' => 'Lingkungan',
        'water' => 'Air dan laut', 'shop' => 'Usaha', 'briefcase' => 'Pekerjaan', 'truck' => 'Perhubungan', 'geo-alt' => 'Lokasi',
        'map' => 'Peta', 'camera' => 'Pariwisata', 'shield-check' => 'Perlindungan', 'journal-check' => 'Tata tertib', 'cpu' => 'Teknologi',
    ];

    /** @return array[] rows of the table by name; none until the table exists */
    public static function daftar(bool $semua = false): array
    {
        if (Yii::$app->db->getTableSchema('{{%topik}}') === null) {
            return [];
        }

        return (new Query())->from('{{%topik}}')->filterWhere(['tampil' => $semua ? null : 1])->orderBy('nama')->all();
    }

    /**
     * Subjects for a title, one per topic whose keyword stands in it. Hidden topics count too: they are about what the
     * home page shows, not about what a regulation is about.
     *
     * @return array<string, string> subject => the keyword found
     */
    public static function subjekUntuk(string $judul): array
    {
        $hasil = [];
        foreach (self::daftar(true) as $topik) {
            foreach (self::pecah($topik['kata'] . ',' . $topik['kata_kunci']) as $kata) {
                if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($kata, '/') . '(?![\p{L}\p{N}])/iu', $judul)) {
                    $hasil[self::subjek($topik)] = $kata;
                    break;
                }
            }
        }

        return $hasil;
    }

    /** The subject that puts a document under the topic: its name, when a search for the word finds that name */
    public static function subjek(array $topik): string
    {
        return mb_stripos($topik['nama'], $topik['kata']) === false ? $topik['kata'] : $topik['nama'];
    }

    /** @return string[] "a, b,, A" => [a, b] */
    public static function pecah(string $kataKunci): array
    {
        $kata = array_filter(array_map(static fn ($k) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $k) ?? '')), explode(',', $kataKunci)), 'strlen');

        return array_values(array_unique($kata));
    }
}
