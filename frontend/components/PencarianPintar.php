<?php

namespace frontend\components;

/**
 * Reads the search box: "perbup 38 2026" is a Peraturan Bupati, number 38, year 2026; "perda pajak 2024" a Peraturan
 * Daerah about pajak with 2024 as its year or in its title. Fixed rules, no service. DokumenSearch also keeps
 * documents whose title holds the text exactly as typed, so a wrong guess never hides one.
 */
class PencarianPintar
{
    /** Abbreviation or usual wording => how the stored type begins, and words its title must hold */
    private const JENIS = [
        'perda' => ['PERATURAN DAERAH'], 'peraturan daerah' => ['PERATURAN DAERAH'],
        'perbup' => ['PERATURAN BUPATI'], 'perkada' => ['PERATURAN BUPATI'],
        'kepbup' => ['KEPUTUSAN BUPATI'], 'sk bupati' => ['KEPUTUSAN BUPATI'],
        'inbup' => ['INSTRUKSI BUPATI'], 'ingub' => ['INSTRUKSI GUBERNUR'],
        'surat edaran' => ['SURAT EDARAN'], 'se bupati' => ['SURAT EDARAN'],
        'perdes' => ['PERATURAN DESA'], 'pergub' => ['PERATURAN GUBERNUR'], 'kepgub' => ['KEPUTUSAN GUBERNUR'],
        'perwako' => ['PERATURAN WALIKOTA'], 'perwali' => ['PERATURAN WALIKOTA'],
        'peraturan dprd' => ['PERATURAN DPRD'], 'keputusan dprd' => ['KEPUTUSAN DPRD'], 'sk dprd' => ['KEPUTUSAN DPRD'],
        'uu' => ['UNDANG-UNDANG'], 'undang undang' => ['UNDANG-UNDANG'], 'perppu' => ['PERATURAN PEMERINTAH PENGGANTI UNDANG-UNDANG'],
        'pp' => ['PERATURAN PEMERINTAH'], 'peraturan pemerintah' => ['PERATURAN PEMERINTAH'],
        'perpres' => ['PERATURAN PRESIDEN'], 'keppres' => ['KEPUTUSAN PRESIDEN'], 'inpres' => ['INSTRUKSI PRESIDEN'],
        'permen' => ['PERATURAN MENTERI'], 'kepmen' => ['KEPUTUSAN MENTERI'],
        'raperda' => ['RANCANGAN PERATURAN', 'peraturan daerah'], 'ranperda' => ['RANCANGAN PERATURAN', 'peraturan daerah'],
        'rancangan perda' => ['RANCANGAN PERATURAN', 'peraturan daerah'], 'rancangan peraturan daerah' => ['RANCANGAN PERATURAN', 'peraturan daerah'],
        'raperbup' => ['RANCANGAN PERATURAN', 'peraturan bupati'], 'ranperbup' => ['RANCANGAN PERATURAN', 'peraturan bupati'],
        'rancangan perbup' => ['RANCANGAN PERATURAN', 'peraturan bupati'], 'rancangan peraturan bupati' => ['RANCANGAN PERATURAN', 'peraturan bupati'],
        'propemperda' => ['PROGRAM PENYUSUNAN PUU'], 'prolegda' => ['PROGRAM PENYUSUNAN PUU'],
        'naskah akademis' => ['NASKAH AKADEMIK'], 'risalah' => ['RISALAH'], 'notula' => ['RISALAH'],
        'pks' => ['PERJANJIAN KERJA SAMA'], 'mou' => ['NOTA KESEPAHAMAN'],
        // Names of the first entries in the other languages
        'regional regulation' => ['PERATURAN DAERAH'], '地方条例' => ['PERATURAN DAERAH'],
    ];

