<?php

namespace common\components;

use Yii;
use yii\db\Exception;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\Html;

/**
 * Search inside the text of regulations, page by page (table teks_dokumen, an InnoDB FULLTEXT index).
 *
 * The console (php yii teks/isi, cron) reads the PDFs with PdfTeks: poppler, or OCR for scans. Pages of the site only
 * query the table: temukan() gives the documents, best first, and cuplikan() the passages of those on screen.
 * The text is machine-read; the PDF stays the authoritative version, and every page that shows a passage must say so.
 */
class TeksDokumen
{
    /**
     * What is indexed and searchable (d = document). Published regulations only. Decisions (KEPUTUSAN BUPATI, KEPUTUSAN
     * DPRD, ...) are left out: they are mostly about named people (appointments, sanctions, grants), and a full-text
     * index would turn the portal into a search engine for names. Checked again by every search, so a document that
     * is unpublished or gets another type disappears at once, before the next cron run removes its text.
     */
    private const CAKUPAN = ['and', ['d.is_publish' => 1, 'd.tipe_dokumen' => 1], ['not like', 'd.jenis_peraturan', 'KEPUTUSAN%', false]];

    /** innodb_ft_min_token_size: shorter words are not in the index */
    private const MIN_KATA = 3;
    private const MAKS_KUERI = 200;
    private const MAKS_ISTILAH = 8;
    /** Seconds the database may spend on one search */
    private const MAKS_DETIK = 3;
    /** Days until a file that could not be read is tried again */
    private const COBA_LAGI = 7;
    private const PANJANG_CUPLIKAN = 240;

    /** On nearly every page, or in the stopword list of InnoDB: requiring them finds nothing, or costs time for nothing */
    private const KATA_UMUM = ['dan', 'atau', 'yang', 'dari', 'pada', 'untuk', 'dengan', 'dalam', 'tentang',
        'about', 'are', 'com', 'for', 'from', 'how', 'that', 'the', 'this', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'und', 'www'];

    /**
     * Published regulations with a page that holds every word and phrase of the query, the best match first.
     *
     * @return array<int, array{id: int, halaman: int, berkas: string, skor: float}> document id => its best page: id of
     *         the row (for cuplikan()), page number in the PDF, name of the PDF in @common/dokumen
     */
    public static function temukan(string $kueri): array
    {
        $boolean = self::boolean(self::istilah($kueri));
        if ($boolean === '') {
            return [];
        }
        $cocok = 'MATCH(t.teks) AGAINST(:kueri IN BOOLEAN MODE)';
        $command = self::lampiran()
            ->select(['t.id', 't.id_dokumen', 't.halaman', 'berkas' => 'l.dokumen_lampiran', 'skor' => new Expression($cocok)])
            // The name in the fingerprint: text of a file that was replaced since the last cron run does not count
            ->innerJoin(['t' => '{{%teks_dokumen}}'], 't.id_lampiran = l.id AND t.id_dokumen = d.id AND LEFT(t.sidik, 40) = SHA1(l.dokumen_lampiran)')
            ->andWhere(new Expression($cocok, [':kueri' => $boolean]))
            ->orderBy(['skor' => SORT_DESC, 't.id' => SORT_ASC])
            ->createCommand();
        try {
            $rows = Yii::$app->db->createCommand('SET STATEMENT max_statement_time=' . self::MAKS_DETIK . ' FOR ' . $command->getSql(), $command->params)->queryAll();
        } catch (Exception $e) {
            // Without the message: it holds what the visitor searched for
            Yii::warning('[teks] pencarian gagal, kode ' . ($e->errorInfo[1] ?? $e->getCode()), 'teks');

            return [];
        }

        $hasil = [];
        foreach ($rows as $row) {
            $hasil[(int) $row['id_dokumen']] ??= ['id' => (int) $row['id'], 'halaman' => (int) $row['halaman'], 'berkas' => $row['berkas'], 'skor' => (float) $row['skor']];
        }

        return $hasil;
    }

    /**
     * The passage of each page with the words found. Ask only for the documents on screen.
     *
     * @param array<int, array{id: int}> $temuan part of what temukan() returned
     * @return array<int, string> document id => HTML, already encoded; the words found are in <mark>
     */
    public static function cuplikan(string $kueri, array $temuan): array
    {
        $teks = $temuan === [] ? [] : (new Query())->select(['teks', 'id'])->from('{{%teks_dokumen}}')
            ->where(['id' => array_column($temuan, 'id')])->indexBy('id')->column();
        $istilah = self::istilah($kueri);

        $hasil = [];
        foreach ($temuan as $idDokumen => $baris) {
            if (isset($teks[$baris['id']])) {
                $hasil[$idDokumen] = self::potong($teks[$baris['id']], $istilah);
            }
        }

        return $hasil;
    }

