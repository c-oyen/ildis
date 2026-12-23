<?php

namespace backend\components;

use backend\models\BidangHukum;
use backend\models\DokumenJdih;
use backend\models\DokumenTerkait;
use Yii;
use yii\db\Expression;

/**
 * Helps staff complete the data the JDIHN performance report scores, in bulk: a suggested bidang hukum for each
 * regulation, and suggested formation documents (draft, academic paper, minutes) matched by title.
 * Suggestions only: nothing is saved until staff confirm.
 */
class AsistenKinerja
{
    /**
     * bidang hukum => words in a regional regulation's title that point to it; the first rule that matches wins,
     * so the specific fields come before the general ones. Names must exist in the table bidang_hukum.
     */
    public const BIDANG = [
        'Hukum Kesehatan' => ['kesehatan', 'rumah sakit', 'rsud', 'puskesmas', 'stunting', 'gizi', 'obat', 'labkes', 'calon pengantin'],
        'Hukum Perburuhan' => ['ketenagakerjaan', 'tenaga kerja', 'pekerja', 'buruh', 'upah'],
        'Hukum Investasi' => ['investasi', 'penanaman modal', 'kemudahan berusaha'],
        'Hukum Bisnis' => ['badan usaha milik daerah', 'bumd', 'perusahaan daerah', 'perseroan', 'penyertaan modal', 'koperasi', 'umkm'],
        'Hukum Lingkungan' => ['lingkungan hidup', 'sampah', 'limbah', 'pencemaran', 'hutan', 'konservasi', 'iklim', 'banjir'],
        'Hukum Agraria' => ['tanah', 'pertanahan', 'lahan', 'tata ruang', 'rencana detail', 'agraria', 'pertanian pangan'],
        'Hukum Laut' => ['kelautan', 'perikanan', 'pesisir', 'pulau-pulau kecil', 'nelayan', 'pelabuhan'],
        'Hak Asasi Manusia' => ['disabilitas', 'perlindungan anak', 'perempuan', 'gender', 'hak asasi', 'kekerasan'],
        'Hukum Agama' => ['zakat', 'keagamaan', 'tempat ibadah', 'masjid', 'baca tulis al'],
        'Hukum Pidana' => ['pidana', 'narkotika', 'minuman beralkohol'],
        'Hukum Tata Negara' => ['pemerintahan desa', 'desa', 'dprd', 'kepala daerah', 'pemilihan', 'batas', 'wilayah', 'kecamatan',
            'rencana pembangunan', 'rpjmd', 'rpjpd', 'rkpd', 'pembentukan produk hukum', 'perangkat daerah'],
        'Hukum Administrasi Negara' => ['anggaran', 'apbd', 'keuangan', 'pajak', 'retribusi', 'bphtb', 'pdrd', 'barang milik daerah',
            'aset', 'tunjangan', 'penghasilan', 'tpp', 'aparatur', 'pegawai', 'asn', 'kepegawaian', 'organisasi', 'tata kerja',
            'struktur', 'pelayanan', 'perizinan', 'kinerja', 'standar', 'tata cara', 'pedoman', 'talenta', 'hibah', 'bantuan sosial'],
    ];

    /** Field for a regulation no rule matches: regional regulations are mostly administrative law */
    public const BIDANG_BAWAAN = 'Hukum Administrasi Negara';

    /** A formation document is ticked in advance from this score on (0..1, word overlap of the "tentang" parts) */
    public const YAKIN = 0.8;
    /** and shown as a suggestion from this score on */
    public const MUNGKIN = 0.45;
    /** a ticked suggestion beats the next one of its kind by at least this much */
    public const SELISIH = 0.1;

    private const KATA_UMUM = ['tentang', 'dan', 'atas', 'yang', 'di', 'ke', 'dari', 'pada', 'untuk', 'dengan', 'kabupaten', 'bangka',
        'tahun', 'nomor', 'no', 'peraturan', 'daerah', 'bupati', 'rancangan', 'naskah', 'akademik', 'penjelasan', 'risalah', 'notula',
        'pembahasan', 'urgensi', 'keterangan', 'perubahan', 'kedua', 'ketiga', 'pertama', 'serta', 'atau', 'dalam'];

    /** @return array{0: string, 1: string}|null [bidang, the word that matched], null when bidang_hukum lacks the field */
    public static function saranBidang(string $judul): ?array
    {
        $text = mb_strtolower(self::tentangTeks($judul));
        $names = self::namaBidang();
        foreach (self::BIDANG as $bidang => $words) {
            foreach ($words as $word) {
                if (isset($names[$bidang]) && preg_match('/\b' . preg_quote($word, '/') . '\b/u', $text)) {
                    return [$bidang, $word];
                }
            }
        }

        return isset($names[self::BIDANG_BAWAAN]) ? [self::BIDANG_BAWAAN, ''] : null;
    }

    /** @return array<string, string> the legal fields staff may choose, name => name */
    public static function namaBidang(): array
    {
        $names = BidangHukum::find()->select('name')->distinct()->orderBy('name')->column();

        return array_combine($names, $names);
    }

