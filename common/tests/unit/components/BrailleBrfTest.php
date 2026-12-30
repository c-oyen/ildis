<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\BrailleBrf;
use Yii;
use yii\web\Response;

class BrailleBrfTest extends Unit
{
    protected function _after()
    {
        if (Yii::$app->has('request')) {
            Yii::$app->request->headers->remove('If-None-Match');
        }
        if (Yii::$app->has('response')) {
            Yii::$app->response->clear();
        }
    }

    public function testLettersCapitalsAndAllCaps(): void
    {
        $this->assertSame('PERATURAN', trim(BrailleBrf::konversi('peraturan')));
        $this->assertSame(',PERATURAN', trim(BrailleBrf::konversi('Peraturan')));
        $this->assertSame(',,BAB ,I', trim(BrailleBrf::konversi('BAB I')));
        $this->assertSame(',,DPRD ,BANGKA', trim(BrailleBrf::konversi('DPRD Bangka')));
        $this->assertSame(',,BAB ,,IV', trim(BrailleBrf::konversi('BAB IV')));
        $this->assertSame(',P,D,FS', trim(BrailleBrf::konversi('PDFs')));
    }

    public function testIndonesianNumbersSeparatorsAndLetterSign(): void
    {
        $this->assertSame('#BJBF', trim(BrailleBrf::konversi('2026')));
        $this->assertSame("#A'JJJ'JJJ1JJ", trim(BrailleBrf::konversi('1.000.000,00')));
        $this->assertSame("#AJJ'C'G/#JA", trim(BrailleBrf::konversi('100.3.7/01')));
        $this->assertSame('#AF;A', trim(BrailleBrf::konversi('16a')));
        $this->assertSame('#AFK', trim(BrailleBrf::konversi('16k')));
        $this->assertSame('7#A7', trim(BrailleBrf::konversi('(1)')));
        $this->assertSame(',PASAL #A4', trim(BrailleBrf::konversi('Pasal 1.')));
    }

    public function testPunctuationDiacriticsLigaturesAndAsciiOnlyOutput(): void
    {
        $out = BrailleBrf::konversi('Pasal 1: "Apa?" Ya! — 50% (ﬁnal, café, ﬂag, ﬀ).');
        $this->assertMatchesRegularExpression('/^[\x20-\x5F\r\n\f]+$/', $out);
        foreach (explode("\r\n", $out) as $line) {
            $this->assertLessThanOrEqual(BrailleBrf::LEBAR, strlen($line));
        }

        $flat = str_replace("\r\n", ' ', trim($out));
        $this->assertSame(',PASAL #A3 8,APA80 ,YA6 - #EJ.0 7FINAL1 CAFE1 FLAG1 FF74', $flat);

        // Non-ASCII symbols, emojis, and invalid UTF-8 bytes never leak outside 0x20-0x5F
        $dirty = BrailleBrf::konversi("Perda \xFF\xFE “Bangka” – ‘2026’ 🎉 é\u{0301} 中文");
        $this->assertMatchesRegularExpression('/^[\x20-\x5F\r\n\f]*$/', $dirty);
        $this->assertStringContainsString("8,BANGKA0 - '#BJBF'", $dirty);
        $this->assertSame('', BrailleBrf::konversi("   \n\t  🎉  "));
    }

    public function testWrappingAndPagination40x25(): void
    {
        $paragraph = implode(' ', array_fill(0, 120, 'peraturan'));
        $out = BrailleBrf::konversi($paragraph);
        $pages = explode("\f", $out);
        $this->assertGreaterThan(1, count($pages));
        foreach ($pages as $page) {
            $lines = explode("\r\n", rtrim($page, "\r\n"));
            $this->assertLessThanOrEqual(BrailleBrf::BARIS, count($lines));
            foreach ($lines as $line) {
                $this->assertLessThanOrEqual(BrailleBrf::LEBAR, strlen($line));
            }
        }

        // Words longer than 40 cells are split cleanly without exceeding LEBAR
        $longToken = BrailleBrf::konversi(str_repeat('a', 95));
        $longLines = explode("\r\n", $longToken);
        $this->assertCount(3, $longLines);
        $this->assertSame(40, strlen($longLines[0]));
        $this->assertSame(40, strlen($longLines[1]));
        $this->assertSame(15, strlen($longLines[2]));
    }

