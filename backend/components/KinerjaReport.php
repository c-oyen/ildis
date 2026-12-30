<?php

namespace backend\components;

use backend\models\Diseminasi;
use backend\models\DokumenJdih;
use backend\models\DokumenTerkait;
use backend\models\FrontendConfig;
use common\components\DocumentGroup;
use common\components\JdihnFeed;
use common\components\LoginLink;
use common\models\DocumentType;
use common\models\MasukanPublik;
use Yii;
use yii\db\Expression;
use yii\helpers\ArrayHelper;

/**
 * The yearly JDIHN performance report (Pedoman Pelaporan dan Penilaian Kinerja Anggota JDIHN PHN-HN.03.05-61):
 * the inventories staff upload to e-report.jdihn.go.id as supporting data, and an estimate of the score.
 * Only published documents count: the guide scores what is on the JDIH website.
 */
class KinerjaReport
{
    /** lowest score => [predicate, meaning] */
    public const PREDIKAT = [86 => ['AA', 'Istimewa'], 76 => ['A', 'Sangat Baik'], 66 => ['BB', 'Baik'], 0 => ['B', 'Cukup Baik']];

    /** The regulations (PUU) a regional government or DPRD issues. Decrees are not PUU. */
    public const PUU_JENIS = [
        'PERATURAN DAERAH PROVINSI', 'PERATURAN DAERAH KABUPATEN', 'PERATURAN DAERAH KOTA',
        'PERATURAN GUBERNUR', 'PERATURAN BUPATI', 'PERATURAN WALIKOTA',
        'PERATURAN DPRD PROVINSI', 'PERATURAN DPRD KABUPATEN', 'PERATURAN DPRD KOTA',
    ];

    /**
     * "Dokumen hukum lain": key => [label, points, document types, rule].
     * Rule "inline": one for each PUU of the year, linked on the regulation. Rule "tahun": issued in the year.
     */
    public const LAIN = [
        'progsun' => ['Program penyusunan PUU (Propemperda/Propemperkada)', 4, ['PROGRAM PENYUSUNAN PUU'], 'tahun'],
        'rancangan' => ['Rancangan PUU', 4, ['RANCANGAN PERATURAN PERUNDANG-UNDANGAN'], 'inline'],
        'naskah' => ['Naskah akademik / keterangan / penjelasan / naskah urgensi', 4,
            ['NASKAH AKADEMIK', 'NASKAH AKADEMIK KEMENKUM', 'NASKAH URGENSI', 'NASKAH KETERANGAN', 'NASKAH PENJELASAN'], 'inline'],
        'ae' => ['Hasil pemantauan dan peninjauan / analisis dan evaluasi PUU', 4, ['HASIL ANALISIS DAN EVALUASI'], 'tahun'],
        'risalah' => ['Risalah pembahasan / notula harmonisasi', 2, ['RISALAH/NOTULA PEMBAHASAN PUU'], 'inline'],
        'kajian' => ['Kajian / hasil penelitian hukum', 2, ['PENELITIAN/KAJIAN HUKUM', 'PENGKAJIAN KONSTITUSI'], 'tahun'],
    ];

    /** Variable 4 items staff confirm: key => [label, points, what counts] */
    public const PENGEMBANGAN = [
        'onsite' => ['Layanan informasi hukum on-site', 3,
            'Layanan langsung oleh petugas, kios informasi elektronik, atau layanan dokumen elektronik dan non-elektronik.'],
        'terjemahan' => ['Layanan peraturan terjemahan', 2,
            'Terjemahan resmi PUU ke bahasa Inggris oleh Ditjen PP Kemenkum, disahkan dan diunggah pada tahun pelaporan.'],
        'evaluasi' => ['Evaluasi mandiri', 1,
            'Form evaluasi mandiri di e-Report diisi (gambaran pengelolaan, kendala, rencana tindak lanjut), atau laporannya diunggah.'],
    ];

    /** How ILDIS marks the English translation of a regulation (singkatan_jenis); it is not a PUU of its own */
    public const TERJEMAHAN = 'PERATURAN BERBAHASA INGGRIS';