    /**
     * Published PUU of the year without a bidang hukum, with a suggestion each.
     *
     * @return array[] id, judul, jenis, saran, alasan
     */
    public static function tanpaBidang(int $tahun): array
    {
        $rows = DokumenJdih::find()->alias('d')->select(['d.id', 'd.judul', 'd.jenis_peraturan'])
            ->where(['d.is_publish' => 1, 'd.tipe_dokumen' => DokumenJdih::TYPE_PERATURAN])
            ->andWhere(['or', ['d.bidang_hukum' => null], ['d.bidang_hukum' => '']])
            ->andWhere(['=', self::tahun('d'), (string) $tahun])
            ->orderBy(['d.jenis_peraturan' => SORT_ASC, new Expression('CAST(d.nomor_peraturan AS UNSIGNED)'), 'd.id' => SORT_ASC])
            ->asArray()->all();

        return array_map(static function (array $row) {
            [$saran, $alasan] = self::saranBidang((string) $row['judul']) ?? [null, ''];

            return ['id' => (int) $row['id'], 'judul' => $row['judul'], 'jenis' => $row['jenis_peraturan'], 'saran' => $saran, 'alasan' => $alasan];
        }, $rows);
    }

    /**
     * Saves the chosen fields. Only names from bidang_hukum and only regulations are accepted; empty choices are skipped.
     *
     * @param array<int|string, string> $pilihan document id => bidang hukum
     * @return int documents saved
     */
    public static function simpanBidang(array $pilihan): int
    {
        $names = self::namaBidang();
        $saved = 0;
        foreach ($pilihan as $id => $bidang) {
            $bidang = (string) $bidang;
            if (!isset($names[$bidang]) || !ctype_digit((string) $id)) {
                continue;
            }
            // updated_at changes, so JDIHN fetches the document again with its new field
            $saved += DokumenJdih::updateAll(
                ['bidang_hukum' => $bidang, 'updated_at' => new Expression('NOW()')],
                ['id' => (int) $id, 'tipe_dokumen' => DokumenJdih::TYPE_PERATURAN]
            );
        }

        return $saved;
    }

    /**
     * For each published PUU of the year: formation documents whose subject matches its own, best first,
     * leaving out those already linked to it.
     *
     * @return array[] id, judul, jenis, saran[] (id, judul, jenis, kategori, skor, yakin)
     */
    public static function saranTautan(int $tahun): array
    {
        $puu = DokumenJdih::find()->alias('d')->select(['d.id', 'd.judul', 'd.jenis_peraturan'])
            ->where(['d.is_publish' => 1, 'd.tipe_dokumen' => DokumenJdih::TYPE_PERATURAN, 'd.jenis_peraturan' => KinerjaReport::PUU_JENIS])
            ->andWhere(['or', ['d.singkatan_jenis' => null], ['not', ['d.singkatan_jenis' => KinerjaReport::TERJEMAHAN]]])
            ->andWhere(['=', self::tahun('d'), (string) $tahun])
            ->orderBy(['d.jenis_peraturan' => SORT_ASC, new Expression('CAST(d.nomor_peraturan AS UNSIGNED)'), 'd.id' => SORT_ASC])
            ->asArray()->all();
        if ($puu === []) {
            return [];
        }
        $pool = DokumenJdih::find()->select(['id', 'judul', 'jenis_peraturan'])
            ->where(['is_publish' => 1, 'tipe_dokumen' => DokumenJdih::TYPE_MONOGRAFI, 'jenis_peraturan' => PembentukanActions::pembentukanJenis()])
            ->asArray()->all();
        $linked = [];
        foreach (DokumenTerkait::find()->select(['id_dokumen', 'id_dokumen_terkait'])->where(['id_dokumen' => array_column($puu, 'id')])->asArray()->all() as $link) {
            $linked[$link['id_dokumen'] . ':' . $link['id_dokumen_terkait']] = true;
        }
        $words = [];
        foreach ($pool as $doc) {
            $words[$doc['id']] = self::kata((string) $doc['judul']);
        }
        $own = [];
        foreach ($puu as $row) {
            $own[$row['id']] = self::kata((string) $row['judul']);
        }
        $bobot = self::bobot(array_merge(array_values($words), array_values($own)));
        $kategori = [];
        foreach (KinerjaReport::LAIN as $key => [, , $types]) {
            $kategori += array_fill_keys($types, $key);
        }

        $out = [];
        foreach ($puu as $row) {
            $saran = [];
            foreach ($pool as $doc) {
                if (isset($linked[$row['id'] . ':' . $doc['id']]) || !self::jenisCocok((string) $row['jenis_peraturan'], (string) $doc['judul'])) {
                    continue;
                }
                $skor = self::kemiripan($own[$row['id']], $words[$doc['id']], $bobot);
                if ($skor >= self::MUNGKIN) {
                    $saran[] = ['id' => (int) $doc['id'], 'judul' => $doc['judul'], 'jenis' => $doc['jenis_peraturan'],
                        'kategori' => $kategori[$doc['jenis_peraturan']] ?? '', 'skor' => $skor, 'yakin' => false];
                }
            }
            usort($saran, static fn ($a, $b) => $b['skor'] <=> $a['skor']);
            // Tick at most one per kind, and only one that clearly beats the next of its kind
            $seen = [];
            foreach ($saran as $i => $s) {
                if (isset($seen[$s['kategori']])) {
                    continue;
                }
                $next = current(array_filter(array_slice($saran, $i + 1), static fn ($o) => $o['kategori'] === $s['kategori']));
                $saran[$i]['yakin'] = $s['skor'] >= self::YAKIN && ($next === false || $s['skor'] - $next['skor'] >= self::SELISIH);
                $seen[$s['kategori']] = true;
            }
            $out[] = ['id' => (int) $row['id'], 'judul' => $row['judul'], 'jenis' => $row['jenis_peraturan'], 'saran' => array_slice($saran, 0, 6)];
        }

        return $out;
    }

