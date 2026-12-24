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
}
