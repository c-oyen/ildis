<?php

namespace common\tests\unit\components;

use backend\components\KinerjaReport;
use backend\models\Diseminasi;
use Codeception\Test\Unit;
use common\models\MasukanPublik;
use Yii;

/** The JDIHN performance report (Pedoman PHN-HN.03.05-61), public input and dissemination. Rolled back after each test. */
class KinerjaReportTest extends Unit
{
    private const YEAR = 1999; // no seed data uses it

    private $transaction;

    protected function _before()
    {
        putenv('PUBLIC_DOMAIN=https://jdih.example.go.id');
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
    }

    public function testPredicatesAndPuuBandsFollowTheGuide()
    {
        foreach ([100 => 'AA', 86 => 'AA', 85.9 => 'A', 76 => 'A', 75.9 => 'BB', 66 => 'BB', 65.9 => 'B', 0 => 'B'] as $score => $predicate) {
            $this->assertSame($predicate, KinerjaReport::predikat((float) $score)[0], "nilai $score");
        }
        foreach ([100 => 15, 91 => 15, 90.9 => 10, 76 => 10, 75.9 => 7, 51 => 7, 50.9 => 5, 0 => 5] as $percent => $points) {
            $this->assertSame($points, KinerjaReport::puuPoints((float) $percent), "$percent%");
        }
    }

    public function testDecemberAndTheFirstHalfYearReportOnTheYearThatEnded()
    {
        $this->assertSame(2026, KinerjaReport::defaultYear(strtotime('2026-12-17')));
        $this->assertSame(2026, KinerjaReport::defaultYear(strtotime('2027-01-18')));
        $this->assertSame(2027, KinerjaReport::defaultYear(strtotime('2027-07-01')));
    }

    public function testCountsOnlyPublishedPuuOfTheYearAndTheirLinks()
    {
        $perbup = $this->document(1, 'PERATURAN BUPATI', 'Peraturan Bupati Uji Nomor 1 Tahun 1999', self::YEAR . '-03-01', 'abstrak-uji.pdf');
        $other = $this->document(1, 'PERATURAN BUPATI', 'Peraturan Bupati Uji Nomor 2 Tahun 1999', self::YEAR . '-04-01');
        $this->document(1, 'PERATURAN BUPATI', 'Draf yang belum terbit', self::YEAR . '-05-01', null, 0);
        $this->document(1, 'PERATURAN BUPATI', 'Tahun lain', (self::YEAR - 1) . '-12-31');
        $this->document(1, 'KEPUTUSAN BUPATI', 'Keputusan bukan PUU', self::YEAR . '-06-01');
        $draft = $this->document(2, 'RANCANGAN PERATURAN PERUNDANG-UNDANGAN', 'Rancangan Perbup Uji', null, null, 1, (string) (self::YEAR - 1));
        $progsun = $this->document(2, 'PROGRAM PENYUSUNAN PUU', 'Propemperkada Uji', null, null, 1, (string) self::YEAR);
        Yii::$app->db->createCommand()->insert('document_terkait', ['id_dokumen' => $perbup, 'id_dokumen_terkait' => $draft])->execute();
        Yii::$app->db->createCommand()->insert('diseminasi', [
            'id_dokumen' => $other, 'bentuk' => 'Infografis', 'judul' => 'Infografis Perbup 2', 'url' => 'https://instagram.com/p/uji', 'tanggal' => self::YEAR . '-05-02',
        ])->execute();

        Yii::$app->db->createCommand()->insert('document', [
            'tipe_dokumen' => 1, 'jenis_peraturan' => 'PERATURAN BUPATI', 'singkatan_jenis' => KinerjaReport::TERJEMAHAN,
            'judul' => 'Regent Regulation Number 1 Year 1999', 'tanggal_penetapan' => self::YEAR . '-03-01', 'tahun_terbit' => (string) self::YEAR, 'is_publish' => 1,
        ])->execute();

        $report = new KinerjaReport(self::YEAR, [KinerjaReport::DITETAPKAN . 'PERATURAN BUPATI' => '4']);
        $this->assertSame(['PERATURAN BUPATI' => ['diunggah' => 2, 'ditetapkan' => 4]], $report->puuPerJenis());

        $items = array_column($report->skor()['variabel']['V1'][2], 2, 0);
        $this->assertSame(5, $items['PUU/peraturan yang ditetapkan pada tahun pelaporan'], '2 of 4 is 50%');
        $this->assertSame(2.0, $items['Rancangan PUU'], 'one of two PUU has its draft');
        $this->assertSame(4, $items[KinerjaReport::LAIN['progsun'][0]], 'a programme of the year');
        $this->assertSame(0, $items[KinerjaReport::LAIN['ae'][0]]);
        $this->assertSame(4.0, $items['Diseminasi produk hukum']);
        $v4 = array_column($report->skor()['variabel']['V4'][2], 2, 0);
        $this->assertSame(2, $v4['Layanan peraturan terjemahan'], 'an English translation of the year counts there, not as a PUU');

        $rows = array_column($report->inventarisPuu(), null, 'id');
        $this->assertSame([$perbup, $other], array_keys($rows));
        $this->assertCount(1, $rows[$perbup]['rancangan']);
        $this->assertMatchesRegularExpression('~^https://jdih\.example\.go\.id/dokumen/(view/)?' . $draft . '\b~', $rows[$perbup]['rancangan'][0]);
        $this->assertSame([], $rows[$other]['rancangan']);
        $this->assertSame('https://jdih.example.go.id/common/dokumen/abstrak-uji.pdf', $rows[$perbup]['abstrak']);
        $this->assertSame(['https://instagram.com/p/uji'], $rows[$other]['diseminasi']);

        $lain = array_column($report->inventarisLain(), 'puu', 'judul');
        $this->assertSame(['Peraturan Bupati Uji Nomor 1 Tahun 1999'], $lain['Rancangan Perbup Uji'], 'a draft of an earlier year counts for its PUU');
        $this->assertSame([], $lain['Propemperkada Uji']);
    }

