<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\LibreTranslate;
use common\components\PdfTeks;
use common\components\PeriksaTerjemahan;
use common\components\Segmen;
use common\components\TerjemahDokumen;
use common\models\TerjemahanDokumen;
use common\models\TerjemahanSegmen;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Yii;

/** Reviewed document translation: segments, checks, the console pipeline, memory and publishing. */
class TerjemahDokumenTest extends Unit
{
    private $transaction;
    private array $files = [];
    /** @var string[] texts sent to the fake LibreTranslate */
    private array $sent = [];

    protected function _before()
    {
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    public function testLegalTextIsSplitIntoReviewableUnits()
    {
        $text = "BAB I\nKETENTUAN UMUM\n\nPasal 1\nDalam Peraturan Daerah ini yang dimaksud dengan:\n1. Daerah adalah Kabupaten Contoh.\n2. Bupati adalah Bupati\nContoh.\n\n- 3 -\n\nPasal 2\n(1) Pajak dipungut ber-\ndasarkan peraturan.\n(2) Tarif ditetapkan Bupati.";

        $this->assertSame([
            'BAB I', 'KETENTUAN UMUM', 'Pasal 1', 'Dalam Peraturan Daerah ini yang dimaksud dengan:',
            '1. Daerah adalah Kabupaten Contoh.', '2. Bupati adalah Bupati Contoh.',
            'Pasal 2', '(1) Pajak dipungut berdasarkan peraturan.', '(2) Tarif ditetapkan Bupati.',
        ], Segmen::pisah($text));

        $long = str_repeat('Kalimat yang cukup panjang untuk diuji. ', 80);
        $parts = Segmen::pisah($long);
        $this->assertGreaterThan(1, count($parts));
        $this->assertLessThanOrEqual(Segmen::MAKS, max(array_map('mb_strlen', $parts)));
    }

    public function testChecksTellTheReviewerWhatToLookAt()
    {
        $glossary = ['Peraturan Bupati' => 'Regent Regulation', 'Bupati' => 'Regent'];
        $this->assertSame([], PeriksaTerjemahan::periksa('Pasal 5 Peraturan Bupati Nomor 12 Tahun 2026.', 'Article 5 of Regent Regulation Number 12 of 2026.', 'en', $glossary));

        $warn = PeriksaTerjemahan::periksa('Pasal 5 Peraturan Bupati Nomor 12 Tahun 2026.', 'Article 5 of Regency Regulation Number 12 yang dan dengan.', 'en', $glossary);
        $this->assertStringContainsString('2026', $warn[0]);
        $this->assertStringContainsString('yang', $warn[1]);
        $this->assertStringContainsString('Regent Regulation', $warn[2]);
        $this->assertSame(['Belum diterjemahkan.'], PeriksaTerjemahan::periksa('Pasal 1', '  ', 'en'));
        $this->assertSame(['Tidak tampak berbahasa Mandarin.'], PeriksaTerjemahan::periksa('Bupati menetapkan tarif.', 'Regent sets the rate.', 'zh-CN'));
        $this->assertSame([], PeriksaTerjemahan::periksa('Jumlah Rp1.000.000.', 'Amount IDR 1,000,000.', 'en'));
    }

    public function testQueuedPdfIsReadTranslatedAndReviewed()
    {
        if (!PdfTeks::tersedia()) {
            $this->markTestSkipped('poppler-utils is not installed');
        }
        $id = $this->document();
        $pdf = $this->pdf("Pasal 1\n\nBupati menetapkan tarif retribusi.\n\nPasal 2\n\nPeraturan ini mulai berlaku pada tanggal diundangkan.");
        $this->attach($id, $pdf);

        $this->assertSame('Pilih salah satu PDF dokumen ini.', TerjemahDokumen::antrekan($id, 'en', 'lain.pdf', 'uji'));
        $this->assertSame('Bahasa tidak dikenal.', TerjemahDokumen::antrekan($id, 'fr', $pdf, 'uji'));
        $this->assertNull(TerjemahDokumen::antrekan($id, 'en', $pdf, 'uji'));

        $this->assertSame(1, TerjemahDokumen::proses($this->klien(), 5, time() + 120, static fn () => null));
        $job = TerjemahanDokumen::findOne(['id_dokumen' => $id, 'bahasa' => 'en']);
        $this->assertSame('siap', $job->status);
        $this->assertSame('teks', $job->metode);
        $segments = TerjemahanSegmen::find()->where(['id_terjemahan' => $job->id])->orderBy('urutan')->all();
        $this->assertSame(['Pasal 1', 'Bupati menetapkan tarif retribusi.', 'Pasal 2', 'Peraturan ini mulai berlaku pada tanggal diundangkan.'], array_column($segments, 'sumber'));
        $this->assertSame('EN: Pasal 1', $segments[0]->hasil);
        $this->assertSame(0, $job->disetujui);
        $this->assertNotNull(TerjemahDokumen::terbitkan($job, true), 'not published before every segment is approved');

        // Approving a segment teaches the memory, which fills the same text in another document
        $other = $this->document();
        $otherPdf = $this->pdf("Pasal 1\n\nBupati menetapkan tarif retribusi.");
        $this->attach($other, $otherPdf);
        TerjemahDokumen::antrekan($other, 'en', $otherPdf, 'uji');
        TerjemahDokumen::proses($this->klien(), 5, time() + 120, static fn () => null);
        $otherJob = TerjemahanDokumen::findOne(['id_dokumen' => $other, 'bahasa' => 'en']);

        $hasil = array_combine(array_column($segments, 'id'), ['Article 1', 'The Regent sets the levy rate.', 'Article 2', 'This Regulation comes into force on the date of promulgation.']);
        [$changed, $spread] = TerjemahDokumen::simpan($job, $hasil, array_keys($hasil), 'uji');
        $this->assertSame(4, $changed);
        $this->assertSame(2, $spread, 'both segments of the other document were still machine output');
        $this->assertSame(['Article 1', 'The Regent sets the levy rate.'], TerjemahanSegmen::find()->select('hasil')->where(['id_terjemahan' => $otherJob->id])->orderBy('urutan')->column());

        $job->refresh();
        $this->assertTrue($job->selesai());
        $this->assertNull(TerjemahDokumen::terbitkan($job, true));
        $this->assertStringStartsWith('%PDF-', TerjemahDokumen::pdf($job));

        // A third document reuses the memory without asking LibreTranslate again
        $this->sent = [];
        $third = $this->document();
        $thirdPdf = $this->pdf("Pasal 2\n\nPeraturan ini mulai berlaku pada tanggal diundangkan.");
        $this->attach($third, $thirdPdf);
        TerjemahDokumen::antrekan($third, 'en', $thirdPdf, 'uji');
        TerjemahDokumen::proses($this->klien(), 5, time() + 120, static fn () => null);
        $this->assertSame([], $this->sent);
        $this->assertTrue(TerjemahanDokumen::findOne(['id_dokumen' => $third])->selesai());

        // Taking back an approval takes a published translation off the portal
        $first = TerjemahanSegmen::find()->where(['id_terjemahan' => $job->id])->orderBy('urutan')->one();
        TerjemahDokumen::simpan($job, [$first->id => 'Article 1'], [], 'uji');
        $job->refresh();
        $this->assertSame(0, (int) $job->terbit);
    }

    public function testScannedPageIsReadWithOcr()
    {
        if (!PdfTeks::tersedia() || !PdfTeks::bisaOcr()) {
            $this->markTestSkipped('poppler-utils or tesseract is not installed');
        }
        // A page that is only a picture of text, like a scan
        $image = Yii::getAlias('@runtime') . '/uji-pindai-' . uniqid() . '.png';
        $img = imagecreatetruecolor(1400, 300);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imagettftext($img, 40, 0, 40, 160, imagecolorallocate($img, 0, 0, 0), Yii::getAlias('@vendor/mpdf/mpdf/ttfonts/DejaVuSans.ttf'), 'Bupati menetapkan tarif retribusi daerah');
        imagepng($img, $image);
        $this->files[] = $image;
        $path = Yii::getAlias('@runtime') . '/uji-pindai-' . uniqid() . '.pdf';
        $pdf = new Mpdf(['tempDir' => Yii::getAlias('@runtime/mpdf')]);
        $pdf->WriteHTML('<img src="' . $image . '" style="width: 180mm">');
        $pdf->Output($path, Destination::FILE);
        $this->files[] = $path;

        $read = PdfTeks::baca($path);
        $this->assertSame(1, $read['ocr']);
        $this->assertStringContainsStringIgnoringCase('retribusi', $read['halaman'][1]);
    }

    private function klien(): LibreTranslate
    {
        $client = new LibreTranslate('http://127.0.0.1:5000', '', function ($method, $url, $body) {
            $data = json_decode((string) $body, true);
            array_push($this->sent, ...$data['q']);

            return [200, json_encode(['translatedText' => array_map(static fn ($t) => 'EN: ' . $t, $data['q'])])];
        });
        $client->jeda = 0;

        return $client;
    }

    private function document(): int
    {
        Yii::$app->db->createCommand()->insert('document', ['tipe_dokumen' => 1, 'jenis_peraturan' => 'PERATURAN BUPATI', 'judul' => 'Perbup Uji Terjemahan', 'tahun_terbit' => '2026', 'is_publish' => 1])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }

    private function attach(int $id, string $name): void
    {
        Yii::$app->db->createCommand()->insert('data_lampiran', ['id_dokumen' => $id, 'judul_lampiran' => 'Uji', 'dokumen_lampiran' => $name, 'urutan' => 1])->execute();
    }

    /** A text PDF in @common/dokumen; paragraphs separated by blank lines */
    private function pdf(string $text): string
    {
        $name = 'uji-terjemah-' . uniqid() . '.pdf';
        $pdf = new Mpdf(['tempDir' => Yii::getAlias('@runtime/mpdf')]);
        foreach (explode("\n\n", $text) as $paragraph) {
            $pdf->WriteHTML('<p>' . htmlspecialchars($paragraph) . '</p>');
        }
        $pdf->Output($this->files[] = Yii::getAlias('@common/dokumen/') . $name, Destination::FILE);

        return $name;
    }
}
