<?php

namespace common\tests\unit\components;

use backend\components\KinerjaReport;
use Codeception\Test\Unit;
use common\components\StatistikService;
use Yii;

/** The public statistics page: filter whitelist, what is counted, axis steps. Rolled back after each test. */
class StatistikServiceTest extends Unit
{
    public function testYearsHaveNoGapsAndCountEveryPublishedRegulation(): void
    {
        $perTahun = StatistikService::peraturanPerTahun();
        $this->assertNotEmpty($perTahun);
        $this->assertSame(range(array_key_first($perTahun), array_key_last($perTahun)), array_keys($perTahun));
        $dated = \frontend\models\Dokumen::find()->where(['is_publish' => 1, 'tipe_dokumen' => 1])->andWhere(['regexp', 'tahun_terbit', '^[0-9]{4}$'])->count();
        $this->assertSame((int) $dated, array_sum(array_map('array_sum', $perTahun)));
    }

    private const YEAR = 1999; // no seed data uses it

    private $transaction;

    protected function _before()
    {
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
    }

    public function testOnlyKnownFilterValuesAreKept()
    {
        $pilihan = ['tahun' => [2015, 2020], 'jenis' => [1 => ['PERATURAN BUPATI']], 'status' => ['Berlaku', 'Tidak Berlaku']];
        $none = ['dari' => null, 'sampai' => null, 'tipe' => null, 'jenis' => null, 'status' => null];

        $this->assertSame($none, StatistikService::saring([
            'dari' => 'abc', 'sampai' => '99999', 'tipe' => '9', 'jenis' => "PERATURAN BUPATI' OR 1=1", 'status' => '<script>',
        ], $pilihan));
        $this->assertSame($none, StatistikService::saring([
            'dari' => ['2020'], 'sampai' => '1700', 'tipe' => ['1'], 'jenis' => ['PERATURAN BUPATI'], 'status' => 'berlaku',
        ], $pilihan), 'arrays, years out of range and a status in other letter case');
        $this->assertSame($none, StatistikService::saring(['tipe' => '1.5', 'dari' => '20 20'], $pilihan));

        $this->assertSame(
            ['dari' => 2015, 'sampai' => 2020, 'tipe' => 1, 'jenis' => 'PERATURAN BUPATI', 'status' => 'Tidak Berlaku'],
            StatistikService::saring(['dari' => '2020', 'sampai' => '2015', 'tipe' => '1', 'jenis' => 'PERATURAN BUPATI', 'status' => 'Tidak Berlaku'], $pilihan),
            'a reversed range is turned around'
        );
        $this->assertSame([2015, 2020], array_slice(array_values(StatistikService::saring(['dari' => '1800', 'sampai' => '2024'], $pilihan)), 0, 2), 'years stay within the documents');
        $this->assertSame(['tipe' => 1], StatistikService::query(['dari' => null, 'sampai' => null, 'tipe' => 1, 'jenis' => null, 'status' => null]));
    }