    /**
     * Words and phrases of the search box. Text in quotes is a phrase; so is a short number with the word before it
     * ("pasal 5", "nomor 28"), because the index has no words under three letters. Other short words are left out.
     *
     * @return array<int, array{kata: string[], awalan: bool}> awalan: also longer words that begin with it
     */
    public static function istilah(string $kueri): array
    {
        $kueri = mb_strtolower(mb_substr(mb_scrub($kueri, 'UTF-8'), 0, self::MAKS_KUERI, 'UTF-8'), 'UTF-8');
        if (!preg_match('/["“”„]/u', $kueri)) {
            // A citation, "nomor 28 tahun 2009", "no. 28 tahun 2009" or "28/2009": one phrase, as regulations write it
            $kueri = preg_replace('~(?<![\p{L}\p{N}/])(?:(?:nomor|no\.?)\s*)?(\d+[a-z]?)(?:/|\s+tahun\s+)((?:19|20)\d\d)(?![\p{L}\p{N}/])~u', ' "nomor $1 tahun $2" ', $kueri);
        }
        preg_match_all('/["“”„]([^"“”„]+)["“”„]|([\p{L}\p{M}\p{N}]+)/u', $kueri, $cocok, PREG_SET_ORDER);

        $istilah = [];
        $sebelum = null; // key of the word just before, when a short number may join it
        foreach ($cocok as $m) {
            if (!isset($m[2])) {
                $kata = preg_split('/[^\p{L}\p{M}\p{N}]+/u', $m[1], -1, PREG_SPLIT_NO_EMPTY);
                if (array_filter($kata, self::terindeks(...))) {
                    $istilah[implode(' ', $kata)] = ['kata' => $kata, 'awalan' => false];
                }
                $sebelum = null;
            } elseif (self::terindeks($m[2])) {
                // No stemming in MariaDB: "pajak" also finds "pajaknya". Short words would find too much ("dana", "danau")
                $istilah[$m[2]] ??= ['kata' => [$m[2]], 'awalan' => mb_strlen($m[2]) >= 5 && !ctype_digit($m[2])];
                $sebelum = $m[2];
            } else {
                if ($sebelum !== null && ctype_digit($m[2])) {
                    unset($istilah[$sebelum]);
                    $istilah["$sebelum $m[2]"] = ['kata' => [$sebelum, $m[2]], 'awalan' => false];
                }
                $sebelum = null;
            }
        }

        return array_slice(array_values($istilah), 0, self::MAKS_ISTILAH);
    }

    private static function terindeks(string $kata): bool
    {
        return mb_strlen($kata) >= self::MIN_KATA && !in_array($kata, self::KATA_UMUM, true);
    }

    /** Only letters, digits, spaces and the operators written here reach the boolean parser */
    private static function boolean(array $istilah): string
    {
        return implode(' ', array_map(static fn ($i) => count($i['kata']) > 1 ? '+"' . implode(' ', $i['kata']) . '"' : '+' . $i['kata'][0] . ($i['awalan'] ? '*' : ''), $istilah));
    }