    public function testWithoutTheNumberIssuedThePuuItemStaysOpen()
    {
        $this->document(1, 'PERATURAN DAERAH KABUPATEN', 'Perda Uji', self::YEAR . '-03-01');
        $skor = (new KinerjaReport(self::YEAR))->skor();

        $this->assertNull($skor['variabel']['V1'][2][0][2]);
        $this->assertFalse($skor['lengkap']);
        $this->assertTrue((new KinerjaReport(self::YEAR, [KinerjaReport::DITETAPKAN . 'PERATURAN DAERAH KABUPATEN' => '1']))->skor()['variabel']['V1'][2][0][2] === 15);
    }

    public function testDisseminationNeedsAWebLink()
    {
        $id = $this->document(1, 'PERATURAN BUPATI', 'Perbup Diseminasi', self::YEAR . '-03-01');
        $model = new Diseminasi(['id_dokumen' => $id, 'bentuk' => 'Infografis', 'judul' => 'Uji', 'url' => 'javascript:alert(1)', 'tanggal' => self::YEAR . '-03-02']);
        $this->assertFalse($model->validate());
        $this->assertArrayHasKey('url', $model->errors);

        $model->url = 'https://jdih.example.go.id/berita/1';
        $model->bentuk = 'Bukan bentuk';
        $this->assertFalse($model->validate());
        $model->bentuk = 'Berita';
        $this->assertTrue($model->save());
    }

    public function testPublicInputIsLimitedAndBotsAreIgnored()
    {
        $id = $this->document(2, 'RANCANGAN PERATURAN PERUNDANG-UNDANGAN', 'Rancangan Uji Masukan', null);
        $this->assertTrue(MasukanPublik::opensFor('RANCANGAN PERATURAN PERUNDANG-UNDANGAN'));
        $this->assertFalse(MasukanPublik::opensFor('PERATURAN BUPATI'));
        $ip = '198.51.100.' . random_int(1, 254) . '-' . uniqid();

        $bot = new MasukanPublik(['nama' => 'Bot', 'isi' => 'Masukan otomatis yang panjang', 'website' => 'https://spam.example']);
        $this->assertFalse($bot->submit($id, $ip));
        $this->assertSame(0, (int) MasukanPublik::find()->where(['id_dokumen' => $id])->count());

        for ($i = 1; $i <= 5; $i++) {
            $input = new MasukanPublik(['nama' => 'Warga', 'email' => '', 'isi' => "Masukan ke-$i atas pasal 3."]);
            $this->assertTrue($input->submit($id, $ip), implode(' ', $input->getFirstErrors()));
            $this->assertNull($input->email);
        }
        $sixth = new MasukanPublik(['nama' => 'Warga', 'isi' => 'Masukan keenam atas pasal 3.']);
        $this->assertFalse($sixth->submit($id, $ip));
        $this->assertArrayHasKey('isi', $sixth->errors);
        $this->assertSame(5, (int) MasukanPublik::find()->where(['id_dokumen' => $id])->count());

        $short = new MasukanPublik(['nama' => 'Warga', 'isi' => 'pendek']);
        $this->assertFalse($short->submit($id, '203.0.113.9-' . uniqid()));
        array_map([Yii::$app->cache, 'delete'], MasukanPublik::tempat($ip));
    }

    private function document(int $type, string $jenis, string $title, ?string $enacted, ?string $abstract = null, int $published = 1, ?string $year = null): int
    {
        Yii::$app->db->createCommand()->insert('document', [
            'tipe_dokumen' => $type,
            'jenis_peraturan' => $jenis,
            'judul' => $title,
            'tanggal_penetapan' => $enacted,
            'tahun_terbit' => $year ?? ($enacted ? substr($enacted, 0, 4) : (string) self::YEAR),
            'abstrak' => $abstract,
            'is_publish' => $published,
        ])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }
}