    /** Inputs whose key is the PUU type: "ditetapkan.PERATURAN BUPATI" => number issued in the year */
    public const DITETAPKAN = 'ditetapkan.';

    public readonly int $tahun;
    /** @var array<string, string> */
    private array $isian;
    /** @var array[] published PUU of the year, feed rows plus "issues" */
    private array $puu = [];
    /** @var array<int, array<string, array[]>> PUU id => category => linked published documents */
    private array $links = [];
    /** @var array[] published "dokumen hukum lain" of the year */
    private array $lain = [];
    /** @var array[] dissemination dated in the year */
    private array $diseminasi = [];
    /** @var array<int, string> published English translations of the year: id => title */
    private array $terjemahan = [];
    private \yii\web\UrlManager $urls;

    /** @param array<string, string> $isian what staff entered, from LaporanKinerja::values() */
    public function __construct(int $tahun, array $isian = [])
    {
        $this->tahun = $tahun;
        $this->isian = $isian;
        $this->urls = JdihnFeed::publicUrls();

        $folder = Yii::getAlias('@common/dokumen/');
        $exists = static fn (string $file) => is_file($folder . $file);
        $query = JdihnFeed::query()
            ->andWhere(['d.tipe_dokumen' => DokumenJdih::TYPE_PERATURAN, 'd.jenis_peraturan' => self::PUU_JENIS])
            ->andWhere(['=', self::yearOf('d'), (string) $tahun])
            ->andWhere(['or', ['d.singkatan_jenis' => null], ['not', ['d.singkatan_jenis' => self::TERJEMAHAN]]])
            ->orderBy(['d.jenis_peraturan' => SORT_ASC, new Expression('CAST(d.nomor_peraturan AS UNSIGNED)'), 'd.id' => SORT_ASC]);
        foreach (JdihnFeed::rows($query) as $row) {
            $this->puu[(int) $row['idData']] = $row + KelengkapanReport::check($row, DokumenJdih::TYPE_PERATURAN, $exists);
        }

        $category = [];
        foreach (self::LAIN as $key => [, , $types]) {
            $category += array_fill_keys($types, $key);
        }

        $linked = DokumenTerkait::find()->alias('t')
            ->select(['t.id_dokumen', 'd.id', 'd.judul', 'd.jenis_peraturan', 'tahun' => self::yearOf('d')])
            ->innerJoin(DokumenJdih::tableName() . ' d', 'd.id = t.id_dokumen_terkait')
            ->where(['t.id_dokumen' => array_keys($this->puu) ?: [0], 'd.is_publish' => 1, 'd.jenis_peraturan' => array_keys($category)])
            ->orderBy(['d.id' => SORT_ASC])->asArray()->all();
        $byId = [];
        foreach ($linked as $doc) {
            $doc['kategori'] = $category[$doc['jenis_peraturan']];
            $this->links[(int) $doc['id_dokumen']][$doc['kategori']][] = $doc;
            $byId[(int) $doc['id']] = $doc;
        }

        $ofYear = DokumenJdih::find()->alias('d')
            ->select(['d.id', 'd.judul', 'd.jenis_peraturan', 'tahun' => self::yearOf('d')])
            ->where(['d.is_publish' => 1, 'd.jenis_peraturan' => array_keys($category)])
            ->andWhere(['=', self::yearOf('d'), (string) $tahun])
            ->asArray()->all();
        foreach ($ofYear as $doc) {
            $doc['kategori'] = $category[$doc['jenis_peraturan']];
            $byId[(int) $doc['id']] ??= $doc;
        }
        // In the order of the guide, then by title
        $order = array_flip(array_keys(self::LAIN));
        uasort($byId, static fn ($a, $b) => [$order[$a['kategori']], $a['judul']] <=> [$order[$b['kategori']], $b['judul']]);
        $this->lain = $byId;

        $this->terjemahan = DokumenJdih::find()->alias('d')->select(['d.judul', 'd.id'])
            ->where(['d.is_publish' => 1, 'd.singkatan_jenis' => self::TERJEMAHAN])
            ->andWhere(['=', self::yearOf('d'), (string) $tahun])
            ->orderBy(['d.id' => SORT_ASC])->indexBy('id')->column();

        $this->diseminasi = Diseminasi::find()->alias('s')
            ->select(['s.*', 'puu' => 'd.judul'])
            ->innerJoin(DokumenJdih::tableName() . ' d', 'd.id = s.id_dokumen')
            ->where(['between', 's.tanggal', "$tahun-01-01", "$tahun-12-31"])
            ->orderBy(['s.tanggal' => SORT_ASC, 's.id' => SORT_ASC])->asArray()->all();
    }

