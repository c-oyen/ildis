<?php

namespace backend\components;

use backend\models\DataSubyek;
use backend\models\DokumenJdih;
use common\components\Topik;
use yii\db\ActiveQuery;
use yii\db\Expression;

/**
 * Subjects suggested for a regulation from its title: topics whose keyword stands in it, and the subjects staff gave to
 * regulations with nearly the same title. Suggestions only: staff choose, and only then is anything saved.
 */
class SaranSubjek
{
    /** Overlap of the "tentang" parts (AsistenKinerja::kemiripan) from which another regulation's subject is suggested */
    private const MIRIP = 0.6;
    private const MAKS_SARAN = 6;
    /** Subjects saved from one form */
    private const MAKS_SIMPAN = 20;

    /** @return array<int, array{subyek: string, alasan: string}> best first, without those the document has */
    public static function untuk(string $judul, ?int $id = null): array
    {
        $ada = $id === null ? [] : array_map('mb_strtolower', self::milik($id));

        return array_values(array_filter(self::cari($judul, self::pembanding($id)), static fn ($saran) => !in_array(mb_strtolower($saran['subyek']), $ada, true)));
    }

    /**
     * Published regulations without any subject, newest first, with the suggestions for each.
     *
     * @return array[] id, judul, saran[] (subyek, alasan, yakin)
     */
    public static function tanpaSubjek(?int $tahun = null): array
    {
        $pembanding = self::pembanding();
        $query = self::kosong()->select(['d.id', 'd.judul'])->orderBy(['d.tahun_terbit' => SORT_DESC, 'd.id' => SORT_DESC]);
        if ($tahun !== null) {
            $query->andWhere(['=', new Expression('COALESCE(YEAR(d.tanggal_penetapan), d.tahun_terbit)'), (string) $tahun]);
        }

        return array_map(static fn ($row) => ['id' => (int) $row['id'], 'judul' => (string) $row['judul'], 'saran' => self::cari((string) $row['judul'], $pembanding)],
            $query->asArray()->all());
    }

    /**
     * Saves the subjects staff ticked. Only published regulations that still have none are changed, so a page left
     * open does not add to what a colleague has filled in since.
     *
     * @param array<int|string, mixed> $pilihan document id => subjects
     * @return int regulations filled in
     */
    public static function simpanBanyak(array $pilihan): int
    {
        $terisi = [];
        foreach (self::kosong()->select('d.id')->andWhere(['d.id' => array_filter(array_keys($pilihan), 'is_int')])->column() as $id) {
            if (self::simpan((int) $id, implode("\n", array_filter((array) $pilihan[$id], 'is_string'))) > 0) {
                $terisi[] = $id;
            }
        }
        // updated_at changes, so JDIHN fetches the documents again with their subjects
        DokumenJdih::updateAll(['updated_at' => new Expression('NOW()')], ['id' => $terisi]);

        return count($terisi);
    }

    private static function kosong(): ActiveQuery
    {
        return DokumenJdih::find()->alias('d')->where(['d.is_publish' => 1, 'd.tipe_dokumen' => DokumenJdih::TYPE_PERATURAN])
            ->andWhere(['not exists', DataSubyek::find()->alias('s')->where('s.id_dokumen = d.id')->andWhere(['<>', 's.subyek', ''])]);
    }

    /** Subjects of the published regulations, with the words of their titles: @return array{0: array[], 1: array[], 2: array<string, float>} */
    private static function pembanding(?int $kecuali = null): array
    {
        $rows = DataSubyek::find()->alias('s')->select(['s.subyek', 'd.judul'])
            ->innerJoin(['d' => DokumenJdih::tableName()], 'd.id = s.id_dokumen')
            ->where(['d.is_publish' => 1, 'd.tipe_dokumen' => DokumenJdih::TYPE_PERATURAN])
            ->andFilterWhere(['<>', 'd.id', $kecuali])->orderBy(['d.id' => SORT_DESC])->asArray()->all();
        $kata = array_map(static fn ($row) => self::kata((string) $row['judul']), $rows);

        return [$rows, $kata, AsistenKinerja::bobot($kata)];
    }

    /** @return array<int, array{subyek: string, alasan: string, yakin: bool}> yakin: a keyword of a topic stands in the title */
    private static function cari(string $judul, array $pembanding): array
    {
        $hasil = [];
        $judul = preg_replace('/\s+(yang\s+)?bersumber\s+dari\s.*$/isu', '', $judul); // who pays is not what it is about
        foreach (Topik::subjekUntuk($judul) as $subyek => $kata) {
            $hasil[mb_strtolower((string) $subyek)] = ['subyek' => (string) $subyek, 'alasan' => "ada kata \"$kata\" di judul", 'yakin' => true];
        }

        [$rows, $semua, $bobot] = $pembanding;
        $kata = self::kata($judul);
        $skor = [];
        foreach ($rows as $i => $row) {
            if (array_intersect_key($kata, $semua[$i]) === []) {
                continue;
            }
            $subyek = trim((string) $row['subyek']);
            $nilai = AsistenKinerja::kemiripan($kata, $semua[$i], $bobot);
            if ($nilai < self::MIRIP || $nilai <= ($skor[$subyek] ?? 0)) {
                continue;
            }
            // "RKPD 2023" is about another year, "BATAS WILAYAH-AIR ASAM" about the village in the other title
            $asing = array_diff(array_intersect(self::semuaKata($subyek), self::semuaKata((string) $row['judul'])), self::semuaKata($judul));
            if ($asing === [] && !preg_match('/(?<!\d)(?:19|20)\d\d(?!\d)/', $subyek)) {
                $skor[$subyek] = $nilai;
            }
        }
        arsort($skor);
        foreach (array_keys(array_slice($skor, 0, 3, true)) as $subyek) {
            $hasil[mb_strtolower((string) $subyek)] ??= ['subyek' => (string) $subyek, 'alasan' => 'dipakai peraturan dengan judul serupa', 'yakin' => false];
        }

        return array_slice(array_values($hasil), 0, self::MAKS_SARAN);
    }

    /** @return string[] */
    public static function milik(int $id): array
    {
        return DataSubyek::find()->select('subyek')->where(['id_dokumen' => $id])->orderBy('id')->column();
    }

    /**
     * Adds the subjects typed one per line; those the document already has are skipped, whatever their capitals.
     *
     * @return int subjects added
     */
    public static function simpan(int $id, string $teks): int
    {
        $ada = array_map('mb_strtolower', self::milik($id));
        $jumlah = 0;
        foreach (array_slice(preg_split('/\R/', mb_scrub($teks, 'UTF-8')), 0, self::MAKS_SIMPAN) as $baris) {
            $subyek = trim(mb_substr(trim(preg_replace('/\s+/u', ' ', $baris)), 0, 255));
            if ($subyek === '' || in_array(mb_strtolower($subyek), $ada, true)) {
                continue;
            }
            $model = new DataSubyek(['id_dokumen' => $id, 'subyek' => $subyek, 'tipe_subyek' => 'Topik', 'jenis_subyek' => 'Primary']);
            if ($model->save()) {
                $ada[] = mb_strtolower($subyek);
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /** @return string[] */
    private static function semuaKata(string $teks): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($teks), -1, PREG_SPLIT_NO_EMPTY);
    }

    /** Words that tell what the regulation is about; its year says nothing about the subject */
    private static function kata(string $judul): array
    {
        return array_filter(AsistenKinerja::kata($judul), static fn ($kata) => !ctype_digit((string) $kata), ARRAY_FILTER_USE_KEY);
    }
}