    /** Abbreviation => the words titles write out */
    private const KATA = [
        'apbd' => 'anggaran pendapatan dan belanja daerah', 'apbdes' => 'anggaran pendapatan dan belanja desa',
        'rpjmd' => 'rencana pembangunan jangka menengah', 'rpjpd' => 'rencana pembangunan jangka panjang',
        'rkpd' => 'rencana kerja pemerintah daerah', 'rtrw' => 'rencana tata ruang wilayah', 'rdtr' => 'rencana detail tata ruang',
        'opd' => 'perangkat daerah', 'skpd' => 'perangkat daerah', 'sotk' => 'susunan organisasi',
        'pns' => 'pegawai negeri sipil', 'asn' => 'aparatur sipil negara', 'tpp' => 'tambahan penghasilan',
        'thr' => 'tunjangan hari raya', 'bumd' => 'badan usaha milik daerah', 'bumdes' => 'badan usaha milik desa',
        'uptd' => 'unit pelaksana teknis', 'upt' => 'unit pelaksana teknis', 'blud' => 'badan layanan umum daerah',
        'rsud' => 'rumah sakit umum daerah', 'puskesmas' => 'pusat kesehatan masyarakat', 'bphtb' => 'bea perolehan hak atas tanah',
        'pbb' => 'pajak bumi dan bangunan', 'umkm' => 'usaha mikro', 'dprd' => 'dewan perwakilan rakyat daerah',
        'add' => 'alokasi dana desa', 'spbe' => 'sistem pemerintahan berbasis elektronik',
    ];

    /** Every title has some of these */
    private const KATA_UMUM = ['tentang', 'dan', 'atau', 'yang', 'di', 'ke', 'dari', 'pada', 'untuk', 'dengan', 'atas', 'nomor', 'no',
        'tahun', 'thn', 'kabupaten', 'kab', 'the', 'of', 'on', 'and', 'in', 'about', 'number', 'year'];

    private const NOMOR = '\d[\d.]*(?:\/\d+)*[a-z]?';
    private const TAHUN = '(?:19|20)\d\d';

