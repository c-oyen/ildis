<?php

namespace common\tests\unit\components;

use backend\components\Penyimpanan;
use backend\components\UploadGuard;
use Codeception\Test\Unit;
use common\components\DocumentCounter;
use common\components\SafeDownload;
use common\components\VisitorCounter;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;

/**
 * Security, storage, download, and tracking foundations for Braille (.brf & PDF Braille) files.
 */
class BrailleSecurityTest extends Unit
{
    private $transaction;
    /** @var string[] temporary files to remove after each test */
    private array $tempFiles = [];

    protected function _before(): void
    {
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after(): void
    {
        if ($this->transaction !== null && $this->transaction->isActive) {
            $this->transaction->rollBack();
        }
        if (Yii::$app->has('response', true)) {
            $response = Yii::$app->response;
            if (is_array($response->stream) && isset($response->stream[0]) && is_resource($response->stream[0])) {
                @fclose($response->stream[0]);
            }
            $response->clear();
        }
        foreach ($this->tempFiles as $path) {
            @unlink($path);
        }
        $this->tempFiles = [];
    }

    public function testUploadGuardAcceptsValidBrfAndRejectsMalicious(): void
    {
        // Valid ASCII Braille (including tabs, CR/LF, form-feed, and uppercase extension)
        $valid = $this->tempFile(",PERATURAN ,DAERAH #A #BJBF\r\n\f,,BAB ,I\r\n\t,PASAL #A4\r\n");
        $this->assertTrue(UploadGuard::matches($valid, 'perda-1-2026.brf'));
        $this->assertTrue(UploadGuard::matches($valid, 'PERDA-1-2026.BRF'));

        // Valid multi-chunk (> 64 KB) ASCII Braille
        $largeValid = $this->tempFile(str_repeat(",PERATURAN ,DAERAH ,KABUPATEN ,BANGKA\r\n", 2500));
        $this->assertTrue(UploadGuard::matches($largeValid, 'besar.brf'));

        // Empty file and missing file
        $empty = $this->tempFile('');
        $this->assertFalse(UploadGuard::matches($empty, 'kosong.brf'));
        $this->assertFalse(UploadGuard::matches($empty . '.missing', 'tidak-ada.brf'));

        // NUL byte, other control chars, DEL, and UTF-8/binary bytes
        $this->assertFalse(UploadGuard::matches($this->tempFile("PERATURAN\x00DAERAH"), 'nul.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile("PERATURAN\x07DAERAH"), 'ctrl.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile("PERATURAN\x7FDAERAH"), 'del.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile("PERATURAN café\r\n"), 'utf8.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile("\xFF\xD8\xFF\xE0"), 'binary.brf'));

        // PHP and HTML/script tags (case-insensitive)
        $this->assertFalse(UploadGuard::matches($this->tempFile('<?php system("id"); ?>'), 'php.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile('<?= 1 ?>'), 'short-php.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile('<script>alert(1)</script>'), 'xss.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile('<SCRIPT SRC="x"></SCRIPT>'), 'xss-upper.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile('<Html><body>hi</body></html>'), 'html.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile('<!DOCTYPE html>'), 'doctype.brf'));

        // Forbidden tags split right across the 64 KB (65536-byte) streaming chunk boundary
        $this->assertFalse(UploadGuard::matches($this->tempFile(str_repeat('A', 65535) . '<?php'), 'boundary-php.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile(str_repeat('A', 65533) . '<script>'), 'boundary-script.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile(str_repeat('A', 65534) . '<HTML>'), 'boundary-html.brf'));
        $this->assertFalse(UploadGuard::matches($this->tempFile(str_repeat('A', 65532) . '<!doctype'), 'boundary-doctype.brf'));

        // Oversized (> 10 MB)
        $oversized = $this->tempFile(str_repeat('A', 10 * 1024 * 1024 + 1));
        $this->assertFalse(UploadGuard::matches($oversized, 'terlalu-besar.brf'));
    }

    public function testSafeDownloadAllowsBrfWithAsciiAttachmentAndNosniffHeaders(): void
    {
        Yii::$app->response->clear();
        $brfName = 'uji-safe-download-' . uniqid() . '.brf';
        $this->dokumenFile($brfName, ",PERATURAN #A\r\n");

        $response = SafeDownload::sendFile('@common/dokumen', $brfName);

        $this->assertSame('text/plain; charset=US-ASCII', $response->headers->get('Content-Type'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringStartsWith('attachment;', $disposition);
        $this->assertStringContainsString($brfName, $disposition);

        // Non-whitelisted extension remains rejected
        $badName = 'uji-safe-download-' . uniqid() . '.php';
        $this->dokumenFile($badName, '<?php echo 1;');
        $this->expectException(NotFoundHttpException::class);
        SafeDownload::sendFile('@common/dokumen', $badName);
    }

    public function testDocumentCounterAuthorizesPublishedBrailleOnly(): void
    {
        $db = Yii::$app->db;
        $db->createCommand()->insert('{{%document}}', [
            'tipe_dokumen' => 1,
            'judul' => 'Perda Uji Braille Terbit',
            'is_publish' => 1,
        ])->execute();
        $pubId = (int) $db->getLastInsertID();

        $db->createCommand()->insert('{{%dokumen_braille}}', [
            'id_dokumen' => $pubId,
            'berkas_otomatis' => 'braille-pub-auto.brf',
            'sumber_teks' => 'pdf',
            'berkas_brf' => 'braille-pub-petugas.brf',
            'berkas_pdf' => 'braille-pub-cetak.pdf',
        ])->execute();

        $this->assertTrue(DocumentCounter::fileBelongsToDocument($pubId, 'braille-pub-auto.brf'));
        $this->assertTrue(DocumentCounter::fileBelongsToDocument($pubId, 'braille-pub-petugas.brf'));
        $this->assertTrue(DocumentCounter::fileBelongsToDocument($pubId, 'braille-pub-cetak.pdf'));
        $this->assertFalse(DocumentCounter::fileBelongsToDocument($pubId, 'bukan-milik.brf'));
        $this->assertFalse(DocumentCounter::fileBelongsToDocument($pubId, ''));

        // Unpublished document must never be authorized for any Braille file
        $db->createCommand()->insert('{{%document}}', [
            'tipe_dokumen' => 1,
            'judul' => 'Perda Uji Braille Draf',
            'is_publish' => 0,
        ])->execute();
        $draftId = (int) $db->getLastInsertID();

        $db->createCommand()->insert('{{%dokumen_braille}}', [
            'id_dokumen' => $draftId,
            'berkas_otomatis' => 'braille-draf-auto.brf',
            'sumber_teks' => 'pdf',
            'berkas_brf' => 'braille-draf-petugas.brf',
            'berkas_pdf' => 'braille-draf-cetak.pdf',
        ])->execute();

        $this->assertFalse(DocumentCounter::fileBelongsToDocument($draftId, 'braille-draf-auto.brf'));
        $this->assertFalse(DocumentCounter::fileBelongsToDocument($draftId, 'braille-draf-petugas.brf'));
        $this->assertFalse(DocumentCounter::fileBelongsToDocument($draftId, 'braille-draf-cetak.pdf'));

        $this->expectException(BadRequestHttpException::class);
        DocumentCounter::assertFileBelongsToDocument($draftId, 'braille-draf-auto.brf');
    }

    public function testPenyimpananTracksAndProtectsAllBrailleColumns(): void
    {
        $db = Yii::$app->db;
        $db->createCommand()->insert('{{%document}}', [
            'tipe_dokumen' => 1,
            'judul' => 'Perda Uji Penyimpanan Braille',
            'is_publish' => 1,
        ])->execute();
        $docId = (int) $db->getLastInsertID();

        $auto = 'uji-braille-auto-' . uniqid() . '.brf';
        $staffBrf = 'uji-braille-petugas-' . uniqid() . '.brf';
        $staffPdf = 'uji-braille-cetak-' . uniqid() . '.pdf';
        $this->dokumenFile($auto, ",PERATURAN\r\n");
        $this->dokumenFile($staffBrf, ",PERATURAN\r\n");
        $this->dokumenFile($staffPdf, "%PDF-1.4\n");

        $db->createCommand()->insert('{{%dokumen_braille}}', [
            'id_dokumen' => $docId,
            'berkas_otomatis' => $auto,
            'sumber_teks' => 'pdf',
            'berkas_brf' => $staffBrf,
            'berkas_pdf' => $staffPdf,
        ])->execute();

        $usesAuto = Penyimpanan::dipakaiDi($auto);
        $this->assertSame('Braille otomatis (.brf): Perda Uji Penyimpanan Braille', $usesAuto[0]['label']);
        $this->assertSame(['/peraturan/view', 'id' => $docId], $usesAuto[0]['url']);

        $usesBrf = Penyimpanan::dipakaiDi($staffBrf);
        $this->assertSame('Braille petugas (.brf): Perda Uji Penyimpanan Braille', $usesBrf[0]['label']);

        $usesPdf = Penyimpanan::dipakaiDi($staffPdf);
        $this->assertSame('PDF Braille: Perda Uji Penyimpanan Braille', $usesPdf[0]['label']);

        $this->assertStringContainsString('masih dipakai', (string) Penyimpanan::hapus($auto));
        $this->assertStringContainsString('masih dipakai', (string) Penyimpanan::hapus($staffBrf));
        $this->assertStringContainsString('masih dipakai', (string) Penyimpanan::hapus($staffPdf));
        $this->assertFileExists(Penyimpanan::folder() . $auto);
    }

    public function testVisitorCounterSkipsBrailleDownloadRoutes(): void
    {
        $counter = new class extends VisitorCounter {
            public function skips($app): bool
            {
                return $this->shouldSkipBootstrapTracking($app);
            }
        };
        $makeApp = static fn (string $path, bool $ajax = false): object => (object) [
            'request' => (object) ['pathInfo' => $path, 'isAjax' => $ajax],
        ];

        foreach (['berita/braille', 'infografis/braille', 'statistik/braille', 'site/braille'] as $route) {
            $this->assertTrue($counter->skips($makeApp($route)), "Expected VisitorCounter to skip $route");
        }
        foreach (['berita/view', 'infografis/view', 'statistik', 'site/profil'] as $page) {
            $this->assertFalse($counter->skips($makeApp($page)), "Expected VisitorCounter to track $page");
        }
    }

    public function testServiceWorkerBypassesBrailleDownloadRoutes(): void
    {
        $sw = (string) file_get_contents(Yii::getAlias('@frontend/components/service-worker.js'));
        foreach (["'berita/braille'", "'infografis/braille'", "'statistik/braille'", "'site/braille'"] as $route) {
            $this->assertStringContainsString($route, $sw);
        }
    }

    private function tempFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'brf');
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }

    private function dokumenFile(string $name, string $content): string
    {
        $path = Penyimpanan::folder() . $name;
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }
}
