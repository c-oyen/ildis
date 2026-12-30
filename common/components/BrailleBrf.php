<?php

namespace common\components;

use Yii;
use yii\web\Request as WebRequest;
use yii\web\Response;

/**
 * Pure-PHP Indonesian Grade 1 Braille (Pedoman Sistem Simbol Braille Indonesia / PBI)
 * converter producing standard 6-dot NABCC US-ASCII (.brf) formatted at 40 cells x 25 lines.
 */
class BrailleBrf
{
    public const LEBAR = 40;
    public const BARIS = 25;

    private const ANGKA = [
        '1' => 'A',
        '2' => 'B',
        '3' => 'C',
        '4' => 'D',
        '5' => 'E',
        '6' => 'F',
        '7' => 'G',
        '8' => 'H',
        '9' => 'I',
        '0' => 'J',
    ];

    private const TANDA_BACA = [
        ' ' => ' ',
        '.' => '4',
        ',' => '1',
        ';' => '2',
        ':' => '3',
        '!' => '6',
        '?' => '8',
        '(' => '7',
        ')' => '7',
        '[' => ',7',
        ']' => "7'",
        "'" => "'",
        '-' => '-',
        '/' => '/',
        '%' => '.0',
        '&' => '@&',
        '@' => '@A',
        '+' => '"6',
        '=' => '"7',
        '*' => '99',
        '_' => '.-',
        '$' => '@S',
    ];

    private const LIPAT_UTF8 = [
        // Ligatures
        "\u{FB00}" => 'ff',
        "\u{FB01}" => 'fi',
        "\u{FB02}" => 'fl',
        "\u{FB03}" => 'ffi',
        "\u{FB04}" => 'ffl',
        "\u{FB05}" => 'st',
        "\u{FB06}" => 'st',
        'Æ' => 'AE',
        'æ' => 'ae',
        'Œ' => 'OE',
        'œ' => 'oe',
        'ß' => 'ss',

        // Quotes, dashes, ellipsis, bullets
        "\u{201C}" => '"',
        "\u{201D}" => '"',
        "\u{201E}" => '"',
        "\u{201F}" => '"',
        "\u{00AB}" => '"',
        "\u{00BB}" => '"',
        "\u{2033}" => '"',
        "\u{2018}" => "'",
        "\u{2019}" => "'",
        "\u{201A}" => "'",
        "\u{201B}" => "'",
        "\u{2039}" => "'",
        "\u{203A}" => "'",
        "\u{2032}" => "'",
        "\u{2010}" => '-',
        "\u{2011}" => '-',
        "\u{2012}" => '-',
        "\u{2013}" => '-',
        "\u{2014}" => '-',
        "\u{2015}" => '-',
        "\u{2212}" => '-',
        "\u{2026}" => '...',
        "\u{2022}" => '-',
        "\u{00B7}" => '-',
        "\u{25AA}" => '-',
        "\u{25E6}" => '-',

        // Spaces & invisible characters
        "\u{00A0}" => ' ',
        "\u{2000}" => ' ',
        "\u{2001}" => ' ',
        "\u{2002}" => ' ',
        "\u{2003}" => ' ',
        "\u{2004}" => ' ',
        "\u{2005}" => ' ',
        "\u{2006}" => ' ',
        "\u{2007}" => ' ',
        "\u{2008}" => ' ',
        "\u{2009}" => ' ',
        "\u{200A}" => ' ',
        "\u{202F}" => ' ',
        "\u{205F}" => ' ',
        "\u{3000}" => ' ',
        "\u{00AD}" => '',
        "\u{200B}" => '',
        "\u{200C}" => '',
        "\u{200D}" => '',
        "\u{FEFF}" => '',

        // Latin diacritics (uppercase & lowercase)
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A', 'Ā' => 'A', 'Ă' => 'A', 'Ą' => 'A',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ā' => 'a', 'ă' => 'a', 'ą' => 'a',
        'Ç' => 'C', 'Ć' => 'C', 'Ĉ' => 'C', 'Ċ' => 'C', 'Č' => 'C',
        'ç' => 'c', 'ć' => 'c', 'ĉ' => 'c', 'ċ' => 'c', 'č' => 'c',
        'Ď' => 'D', 'Đ' => 'D', 'Ð' => 'D',
        'ď' => 'd', 'đ' => 'd', 'ð' => 'd',
        'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Ē' => 'E', 'Ĕ' => 'E', 'Ė' => 'E', 'Ę' => 'E', 'Ě' => 'E',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ĕ' => 'e', 'ė' => 'e', 'ę' => 'e', 'ě' => 'e',
        'Ĝ' => 'G', 'Ğ' => 'G', 'Ġ' => 'G', 'Ģ' => 'G',
        'ĝ' => 'g', 'ğ' => 'g', 'ġ' => 'g', 'ģ' => 'g',
        'Ĥ' => 'H', 'Ħ' => 'H',
        'ĥ' => 'h', 'ħ' => 'h',
        'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ĩ' => 'I', 'Ī' => 'I', 'Ĭ' => 'I', 'Į' => 'I', 'İ' => 'I',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ĩ' => 'i', 'ī' => 'i', 'ĭ' => 'i', 'į' => 'i', 'ı' => 'i',
        'Ĵ' => 'J', 'ĵ' => 'j',
        'Ķ' => 'K', 'ķ' => 'k',
        'Ĺ' => 'L', 'Ļ' => 'L', 'Ľ' => 'L', 'Ŀ' => 'L', 'Ł' => 'L',
        'ĺ' => 'l', 'ļ' => 'l', 'ľ' => 'l', 'ŀ' => 'l', 'ł' => 'l',
        'Ñ' => 'N', 'Ń' => 'N', 'Ņ' => 'N', 'Ň' => 'N',
        'ñ' => 'n', 'ń' => 'n', 'ņ' => 'n', 'ň' => 'n',
        'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O', 'Ō' => 'O', 'Ŏ' => 'O', 'Ő' => 'O',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'ō' => 'o', 'ŏ' => 'o', 'ő' => 'o',
        'Ŕ' => 'R', 'Ŗ' => 'R', 'Ř' => 'R',
        'ŕ' => 'r', 'ŗ' => 'r', 'ř' => 'r',
        'Ś' => 'S', 'Ŝ' => 'S', 'Ş' => 'S', 'Š' => 'S',
        'ś' => 's', 'ŝ' => 's', 'ş' => 's', 'š' => 's',
        'Ţ' => 'T', 'Ť' => 'T', 'Ŧ' => 'T',
        'ţ' => 't', 'ť' => 't', 'ŧ' => 't',
        'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ũ' => 'U', 'Ū' => 'U', 'Ŭ' => 'U', 'Ů' => 'U', 'Ű' => 'U', 'Ų' => 'U',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ũ' => 'u', 'ū' => 'u', 'ŭ' => 'u', 'ů' => 'u', 'ű' => 'u', 'ų' => 'u',
        'Ŵ' => 'W', 'ŵ' => 'w',
        'Ý' => 'Y', 'Ŷ' => 'Y', 'Ÿ' => 'Y',
        'ý' => 'y', 'ŷ' => 'y', 'ÿ' => 'y',
        'Ź' => 'Z', 'Ż' => 'Z', 'Ž' => 'Z',
        'ź' => 'z', 'ż' => 'z', 'ž' => 'z',
    ];

