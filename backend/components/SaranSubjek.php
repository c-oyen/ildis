<?php

namespace backend\components;

use backend\models\DataSubyek;
use backend\models\DokumenJdih;
use common\components\Topik;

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
        $saran = array_map(static fn ($kata) => "ada kata \"$kata\" di judul", Topik::subjekUntuk($judul));

        $kata = self::kata($judul);
        if ($kata !== []) {
            $rows = DataSubyek::find()->alias('s')->select(['s.subyek', 'd.judul'])
                ->innerJoin(['d' => DokumenJdih::tableName()], 'd.id = s.id_dokumen')
                ->where(['d.is_publish' => 1, 'd.tipe_dokumen' => DokumenJdih::TYPE_PERATURAN])
                ->andFilterWhere(['<>', 'd.id', $id])->orderBy(['d.id' => SORT_DESC])->asArray()->all();
            $semua = array_map(static fn ($row) => self::kata((string) $row['judul']), $rows);
            $bobot = AsistenKinerja::bobot([...$semua, $kata]);
            $skor = [];
            foreach ($rows as $i => $row) {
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
            $saran += array_fill_keys(array_keys(array_slice($skor, 0, 3, true)), 'dipakai peraturan dengan judul serupa');
        }

        $ada = $id === null ? [] : array_map('mb_strtolower', self::milik($id));
        $hasil = [];
        foreach ($saran as $subyek => $alasan) {
            $kunci = mb_strtolower((string) $subyek);
            if (!in_array($kunci, $ada, true)) {
                $hasil[$kunci] ??= ['subyek' => (string) $subyek, 'alasan' => $alasan];
            }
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
