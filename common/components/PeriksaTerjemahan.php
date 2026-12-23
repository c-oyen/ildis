<?php

namespace common\components;

/**
 * Checks a translated segment against its Indonesian source and tells the reviewer what to look at:
 * numbers that went missing, Indonesian words left over, glossary terms not used, and a length that suggests a
 * skipped part. It never changes the text.
 */
class PeriksaTerjemahan
{
    private const KATA_INDONESIA = ['yang', 'dan', 'dengan', 'untuk', 'dalam', 'adalah', 'tentang', 'pada', 'atau', 'dari', 'ini', 'itu', 'tidak', 'oleh', 'sebagaimana', 'dimaksud', 'tersebut', 'bahwa'];

    /**
     * @param array<string, string> $glosarium Indonesian term => translation
     * @return string[] warnings, in Indonesian
     */
    public static function periksa(string $sumber, string $hasil, string $bahasa, array $glosarium = []): array
    {
        $hasil = trim($hasil);
        if ($hasil === '') {
            return ['Belum diterjemahkan.'];
        }
        $warn = [];

        // Numbers: articles, years, amounts. "1.000.000" and "1,000,000" are the same number
        $angka = static fn (string $t) => array_unique(array_map(static fn ($n) => preg_replace('/\D/', '', $n), preg_match_all('/\d+(?:[.,]\d+)*/', $t, $m) ? $m[0] : []));
        $hilang = array_diff($angka($sumber), $angka($hasil));
        if ($hilang) {
            $warn[] = 'Angka ' . implode(', ', array_slice($hilang, 0, 5)) . ' tidak ada di terjemahan.';
        }

        if (mb_strtolower($hasil) === mb_strtolower(trim($sumber)) && str_word_count(preg_replace('/[^\p{L} ]/u', '', $sumber) ?? '') > 3) {
            $warn[] = 'Sama persis dengan teks asli.';
        } elseif ($bahasa === 'zh-CN') {
            if (!preg_match('/\p{Han}/u', $hasil)) {
                $warn[] = 'Tidak tampak berbahasa Mandarin.';
            }
        } else {
            $sisa = array_values(array_filter(self::KATA_INDONESIA, static fn ($k) => preg_match('/\b' . $k . '\b/iu', $hasil)));
            if (count($sisa) >= 2) {
                $warn[] = 'Masih ada kata bahasa Indonesia: ' . implode(', ', array_slice($sisa, 0, 4)) . '.';
            }
        }

        // Glossary: the longest matching terms first, so "Peraturan Bupati" is checked and "Bupati" inside it is not
        uksort($glosarium, static fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $sisaSumber = $sumber;
        $istilah = 0;
        foreach ($glosarium as $id => $tr) {
            if ($istilah >= 3 || !preg_match('/\b' . preg_quote($id, '/') . '\b/iu', $sisaSumber)) {
                continue;
            }
            $sisaSumber = preg_replace('/\b' . preg_quote($id, '/') . '\b/iu', ' ', $sisaSumber) ?? $sisaSumber;
            if (mb_stripos($hasil, $tr) === false) {
                $warn[] = "Istilah \"$id\" sebaiknya \"$tr\".";
                $istilah++;
            }
        }

        $rasio = mb_strlen($hasil) / max(1, mb_strlen($sumber));
        [$min, $max] = $bahasa === 'zh-CN' ? [0.12, 1.5] : [0.45, 2.5];
        if (mb_strlen($sumber) > 40 && ($rasio < $min || $rasio > $max)) {
            $warn[] = 'Panjang terjemahan tidak wajar; mungkin ada bagian yang terlewat atau berulang.';
        }

        return $warn;
    }
}