    /**
     * Converts plain UTF-8 Indonesian text to NABCC US-ASCII Braille lines
     * wrapped at LEBAR (40) cells and paginated at BARIS (25) lines per page.
     */
    public static function konversi(string $teks): string
    {
        $barisTerbungkus = self::konversiKeBaris($teks);
        if ($barisTerbungkus === []) {
            return '';
        }

        return self::halaman($barisTerbungkus);
    }

    /**
     * Converts HTML content (e.g., news or profile pages) into structured plain text
     * preserving paragraph, heading, and list breaks.
     */
    public static function dariHtml(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $teks = self::bersihkanUtf8($html);

        if (!str_contains($teks, '<')) {
            $teks = html_entity_decode($teks, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $teks = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $teks);

            return self::rapikanParagraf($teks);
        }

        // Remove non-content blocks completely
        $teks = preg_replace('/<(script|style|noscript|template)\b[^>]*>.*?<\/\1>/is', ' ', $teks) ?? $teks;
        // Raw HTML source newlines/tabs behave as spaces outside explicit block/br tags
        $teks = preg_replace('/[\r\n\t]+/', ' ', $teks) ?? $teks;

        // List items (drop empty items; absorb a nested <p> emitted by rich-text editors)
        $teks = preg_replace('/<li\b[^>]*>\s*(?:<p\b[^>]*>\s*<\/p>\s*)?<\/li>/i', '', $teks) ?? $teks;
        $teks = preg_replace('/<li\b[^>]*>\s*(?:<p\b[^>]*>)?/i', "\n- ", $teks) ?? $teks;
        $teks = preg_replace('/(?:<\/p>\s*)?<\/li>/i', '', $teks) ?? $teks;

        // Table cells and definition lists
        $teks = preg_replace('/<\/(?:td|th)>\s*<(?:td|th)\b[^>]*>/i', '; ', $teks) ?? $teks;
        $teks = preg_replace('/<\/?tr\b[^>]*>/i', "\n", $teks) ?? $teks;
        $teks = preg_replace('/<dt\b[^>]*>/i', "\n", $teks) ?? $teks;
        $teks = preg_replace('/<\/dt>/i', ': ', $teks) ?? $teks;
        $teks = preg_replace('/<\/dd>/i', "\n", $teks) ?? $teks;

        // Line breaks and block-level boundaries
        $teks = preg_replace('/<br\s*\/?>/i', "\n", $teks) ?? $teks;
        $teks = preg_replace('/<hr\b[^>]*>/i', "\n\n", $teks) ?? $teks;
        $teks = preg_replace(
            '/<\/?(?:h[1-6]|p|ul|ol|dl|div|section|article|blockquote|header|footer|main|aside|table|figure|figcaption|pre)\b[^>]*>/i',
            "\n\n",
            $teks
        ) ?? $teks;

        $teks = strip_tags($teks);
        $teks = html_entity_decode($teks, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = str_replace("\u{00A0}", ' ', $teks);

        return self::rapikanParagraf($teks);
    }

    /**
     * Renders $headerBaris onto Page 1 (capped to BARIS lines, no form-feed inside header),
     * followed by \f and converted $isi on Page 2+ when $isi is non-empty.
     *
     * @param string[] $headerBaris Plain Indonesian header lines
     */
    public static function susun(array $headerBaris, string $isi = ''): string
    {
        $halamanSatu = self::susunHeader($headerBaris);
        $isiBrf = $isi !== '' ? self::konversi($isi) : '';

        if ($isiBrf === '') {
            return $halamanSatu;
        }
        if ($halamanSatu === '') {
            return $isiBrf;
        }

        return $halamanSatu . "\f" . $isiBrf;
    }

    /**
     * Replaces Page 1 (everything before the first \f) while preserving Page 2+ verbatim.
     * If $brfLama contains no \f, returns only the newly rendered Page 1.
     *
     * @param string[] $headerBaris Plain Indonesian header lines
     */
    public static function gantiHeader(string $brfLama, array $headerBaris): string
    {
        $halamanSatu = self::susunHeader($headerBaris);
        $pos = strpos($brfLama, "\f");

        if ($pos === false) {
            return $halamanSatu;
        }

        $isiLama = substr($brfLama, $pos + 1);
        if ($isiLama === '') {
            return $halamanSatu;
        }
        if ($halamanSatu === '') {
            return $isiLama;
        }

        return $halamanSatu . "\f" . $isiLama;
    }

    /**
     * Sends a .brf string as a safe US-ASCII download with strong ETag and 304 support.
     */
    public static function kirim(string $konten, string $namaBerkas, ?string $etag = null): Response
    {
        $nama = self::bersihkanNamaBerkas($namaBerkas);
        $tag = $etag !== null ? trim(str_replace(['"', "\r", "\n"], '', $etag)) : '';
        if ($tag === '') {
            $tag = md5($konten);
        }
        $quotedEtag = '"' . $tag . '"';

        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'text/plain; charset=US-ASCII');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $nama . '"');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'public, max-age=3600');
        $response->headers->set('ETag', $quotedEtag);

        $ifNoneMatch = null;
        if (Yii::$app->has('request') && Yii::$app->request instanceof WebRequest) {
            $ifNoneMatch = Yii::$app->request->headers->get('If-None-Match');
        }

        if (self::etagCocok($ifNoneMatch, $quotedEtag)) {
            $response->statusCode = 304;
            $response->content = '';

            return $response;
        }

        $response->statusCode = 200;
        $response->content = $konten;

        return $response;
    }

    /**
     * Renders $headerBaris into a single Page 1 (<= BARIS lines, each <= LEBAR cells, no \f).
     *
     * @param string[] $headerBaris
     */
    private static function susunHeader(array $headerBaris): string
    {
        $teksHeader = implode("\n", array_map(static fn ($baris) => (string) $baris, $headerBaris));
        $baris = self::konversiKeBaris($teksHeader);

        if ($baris === []) {
            return '';
        }

        if (count($baris) > self::BARIS) {
            $baris = array_slice($baris, 0, self::BARIS);
        }

        while ($baris !== [] && end($baris) === '') {
            array_pop($baris);
        }

        return implode("\r\n", $baris);
    }

    /**
     * Converts plain UTF-8 text into wrapped NABCC lines (each <= LEBAR cells).
     *
     * @return string[]
     */
    private static function konversiKeBaris(string $teks): array
    {
        if (trim($teks) === '') {
            return [];
        }

        $teks = str_replace(["\r\n", "\r", "\f"], ["\n", "\n", "\n\n"], $teks);
        $barisMasukan = explode("\n", $teks);
        $hasil = [];
        $dalamKutip = false;
        $sebelumKosong = true;

        foreach ($barisMasukan as $mentah) {
            if (trim($mentah) === '') {
                $dalamKutip = false;
                if (!$sebelumKosong) {
                    $hasil[] = '';
                    $sebelumKosong = true;
                }
                continue;
            }

            $ascii = self::normalisasiBaris($mentah);
            if ($ascii === '') {
                continue;
            }

            $brf = self::konversiAscii($ascii, $dalamKutip);
            $brf = preg_replace('/[^\x20-\x5F]/', '', $brf) ?? '';
            $brf = trim(preg_replace('/ +/', ' ', $brf) ?? '');
            if ($brf === '') {
                continue;
            }

            foreach (self::bungkusBaris($brf) as $terbungkus) {
                $hasil[] = $terbungkus;
            }
            $sebelumKosong = false;
        }

        while ($hasil !== [] && end($hasil) === '') {
            array_pop($hasil);
        }

        return $hasil;
    }

    /**
     * Normalizes one UTF-8 line to printable 7-bit ASCII (0x20-0x7E).
     */
    private static function normalisasiBaris(string $baris): string
    {
        $baris = self::bersihkanUtf8($baris);
        $baris = strtr($baris, self::LIPAT_UTF8);
        // Drop any combining diacritical marks left from decomposed UTF-8 (NFD)
        $baris = preg_replace('/\p{Mn}+/u', '', $baris) ?? $baris;
        // Replace remaining non-ASCII or control bytes with space so words do not merge
        $baris = preg_replace('/[^\x20-\x7E]+/', ' ', $baris) ?? '';

        return trim($baris);
    }

    /**
     * Translates a normalized 7-bit ASCII line into PBI Grade 1 NABCC cells (0x20-0x5F).
     */
    private static function konversiAscii(string $ascii, bool &$dalamKutip): string
    {
        $out = '';
        $len = strlen($ascii);
        $angka = false;
        $i = 0;

        while ($i < $len) {
            $ch = $ascii[$i];

            if ($ch >= '0' && $ch <= '9') {
                if (!$angka) {
                    $out .= '#';
                    $angka = true;
                }
                $out .= self::ANGKA[$ch];
                $i++;
                continue;
            }

            if ($angka && ($ch === '.' || $ch === ',') && ($i + 1 < $len) && $ascii[$i + 1] >= '0' && $ascii[$i + 1] <= '9') {
                $out .= ($ch === '.') ? "'" : '1';
                $i++;
                continue;
            }

            if ($ch >= 'a' && $ch <= 'z') {
                if ($angka) {
                    if ($ch <= 'j') {
                        $out .= ';';
                    }
                    $angka = false;
                }
                $out .= strtoupper($ch);
                $i++;
                continue;
            }

            if ($ch >= 'A' && $ch <= 'Z') {
                $angka = false;
                $j = $i;
                while ($j < $len && $ascii[$j] >= 'A' && $ascii[$j] <= 'Z') {
                    $j++;
                }
                $panjang = $j - $i;
                $diikutiKecil = ($j < $len && $ascii[$j] >= 'a' && $ascii[$j] <= 'z');

                if ($panjang >= 2 && !$diikutiKecil) {
                    $out .= ',,' . substr($ascii, $i, $panjang);
                } else {
                    for ($k = $i; $k < $j; $k++) {
                        $out .= ',' . $ascii[$k];
                    }
                }
                $i = $j;
                continue;
            }

            $angka = false;

            if ($ch === '"') {
                $prev = $i > 0 ? $ascii[$i - 1] : null;
                $next = ($i + 1 < $len) ? $ascii[$i + 1] : null;
                $pembuka = ($prev === null || $prev === ' ' || $prev === '(' || $prev === '[' || $prev === '/')
                    && $next !== null && $next !== ' ';

                if ($pembuka) {
                    $out .= '8';
                    $dalamKutip = true;
                } elseif ($dalamKutip) {
                    $out .= '0';
                    $dalamKutip = false;
                } elseif ($next === null || $next === ' ' || str_contains('.,;:!?)]', $next)) {
                    $out .= '0';
                } else {
                    $out .= '8';
                    $dalamKutip = true;
                }
                $i++;
                continue;
            }

            $out .= self::TANDA_BACA[$ch] ?? ' ';
            $i++;
        }

        return $out;
    }

    /**
     * Word-wraps a single NABCC line to max LEBAR (40) cells, hard-splitting words > LEBAR.
     *
     * @return string[]
     */
    private static function bungkusBaris(string $baris): array
    {
        if (strlen($baris) <= self::LEBAR) {
            return [$baris];
        }

        $kata = explode(' ', $baris);
        $hasil = [];
        $aktif = '';

        foreach ($kata as $token) {
            if ($token === '') {
                continue;
            }

            if (strlen($token) > self::LEBAR) {
                if ($aktif !== '') {
                    $hasil[] = $aktif;
                    $aktif = '';
                }
                $potongan = str_split($token, self::LEBAR);
                $aktif = array_pop($potongan);
                foreach ($potongan as $bagian) {
                    $hasil[] = $bagian;
                }
                continue;
            }

            if ($aktif === '') {
                $aktif = $token;
            } elseif (strlen($aktif) + 1 + strlen($token) <= self::LEBAR) {
                $aktif .= ' ' . $token;
            } else {
                $hasil[] = $aktif;
                $aktif = $token;
            }
        }

        if ($aktif !== '') {
            $hasil[] = $aktif;
        }

        return $hasil;
    }

    /**
     * Chunks wrapped lines into pages of max BARIS (25) lines joined by \r\n and separated by \f.
     *
     * @param string[] $baris
     */
    private static function halaman(array $baris): string
    {
        $halaman = [];
        $aktif = [];

        foreach ($baris as $item) {
            if ($item === '' && $aktif === []) {
                continue;
            }
            $aktif[] = $item;
            if (count($aktif) === self::BARIS) {
                while ($aktif !== [] && end($aktif) === '') {
                    array_pop($aktif);
                }
                if ($aktif !== []) {
                    $halaman[] = implode("\r\n", $aktif);
                }
                $aktif = [];
            }
        }

        while ($aktif !== [] && end($aktif) === '') {
            array_pop($aktif);
        }
        if ($aktif !== []) {
            $halaman[] = implode("\r\n", $aktif);
        }

        return implode("\f", $halaman);
    }

    /**
     * Strips invalid UTF-8 byte sequences without inserting replacement '?' characters.
     */
    private static function bersihkanUtf8(string $teks): string
    {
        $prev = mb_substitute_character();
        mb_substitute_character('none');
        try {
            return mb_scrub($teks, 'UTF-8');
        } finally {
            mb_substitute_character($prev);
        }
    }

    /**
     * Normalizes whitespace and paragraph spacing in extracted plain text.
     */
    private static function rapikanParagraf(string $teks): string
    {
        $baris = explode("\n", $teks);
        $bersih = [];
        $sebelumKosong = true;

        foreach ($baris as $item) {
            $item = trim(preg_replace('/[ \t]+/', ' ', $item) ?? '');
            if ($item === '') {
                if (!$sebelumKosong) {
                    $bersih[] = '';
                    $sebelumKosong = true;
                }
                continue;
            }
            $bersih[] = $item;
            $sebelumKosong = false;
        }

        while ($bersih !== [] && end($bersih) === '') {
            array_pop($bersih);
        }

        return implode("\n", $bersih);
    }

    /**
     * Sanitizes a download filename strictly to [a-z0-9._-] ending in .brf.
     */
    private static function bersihkanNamaBerkas(string $namaBerkas): string
    {
        $nama = strtolower(basename($namaBerkas));
        $nama = preg_replace('/[^a-z0-9._-]+/', '-', $nama) ?? '';
        $nama = trim($nama, '.-_');

        if ($nama === '' || $nama === 'brf') {
            return 'dokumen.brf';
        }
        if (!str_ends_with($nama, '.brf')) {
            $nama .= '.brf';
        }

        return $nama;
    }

    /**
     * Evaluates HTTP If-None-Match header against the response ETag (RFC 9110 weak comparison).
     */
    private static function etagCocok(?string $header, string $quotedEtag): bool
    {
        if ($header === null) {
            return false;
        }
        $header = trim($header);
        if ($header === '') {
            return false;
        }
        if ($header === '*') {
            return true;
        }

        foreach (explode(',', $header) as $kandidat) {
            $kandidat = trim($kandidat);
            if (str_starts_with($kandidat, 'W/') || str_starts_with($kandidat, 'w/')) {
                $kandidat = substr($kandidat, 2);
            }
            if (hash_equals($quotedEtag, $kandidat)) {
                return true;
            }
        }

        return false;
    }
}
