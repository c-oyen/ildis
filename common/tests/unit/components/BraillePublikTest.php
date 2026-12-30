<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\models\Infografis;
use frontend\controllers\BeritaController;
use frontend\controllers\InfografisController;
use frontend\controllers\SiteController;
use frontend\controllers\StatistikController;
use Yii;
use yii\web\NotFoundHttpException;

class BraillePublikTest extends Unit
{
    public function testBeritaBrailleReturnsAsciiBrfForPublishedAnd404ForDraft(): void
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            Yii::$app->db->createCommand()->insert('{{%berita}}', [
                'tanggal' => '2026-12-30',
                'judul' => 'Berita Uji Braille',
                'isi' => '<p>Paragraf satu.</p><ul><li>Butir A</li></ul>',
                'status' => 1,
            ])->execute();
            $pubId = (int) Yii::$app->db->getLastInsertID();

            Yii::$app->db->createCommand()->insert('{{%berita}}', [
                'tanggal' => '2026-12-30',
                'judul' => 'Draf Berita',
                'isi' => '<p>Rahasia.</p>',
                'status' => 0,
            ])->execute();
            $draftId = (int) Yii::$app->db->getLastInsertID();

            $controller = new BeritaController('berita', Yii::$app);
            $res = $controller->actionBraille($pubId);
            $this->assertSame('text/plain; charset=US-ASCII', $res->headers->get('Content-Type'));
            $this->assertStringContainsString('attachment;', (string) $res->headers->get('Content-Disposition'));
            $this->assertStringContainsString('nosniff', (string) $res->headers->get('X-Content-Type-Options'));
            $this->assertMatchesRegularExpression('/^[\x20-\x5F\r\n\f]+$/', (string) $res->content);

            $this->expectException(NotFoundHttpException::class);
            $controller->actionBraille($draftId);
        } finally {
            $tx->rollBack();
        }
    }

    public function testInfografisBrailleReturnsAsciiBrfForPublishedAnd404ForDraft(): void
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            Yii::$app->db->createCommand()->insert('{{%infografis}}', [
                'judul' => 'Infografis Uji Braille',
                'tanggal' => '2026-12-30',
                'gambar' => 'uji.png',
                'gambar_kecil' => 'uji-k.webp',
                'teks' => "Ringkasan isi infografis.\nPoin kedua.",
                'is_publish' => 1,
            ])->execute();
            $pubId = (int) Yii::$app->db->getLastInsertID();

            Yii::$app->db->createCommand()->insert('{{%infografis}}', [
                'judul' => 'Draf Infografis',
                'tanggal' => '2026-12-30',
                'gambar' => 'uji2.png',
                'gambar_kecil' => 'uji2-k.webp',
                'teks' => 'Belum terbit.',
                'is_publish' => 0,
            ])->execute();
            $draftId = (int) Yii::$app->db->getLastInsertID();

            $controller = new InfografisController('infografis', Yii::$app);
            $res = $controller->actionBraille($pubId);
            $this->assertSame('text/plain; charset=US-ASCII', $res->headers->get('Content-Type'));
            $this->assertMatchesRegularExpression('/^[\x20-\x5F\r\n\f]+$/', (string) $res->content);
            $this->assertStringContainsString(',RINGKASAN', (string) $res->content);

            $this->expectException(NotFoundHttpException::class);
            $controller->actionBraille($draftId);
        } finally {
            $tx->rollBack();
        }
    }

    public function testStatistikBrailleReturnsFilteredFiguresAsBrf(): void
    {
        $controller = new StatistikController('statistik', Yii::$app);
        $res = $controller->actionBraille();
        $this->assertSame('text/plain; charset=US-ASCII', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $res->headers->get('Content-Disposition'));
        $this->assertMatchesRegularExpression('/^[\x20-\x5F\r\n\f]+$/', (string) $res->content);
    }

    public function testSiteBrailleRejectsUnknownSlug(): void
    {
        $controller = new SiteController('site', Yii::$app);
        $this->expectException(NotFoundHttpException::class);
        $controller->actionBraille('tidak-ada');
    }

    public function testTranslationsIncludeAllNewBrailleStrings(): void
    {
        $en = require Yii::getAlias('@frontend/messages/en/app.php');
        $zh = require Yii::getAlias('@frontend/messages/zh-CN/app.php');
        $required = [
            'Format aksesibel (Braille)',
            'Unduh Braille (.brf)',
            'Unduh ringkasan Braille (.brf)',
            'Unduh PDF Braille',
            'Disiapkan petugas JDIH',
            'Otomatis dari teks PDF',
            'Otomatis dari pindaian (OCR)',
            'Ringkasan metadata dokumen',
            'Untuk layar atau pencetak Braille',
            'Berkas .brf dibuat otomatis dari hasil pindaian (OCR) untuk layar atau pencetak Braille dan dapat mengandung kekeliruan ketik. Teks resmi tetap salinan PDF.',
            'Berkas .brf dibuat otomatis untuk layar atau pencetak Braille. Teks resmi tetap salinan PDF berbahasa Indonesia.',
            'Berkas Braille siap unduh (.brf dan PDF Braille)',
            'Semua dokumen hukum terbit (Peraturan, Dokumen Pembentukan PUU, Monografi, Artikel, Putusan), Berita, Infografis, Statistik, dan halaman Profil JDIH menyediakan berkas Braille (.brf) berstandar Pedoman Braille Indonesia untuk layar dan pencetak Braille, serta PDF Braille bila tersedia.',
            'Sebagian berkas Braille (.brf) otomatis berasal dari pembacaan pindaian (OCR) atau ringkasan metadata (untuk PDF di atas 300 halaman/tidak terbaca) sehingga dapat mengandung kekeliruan ketik; teks resmi tetap salinan PDF, dan Anda dapat meminta salinan terverifikasi melalui kontak kami.',
        ];
        foreach ($required as $key) {
            $this->assertArrayHasKey($key, $en, "Missing EN translation: $key");
            $this->assertArrayHasKey($key, $zh, "Missing ZH translation: $key");
        }
    }
}