    /**
     * @param string[] $jenisDipakai stored types that have documents
     * @param string[] $bidangDipakai fields of law that have documents
     * @return array{jenis: ?string, nomor: ?string, tahun: ?string, tahunPasti: bool, kata: array<int, array{teks: string[], bidang: ?string}>}
     *         jenis: how the stored type begins. kata: every entry must match, by any of its texts or its field of law.
     */
    public static function urai(string $teks, array $jenisDipakai = [], array $bidangDipakai = []): array
    {
        $hasil = ['jenis' => null, 'nomor' => null, 'tahun' => null, 'tahunPasti' => false, 'kata' => []];
        $sisa = self::rapikan($teks);

        $jenis = self::JENIS;
        foreach ($jenisDipakai as $nama) {
            foreach (Taksonomi::semuaNama($nama) as $sebutan) {
                $jenis += [self::rapikan($sebutan) => [$nama]];
            }
        }
        if (($cocok = self::cari(array_keys($jenis), $sisa)) !== null) {
            $hasil['jenis'] = $jenis[$cocok][0];
            if (isset($jenis[$cocok][1])) {
                $hasil['kata'][] = ['teks' => [$jenis[$cocok][1]], 'bidang' => null];
            }
            $sisa = self::buang($cocok, $sisa, ' # '); // the number may follow here
        }

        // "nomor 38 [tahun 2026]", "38/2026", or a number right after the type
        $tahun = '(?:\s+(?:tahun|thn|year))?\s+(' . self::TAHUN . ')';
        $awal = '#(?:\s+(?:kabupaten|kab))?(?:\s+bangka)?\s+';
        foreach ([
            '~(?<!\S)(?:nomor|no|number)\s+(' . self::NOMOR . ')(?!\S)(?:' . $tahun . '(?!\S))?~',
            '~(?<!\S)()(\d+[a-z]?)/(' . self::TAHUN . ')(?!\S)~',
            '~' . $awal . '(?!' . self::TAHUN . '(?!\S))(' . self::NOMOR . ')(?!\S)(?:' . $tahun . '(?!\S))?~',
            '~^\s*(' . self::NOMOR . ')' . $tahun . '\s*$~',
        ] as $pola) {
            if (preg_match($pola, $sisa, $m)) {
                $nilai = array_values(array_filter(array_slice($m, 1), 'strlen'));
                // "nomor 38/2026" holds the year as well
                if (preg_match('~^(\d+[a-z]?)/(' . self::TAHUN . ')$~', $nilai[0], $pecah)) {
                    $nilai = [$pecah[1], $pecah[2]];
                }
                $hasil['nomor'] = $nilai[0];
                $hasil['tahun'] = $nilai[1] ?? null;
                $sisa = self::ganti($m[0], $sisa);
                break;
            }
        }
        if ($hasil['tahun'] === null && preg_match('~(?<!\S)' . self::TAHUN . '(?!\S)~', $sisa, $m)) {
            $hasil['tahun'] = $m[0];
            $sisa = self::ganti($m[0], $sisa);
        }

        $bidang = [];
        foreach ($bidangDipakai as $nama) {
            foreach (Taksonomi::semuaNama($nama) as $sebutan) {
                $bidang += [self::rapikan($sebutan) => $nama];
            }
        }
        if (($cocok = self::cari(array_keys($bidang), $sisa)) !== null) {
            $hasil['kata'][] = ['teks' => [mb_strtolower($bidang[$cocok])], 'bidang' => $bidang[$cocok]];
            $sisa = self::buang($cocok, $sisa, ' ');
        }

        foreach (array_unique(preg_split('/[\s#]+/u', $sisa, -1, PREG_SPLIT_NO_EMPTY)) as $kata) {
            if (!in_array($kata, self::KATA_UMUM, true) && (mb_strlen($kata) > 1 || ctype_digit($kata) || preg_match('/\p{Han}/u', $kata))) {
                $hasil['kata'][] = ['teks' => array_values(array_filter([$kata, self::KATA[$kata] ?? null])), 'bidang' => null];
            }
        }
        // "perda apbd 2024" may be from 2023: its title holds the budget year
        $hasil['tahunPasti'] = $hasil['tahun'] !== null && ($hasil['nomor'] !== null || $hasil['kata'] === []);

        return $hasil;
    }

    /** Lower case, single spaces; dots and slashes stay only inside numbers such as 100.3.7/06 */
    private static function rapikan(string $teks): string
    {
        $teks = mb_strtolower($teks);
        $teks = preg_replace('/第\s*(\d+)\s*号/u', ' nomor $1 ', $teks);
        $teks = preg_replace('/(\d{4})\s*年/u', '$1 ', $teks);
        $teks = preg_replace('~(?<!\d)[./]|[./](?!\d)|[^\p{L}\p{N}\s./]~u', ' ', $teks);
        $teks = preg_replace('/(?<=\p{Han})(?=[a-z0-9])|(?<=[a-z0-9])(?=\p{Han})/u', ' ', $teks);

        return trim(preg_replace('/\s+/u', ' ', $teks));
    }

    /** The first of the phrases in the text, the longest one when several start there */
    private static function cari(array $frasa, string $teks): ?string
    {
        $frasa = array_filter(array_map('strval', $frasa), 'strlen');
        usort($frasa, static fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return $frasa && preg_match('~' . implode('|', array_map([self::class, 'pola'], $frasa)) . '~u', $teks, $m) ? $m[0] : null;
    }

    /** Whole words only, except in Chinese, which has no spaces */
    private static function pola(string $frasa): string
    {
        $pola = preg_quote($frasa, '~');

        return preg_match('/\p{Han}/u', $frasa) ? $pola : '(?<!\S)' . $pola . '(?!\S)';
    }

    private static function buang(string $frasa, string $teks, string $pengganti): string
    {
        return preg_replace('~' . self::pola($frasa) . '~u', $pengganti, $teks, 1);
    }

    private static function ganti(string $bagian, string $teks): string
    {
        return substr_replace($teks, ' ', strpos($teks, $bagian), strlen($bagian));
    }
}
