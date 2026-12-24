<?php

namespace frontend\components;

use frontend\models\Dokumen;
use yii\helpers\Html;

/** Regulations named in running text ("Peraturan Bupati Bangka Nomor 42 Tahun 2023"), and the document this portal has for them. */
class SebutanPeraturan
{
    private const POLA = '/\b((?:Undang-Undang|Peraturan|Keputusan|Instruksi)\s+(?:(?!Nomor|No\b|tentang|Peraturan|Keputusan|Undang-|Instruksi)[\p{L}()-]+\s+){0,12})'
        . '(?:Nomor|No\.?)\s*:?\s*(\d+)\s+Tahun\s+((?:19|20)\d\d)/ui';

    /** @return array<int, array{teks: string, awal: int, jenis: string, nomor: int, tahun: int}> awal: byte offset in the text */
    public static function cari(string $teks): array
    {
        preg_match_all(self::POLA, mb_scrub($teks), $cocok, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        return array_map(static fn ($m) => [
            'teks' => $m[0][0],
            'awal' => $m[0][1],
            'jenis' => trim(preg_replace('/\s+/u', ' ', $m[1][0])),
            'nomor' => (int) $m[2][0],
            'tahun' => (int) $m[3][0],
        ], $cocok);
    }

    /** Only regulations of Kabupaten Bangka itself: a neighbour's Perda may carry the same number and year. */
    public static function dokumen(string $jenis, int $nomor, int $tahun): ?Dokumen
    {
        if (!preg_match('/^(Peraturan Daerah|Peraturan Bupati|Keputusan Bupati)(?: Kabupaten)?(?: Daerah Tingkat II)? Bangka$/i', $jenis, $m)) {
            return null;
        }
        $dokumen = Dokumen::find()
            ->where(['is_publish' => 1, 'tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'tahun_terbit' => $tahun, 'nomor_peraturan' => [(string) $nomor, sprintf('%02d', $nomor)]])
            ->andWhere(['like', 'jenis_peraturan', mb_strtoupper($m[1]) . '%', false])
            ->limit(2)->all();

        return count($dokumen) === 1 ? $dokumen[0] : null; // two candidates: naming one would be a guess
    }

    /**
     * The text as HTML, with a link on each regulation this portal has.
     *
     * @param Dokumen $milik the document the text belongs to; never linked to itself
     * @param bool $lebihBaru whether the text names what changed or revoked it later (true) or what it changed itself (false):
     *        a year on the wrong side is a mistake in the text and stays text
     */
    public static function tautkan(string $teks, Dokumen $milik, bool $lebihBaru): string
    {
        $teks = mb_scrub($teks);
        $html = '';
        $posisi = 0;
        foreach (self::cari($teks) as $sebutan) {
            $tahun = (int) $milik->tahun_terbit;
            $masukAkal = $tahun > 0 && ($lebihBaru ? $sebutan['tahun'] >= $tahun : $sebutan['tahun'] <= $tahun);
            $dokumen = $masukAkal ? self::dokumen($sebutan['jenis'], $sebutan['nomor'], $sebutan['tahun']) : null;
            if ($dokumen === null || (int) $dokumen->id === (int) $milik->id) {
                continue;
            }
            $html .= Html::encode(substr($teks, $posisi, $sebutan['awal'] - $posisi))
                . Html::a(Html::encode($sebutan['teks']), ['/dokumen/view', 'id' => $dokumen->id, 'slug' => $dokumen->slug ?: null], ['title' => $dokumen->judul]);
            $posisi = $sebutan['awal'] + strlen($sebutan['teks']);
        }

        return $html . Html::encode(substr($teks, $posisi));
    }
}
