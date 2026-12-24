<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use frontend\components\PencarianPintar;
use frontend\components\Taksonomi;
use Yii;

class PencarianPintarTest extends Unit
{
    private const JENIS = ['PERATURAN BUPATI', 'PERATURAN DAERAH KABUPATEN', 'NASKAH AKADEMIK', 'PUTUSAN'];

    /** @dataProvider kalimat */
    public function testReadsTypeNumberAndYear(string $teks, ?string $jenis, ?string $nomor, ?string $tahun, array $kata = [], ?bool $pasti = null): void
    {
        $hasil = PencarianPintar::urai($teks, self::JENIS, ['Hukum Kesehatan']);

        $this->assertSame([$jenis, $nomor, $tahun, $kata], [$hasil['jenis'], $hasil['nomor'], $hasil['tahun'], array_map(static fn ($k) => $k['teks'][0], $hasil['kata'])]);
        if ($pasti !== null) {
            $this->assertSame($pasti, $hasil['tahunPasti']);
        }
    }

    public static function kalimat(): array
    {
        return [
            ['perbup 38 2026', 'PERATURAN BUPATI', '38', '2026', [], true],
            ['Perbup No. 38/2026', 'PERATURAN BUPATI', '38', '2026'],
            ['perbup bangka nomor 14A tahun 2016', 'PERATURAN BUPATI', '14a', '2016', ['bangka']],
            ['38/2026', null, '38', '2026'],
            ['perda pajak 2024', 'PERATURAN DAERAH', null, '2024', ['pajak'], false],
            ['perbup 2026', 'PERATURAN BUPATI', null, '2026', [], true],
            ['pajak dan retribusi', null, null, null, ['pajak', 'retribusi']],
            ['tarif 10 persen', null, null, null, ['tarif', '10', 'persen']],
            ['raperda desa', 'RANCANGAN PERATURAN', null, null, ['peraturan daerah', 'desa']],
            ['keputusan dprd nomor 100.3.7/06 tahun 2025', 'KEPUTUSAN DPRD', '100.3.7/06', '2025'],
            ['regent regulation 38 2026', 'PERATURAN BUPATI', '38', '2026'],
            ['县长条例第38号2026年', 'PERATURAN BUPATI', '38', '2026'],
            ['health law', null, null, null, ['hukum kesehatan']],
            ['superbupati', null, null, null, ['superbupati']],
            ['dan', null, null, null],
            ["'\"%_\\ ()[]~#", null, null, null],
            ['', null, null, null],
        ];
    }

    public function testAbbreviationAlsoMatchesTheWordsWrittenOut(): void
    {
        $this->assertSame(['apbd', 'anggaran pendapatan dan belanja daerah'], PencarianPintar::urai('APBD')['kata'][0]['teks']);
    }

    public function testEveryJdihnTypeHasBothTranslationsAndKeepsItsValue(): void
    {
        $kamus = require Yii::getAlias('@frontend/messages/taksonomi.php');
        foreach ($kamus as $nilai => $nama) {
            $this->assertCount(2, array_filter($nama), $nilai);
            $this->assertMatchesRegularExpression('/\p{Han}/u', $nama[1], $nilai);
        }

        $bahasa = Yii::$app->language;
        try {
            Yii::$app->language = 'en';
            $this->assertSame(['PERATURAN BUPATI' => 'Regent Regulation'], Taksonomi::pilihan(['PERATURAN BUPATI']));
            $this->assertSame('<span lang="id">Jenis &lt;Baru&gt;</span>', Taksonomi::label('Jenis <Baru>'));
            Yii::$app->language = 'id';
            $this->assertSame('Peraturan DPRD Kabupaten', Taksonomi::nama('PERATURAN DPRD KABUPATEN'));
            $this->assertSame('Rancangan Peraturan Perundang-undangan', Taksonomi::nama('RANCANGAN PERATURAN PERUNDANG-UNDANGAN'));
        } finally {
            Yii::$app->language = $bahasa;
        }
    }
}
