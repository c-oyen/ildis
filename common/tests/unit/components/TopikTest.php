<?php

namespace common\tests\unit\components;

use backend\components\SaranSubjek;
use Codeception\Test\Unit;
use common\components\Topik;
use Yii;

/** Topics staff edit, and the subjects suggested from a title. */
class TopikTest extends Unit
{
    public function testKeywordsAreReadAsWholeWords(): void
    {
        $this->assertSame(['bphtb', 'pajak bumi'], Topik::pecah(' BPHTB, ,pajak  bumi,bphtb'));
        Yii::$app->db->createCommand()->insert('{{%topik}}', ['nama' => 'Uji zirkon', 'kata' => 'zirkon', 'kata_kunci' => 'kuarsit, c++', 'tampil' => 0])->execute();

        $this->assertSame(['Uji zirkon' => 'kuarsit'], Topik::subjekUntuk('Perbup tentang Kuarsit'));
        $this->assertSame([], Topik::subjekUntuk('Perbup tentang Kuarsitan'));
        $this->assertSame(['Uji zirkon' => 'c++'], Topik::subjekUntuk('Perbup tentang (C++)'), 'keywords are text, not a pattern');
        $this->assertNotContains('Uji zirkon', array_column(Topik::daftar(), 'nama'), 'hidden on the home page');
    }

    public function testSubjectIsFoundByTheSearchWordOfItsTopic(): void
    {
        $this->assertNotEmpty(Topik::daftar(true));
        foreach (Topik::daftar(true) as $topik) {
            $this->assertNotFalse(mb_stripos(Topik::subjek($topik), $topik['kata']));
            $this->assertArrayHasKey($topik['ikon'], Topik::IKON);
        }
    }

    public function testSuggestedSubjectsAreSavedOnce(): void
    {
        $judul = 'Peraturan Bupati Uji Nomor 1 Tahun 2026 tentang Tata Cara Pengenaan BPHTB';
        Yii::$app->db->createCommand()->insert('document', ['tipe_dokumen' => 1, 'judul' => $judul, 'is_publish' => 0])->execute();
        $id = (int) Yii::$app->db->getLastInsertID();
        $this->assertContains('Pajak daerah', array_column(SaranSubjek::untuk($judul, $id), 'subyek'));

        $this->assertSame(2, SaranSubjek::simpan($id, "Pajak daerah\r\n\n  pajak   DAERAH \nBea <b>perolehan</b>\xff"));
        $this->assertSame(['Pajak daerah', 'Bea <b>perolehan</b>?'], SaranSubjek::milik($id));
        $this->assertSame(0, SaranSubjek::simpan($id, 'PAJAK DAERAH'));
        $this->assertNotContains('Pajak daerah', array_column(SaranSubjek::untuk($judul, $id), 'subyek'), 'not suggested again');
        $this->assertSame(20, SaranSubjek::simpan($id, implode("\n", range(1000, 1100))));
    }

    public function testManyRegulationsAreFilledInAtOnce(): void
    {
        $this->assertNotContains('APBD', array_column(SaranSubjek::untuk('Perbup Uji tentang Rumah Swadaya yang Bersumber dari Anggaran Pendapatan dan Belanja Daerah'), 'subyek'));
        $db = Yii::$app->db;
        $ids = [];
        foreach ([[1, 1], [1, 0], [2, 1]] as [$tipe, $terbit]) {
            $db->createCommand()->insert('document', ['tipe_dokumen' => $tipe, 'judul' => 'Perbup Uji Nomor 2 Tahun 1991 tentang Pengenaan BPHTB', 'tahun_terbit' => '1991', 'is_publish' => $terbit])->execute();
            $ids[] = (int) $db->getLastInsertID();
        }
        [$peraturan, $konsep, $monografi] = $ids;
        $baris = array_column(SaranSubjek::tanpaSubjek(1991), null, 'id');
        $this->assertSame([$peraturan], array_values(array_intersect($ids, array_keys($baris))), 'published regulations only');
        $this->assertSame(['Pajak daerah', true], [$baris[$peraturan]['saran'][0]['subyek'], $baris[$peraturan]['saran'][0]['yakin']]);

        $kirim = [$peraturan => ['Pajak daerah', ['x']], $konsep => ['Pajak daerah'], $monografi => ['Pajak daerah'], 'x' => ['a']];
        $this->assertSame(1, SaranSubjek::simpanBanyak($kirim));
        $this->assertSame([['Pajak daerah'], [], []], array_map([SaranSubjek::class, 'milik'], $ids));
        $this->assertSame(0, SaranSubjek::simpanBanyak([$peraturan => ['Lain']]), 'filled in since the page was opened');
        $this->assertArrayNotHasKey($peraturan, array_column(SaranSubjek::tanpaSubjek(1991), null, 'id'));
    }
}