    /** The reporting year: December and the first half of the next year report on the year that ended. */
    public static function defaultYear(?int $now = null): int
    {
        $now ??= time();

        return (int) date('n', $now) <= 6 ? (int) date('Y', $now) - 1 : (int) date('Y', $now);
    }

    /** @return array{0: string, 1: string} e.g. ['AA', 'Istimewa'] */
    public static function predikat(float $nilai): array
    {
        foreach (self::PREDIKAT as $min => $predikat) {
            if ($nilai >= $min) {
                return $predikat;
            }
        }

        return end(self::PREDIKAT);
    }

    /** Points for the share of the year's PUU on the website (guide: 91-100% 15, 76-90% 10, 51-75% 7, up to 50% 5). */
    public static function puuPoints(float $percent): int
    {
        return match (true) {
            $percent >= 91 => 15,
            $percent >= 76 => 10,
            $percent >= 51 => 7,
            default => 5,
        };
    }

    /** A regulation counts in the year it was enacted; without that date, in its year */
    private static function yearOf(string $alias): Expression
    {
        return new Expression("COALESCE(YEAR($alias.tanggal_penetapan), $alias.tahun_terbit)");
    }

    public function detailUrl(int $id): string
    {
        return $this->urls->createAbsoluteUrl(['dokumen/view', 'id' => $id]);
    }

    public function isian(string $key): string
    {
        return $this->isian[$key] ?? '';
    }

    /** @return array<string, array{diunggah: int, ditetapkan: ?int}> per PUU type that has an upload or a number */
    public function puuPerJenis(): array
    {
        $counts = array_count_values(array_column($this->puu, 'jenis'));
        $out = [];
        foreach (self::PUU_JENIS as $jenis) {
            $entered = $this->isian(self::DITETAPKAN . $jenis);
            if (isset($counts[$jenis]) || $entered !== '') {
                $out[$jenis] = ['diunggah' => $counts[$jenis] ?? 0, 'ditetapkan' => $entered === '' ? null : (int) $entered];
            }
        }

        return $out;
    }