    /**
     * Links the chosen pairs. Only a regulation and a published formation document are linked; pairs already there are skipped.
     *
     * @param string[] $pasangan "puuId:docId"
     * @return int links made
     */
    public static function tautkan(array $pasangan): int
    {
        $made = 0;
        foreach (array_unique($pasangan) as $pair) {
            if (!preg_match('/^(\d+):(\d+)$/', (string) $pair, $m)) {
                continue;
            }
            [, $puu, $doc] = $m;
            $valid = DokumenJdih::find()->where(['id' => (int) $puu, 'tipe_dokumen' => DokumenJdih::TYPE_PERATURAN])->exists()
                && DokumenJdih::find()->where(['id' => (int) $doc, 'tipe_dokumen' => DokumenJdih::TYPE_MONOGRAFI, 'is_publish' => 1, 'jenis_peraturan' => PembentukanActions::pembentukanJenis()])->exists();
            if (!$valid || DokumenTerkait::find()->where(['id_dokumen' => (int) $puu, 'id_dokumen_terkait' => (int) $doc])->exists()) {
                continue;
            }
            (new DokumenTerkait(['id_dokumen' => (int) $puu, 'id_dokumen_terkait' => (int) $doc]))->save(false);
            $made++;
        }

        return $made;
    }

    /**
     * Weighted Dice coefficient: 1 = the same subject, 0 = nothing in common. With weights, words found in many titles
     * ("batas", "desa") count less than the ones that tell titles apart ("merawang").
     *
     * @param array<string, float> $bobot word => weight; missing words weigh 1
     */
    public static function kemiripan(array $a, array $b, array $bobot = []): float
    {
        $sum = static fn (array $words) => array_sum(array_map(static fn ($w) => $bobot[$w] ?? 1.0, array_keys($words)));
        $total = $sum($a) + $sum($b);

        return $total > 0 ? round(2 * $sum(array_intersect_key($a, $b)) / $total, 2) : 0.0;
    }

    /**
     * Inverse document frequency of each word over a set of titles.
     *
     * @param array<int, array<string, true>> $titles
     * @return array<string, float>
     */
    public static function bobot(array $titles): array
    {
        $df = [];
        foreach ($titles as $words) {
            foreach ($words as $word => $_) {
                $df[$word] = ($df[$word] ?? 0) + 1;
            }
        }
        $n = max(1, count($titles));

        return array_map(static fn ($count) => log(1 + $n / $count), $df);
    }

    /** @return array<string, true> the meaningful words of the part after "tentang" (numbers stay: years and numbers tell amendments apart) */
    public static function kata(string $judul): array
    {
        $text = mb_strtolower(self::tentangTeks($judul));
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);
        $words = array_diff(preg_split('/\s+/', trim($text)) ?: [], self::KATA_UMUM, ['']);

        return array_fill_keys($words, true);
    }

    /** "Naskah Akademik Rancangan Perda tentang X" and "Perda Nomor 1 Tahun 2026 tentang X" both give "X" */
    private static function tentangTeks(string $judul): string
    {
        $pos = mb_stripos($judul, ' tentang ');

        return $pos === false ? $judul : mb_substr($judul, $pos + 9);
    }

    /** A draft of a Peraturan Bupati is no draft of a Peraturan Daerah; a title that names neither fits both */
    private static function jenisCocok(string $jenis, string $judul): bool
    {
        $title = mb_strtolower(mb_substr($judul, 0, (int) (mb_stripos($judul, ' tentang ') ?: mb_strlen($judul))));
        $names = [
            'bupati' => '/peraturan bupati|perbup|raperbup/u',
            'dprd' => '/peraturan dprd/u',
            'daerah' => '/peraturan daerah|perda|raperda/u',
        ];
        $kind = str_contains($jenis, 'BUPATI') || str_contains($jenis, 'WALIKOTA') || str_contains($jenis, 'GUBERNUR') ? 'bupati'
            : (str_contains($jenis, 'DPRD') ? 'dprd' : 'daerah');
        $named = array_keys(array_filter($names, static fn ($pattern) => preg_match($pattern, $title) === 1));

        return $named === [] || in_array($kind, $named, true);
    }

    private static function tahun(string $alias): Expression
    {
        return new Expression("COALESCE(YEAR($alias.tanggal_penetapan), $alias.tahun_terbit)");
    }
}