    /** The part of the page with the most different terms, closest together, cut at spaces */
    private static function potong(string $teks, array $istilah): string
    {
        $pola = array_map(static fn ($i) => implode('[^\p{L}\p{N}]+', array_map('preg_quote', $i['kata'])) . ($i['awalan'] ? '[\p{L}\p{M}\p{N}]*' : ''), $istilah);
        // Offsets are bytes; every cut is at a match or a space, so no character is split
        $cocok = [];
        foreach ($pola as $n => $p) {
            preg_match_all("/(?<![\p{L}\p{N}])$p(?![\p{L}\p{N}])/ui", $teks, $m, PREG_OFFSET_CAPTURE);
            foreach ($m[0] as [$kata, $di]) {
                $cocok[] = [$di, strlen($kata), $n];
            }
        }
        sort($cocok);
        $awal = $terbanyak = 0;
        $tersempit = PHP_INT_MAX;
        foreach ($cocok as $i => [$di]) {
            $ada = [];
            for ($j = $i; isset($cocok[$j]) && $cocok[$j][0] + $cocok[$j][1] <= $di + self::PANJANG_CUPLIKAN; $j++) {
                if (!isset($ada[$cocok[$j][2]])) {
                    $ada[$cocok[$j][2]] = true;
                    $lebar = $cocok[$j][0] - $di;
                }
            }
            if ($ada && (count($ada) > $terbanyak || (count($ada) === $terbanyak && $lebar < $tersempit))) {
                [$awal, $terbanyak, $tersempit] = [$di, count($ada), $lebar];
            }
        }

        $dari = $awal > 60 ? strpos($teks, ' ', $awal - 60) + 1 : 0;
        $dari = min($dari, $awal);
        $sampai = strlen($teks) > $dari + self::PANJANG_CUPLIKAN + 60 ? strpos($teks, ' ', $dari + self::PANJANG_CUPLIKAN) : false;
        $sampai = $sampai === false ? strlen($teks) : $sampai;

        $html = $dari > 0 ? '… ' : '';
        $di = $dari;
        foreach ($cocok as [$mulai, $panjang]) {
            if ($mulai >= $di && $mulai + $panjang <= $sampai) {
                $html .= Html::encode(substr($teks, $di, $mulai - $di)) . '<mark>' . Html::encode(substr($teks, $mulai, $panjang)) . '</mark>';
                $di = $mulai + $panjang;
            }
        }

        $html = preg_replace('~</mark>(\s+)<mark>~', '$1', $html); // words next to each other are one highlight

        return $html . Html::encode(substr($teks, $di, $sampai - $di)) . ($sampai < strlen($teks) ? ' …' : '');
    }

    /**
     * PDFs without up-to-date text, newest document first: new, replaced, or unreadable some days ago.
     *
     * @return array<int, array{id: int, id_dokumen: int, berkas: string, sidik: string}>
     */
    public static function antre(): array
    {
        $ada = (new Query())->select(['id_lampiran', 'sidik' => 'MIN(sidik)', 'galat' => 'MAX(galat)', 'waktu' => 'MIN(created_at)'])
            ->from('{{%teks_dokumen}}')->groupBy('id_lampiran')->indexBy('id_lampiran')->all();
        $lama = date('Y-m-d H:i:s', strtotime('-' . self::COBA_LAGI . ' days'));

        $antre = [];
        foreach (self::lampiran()->select(['l.id', 'l.id_dokumen', 'berkas' => 'l.dokumen_lampiran'])->orderBy(['d.id' => SORT_DESC, 'l.id' => SORT_ASC])->all() as $row) {
            $sidik = self::sidik($row['berkas']);
            $isi = $ada[$row['id']] ?? null;
            if ($sidik !== null && ($isi === null || $isi['sidik'] !== $sidik || ($isi['galat'] !== null && $isi['waktu'] < $lama))) {
                $antre[] = ['id' => (int) $row['id'], 'id_dokumen' => (int) $row['id_dokumen'], 'berkas' => $row['berkas'], 'sidik' => $sidik];
            }
        }

        return $antre;
    }

    /**
     * Reads one PDF of antre() and replaces its text. Console only.
     *
     * @return string|null why it has no text, without anything from the file itself
     */
    public static function isi(array $lampiran): ?string
    {
        $galat = null;
        $halaman = [];
        try {
            $halaman = PdfTeks::baca(self::path($lampiran['berkas']))['halaman'];
        } catch (\RuntimeException $e) {
            $galat = mb_substr($e->getMessage(), 0, 255);
        }
        self::simpan($lampiran, $halaman, $galat);

        return $galat ?? (array_filter(array_map(self::rapikan(...), $halaman), 'strlen') === [] ? 'Tidak ada teks yang terbaca.' : null);
    }

