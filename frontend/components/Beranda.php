<?php

namespace frontend\components;

use common\components\StatistikService;
use common\components\Topik;
use common\models\MasukanPublik;
use frontend\models\DataStatus;
use frontend\models\Dokumen;
use frontend\models\DokumenSearch;
use Yii;
use yii\db\Query;

/**
 * Data of the home page sections that no other page has. A section without data stays off the page.
 */
class Beranda
{
    /** @return array[] topics staff show on the home page (common\components\Topik) that have documents, with 'jumlah', most first */
    public static function topik(): array
    {
        return Yii::$app->cache->getOrSet(__METHOD__, static function () {
            $topik = Topik::daftar();
            $jumlah = self::jumlah(array_column($topik, 'kata'));
            $topik = array_filter(array_map(static fn ($t) => $t + ['jumlah' => $jumlah[$t['kata']]], $topik), static fn ($t) => $t['jumlah'] > 0);
            usort($topik, static fn ($a, $b) => $b['jumlah'] <=> $a['jumlah']);

            return $topik;
        }, 600);
    }

    /**
     * @param string[] $kata
     * @return array<string, int> search word => documents the search shows for it
     */
    public static function jumlah(array $kata): array
    {
        $jumlah = [];
        foreach ($kata as $k) {
            $jumlah[$k] = (int) (new DokumenSearch())->search(['DokumenSearch' => ['judul' => $k]])->getTotalCount();
        }

        return $jumlah;
    }

    /**
     * The newest regulations that revoke or amend another one on this portal.
     *
     * @return array<int, array{dokumen: Dokumen, mencabut: Dokumen[], mengubah: Dokumen[]}>
     */
    public static function perubahan(int $limit = 4): array
    {
        $puu = static fn () => StatistikService::puu([])->select('id'); // published only, without English translations
        $ids = Dokumen::find()->alias('d')->select('d.id')
            ->where(['d.id' => $puu()])
            ->andWhere(['exists', (new Query())->from(['s' => DataStatus::tableName()])
                ->where('s.id_dokumen = d.id')
                ->andWhere(['s.status_peraturan' => ['mencabut', 'mengubah'], 's.id_dokumen_target' => $puu()])])
            ->orderBy(['d.tanggal_penetapan' => SORT_DESC, 'd.id' => SORT_DESC])->limit($limit)->column();
        $baris = DataStatus::find()->where(['id_dokumen' => $ids, 'status_peraturan' => ['mencabut', 'mengubah'], 'id_dokumen_target' => $puu()])
            ->orderBy(['urutan' => SORT_ASC, 'id' => SORT_ASC])->all();
        $dokumen = Dokumen::find()->where(['id' => array_merge($ids, array_column($baris, 'id_dokumen_target'))])->indexBy('id')->all();

        $hasil = [];
        foreach ($ids as $id) {
            $hasil[$id] = ['dokumen' => $dokumen[$id], 'mencabut' => [], 'mengubah' => []];
        }
        foreach ($baris as $b) {
            $hasil[$b->id_dokumen][strtolower($b->status_peraturan)][$b->id_dokumen_target] = $dokumen[$b->id_dokumen_target];
        }

        return $hasil;
    }

    /** @return Dokumen[] the newest drafts and explanatory texts that take input and are not linked to a finished regulation */
    public static function rancangan(int $limit = 4): array
    {
        return Dokumen::find()->alias('d')
            ->where(['d.is_publish' => 1, 'd.jenis_peraturan' => MasukanPublik::JENIS])
            ->andWhere(['not exists', (new Query())->from(['t' => 'document_terkait'])->innerJoin(['p' => 'document'], 'p.id = t.id_dokumen')
                ->where('t.id_dokumen_terkait = d.id')->andWhere(['p.tipe_dokumen' => Dokumen::TYPE_PERATURAN, 'p.is_publish' => 1])])
            ->orderBy(['COALESCE(d.tanggal_penetapan, d.created_at)' => SORT_DESC, 'd.id' => SORT_DESC])
            ->limit($limit)->all();
    }
}
