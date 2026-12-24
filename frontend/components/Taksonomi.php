<?php

namespace frontend\components;

use Yii;
use yii\helpers\Html;

/**
 * Names of the stored classification values (document type, field of law, status change) in the visitor's language.
 * Written by people in frontend/messages/taksonomi.php, unlike the machine translations of Terjemahan. Only the
 * label changes: links, filters and the JDIHN feed keep the stored value.
 */
class Taksonomi
{
    /** Language => place in a line of taksonomi.php */
    private const BAHASA = ['en' => 0, 'zh-CN' => 1];
    private const HURUF_BESAR = ['Dprd', 'Dpr', 'Dpd', 'Mprs', 'Mpr', 'Mk', 'Ma', 'Ky', 'Bpk', 'Tni', 'Ojk', 'Ppatk', 'Puu', 'Uud', 'Ris', 'Bphn', 'Ii', 'Iii', 'Iv'];

    /** Plain text, for options and attributes */
    public static function nama(?string $nilai): string
    {
        $nilai = trim((string) $nilai);
        $kolom = self::BAHASA[Yii::$app->language] ?? null;

        return $kolom === null ? self::indonesia($nilai) : (self::kamus()[$nilai][$kolom] ?? self::indonesia($nilai));
    }

    /** HTML-encoded; a value without a translation is marked as Indonesian */
    public static function label(?string $nilai): string
    {
        $terjemah = isset(self::BAHASA[Yii::$app->language], self::kamus()[trim((string) $nilai)]);

        return $terjemah || Yii::$app->language === 'id' || trim((string) $nilai) === ''
            ? Html::encode(self::nama($nilai))
            : Html::tag('span', Html::encode(self::nama($nilai)), ['lang' => 'id']);
    }

    /**
     * @param string[] $nilai
     * @return array<string, string> stored value => name, for a dropdown
     */
    public static function pilihan(array $nilai): array
    {
        return array_combine($nilai, array_map([self::class, 'nama'], $nilai));
    }

    /** @return string[] the value in every language, for the search */
    public static function semuaNama(string $nilai): array
    {
        return array_merge([$nilai], self::kamus()[$nilai] ?? []);
    }

    /** @return array<string, array{0: string, 1: string}> */
    private static function kamus(): array
    {
        static $kamus;

        return $kamus ??= require dirname(__DIR__) . '/messages/taksonomi.php';
    }

    /** "PERATURAN DPRD KABUPATEN" => "Peraturan DPRD Kabupaten"; values not in capitals keep their spelling */
    public static function indonesia(string $nilai): string
    {
        if ($nilai !== mb_strtoupper($nilai)) {
            return mb_strtoupper(mb_substr($nilai, 0, 1)) . mb_substr($nilai, 1);
        }
        $nama = str_replace(['Perundang-Undangan', ' Dan ', ' Dalam '], ['Perundang-undangan', ' dan ', ' dalam '], mb_convert_case($nilai, MB_CASE_TITLE));

        return preg_replace_callback('/\b(' . implode('|', array_map(static fn ($k) => preg_quote($k, '/'), self::HURUF_BESAR)) . ')\b/', static fn ($m) => mb_strtoupper($m[1]), $nama);
    }
}