    public function testCountsOnlyPublishedDocumentsAndNoTranslationAsPuu()
    {
        $published = $this->document(1, 'PERATURAN BUPATI', 'Berlaku', 1, 40, 3);
        $this->document(1, 'PERATURAN BUPATI', 'Tidak Berlaku', 1, 0, 0);
        $draft = $this->document(1, 'PERATURAN DAERAH KABUPATEN', 'Berlaku', 0, 900, 900);
        $this->document(1, 'PERATURAN BUPATI', 'Berlaku', 1, 0, 0, KinerjaReport::TERJEMAHAN);
        $this->document(2, 'RANCANGAN PERATURAN PERUNDANG-UNDANGAN', 'Berlaku', 1, 0, 0);
        $this->document(2, 'RANCANGAN PERATURAN PERUNDANG-UNDANGAN', 'Berlaku', 0, 0, 0);
        $this->document(4, 'PUTUSAN', null, 1, 0, 0);

        $stats = StatistikService::hitung(['dari' => self::YEAR, 'sampai' => self::YEAR, 'tipe' => null, 'jenis' => null, 'status' => null]);

        $this->assertSame(5, $stats['koleksi']);
        $this->assertSame([1 => 2, 2 => 1, 3 => 0, 4 => 1], $stats['perTipe']);
        $this->assertSame(1, $stats['terjemahan']);
        $this->assertSame(['PERATURAN BUPATI' => 2], $stats['puuPerJenis'], 'the draft and the translation are no PUU');
        $this->assertSame(['Berlaku' => 1, 'Tidak Berlaku' => 1], $stats['puuPerStatus']);
        $this->assertSame([self::YEAR => 2], $stats['puuPerTahun']);
        $this->assertSame(['RANCANGAN PERATURAN PERUNDANG-UNDANGAN' => 1], $stats['pembentukanPerJenis']);
        $this->assertSame([$published], array_map('intval', array_column($stats['dilihat'], 'id')), 'an unpublished document is never listed');
        $this->assertSame([$published], array_map('intval', array_column($stats['diunduh'], 'id')));
        $this->assertNotContains($draft, array_map('intval', array_column($stats['dilihat'], 'id')));

        $inForce = StatistikService::hitung(['dari' => self::YEAR, 'sampai' => self::YEAR, 'tipe' => 1, 'jenis' => null, 'status' => 'Berlaku']);
        $this->assertSame(['PERATURAN BUPATI' => 1], $inForce['puuPerJenis']);
        $this->assertSame([1 => 1, 2 => 0, 3 => 0, 4 => 0], $inForce['perTipe'], 'the type and status filters apply to the collection too');
        $this->assertSame(1, $inForce['terjemahan']);
        $this->assertSame([], $inForce['pembentukanPerJenis']);
    }

    public function testYearsWithoutDocumentsShowAsZero()
    {
        $this->document(1, 'PERATURAN BUPATI', 'Berlaku', 1, 0, 0, null, '1996');
        $this->document(1, 'PERATURAN BUPATI', 'Berlaku', 1, 0, 0, null, '1999');

        $stats = StatistikService::hitung(['dari' => 1996, 'sampai' => 1999, 'tipe' => null, 'jenis' => null, 'status' => null]);
        $this->assertSame([1996 => 1, 1997 => 0, 1998 => 0, 1999 => 1], $stats['puuPerTahun']);
    }

    public function testVisitorTrendStartsWithTheDataAndFillsQuietDays()
    {
        $db = Yii::$app->db;
        foreach ([['2001-01-10', null, 3], ['2001-01-12', '5', 2], ['2001-01-12', null, 4]] as [$date, $document, $unique]) {
            $db->createCommand()->insert('visitor_stats', [
                'stat_type' => 'daily', 'stat_date' => $date, 'document_id' => $document, 'total_visits' => $unique, 'unique_visits' => $unique,
            ])->execute();
        }

        $days = StatistikService::pengunjung(strtotime('2001-01-20 12:00'))['harian'];
        $this->assertSame('2001-01-10', array_key_first($days));
        $this->assertSame('2001-01-20', array_key_last($days));
        $this->assertCount(11, $days);
        $this->assertSame(['situs' => 3, 'dokumen' => 0], $days['2001-01-10']);
        $this->assertSame(['situs' => 0, 'dokumen' => 0], $days['2001-01-11']);
        $this->assertSame(['situs' => 4, 'dokumen' => 2], $days['2001-01-12']);
    }

    public function testAxisStepsAreRound()
    {
        $this->assertSame([0, 1], StatistikService::skala(0));
        $this->assertSame([0, 1, 2, 3, 4], StatistikService::skala(4));
        $this->assertSame([0, 50, 100, 150], StatistikService::skala(113));
        $this->assertSame([0, 500, 1000, 1500, 2000], StatistikService::skala(1537));
    }

    private function document(int $type, string $jenis, ?string $status, int $published, int $views, int $downloads, ?string $short = null, string $year = '1999'): int
    {
        Yii::$app->db->createCommand()->insert('document', [
            'tipe_dokumen' => $type, 'jenis_peraturan' => $jenis, 'singkatan_jenis' => $short, 'status' => $status,
            'judul' => "Dokumen uji statistik $jenis $year", 'tahun_terbit' => $year, 'bahasa' => 'Indonesia',
            'is_publish' => $published, 'hit_see' => $views, 'hit_download' => $downloads,
        ])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }
}