    /**
     * Every item of the four variables with its points, or null where the app cannot know them yet.
     *
     * @return array{variabel: array[], total: float, lengkap: bool, predikat: array}
     */
    public function skor(): array
    {
        $count = count($this->puu);
        $ratio = static fn (int $part) => $count === 0 ? null : $part / $count;
        $points = static fn (int $max, ?float $share) => $share === null ? null : round($max * $share, 1);

        // Variable 1, Id 1: PUU of the year
        $perJenis = $this->puuPerJenis();
        $issued = array_sum(array_column($perJenis, 'ditetapkan'));
        $missing = array_keys(array_filter($perJenis, static fn ($p) => $p['ditetapkan'] === null));
        if ($missing !== []) {
            $puu = [null, 'Isi jumlah PUU yang ditetapkan pada tahun ' . $this->tahun . ' (' . implode(', ', $missing) . ').'];
        } elseif ($issued === 0) {
            $puu = [null, 'Tidak ada PUU yang ditetapkan: lampirkan surat pernyataan sesuai template.'];
        } else {
            $percent = min(100, $count / $issued * 100);
            $puu = [self::puuPoints($percent), sprintf('%d dari %d PUU diunggah (%s%%).', $count, $issued, Yii::$app->formatter->asDecimal($percent, 1))
                . ($count > $issued ? ' Jumlah diunggah melebihi jumlah ditetapkan: periksa angkanya.' : '')];
        }
        $v1 = [['PUU/peraturan yang ditetapkan pada tahun pelaporan', 15, $puu[0], $puu[1], false]];

        foreach (self::LAIN as $key => [$label, $max, , $rule]) {
            if ($rule === 'tahun') {
                $found = count(array_filter($this->lain, fn ($d) => $d['kategori'] === $key && (int) $d['tahun'] === $this->tahun));
                $v1[] = [$label, $max, $found > 0 ? $max : 0, $found > 0 ? "$found dokumen tahun {$this->tahun}." : "Belum ada dokumen tahun {$this->tahun} yang terbit.", false];
            } else {
                $with = count(array_filter(array_keys($this->puu), fn ($id) => !empty($this->links[$id][$key])));
                $v1[] = [$label, $max, $points($max, $ratio($with)), "$with dari $count PUU sudah ditautkan.", $with < $count];
            }
        }

        $complete = count(array_filter($this->puu, static fn ($row) => $row['issues'] === []));
        $v1[] = ['Metadata dan abstrak PUU sesuai standar', 15, $points(15, $ratio($complete)),
            "$complete dari $count PUU lengkap (abstrak, subjek, bidang hukum, tanggal, berkas).", $complete < $count];

        $spread = array_flip(array_column($this->diseminasi, 'id_dokumen'));
        $disseminated = count(array_intersect_key($this->puu, $spread));
        $v1[] = ['Diseminasi produk hukum', 8, $points(8, $ratio($disseminated)),
            "$disseminated dari $count PUU punya diseminasi tahun {$this->tahun} (" . count($this->diseminasi) . ' konten).', $disseminated < $count];

        // Variable 2: the website
        $menu = $this->menuPublikasi();
        $present = count(array_filter(array_column($menu, 'ada')));
        $v2 = [
            ['Menu publikasi dokumen pembentukan PUU', 10, $points(10, $present / count($menu)), "$present dari " . count($menu) . ' menu berisi dokumen.', $present < count($menu)],
            ['Tampilan detail dokumen hukum', 7, $count > 0 || $this->lain ? 7 : null, 'Halaman detail menampilkan metadata, status, keterkaitan, dan berkas.', false],
            ['Statistik PUU dan pengunjung', 5, 5, 'Halaman Statistik: koleksi, PUU per jenis, per status keberlakuan, dan pengunjung.', false],
            ['Aplikasi JDIH berbasis mobile', 3, 3, 'Situs JDIH responsif di ponsel.', false],
            ['Fitur pencarian lanjutan', 2, 2, 'Pencarian dengan filter jenis, nomor, tahun, status, dan subjek.', false],
        ];

        // Variable 3: the JDIHN feed
        $feed = JdihnFeed::status();
        // The cron job renews the feed every hour; two days without it means JDIHN reads old data
        $fresh = $feed['generatedAt'] !== null && $feed['generatedAt'] >= time() - 172800 && $feed['exported'] > 0;
        $v3 = [['Integrasi koleksi dan metadata ke jdihn.go.id', 5, $fresh ? 5 : 0, $feed['generatedAt'] === null ? 'Feed JDIHN belum dibuat.'
            : $feed['exported'] . ' dokumen di feed, diperbarui ' . Yii::$app->formatter->asRelativeTime($feed['generatedAt']) . '.'
            . ($fresh ? '' : ' Feed tidak diperbarui otomatis: periksa cron.'), false]];

        // Variable 4: development
        $v4 = [];
        foreach (self::PENGEMBANGAN as $key => [$label, $max]) {
            $v4[$key] = [$label, $max, $this->isian("v4.$key") === '1' ? $max : 0, $this->isian("v4.$key.catatan") ?: 'Belum dikonfirmasi.', false];
        }
        if ($this->terjemahan !== []) {
            $v4['terjemahan'][2] = $v4['terjemahan'][1];
            $v4['terjemahan'][3] = count($this->terjemahan) . " terjemahan bahasa Inggris tahun {$this->tahun} terpublikasi (pastikan terjemahan resmi Ditjen PP Kemenkum).";
        }
        $https = str_starts_with(JdihnFeed::domain(), 'https://');
        $v4 = array_slice($v4, 0, 2) + [
            'aplikasi' => ['Pengembangan aplikasi pendukung pemanfaatan JDIH', 2, $https ? 2 : 0, implode(', ', array_filter([
                $https ? 'HTTPS' : null,
                LoginLink::enabled() ? 'verifikasi e-mail saat masuk admin (MFA)' : null,
                $this->isian('v4.itsa') === '1' ? 'ITSA' : null,
                'partisipasi publik atas rancangan',
            ])) . '.', false],
            'disabilitas' => ['Layanan informasi hukum bagi penyandang disabilitas', 2, 2,
                'Menu aksesibilitas (teks besar, kontras, garis bawah tautan), bacakan halaman (suara), dukungan pembaca layar, dan unduhan berkas Braille (.brf & PDF Braille).', false],
        ] + array_slice($v4, 2);

        $variabel = [
            'V1' => ['Pengelolaan dokumen dan informasi hukum yang lengkap dan akurat', 58, $v1],
            'V2' => ['Aksesibilitas terhadap dokumen dan informasi hukum', 27, $v2],
            'V3' => ['Integrasi dan sinkronisasi dokumen dan informasi hukum', 5, $v3],
            'V4' => ['Pengembangan JDIH', 10, array_values($v4)],
        ];
        $values = array_merge(...array_map(static fn ($v) => array_column($v[2], 2), array_values($variabel)));
        $total = round(array_sum($values), 1);

        return [
            'variabel' => $variabel,
            'total' => $total,
            'lengkap' => !in_array(null, $values, true),
            'predikat' => self::predikat($total),
        ];
    }

