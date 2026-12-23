<?php

namespace common\components;

/**
 * Splits the text of a legal document into the units staff review one by one: headings (BAB, Pasal, Bagian),
 * ayat "(1)", list items "a.", and paragraphs. Line breaks of the PDF inside a sentence are joined again.
 */
class Segmen
{
    public const MAKS = 1500;

    /** A heading that stands on its own line, with its text on the next ("Pasal 1", "Bagian Kesatu") */
    private const KEPALA = '/^(Pasal\s+\d+[A-Z]?|BAB\s+[IVXLC]+|Bagian\s+\S+|Paragraf\s+\d+)$/u';

    /** A line that starts a new unit */
    private const AWAL = '/^(BAB\s+[IVXLC]+\b|Pasal\s+\d+[A-Z]?\b|Bagian\s+\S+|Paragraf\s+\d+|\(\d+[a-z]?\)\s|[a-z]\.\s|\d{1,2}\.\s|Menimbang\b|Mengingat\b|Memperhatikan\b|MEMUTUSKAN\b|Menetapkan\b|PENJELASAN\b|I\.\s|II\.\s|III\.\s)/u';

    /** @return string[] */
    public static function pisah(string $teks): array
    {
        $teks = str_replace(["\r\n", "\r", "\f"], "\n", $teks);
        // A word broken over two lines: "pe-\nlaksanaan"
        $teks = preg_replace('/(\p{Ll})-\n(\p{Ll})/u', '$1$2', $teks) ?? $teks;

        $segmen = [];
        $kini = '';
        foreach (explode("\n", $teks) as $baris) {
            $baris = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $baris) ?? '');
            if ($baris === '' || self::nomorHalaman($baris)) {
                if ($kini !== '') {
                    $segmen[] = $kini;
                    $kini = '';
                }
                continue;
            }
            if ($kini !== '' && (preg_match(self::AWAL, $baris) || self::judul($baris) || self::judul($kini) || preg_match(self::KEPALA, $kini))) {
                $segmen[] = $kini;
                $kini = '';
            }
            $kini = $kini === '' ? $baris : $kini . ' ' . $baris;
        }
        if ($kini !== '') {
            $segmen[] = $kini;
        }

        $hasil = [];
        foreach ($segmen as $s) {
            if (!preg_match('/\p{L}/u', $s)) {
                continue;
            }
            foreach (self::potong($s) as $bagian) {
                $hasil[] = $bagian;
            }
        }

        return $hasil;
    }

    /** "12", "- 12 -", "Halaman 3 dari 10" */
    private static function nomorHalaman(string $baris): bool
    {
        return (bool) preg_match('/^(-?\s*\d{1,4}\s*-?|halaman\s+\d+(\s+dari\s+\d+)?)$/iu', $baris);
    }

    /** A short line in capitals ("BUPATI BANGKA,", "BAB II") stands alone */
    private static function judul(string $baris): bool
    {
        $huruf = preg_replace('/[^\p{L}]+/u', '', $baris) ?? '';

        return $huruf !== '' && mb_strlen($baris) <= 90 && $huruf === mb_strtoupper($huruf);
    }

    /** @return string[] parts of at most MAKS characters, cut after a sentence where possible */
    private static function potong(string $s): array
    {
        $parts = [];
        while (mb_strlen($s) > self::MAKS) {
            $head = mb_substr($s, 0, self::MAKS);
            $cut = max(mb_strrpos($head, '. ') ?: 0, mb_strrpos($head, '; ') ?: 0);
            if ($cut < self::MAKS / 3) {
                $cut = mb_strrpos($head, ' ') ?: self::MAKS - 1;
            }
            $parts[] = trim(mb_substr($s, 0, $cut + 1));
            $s = trim(mb_substr($s, $cut + 1));
        }
        if ($s !== '') {
            $parts[] = $s;
        }

        return $parts;
    }
}
