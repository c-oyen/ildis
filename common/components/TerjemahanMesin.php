<?php

namespace common\components;

use backend\models\FrontendConfig;
use Yii;
use yii\db\Query;

/**
 * Machine translations of portal data. `php yii terjemah/isi` fills table terjemahan_mesin from cron; pages only
 * read it, one query per page (muat). A text is found by the sha256 of its format and Indonesian wording, so an
 * edited text is simply looked up again and shows in Indonesian until the next run translates it.
 * The JDIHN feed and the search never use translations.
 */
class TerjemahanMesin
{
    public const TABEL = '{{%terjemahan_mesin}}';
    /** Portal language => LibreTranslate code. id -> zh has no model of its own: LibreTranslate pivots through English. */
    public const BAHASA = ['en' => 'en', 'zh-CN' => 'zh'];
    /** Longest text sent, in characters */
    public const MAKS = 60000;
    /** Profile pages written in the admin (Profil Instansi) */
    public const PROFIL = [FrontendConfig::SEJARAH, FrontendConfig::DASAR_HUKUM, FrontendConfig::PROFIL, FrontendConfig::TUGAS, FrontendConfig::VISI, FrontendConfig::MISI];

    /**
     * Legal terms the models get wrong on their own (LibreTranslate 1.10+ `glossary`; older versions ignore it).
     * Matched case-insensitively in the Indonesian text; a longer term wins over a shorter one.
     */
    public const GLOSARIUM = [
        'en' => [
            'Undang-Undang' => 'Law', 'Peraturan Pemerintah' => 'Government Regulation', 'Peraturan Presiden' => 'Presidential Regulation',
            'Peraturan Menteri' => 'Ministerial Regulation', 'Peraturan Daerah' => 'Regional Regulation', 'Rancangan Peraturan Daerah' => 'Draft Regional Regulation',
            'Peraturan Bupati' => 'Regent Regulation', 'Keputusan Bupati' => 'Regent Decree', 'Instruksi Bupati' => 'Regent Instruction',
            'Surat Edaran' => 'Circular', 'Bupati' => 'Regent', 'Wakil Bupati' => 'Vice Regent',
            'Dewan Perwakilan Rakyat Daerah' => 'Regional House of Representatives', 'Rapat Paripurna' => 'Plenary Meeting',
            'Pemerintah Daerah' => 'Regional Government', 'Kabupaten Bangka' => 'Bangka Regency', 'Bangka' => 'Bangka',
            'Kepulauan Bangka Belitung' => 'Bangka Belitung Islands', 'Pajak Daerah' => 'Regional Tax', 'Retribusi Daerah' => 'Regional Levy',
            'Anggaran Pendapatan dan Belanja Daerah' => 'Regional Budget', 'Lembaran Daerah' => 'Regional Gazette',
            'Mahkamah Agung' => 'Supreme Court', 'Mahkamah Konstitusi' => 'Constitutional Court', 'Naskah Akademik' => 'Academic Paper',
        ],
        'zh-CN' => [
            'Undang-Undang' => '法律', 'Peraturan Pemerintah' => '政府条例', 'Peraturan Presiden' => '总统条例',
            'Peraturan Menteri' => '部长条例', 'Peraturan Daerah' => '地方条例', 'Rancangan Peraturan Daerah' => '地方条例草案',
            'Peraturan Bupati' => '县长条例', 'Keputusan Bupati' => '县长决定', 'Instruksi Bupati' => '县长指示',
            'Surat Edaran' => '通告', 'Bupati' => '县长', 'Wakil Bupati' => '副县长',
            'Dewan Perwakilan Rakyat Daerah' => '地方人民代表会议', 'Rapat Paripurna' => '全体会议',
            'Pemerintah Daerah' => '地方政府', 'Kabupaten Bangka' => '邦加县', 'Bangka' => '邦加',
            'Kepulauan Bangka Belitung' => '邦加-勿里洞群岛', 'Pajak Daerah' => '地方税', 'Retribusi Daerah' => '地方规费',
            'Anggaran Pendapatan dan Belanja Daerah' => '地方收支预算', 'Lembaran Daerah' => '地方公报',
            'Mahkamah Agung' => '最高法院', 'Mahkamah Konstitusi' => '宪法法院', 'Naskah Akademik' => '学术文本',
        ],
    ];

    /** @var array<string, string|false> "language|hash" => translation, false when there is none */
    private static array $memo = [];