    /** @return array[] the publication menu the guide lists: label, public URL, whether it holds documents */
    public function menuPublikasi(): array
    {
        $inGroup = ArrayHelper::map(DocumentType::findByGroup(DocumentGroup::LEGISLATION_FORMATION), 'name', 'slug');
        $published = DokumenJdih::find()->select(['jenis_peraturan'])->distinct()
            ->where(['is_publish' => 1, 'jenis_peraturan' => array_keys($inGroup)])->column();
        $menu = [];
        foreach (self::LAIN as [$label, , $types]) {
            $shown = array_values(array_intersect($types, $published));
            $menu[] = [
                'label' => $label,
                'url' => $shown ? $this->urls->createAbsoluteUrl(['dokumen/legislation-formation', 'slug' => $inGroup[$shown[0]]]) : null,
                'ada' => $shown !== [],
            ];
        }
        $drafts = DokumenJdih::find()->where(['is_publish' => 1, 'jenis_peraturan' => MasukanPublik::JENIS])->exists();
        $menu[] = ['label' => 'Partisipasi publik', 'url' => $this->urls->createAbsoluteUrl(['dokumen/partisipasi']), 'ada' => $drafts];

        return $menu;
    }

    /**
     * The PUU inventory in the columns of the guide's template.
     *
     * @return array[] id, judul, jenis, detail, abstrak, diseminasi[], risalah[], rancangan[], naskah[], keterangan
     */
    public function inventarisPuu(): array
    {
        $spread = [];
        foreach ($this->diseminasi as $item) {
            $spread[(int) $item['id_dokumen']][] = $item['url'];
        }
        $rows = [];
        foreach ($this->puu as $id => $row) {
            $linked = fn (string $key) => array_map(fn ($d) => $this->detailUrl((int) $d['id']), $this->links[$id][$key] ?? []);
            $rows[] = [
                'id' => $id,
                'judul' => $row['judul'],
                'jenis' => $row['jenis'],
                'detail' => $row['urlDetailPeraturan'],
                'abstrak' => $row['urlAbstrak'],
                'diseminasi' => $spread[$id] ?? [],
                'risalah' => $linked('risalah'),
                'rancangan' => $linked('rancangan'),
                'naskah' => $linked('naskah'),
                'keterangan' => implode(', ', array_map(static fn ($i) => KelengkapanReport::ISSUES[$i], $row['issues'])),
            ];
        }

        return $rows;
    }

