<?php

namespace common\tests\unit\components;

use backend\components\AsistenKinerja;
use Codeception\Test\Unit;
use Yii;

/** Bulk suggestions of the Asisten Kelengkapan page. Rolled back after each test. */
class AsistenKinerjaTest extends Unit
{
    private const YEAR = 1997; // no seed data uses it

    private $transaction;

    protected function _before()
    {
        $this->transaction = Yii::$app->db->beginTransaction();
        foreach (['Hukum Kesehatan', 'Hukum Administrasi Negara', 'Hukum Tata Negara'] as $name) {
            if (!(new \yii\db\Query())->from('bidang_hukum')->where(['name' => $name])->exists()) {
                Yii::$app->db->createCommand()->insert('bidang_hukum', ['name' => $name, 'status' => 'Aktif'])->execute();
            }
        }
    }

    protected function _after()
    {
        $this->transaction->rollBack();
    }

    public function testFieldIsSuggestedFromTheSubjectOfTheTitle()
    {
        $this->assertSame(['Hukum Kesehatan', 'puskesmas'], AsistenKinerja::saranBidang('Peraturan Bupati Contoh Nomor 1 Tahun 2026 tentang Tarif Layanan Puskesmas'));
        $this->assertSame(['Hukum Administrasi Negara', 'anggaran'], AsistenKinerja::saranBidang('Peraturan Daerah Contoh tentang Anggaran Pendapatan dan Belanja Daerah'));
        $this->assertSame(['Hukum Tata Negara', 'desa'], AsistenKinerja::saranBidang('Peraturan Bupati Contoh tentang Batas Desa di Kecamatan Satu'));
        $this->assertSame([AsistenKinerja::BIDANG_BAWAAN, ''], AsistenKinerja::saranBidang('Peraturan Bupati Contoh tentang Sesuatu yang Belum Dikenal'));
        // The type in front of "tentang" does not decide: "Peraturan Daerah" holds the word "daerah", not a subject
        $this->assertNotSame('Hukum Tata Negara', AsistenKinerja::saranBidang('Peraturan Daerah Kabupaten Contoh tentang Pajak Daerah')[0]);
    }

    public function testRareWordsDecideWhichDraftBelongsToWhichRegulation()
    {
        $merawang = AsistenKinerja::kata('Peraturan Bupati Contoh Nomor 7 Tahun 2026 tentang Batas Desa di Wilayah Kecamatan Merawang');
        $draftMerawang = AsistenKinerja::kata('Penjelasan Rancangan Peraturan Bupati tentang Batas Desa Kecamatan Merawang');
        $draftPemali = AsistenKinerja::kata('Penjelasan Rancangan Peraturan Bupati tentang Batas Desa di Wilayah Kecamatan Pemali');
        $weights = AsistenKinerja::bobot([$merawang, $draftMerawang, $draftPemali,
            AsistenKinerja::kata('tentang Batas Desa Kecamatan Puding'), AsistenKinerja::kata('tentang Batas Desa Kecamatan Sungailiat')]);

        $right = AsistenKinerja::kemiripan($merawang, $draftMerawang, $weights);
        $wrong = AsistenKinerja::kemiripan($merawang, $draftPemali, $weights);
        $this->assertGreaterThan($wrong + AsistenKinerja::SELISIH, $right);
        $this->assertSame(1.0, AsistenKinerja::kemiripan(AsistenKinerja::kata('X tentang Pajak Daerah'), AsistenKinerja::kata('Rancangan tentang Pajak Daerah')));
        $this->assertSame(0.0, AsistenKinerja::kemiripan([], $merawang));
    }

    public function testSuggestedDraftIsLinkedOnlyWhenBothSidesAreValid()
    {
        $puu = $this->document(1, 'PERATURAN DAERAH KABUPATEN', 'Peraturan Daerah Contoh Nomor 2 Tahun 1997 tentang Pengelolaan Barang Milik Daerah');
        $na = $this->document(2, 'NASKAH AKADEMIK', 'Naskah Akademik Rancangan Peraturan Daerah tentang Pengelolaan Barang Milik Daerah');
        $other = $this->document(2, 'NASKAH AKADEMIK', 'Naskah Akademik Rancangan Peraturan Bupati tentang Pengelolaan Barang Milik Daerah');
        $news = $this->document(3, 'ARTIKEL', 'Artikel tentang Pengelolaan Barang Milik Daerah');

        $row = current(array_filter(AsistenKinerja::saranTautan(self::YEAR), static fn ($r) => $r['id'] === $puu));
        $this->assertSame([$na], array_column($row['saran'], 'id'), 'a draft of a Peraturan Bupati is no draft of a Perda');
        $this->assertTrue($row['saran'][0]['yakin']);

        $this->assertSame(1, AsistenKinerja::tautkan(["$puu:$na", "$puu:$na", "$puu:$news", "$na:$puu", 'x:1', "$puu:999999"]));
        $this->assertSame(0, AsistenKinerja::tautkan(["$puu:$na"]), 'an existing link is not made twice');
        $after = current(array_filter(AsistenKinerja::saranTautan(self::YEAR), static fn ($r) => $r['id'] === $puu));
        $this->assertSame([], $after['saran']);
        $this->assertNotContains($other, array_column($after['saran'], 'id'));
    }

    public function testOnlyKnownFieldsAreSavedOnRegulations()
    {
        $puu = $this->document(1, 'PERATURAN BUPATI', 'Peraturan Bupati Contoh tentang Tarif Puskesmas');
        $mono = $this->document(2, 'NASKAH AKADEMIK', 'Naskah tentang Puskesmas');
        $this->assertSame([$puu], array_column(AsistenKinerja::tanpaBidang(self::YEAR), 'id'));

        $saved = AsistenKinerja::simpanBidang([$puu => 'Hukum Kesehatan', $mono => 'Hukum Kesehatan', '1 or 1=1' => 'Hukum Kesehatan', 'x' => 'Bidang Palsu']);
        $this->assertSame(1, $saved);
        $this->assertSame('Hukum Kesehatan', (new \yii\db\Query())->select('bidang_hukum')->from('document')->where(['id' => $puu])->scalar());
        $this->assertSame([], AsistenKinerja::tanpaBidang(self::YEAR));
        $this->assertSame(0, AsistenKinerja::simpanBidang([$puu => 'Bidang Palsu']));
    }

    private function document(int $type, string $jenis, string $title): int
    {
        Yii::$app->db->createCommand()->insert('document', [
            'tipe_dokumen' => $type, 'jenis_peraturan' => $jenis, 'judul' => $title, 'tahun_terbit' => (string) self::YEAR, 'is_publish' => 1,
        ])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }
}