    /** Off while LIBRETRANSLATE_URL is empty: pages then show Indonesian only and read nothing */
    public static function aktif(): bool
    {
        return trim((string) getenv('LIBRETRANSLATE_URL')) !== '';
    }

    public static function kunci(string $teks, string $format = 'text'): string
    {
        return hash('sha256', $format . "\n" . $teks);
    }

    /** The visitor's language when machine translation serves it, else null */
    public static function bahasa(): ?string
    {
        return isset(self::BAHASA[Yii::$app->language]) ? Yii::$app->language : null;
    }

    /**
     * Loads the translations of many texts with one query (a list page calls it once before its rows).
     *
     * @param array<int, string|null> $teks
     */
    public static function muat(array $teks, string $format = 'text'): void
    {
        $bahasa = self::bahasa();
        if ($bahasa === null || !self::aktif()) {
            return;
        }
        $kunci = [];
        foreach ($teks as $isi) {
            if (is_string($isi) && trim($isi) !== '' && !array_key_exists($bahasa . '|' . ($k = self::kunci($isi, $format)), self::$memo)) {
                $kunci[$k] = false;
                self::$memo["$bahasa|$k"] = false;
            }
        }
        if ($kunci === []) {
            return;
        }
        try {
            $rows = (new Query())->select(['sumber_hash', 'teks'])->from(self::TABEL)
                ->where(['bahasa' => $bahasa, 'sumber_hash' => array_keys($kunci)])->all();
        } catch (\yii\db\Exception $e) {
            Yii::warning('[terjemah] tabel terjemahan belum ada: jalankan php yii migrate.', 'terjemah');

            return; // the page stays in Indonesian
        }
        foreach ($rows as $row) {
            self::$memo["$bahasa|{$row['sumber_hash']}"] = (string) $row['teks'];
        }
    }

    /** The translation of a text into the visitor's language; null when there is none (show the original) */
    public static function cari(?string $asli, string $format = 'text'): ?string
    {
        if ($asli === null || trim($asli) === '' || ($bahasa = self::bahasa()) === null || !self::aktif()) {
            return null;
        }
        self::muat([$asli], $format);
        $terjemahan = self::$memo[$bahasa . '|' . self::kunci($asli, $format)] ?? false;

        return $terjemahan === false || $terjemahan === '' ? null : $terjemahan;
    }

    /**
     * Machine-translated copies of a document's PDF (`php yii terjemah/berkas`), only while that PDF is still its first.
     *
     * @return array<string, string> portal language => file name in common/dokumen
     */
    public static function berkas(int $idDokumen, ?string $sumber): array
    {
        if ($sumber === null || !self::aktif()) {
            return [];
        }
        try {
            return (new Query())->select(['berkas', 'bahasa'])->from('{{%terjemahan_berkas}}')
                ->where(['id_dokumen' => $idDokumen, 'sumber' => $sumber])->andWhere(['<>', 'berkas', ''])
                ->indexBy('bahasa')->column();
        } catch (\yii\db\Exception) {
            return [];
        }
    }

    public static function lupakan(): void
    {
        self::$memo = [];
    }

    /** The text as sent: the models answer "_" to text in capitals (titles, types), so those go in sentence case */
    public static function siapkan(string $teks, string $format): string
    {
        $huruf = preg_replace('/[^\p{L}]+/u', '', $teks) ?? '';
        if ($format !== 'text' || mb_strlen($huruf) < 4 || mb_strlen(preg_replace('/\p{Lu}+/u', '', $huruf) ?? '') > mb_strlen($huruf) / 5) {
            return $teks;
        }
        $kecil = mb_strtolower($teks);

        return mb_strtoupper(mb_substr($kecil, 0, 1)) . mb_substr($kecil, 1);
    }

