<?php

namespace common\tests\unit\components;

use backend\components\Penyimpanan;
use Codeception\Test\Unit;
use common\components\DocumentCounter;
use common\components\LibreTranslate;
use common\components\TerjemahanMesin;
use console\controllers\TerjemahController;
use frontend\components\Terjemahan;
use Yii;

/** Machine translation: cache lookup, fallback to Indonesian, sanitising, batch selection, client (no network). */
class TerjemahanMesinTest extends Unit
{
    private $transaction;
    private string $language;
    private array $files = [];

    protected function _before()
    {
        $this->transaction = Yii::$app->db->beginTransaction();
        $this->language = Yii::$app->language;
        putenv('LIBRETRANSLATE_URL=http://127.0.0.1:5000');
        TerjemahanMesin::lupakan();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
        Yii::$app->language = $this->language;
        putenv('LIBRETRANSLATE_URL');
        TerjemahanMesin::lupakan();
        foreach ($this->files as $name) {
            @unlink(Penyimpanan::folder() . $name);
        }
    }

    public function testKeyDependsOnFormatAndText()
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', TerjemahanMesin::kunci('Perda'));
        $this->assertSame(TerjemahanMesin::kunci('Perda'), TerjemahanMesin::kunci('Perda', 'text'));
        $this->assertNotSame(TerjemahanMesin::kunci('Perda'), TerjemahanMesin::kunci('Perda', 'html'));
        $this->assertNotSame(TerjemahanMesin::kunci('Perda'), TerjemahanMesin::kunci('Perda '));
    }

    public function testStoredTranslationIsShownElseTheIndonesianOriginal()
    {
        TerjemahanMesin::simpan('Peraturan Daerah Uji', 'text', 'en', " <b>Regional</b>\n Test &amp; Regulation ");
        Yii::$app->language = 'en';

        $this->assertSame('Regional Test & Regulation', TerjemahanMesin::cari('Peraturan Daerah Uji'));
        $this->assertSame('<span lang="en">Regional Test &amp; Regulation</span>', Terjemahan::sebaris('Peraturan Daerah Uji'));
        $this->assertStringContainsString('<p lang="id">Peraturan Daerah Uji</p>', Terjemahan::asli('Peraturan Daerah Uji'));
        $this->assertNull(TerjemahanMesin::cari('Peraturan Daerah Uji', 'html'), 'the format is part of the key');

        // Not translated (yet): the original, marked as Indonesian, and no label
        $this->assertNull(TerjemahanMesin::cari('Judul <baru>'));
        $this->assertSame('<span lang="id">Judul &lt;baru&gt;</span>', Terjemahan::sebaris('Judul <baru>'));
        $this->assertSame('', Terjemahan::asli('Judul <baru>'));

        // Another language, Indonesian pages, and the switch off: nothing translated, Indonesian pages unchanged
        Yii::$app->language = 'zh-CN';
        $this->assertNull(TerjemahanMesin::cari('Peraturan Daerah Uji'));
        Yii::$app->language = 'id';
        $this->assertNull(TerjemahanMesin::cari('Peraturan Daerah Uji'));
        $this->assertSame('Peraturan Daerah Uji', Terjemahan::sebaris('Peraturan Daerah Uji'));
        Yii::$app->language = 'en';
        putenv('LIBRETRANSLATE_URL=');
        TerjemahanMesin::lupakan();
        $this->assertNull(TerjemahanMesin::cari('Peraturan Daerah Uji'));
    }

    public function testHtmlIsSanitisedBeforeStoringAndOnOutput()
    {
        $original = '<p>Isi berita uji</p>';
        TerjemahanMesin::simpan($original, 'html', 'en', '<p onclick="steal()">News body</p><script>alert(1)</script><a href="javascript:x()">link</a>');
        $stored = Yii::$app->db->createCommand('SELECT teks FROM terjemahan_mesin WHERE sumber_hash = :h', [':h' => TerjemahanMesin::kunci($original, 'html')])->queryScalar();
        $this->assertStringNotContainsString('script', $stored);
        $this->assertStringNotContainsString('onclick', $stored);
        $this->assertStringNotContainsString('javascript:', $stored);
        $this->assertStringContainsString('News body', $stored);

        Yii::$app->language = 'en';
        $html = Terjemahan::blok($original);
        $this->assertStringContainsString('<div class="prose" lang="en"><p>News body</p>', $html);
        $this->assertStringContainsString('<details class="mt">', $html);
        $this->assertStringContainsString('<div class="prose" lang="id"><p>Isi berita uji</p></div>', $html);
        $this->assertStringNotContainsString('<details', Terjemahan::blok('<p>Belum diterjemahkan</p>'));
    }

    public function testOnlyPublishedTextsAreQueuedAndOnlyOnce()
    {
        $published = $this->document('Peraturan Uji Terbit Terjemah', 1);
        $this->document('Peraturan Uji Draf Terjemah', 0);
        Yii::$app->db->createCommand()->insert('data_subyek', ['id_dokumen' => $published, 'subyek' => 'Subjek Uji Terjemah', 'tipe_subyek' => 'Topik', 'jenis_subyek' => 'Topik'])->execute();
        Yii::$app->db->createCommand()->insert('berita', ['tanggal' => '2026-12-23', 'judul' => 'Berita Uji Terbit', 'isi' => '<p>Isi terbit</p>', 'status' => 1])->execute();
        Yii::$app->db->createCommand()->insert('berita', ['tanggal' => '2026-12-23', 'judul' => 'Berita Uji Draf', 'isi' => '<p>Isi draf</p>', 'status' => 0])->execute();

        $sumber = TerjemahanMesin::sumber();
        $this->assertContains(['Peraturan Uji Terbit Terjemah', 'text'], $sumber);
        $this->assertContains(['Subjek Uji Terjemah', 'text'], $sumber);
        $this->assertContains(['Berita Uji Terbit', 'text'], $sumber);
        $this->assertContains(['<p>Isi terbit</p>', 'html'], $sumber);
        $this->assertNotContains(['Peraturan Uji Draf Terjemah', 'text'], $sumber);
        $this->assertNotContains(['Berita Uji Draf', 'text'], $sumber);
        $this->assertNotContains(['<p>Isi draf</p>', 'html'], $sumber);
        $this->assertSame(count($sumber), count(array_unique(array_map(static fn ($s) => $s[0] . $s[1], $sumber))), 'each text once');

        TerjemahanMesin::simpan('Peraturan Uji Terbit Terjemah', 'text', 'en', 'Published Test Regulation');
        $this->assertNotContains(['Peraturan Uji Terbit Terjemah', 'text'], TerjemahanMesin::belum($sumber, 'en'));
        $this->assertContains(['Peraturan Uji Terbit Terjemah', 'text'], TerjemahanMesin::belum($sumber, 'zh-CN'));
    }

    public function testCapitalsAreSentInSentenceCaseAndGarbageIsNotShown()
    {
        $this->assertSame('Peraturan daerah', TerjemahanMesin::siapkan('PERATURAN DAERAH', 'text'));
        $this->assertSame('Peraturan Daerah tentang APBD', TerjemahanMesin::siapkan('Peraturan Daerah tentang APBD', 'text'));
        $this->assertSame('<P>ABCD</P>', TerjemahanMesin::siapkan('<P>ABCD</P>', 'html'));
        $this->assertSame('DPR', TerjemahanMesin::siapkan('DPR', 'text'), 'short acronyms stay');

        $this->assertSame('', TerjemahanMesin::bersihkan('_', 'text'));
        $this->assertSame('', TerjemahanMesin::bersihkan('= = sync, corrected by elderman = = @ elder _ man', 'text'));
        $this->assertSame('', TerjemahanMesin::bersihkan('<p>===同步=====</p>', 'html'));
        $this->assertSame('District Rule Number 3', TerjemahanMesin::bersihkan('District Rule Number 3 · Global Voices', 'text'));
        $this->assertSame('特斯拉', TerjemahanMesin::bersihkan('特斯拉Name', 'text'));
        $this->assertSame('<p>特斯拉</p>', TerjemahanMesin::bersihkan('<p>特斯拉Name</p>', 'html'));
        $this->assertSame('Brand Name', TerjemahanMesin::bersihkan('Brand Name', 'text'));

        // Garbage is stored empty: not sent again, and the page shows Indonesian
        TerjemahanMesin::simpan('HUKUM ACARA', 'text', 'en', '_');
        Yii::$app->language = 'en';
        $this->assertNull(TerjemahanMesin::cari('HUKUM ACARA'));
        $this->assertSame([], TerjemahanMesin::belum([['HUKUM ACARA', 'text']], 'en'));
    }

    public function testRequestsAreSplitByFormatCountAndLength()
    {
        $groups = TerjemahanMesin::kelompok([['a', 'text'], ['b', 'text'], ['<p>c</p>', 'html'], ['d', 'text'], [str_repeat('x', 50), 'text']], 2, 40);
        $this->assertSame([['text', ['a', 'b']], ['text', ['d']], ['text', [str_repeat('x', 50)]], ['html', ['<p>c</p>']]], $groups);
    }

    public function testClientRetriesWhatMayPassAndRefusesBadAnswers()
    {
        $calls = [];
        $answers = [[0, 'Connection refused'], [503, ''], [200, '{"translatedText":["Regional Regulation"]}'], [200, '{"translatedText":["x"]}']];
        $client = $this->client(static function ($method, $url, $body) use (&$calls, &$answers) {
            $calls[] = [$method, $url, json_decode($body, true)];

            return array_shift($answers);
        });
        $this->assertSame(['Regional Regulation'], $client->terjemahkan(['Peraturan Daerah'], 'en'));
        $this->assertCount(3, $calls);
        $this->assertSame(['POST', 'http://127.0.0.1:5000/translate'], array_slice($calls[0], 0, 2));
        $this->assertSame(['q' => ['Peraturan Daerah'], 'source' => 'id', 'target' => 'en', 'format' => 'text', 'api_key' => 'rahasia'], $calls[0][2]);
        $client->terjemahkan(['Perda'], 'zh', 'text', ['Peraturan Daerah' => '地方条例']);
        $this->assertSame(['Peraturan Daerah' => '地方条例'], $calls[3][2]['glossary']);

        $refused = 0;
        $client = $this->client(static function () use (&$refused) {
            $refused++;

            return [400, '{"error":"Invalid request"}'];
        });
        try {
            $client->terjemahkan(['x'], 'en');
            $this->fail('400 must not pass');
        } catch (\RuntimeException $e) {
            $this->assertSame(400, $e->getCode());
            $this->assertSame(1, $refused, 'a refused request is not retried');
            $this->assertStringNotContainsString('rahasia', $e->getMessage());
        }

        foreach (['{"translatedText":["a","b"]}', '{"translatedText":"a"}', 'not json', '{"translatedText":["' . str_repeat('z', 600) . '"]}'] as $bad) {
            try {
                $this->client(static fn () => [200, $bad])->terjemahkan(['x'], 'en');
                $this->fail("accepted: $bad");
            } catch (\UnexpectedValueException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testConsoleRunTranslatesNewTextsOnce()
    {
        $id = $this->document('Peraturan Uji Konsol Terjemah', 1);
        $requests = 0;
        $controller = new TerjemahController('terjemah', Yii::$app);
        $controller->klien = $this->client(static function ($method, $url, $body) use (&$requests) {
            $requests++;
            $data = json_decode($body, true);

            return [200, json_encode(['translatedText' => array_map(static fn ($t) => strtoupper($data['target']) . ': ' . strip_tags($t), $data['q'])])];
        });

        ob_start();
        $this->assertSame(0, $controller->actionIsi(100000, 600));
        $this->assertGreaterThan(0, $requests);
        $requests = 0;
        $this->assertSame(0, $controller->actionIsi(100000, 600));
        ob_end_clean();
        $this->assertSame(0, $requests, 'nothing is sent twice');

        Yii::$app->language = 'zh-CN';
        $this->assertSame('ZH: Peraturan Uji Konsol Terjemah', TerjemahanMesin::cari('Peraturan Uji Konsol Terjemah'));
        $this->assertNotNull($id);
    }

    public function testTranslatedPdfIsStoredListedAndDownloadable()
    {
        $source = $this->file('uji-terjemah-sumber.pdf', "%PDF-1.4\n1 0 obj << /Type /Font >> endobj\n%%EOF");
        $scan = $this->file('uji-terjemah-pindai.pdf', "%PDF-1.4\n1 0 obj << /Type /XObject /Subtype /Image >> endobj\n%%EOF");
        $this->assertTrue(TerjemahController::adaTeks(Penyimpanan::folder() . $source));
        $this->assertFalse(TerjemahController::adaTeks(Penyimpanan::folder() . $scan));

        $id = $this->document('Peraturan Uji Berkas Terjemah', 1);
        Yii::$app->db->createCommand()->insert('data_lampiran', ['id_dokumen' => $id, 'judul_lampiran' => 'Uji', 'dokumen_lampiran' => $source, 'urutan' => 1])->execute();
        $this->assertSame([$source, ''], TerjemahController::antreBerkas('en')[$id] ?? null);

        $urls = [];
        $controller = new TerjemahController('terjemah', Yii::$app);
        $controller->klien = $this->client(static function ($method, $url) use (&$urls) {
            $urls[] = "$method $url";

            return $method === 'POST'
                ? [200, '{"translatedFileUrl":"http://elsewhere.example/x/download_file/abc-uji.pdf"}']
                : [200, "%PDF-1.4\ntranslated\n%%EOF"];
        });
        ob_start();
        $this->assertSame(0, $controller->actionBerkas('en', 1, 600));
        ob_end_clean();
        $this->assertContains('GET http://127.0.0.1:5000/download_file/abc-uji.pdf', $urls, 'only the file name is taken from the answer');

        $copy = TerjemahanMesin::berkas($id, $source)['en'] ?? null;
        $this->assertNotNull($copy);
        $this->files[] = $copy;
        $this->assertStringContainsString('-terjemahan-mesin-en', $copy);
        $this->assertStringStartsWith('%PDF-', file_get_contents(Penyimpanan::folder() . $copy));
        $this->assertArrayNotHasKey($id, TerjemahController::antreBerkas('en'));
        $this->assertTrue(DocumentCounter::fileBelongsToDocument($id, $copy));
        $this->assertStringStartsWith('Terjemahan mesin', Penyimpanan::dipakaiDi($copy)[0]['label']);
        $this->assertSame([], TerjemahanMesin::berkas($id, 'pdf-lain.pdf'), 'hidden once the first PDF changes');
    }

    private function client(callable $transport): LibreTranslate
    {
        $client = new LibreTranslate('http://127.0.0.1:5000', 'rahasia', $transport);
        $client->jeda = 0;

        return $client;
    }

    private function document(string $title, int $published): int
    {
        Yii::$app->db->createCommand()->insert('document', ['tipe_dokumen' => 1, 'judul' => $title, 'jenis_peraturan' => 'PERATURAN DAERAH', 'is_publish' => $published])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }

    private function file(string $name, string $bytes): string
    {
        file_put_contents(Penyimpanan::folder() . $name, $bytes);
        $this->files[] = $name;

        return $name;
    }
}