    /**
     * @param array{id: int, id_dokumen: int, sidik: string} $lampiran
     * @param array<int, string> $halaman page number => text as read
     */
    public static function simpan(array $lampiran, array $halaman, ?string $galat = null): void
    {
        $sekarang = date('Y-m-d H:i:s');
        $rows = [];
        foreach (array_filter(array_map(self::rapikan(...), $halaman), 'strlen') as $nomor => $teks) {
            $rows[] = [$lampiran['id_dokumen'], $lampiran['id'], $nomor, $lampiran['sidik'], $teks, null, $sekarang];
        }
        // Page 0 remembers a file without text, so it is not read again on every run
        $rows = $rows ?: [[$lampiran['id_dokumen'], $lampiran['id'], 0, $lampiran['sidik'], '', $galat ?? 'Tidak ada teks yang terbaca.', $sekarang]];
        Yii::$app->db->transaction(static function ($db) use ($lampiran, $rows) {
            $db->createCommand()->delete('{{%teks_dokumen}}', ['id_lampiran' => $lampiran['id']])->execute();
            foreach (array_chunk($rows, 50) as $bagian) {
                $db->createCommand()->batchInsert('{{%teks_dokumen}}', ['id_dokumen', 'id_lampiran', 'halaman', 'sidik', 'teks', 'galat', 'created_at'], $bagian)->execute();
            }
        });
    }

    /**
     * Removes text of documents that are no longer published or indexed. Deleted ones went with their foreign key.
     *
     * @return int files removed
     */
    public static function bersihkan(): int
    {
        $sisa = array_diff(
            (new Query())->select('id_lampiran')->distinct()->from('{{%teks_dokumen}}')->column(),
            self::lampiran()->select('l.id')->column()
        );
        foreach (array_chunk($sisa, 200) as $bagian) {
            Yii::$app->db->createCommand()->delete('{{%teks_dokumen}}', ['id_lampiran' => $bagian])->execute();
        }

        return count($sisa);
    }

    /** False until the first run of `php yii teks/isi`: "not found" would then be untrue */
    public static function ada(): bool
    {
        return (new Query())->from('{{%teks_dokumen}}')->where(['>', 'halaman', 0])->exists();
    }

    /** @return array{berkas: int, terindeks: int, halaman: int, antre: int, hilang: int, galat: array<string, int>} */
    public static function status(): array
    {
        $berkas = self::lampiran()->select('l.dokumen_lampiran')->column();
        $isi = static fn () => (new Query())->from('{{%teks_dokumen}}');

        return [
            'berkas' => count($berkas),
            'terindeks' => (int) $isi()->where(['>', 'halaman', 0])->count('DISTINCT id_lampiran'),
            'halaman' => (int) $isi()->where(['>', 'halaman', 0])->count(),
            'antre' => count(self::antre()),
            'hilang' => count(array_filter($berkas, static fn ($nama) => self::sidik($nama) === null)),
            'galat' => $isi()->select(['jumlah' => 'COUNT(*)', 'galat'])->where(['halaman' => 0])->groupBy('galat')->indexBy('galat')->column(),
        ];
    }

    /** Plain text on one line; also joins words broken over two lines and leaves out personal numbers */
    public static function rapikan(string $teks): string
    {
        $teks = strtr(mb_scrub($teks, 'UTF-8'), ['ﬁ' => 'fi', 'ﬂ' => 'fl', 'ﬀ' => 'ff', 'ﬃ' => 'ffi', 'ﬄ' => 'ffl', "\u{AD}" => '']);
        // "pe-\nlaksanaan" is one word, "undang-\nundang" keeps its hyphen
        $teks = preg_replace_callback('/(\p{L}+)-[ \t]*\R\s*(\p{Ll}+)/u', static fn ($m) => $m[1] . (str_starts_with($m[2], mb_strtolower($m[1])) ? '-' : '') . $m[2], $teks);
        $teks = trim(preg_replace('/[\p{Z}\p{C}]+/u', ' ', $teks));

        // NIK and NIP (16 and 18 digits) of officials who signed the copy: nobody needs to find a regulation by them
        return preg_replace('/(?<!\d)(?:\d{18}|\d{16}|\d{8} \d{6} \d \d{3})(?!\d)/', '', $teks);
    }

    /** PDFs held here of the documents in CAKUPAN; l = data_lampiran, d = document */
    private static function lampiran(): Query
    {
        return (new Query())->from(['l' => '{{%data_lampiran}}'])->innerJoin(['d' => '{{%document}}'], 'd.id = l.id_dokumen')
            ->where(self::CAKUPAN)->andWhere(['like', 'l.dokumen_lampiran', '%.pdf', false]);
    }

    private static function path(string $nama): string
    {
        return Yii::getAlias('@common/dokumen/') . $nama;
    }

    /** Changes when the file is replaced; null when it is not a plain file of the folder */
    private static function sidik(string $nama): ?string
    {
        $path = self::path($nama);

        return basename($nama) === $nama && is_file($path) ? sha1($nama) . '-' . filesize($path) . '-' . filemtime($path) : null;
    }
}