    public function testSusunAndGantiHeaderPreservesBodyVerbatim(): void
    {
        $awal = BrailleBrf::susun(['Judul: Perda 1', 'Status: Berlaku'], "Pasal 1\nIsi peraturan.");
        $this->assertStringContainsString("\f", $awal);
        [, $bodyAwal] = explode("\f", $awal, 2);

        $baru = BrailleBrf::gantiHeader($awal, ['Judul: Perda 1', 'Status: Tidak Berlaku']);
        [$headerBaru, $bodyBaru] = explode("\f", $baru, 2);
        $this->assertSame($bodyAwal, $bodyBaru);
        $this->assertStringContainsString(',TIDAK ,BERLAKU', $headerBaru);

        // Edge case: existing file has no form-feed (metadata-only)
        $tanpaIsi = BrailleBrf::susun(['Judul: Perda 2']);
        $updated = BrailleBrf::gantiHeader($tanpaIsi, ['Judul: Perda 2', 'Status: Tidak Berlaku']);
        $this->assertStringNotContainsString("\f", $updated);
        $this->assertStringContainsString(',TIDAK ,BERLAKU', $updated);

        // Edge case: header longer than 25 lines stays on Page 1 with no internal form-feed
        $longHeader = array_map(static fn (int $n) => "Baris $n", range(1, 30));
        $capped = BrailleBrf::susun($longHeader, 'Pasal 1');
        $parts = explode("\f", $capped);
        $this->assertCount(2, $parts);
        $this->assertLessThanOrEqual(BrailleBrf::BARIS, count(explode("\r\n", $parts[0])));
    }

    public function testDariHtmlPreservesParagraphsAndLists(): void
    {
        $html = '<h2>Judul</h2><p>Satu &amp; dua.</p><ul><li>Item A</li><li><p>Item B</p></li></ul><script>alert(1)</script>';
        $plain = BrailleBrf::dariHtml($html);
        $this->assertStringContainsString("Judul\n\nSatu & dua.", $plain);
        $this->assertStringContainsString("- Item A\n- Item B", $plain);
        $this->assertStringNotContainsString('alert', $plain);
        $this->assertSame('', BrailleBrf::dariHtml(null));
        $this->assertSame('', BrailleBrf::dariHtml('   '));
    }

    public function testKirimSetsSafeHeadersSanitizesFilenameAndHandles304(): void
    {
        $brf = BrailleBrf::konversi('Peraturan Daerah Nomor 1 Tahun 2026');
        $response = BrailleBrf::kirim($brf, '../Perda "Bangka" #1.BRF');

        $this->assertSame(Response::FORMAT_RAW, $response->format);
        $this->assertSame(200, $response->statusCode);
        $this->assertSame($brf, $response->content);
        $this->assertSame('text/plain; charset=US-ASCII', $response->headers->get('Content-Type'));
        $this->assertSame('attachment; filename="perda-bangka-1.brf"', $response->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('public, max-age=3600', $response->headers->get('Cache-Control'));

        $etag = $response->headers->get('ETag');
        $this->assertNotEmpty($etag);
        $this->assertSame('"' . md5($brf) . '"', $etag);

        // Matching If-None-Match returns 304 with empty body
        Yii::$app->request->headers->set('If-None-Match', $etag);
        $cached = BrailleBrf::kirim($brf, 'berita-1.brf');
        $this->assertSame(304, $cached->statusCode);
        $this->assertSame('', $cached->content);

        // Custom ETag and weak ETag list match
        Yii::$app->request->headers->set('If-None-Match', '"other", W/"versi-2"');
        $weakMatch = BrailleBrf::kirim($brf, 'berita-1', 'versi-2');
        $this->assertSame(304, $weakMatch->statusCode);
        $this->assertSame('attachment; filename="berita-1.brf"', $weakMatch->headers->get('Content-Disposition'));
    }
}
