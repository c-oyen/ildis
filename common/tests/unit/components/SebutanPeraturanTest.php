<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use frontend\components\SebutanPeraturan;
use frontend\models\Dokumen;

class SebutanPeraturanTest extends Unit
{
    private function perbup(): Dokumen
    {
        foreach (Dokumen::find()->where(['is_publish' => 1, 'jenis_peraturan' => 'PERATURAN BUPATI'])->orderBy(['id' => SORT_DESC])->each() as $d) {
            if (ctype_digit((string) $d->nomor_peraturan) && SebutanPeraturan::dokumen('Peraturan Bupati Bangka', (int) $d->nomor_peraturan, (int) $d->tahun_terbit)?->id === $d->id) {
                return $d;
            }
        }
        $this->fail('no unambiguous regulation in the test data');
    }

    public function testTheNamedRegulationBecomesALinkAndTheRestIsEncoded(): void
    {
        $tujuan = $this->perbup();
        $nama = "Peraturan Bupati Bangka Nomor {$tujuan->nomor_peraturan} Tahun {$tujuan->tahun_terbit}";
        $lama = new Dokumen(['tahun_terbit' => $tujuan->tahun_terbit - 1]);
        $lama->id = 999999999;
        $html = SebutanPeraturan::tautkan("<script>é $nama & lain", $lama, true);
        $this->assertStringStartsWith('&lt;script&gt;é <a href="', $html);
        $this->assertStringEndsWith(">$nama</a> &amp; lain", $html);

        $this->assertStringNotContainsString('<a', SebutanPeraturan::tautkan($nama, $lama, false), 'a regulation cannot revoke a later one');
        $this->assertStringNotContainsString('<a', SebutanPeraturan::tautkan($nama, $tujuan, true), 'not to itself');
    }

    public function testSeveralNamesInOneNote(): void
    {
        $cari = SebutanPeraturan::cari('1. Peraturan Bupati Bangka Nomor 75 Tahun 2020; 2. Peraturan Bupati Bangka No. 105 Tahun 2021 dan dinyatakan tidak berlaku');
        $this->assertSame([[75, 2020], [105, 2021]], array_map(static fn ($c) => [$c['nomor'], $c['tahun']], $cari));
        $this->assertSame([], SebutanPeraturan::cari('dan dinyatakan tidak berlaku'));
        $this->assertNull(SebutanPeraturan::dokumen('Peraturan Bupati Bangka Selatan', 1, 2020));
    }
}
