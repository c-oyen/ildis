<?php

namespace common\tests\unit\components;

use backend\components\InfografisGenerator;
use backend\components\InfografisKelola;
use backend\models\Diseminasi;
use Codeception\Test\Unit;
use common\models\Infografis;
use Yii;

/** Generated infographics and their dissemination records. Rolled back after each test; pictures are removed. */
class InfografisTest extends Unit
{
    private const YEAR = 1998; // no seed data uses it

    private $transaction;

    protected function _before()
    {
        putenv('PUBLIC_DOMAIN=https://jdih.example.go.id');
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        foreach (array_merge(Infografis::find()->select('gambar')->column(), Infografis::find()->select('gambar_kecil')->column()) as $name) {
            if (str_starts_with((string) $name, 'infografis-')) {
                @unlink(InfografisKelola::folder() . $name);
            }
        }
        $this->transaction->rollBack();
    }

    public function testTextHelpers()
    {
        $this->assertSame('Tentang Pajak Daerah', InfografisGenerator::tentang('Peraturan Daerah Kabupaten Contoh Nomor 1 Tahun 2026 tentang Pajak Daerah'));
        $this->assertSame('Pengumuman Tanpa Kata Kunci', InfografisGenerator::tentang('Pengumuman Tanpa Kata Kunci'));
        $this->assertSame('2 Januari 2026', InfografisGenerator::tanggal('2026-01-02'));
        $this->assertSame('-', InfografisGenerator::tanggal(null));
        $this->assertSame('-', InfografisGenerator::tanggal('0000-00-00'));
        $this->assertSame('Rencana Strategis Daerah 2025-2029', InfografisGenerator::subjek('RENCANA-STRATEGIS-DAERAH 2025-2029'));
    }

    public function testEachRegulationGetsOnePublishedInfographicAndItsDissemination()
    {
        $first = $this->regulation('Peraturan Bupati Uji Nomor 1 Tahun 1998 tentang Retribusi Pasar', '1');
        $second = $this->regulation('Peraturan Bupati Uji Nomor 2 Tahun 1998 tentang Pelayanan Kesehatan', '2');
        $this->regulation('Draf yang belum terbit', '3', 0);

        $this->assertSame([2, 0], InfografisKelola::buatPuu(self::YEAR, true));
        $this->assertSame([0, 0], InfografisKelola::buatPuu(self::YEAR, true), 'a second click makes no duplicates');

        $model = Infografis::findOne(['id_dokumen' => $first]);
        $size = getimagesize(InfografisKelola::folder() . $model->gambar);
        $this->assertSame([1080, 1350, IMAGETYPE_PNG], [$size[0], $size[1], $size[2]]);
        $this->assertStringContainsString('Retribusi Pasar', $model->teks);
        $thumb = getimagesize(InfografisKelola::folder() . $model->gambar_kecil);
        $this->assertSame([432, 540, IMAGETYPE_WEBP], [$thumb[0], $thumb[1], $thumb[2]]);
        $this->assertLessThan(filesize(InfografisKelola::folder() . $model->gambar), filesize(InfografisKelola::folder() . $model->gambar_kecil));
        $this->assertSame(1, (int) $model->is_publish);

        $url = InfografisKelola::url($model);
        $this->assertTrue(Diseminasi::find()->where(['id_dokumen' => $first, 'url' => $url, 'bentuk' => 'Infografis'])->exists());

        InfografisKelola::terbitkan($model, false);
        $this->assertFalse(Diseminasi::find()->where(['url' => $url])->exists(), 'a hidden infographic is no dissemination');
        InfografisKelola::terbitkan($model, true);
        $this->assertSame(1, (int) Diseminasi::find()->where(['url' => $url])->count());

        $other = Infografis::findOne(['id_dokumen' => $second]);
        $otherUrl = InfografisKelola::url($other);
        InfografisKelola::hapus($other);
        $this->assertFalse(Diseminasi::find()->where(['url' => $otherUrl])->exists());
        $this->assertTrue(InfografisKelola::buatUlang($model));
    }

    public function testSummaryIsMadeOnceAndRenewed()
    {
        $this->regulation('Peraturan Bupati Uji Nomor 9 Tahun 1998 tentang Ringkasan', '9');
        $a = InfografisKelola::buatRingkasan(self::YEAR, false);
        $b = InfografisKelola::buatRingkasan(self::YEAR, false);

        $this->assertSame($a->id, $b->id);
        $this->assertNull($b->id_dokumen);
        $this->assertSame(1, InfografisKelola::angka(self::YEAR)['jenis']['PERATURAN BUPATI']);
        $this->assertFileExists(InfografisKelola::folder() . $b->gambar);
    }

    private function regulation(string $title, string $number, int $published = 1): int
    {
        Yii::$app->db->createCommand()->insert('document', [
            'tipe_dokumen' => 1, 'jenis_peraturan' => 'PERATURAN BUPATI', 'judul' => $title, 'nomor_peraturan' => $number,
            'tahun_terbit' => (string) self::YEAR, 'tanggal_penetapan' => self::YEAR . '-03-0' . $number, 'status' => 'Berlaku', 'is_publish' => $published,
        ])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }
}