    /** @return array[] kategori, jenis, judul, detail, puu[] (titles of the PUU it is linked to) */
    public function inventarisLain(): array
    {
        $puuOf = [];
        foreach ($this->links as $puuId => $categories) {
            foreach (array_merge(...array_values($categories)) as $doc) {
                $puuOf[(int) $doc['id']][] = $this->puu[$puuId]['judul'];
            }
        }
        $rows = [];
        foreach ($this->lain as $id => $doc) {
            $rows[] = [
                'kategori' => self::LAIN[$doc['kategori']][0],
                'jenis' => $doc['jenis_peraturan'],
                'judul' => $doc['judul'],
                'tahun' => $doc['tahun'],
                'detail' => $this->detailUrl($id),
                'puu' => $puuOf[$id] ?? [],
            ];
        }

        return $rows;
    }

    /** @return array[] judul, jenis, detail, abstrak, kurang (missing items) */
    public function inventarisMetadata(): array
    {
        return array_values(array_map(static fn ($row) => [
            'judul' => $row['judul'],
            'jenis' => $row['jenis'],
            'detail' => $row['urlDetailPeraturan'],
            'abstrak' => $row['urlAbstrak'],
            'kurang' => array_map(static fn ($i) => KelengkapanReport::ISSUES[$i], $row['issues']),
        ], $this->puu));
    }

    /** @return array[] tanggal, bentuk, judul, url, puu */
    public function inventarisDiseminasi(): array
    {
        return $this->diseminasi;
    }

    /** @return array<string, array<string, string>> group => label => public URL, for the screenshots of variables 2 to 4 */
    public function tautan(): array
    {
        $url = fn (array $route) => $this->urls->createAbsoluteUrl($route);
        $sample = array_key_first($this->puu);
        $menu = [];
        foreach ($this->menuPublikasi() as $item) {
            if ($item['url']) {
                $menu['Menu ' . $item['label']] = $item['url'];
            }
        }

        return [
            'Variabel 2: aksesibilitas' => $menu + array_filter([
                'Contoh detail peraturan' => $sample ? $this->detailUrl($sample) : null,
                'Pencarian lanjutan' => $url(['dokumen/index']),
                'Statistik' => $url(['statistik/index']),
                'Beranda (tampilan ponsel)' => JdihnFeed::domain() . '/',
            ]),
            'Variabel 3: integrasi' => [
                'Feed integrasi JDIHN (document.json)' => JdihnFeed::domain() . '/feed/document.json',
                'Laman anggota di jdihn.go.id' => 'https://jdihn.go.id',
            ],
            'Variabel 4: pengembangan' => array_combine(
                array_map(static fn ($judul) => "Terjemahan: $judul", array_values($this->terjemahan)),
                array_map(fn ($id) => $this->detailUrl((int) $id), array_keys($this->terjemahan))
            ) + [
                'Partisipasi publik (layanan pembentukan PUU)' => $url(['dokumen/partisipasi']),
                'Survei kepuasan masyarakat' => $url(['site/survey']),
                'Menu aksesibilitas dan bacakan halaman' => JdihnFeed::domain() . '/',
            ],
        ];
    }

    /** @return array{nama: string, unit: string, alamat: string, logo: ?string} the letterhead of the PDFs */
    public static function kop(): array
    {
        $logo = FrontendConfig::value(FrontendConfig::LOGO);
        $path = $logo ? Yii::getAlias('@common/dokumen/') . $logo : null;

        return [
            'nama' => FrontendConfig::text(FrontendConfig::NAMA),
            'unit' => FrontendConfig::text(FrontendConfig::UNIT),
            'alamat' => FrontendConfig::text(FrontendConfig::ALAMAT),
            'logo' => $path && is_file($path) && preg_match('/\.(png|jpe?g)$/i', $path) ? $path : null,
        ];
    }
}