    /**
     * What the server may store: plain text without tags, or HTML through the same allowlist as the original.
     * '' when the answer is not a translation; it is stored as such, so the text is not sent again every hour.
     */
    public static function bersihkan(string $hasil, string $format): string
    {
        $teks = $format === 'html'
            ? trim(HtmlSanitizer::purify($hasil))
            : trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($hasil), ENT_QUOTES | ENT_HTML5)) ?? '');
        // Credits the models learnt from news sites, and the "Name" en->zh adds to short texts
        $teks = trim(preg_replace(['/\s*·\s*Global Voices\s*$/u', '/(?<=\p{Han})Name(?=<|$)/u'], '', $teks) ?? '');
        $polos = html_entity_decode(strip_tags($teks), ENT_QUOTES | ENT_HTML5);

        // shortcut: catches the garbage seen in testing ("_", "= = sync, corrected by elderman", "===="), not every hallucination
        return !preg_match('/\p{L}/u', $polos) || preg_match('/elderman|={4,}/iu', $polos) ? '' : $teks;
    }

    public static function simpan(string $asli, string $format, string $bahasa, string $hasil, string $mesin = LibreTranslate::MESIN): void
    {
        $teks = self::bersihkan($hasil, $format);
        $now = date('Y-m-d H:i:s');
        Yii::$app->db->createCommand()->upsert(self::TABEL, [
            'sumber_hash' => self::kunci($asli, $format),
            'bahasa' => $bahasa,
            'teks' => $teks,
            'mesin' => $mesin,
            'created_at' => $now,
        ], ['teks' => $teks, 'mesin' => $mesin, 'created_at' => $now])->execute();
    }

    /**
     * Every text the public pages show, most visible first, once each: titles, then type, field, subjects,
     * then profile pages and news bodies. Only published documents and news.
     *
     * @return array<int, array{0: string, 1: string}> [text, format]
     */
    public static function sumber(): array
    {
        $docs = (new Query())->select(['judul', 'jenis_peraturan', 'bidang_hukum'])->from('{{%document}}')
            ->where(['is_publish' => 1])->orderBy(['id' => SORT_DESC])->all();
        $news = (new Query())->select(['judul', 'isi'])->from('{{%berita}}')
            ->where(['or', ['status' => 1], ['status' => null]])->orderBy(['id' => SORT_DESC])->all();
        $subjects = (new Query())->select('s.subyek')->distinct()->from(['s' => '{{%data_subyek}}'])
            ->innerJoin(['d' => '{{%document}}'], 'd.id = s.id_dokumen')->where(['d.is_publish' => 1])->column();

        $daftar = array_merge(
            array_map(static fn ($t) => [$t, 'text'], array_column($docs, 'judul')),
            array_map(static fn ($t) => [$t, 'text'], array_column($news, 'judul')),
            array_map(static fn ($t) => [$t, 'text'], array_merge(array_column($docs, 'jenis_peraturan'), array_column($docs, 'bidang_hukum'), $subjects, array_column(Topik::daftar(), 'nama'))),
            array_map(static fn ($id) => [FrontendConfig::value($id), 'html'], self::PROFIL),
            array_map(static fn ($t) => [$t, 'html'], array_column($news, 'isi')),
        );

        $hasil = [];
        foreach ($daftar as [$teks, $format]) {
            $teks = (string) $teks;
            if (trim($teks) === '' || trim($teks) === '-' || mb_strlen($teks) > self::MAKS || ($format === 'html' && trim(strip_tags($teks)) === '')) {
                continue;
            }
            $hasil[self::kunci($teks, $format)] ??= [$teks, $format];
        }

        return array_values($hasil);
    }

    /**
     * The texts not yet translated into one language.
     *
     * @param array<int, array{0: string, 1: string}> $sumber
     * @return array<int, array{0: string, 1: string}>
     */
    public static function belum(array $sumber, string $bahasa): array
    {
        $ada = array_flip((new Query())->select('sumber_hash')->from(self::TABEL)->where(['bahasa' => $bahasa])->column());

        return array_values(array_filter($sumber, static fn ($item) => !isset($ada[self::kunci($item[0], $item[1])])));
    }

    /**
     * Requests of a few short texts of one format, or one long text alone, so no request runs into the timeout.
     *
     * @param array<int, array{0: string, 1: string}> $antre
     * @return array<int, array{0: string, 1: string[]}> [format, texts]
     */
    public static function kelompok(array $antre, int $maksTeks = 20, int $maksHuruf = 3000): array
    {
        $kelompok = [];
        $isi = ['text' => [], 'html' => []];
        $huruf = ['text' => 0, 'html' => 0];
        foreach ($antre as [$teks, $format]) {
            $panjang = mb_strlen($teks);
            if ($isi[$format] !== [] && (count($isi[$format]) >= $maksTeks || $huruf[$format] + $panjang > $maksHuruf)) {
                $kelompok[] = [$format, $isi[$format]];
                $isi[$format] = [];
                $huruf[$format] = 0;
            }
            $isi[$format][] = $teks;
            $huruf[$format] += $panjang;
        }
        foreach ($isi as $format => $sisa) {
            if ($sisa !== []) {
                $kelompok[] = [$format, $sisa];
            }
        }

        return $kelompok;
    }
}
