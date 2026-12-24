<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use frontend\components\Tentang;

class TentangTest extends Unit
{
    public function testRegulationsNamedInTheTextComeOnceAndOldestFirst(): void
    {
        $html = '<p>Sesuai Peraturan Menteri Hukum dan HAM Nomor 8 Tahun 2019 tentang Standar, dicabut dengan <b>Peraturan Presiden</b>&nbsp;Nomor 33 Tahun 2012.'
            . ' Peraturan Menteri Hukum dan Hak Asasi Manusia Nomor 8 Tahun 2019. Rapat tahun 1974, Peraturan Daerah Kabupaten Bangka Barat Nomor 4 Tahun 2008.</p>';
        $hasil = Tentang::peraturan($html);
        $this->assertSame([
            'Peraturan Daerah Kabupaten Bangka Barat Nomor 4 Tahun 2008',
            'Peraturan Presiden Nomor 33 Tahun 2012',
            'Peraturan Menteri Hukum dan HAM Nomor 8 Tahun 2019',
        ], array_column($hasil, 'nama'));
        $this->assertSame([null, null, null], array_column($hasil, 'dokumen'), 'another regency is never linked to ours');
        $this->assertSame([], Tentang::peraturan(null));
    }

    public function testHeadingsStartAtH2AndDeadLinksBecomeText(): void
    {
        [$html, $isi] = Tentang::rapikan('<h4>Sejarah é 中文</h4><p>a <a href="#">b</a> <a href="/x">c</a></p><h5>Anak</h5><h4></h4><h4>Dasar</h4>');
        $this->assertSame(['bagian-0' => 'Sejarah é 中文', 'bagian-3' => 'Dasar'], $isi);
        $this->assertStringContainsString('<h3 id="bagian-1">Anak</h3>', $html);
        $this->assertStringContainsString('a b <a href="/x">c</a>', $html);
        $this->assertStringNotContainsString('akar', $html);
    }
}
