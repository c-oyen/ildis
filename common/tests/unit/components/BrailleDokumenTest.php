<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\BrailleDokumen;
use Yii;
use yii\db\Query;

class BrailleDokumenTest extends Unit
{
    /** @var string[] */
    private array $tempFiles = [];

    protected function _after(): void
    {
        foreach ($this->tempFiles as $path) {
            @unlink($path);
        }
        $this->tempFiles = [];
    }

    private function makeDoc(array $override = []): int
    {
        Yii::$app->db->createCommand()->insert('{{%document}}', $override + [
            'tipe_dokumen' => 1,
            'judul' => 'Peraturan Uji Braille ' . uniqid(),
            'jenis_peraturan' => 'PERATURAN BUPATI',
            'nomor_peraturan' => '1',
            'tahun_terbit' => '2026',
            'status' => 'Berlaku',
            'is_publish' => 1,
        ])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }

    private function attachPdf(int $docId, string $name): void
    {
        $path = Yii::getAlias('@common/dokumen/') . $name;
        file_put_contents($path, "%PDF-1.4\n%test\n");
        $this->tempFiles[] = $path;
        Yii::$app->db->createCommand()->insert('{{%data_lampiran}}', [
            'id_dokumen' => $docId,
            'judul_lampiran' => 'Salinan',
            'dokumen_lampiran' => $name,
            'urutan' => 1,
        ])->execute();
    }

    public function testGeneratesFullTextBrfForAllPublishedTypesIncludingPuu(): void
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $cases = [
                ['tipe_dokumen' => 1, 'jenis_peraturan' => 'PERATURAN BUPATI'],
                ['tipe_dokumen' => 2, 'jenis_peraturan' => 'RANCANGAN PERATURAN DAERAH'], // Pembentukan PUU
                ['tipe_dokumen' => 2, 'jenis_peraturan' => 'BUKU HUKUM'],
                ['tipe_dokumen' => 3, 'jenis_peraturan' => 'ARTIKEL BIDANG HUKUM'],
                ['tipe_dokumen' => 4, 'jenis_peraturan' => 'PUTUSAN PENGADILAN NEGERI'],
            ];
            foreach ($cases as $i => $case) {
                $id = $this->makeDoc($case);
                $pdf = 'uji-braille-' . uniqid() . "-$i.pdf";
                $this->attachPdf($id, $pdf);
                $doc = (new Query())->from('{{%document}}')->where(['id' => $id])->one();

                $err = BrailleDokumen::proses($doc, static fn () => ['halaman' => [1 => "BAB I\nPasal 1\nIsi peraturan."], 'ocr' => 0]);
                $this->assertNull($err);

                $info = BrailleDokumen::untukDokumen($id);
                $this->assertNotNull($info);
                $this->assertSame('pdf', $info['brf_sumber']);
                $this->assertNotNull($info['brf']);
                $brfPath = Yii::getAlias('@common/dokumen/') . $info['brf'];
                $this->tempFiles[] = $brfPath;
                $content = (string) file_get_contents($brfPath);
                $this->assertMatchesRegularExpression('/^[\x20-\x5F\r\n\f]+$/', $content);
                $this->assertStringContainsString("\f", $content);
            }
        } finally {
            $tx->rollBack();
        }
    }

    public function testRecordsOcrProvenanceWhenOcrUsed(): void
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $id = $this->makeDoc();
            $this->attachPdf($id, 'uji-ocr-' . uniqid() . '.pdf');
            $doc = (new Query())->from('{{%document}}')->where(['id' => $id])->one();

            $err = BrailleDokumen::proses($doc, static fn () => ['halaman' => [1 => 'Hasil pindaian OCR.'], 'ocr' => 2]);
            $this->assertNull($err);

            $info = BrailleDokumen::untukDokumen($id);
            $this->assertSame('ocr', $info['brf_sumber']);
            $brfPath = Yii::getAlias('@common/dokumen/') . $info['brf'];
            $this->tempFiles[] = $brfPath;
            $this->assertStringContainsString(',,OCR', (string) file_get_contents($brfPath));
        } finally {
            $tx->rollBack();
        }
    }

    public function testMetadataEditRewritesOnlyHeaderWithoutCallingPdfReader(): void
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $id = $this->makeDoc(['status' => 'Berlaku']);
            $this->attachPdf($id, 'uji-header-' . uniqid() . '.pdf');
            $doc = (new Query())->from('{{%document}}')->where(['id' => $id])->one();

            BrailleDokumen::proses($doc, static fn () => ['halaman' => [1 => "Pasal 1\nTeks asli tidak berubah."], 'ocr' => 0]);
            $info = BrailleDokumen::untukDokumen($id);
            $brfPath = Yii::getAlias('@common/dokumen/') . $info['brf'];
            $this->tempFiles[] = $brfPath;
            [, $bodyBefore] = explode("\f", (string) file_get_contents($brfPath), 2);

            // Repeal regulation: header must refresh without invoking PdfTeks
            $doc['status'] = 'Tidak Berlaku';
            $called = false;
            $err = BrailleDokumen::proses($doc, static function () use (&$called) {
                $called = true;
                throw new \RuntimeException('PDF reader should not be called');
            });
            $this->assertNull($err);
            $this->assertFalse($called);

            [$headerAfter, $bodyAfter] = explode("\f", (string) file_get_contents($brfPath), 2);
            $this->assertSame($bodyBefore, $bodyAfter);
            $this->assertStringContainsString(',TIDAK ,BERLAKU', $headerAfter);
        } finally {
            $tx->rollBack();
        }
    }

    public function testCorruptedOrOversizedPdfReplacesStaleFullTextWithMetadataOnly(): void
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $id = $this->makeDoc();
            $pdf1 = 'uji-awal-' . uniqid() . '.pdf';
            $this->attachPdf($id, $pdf1);
            $doc = (new Query())->from('{{%document}}')->where(['id' => $id])->one();
            BrailleDokumen::proses($doc, static fn () => ['halaman' => [1 => 'ISI LAMA YANG HARUS HILANG'], 'ocr' => 0]);

            $info1 = BrailleDokumen::untukDokumen($id);
            $brfPath = Yii::getAlias('@common/dokumen/') . $info1['brf'];
            $this->tempFiles[] = $brfPath;

            // Replace PDF with a new oversized file
            $pdf2 = 'uji-besar-' . uniqid() . '.pdf';
            $path2 = Yii::getAlias('@common/dokumen/') . $pdf2;
            file_put_contents($path2, "%PDF-1.4\n%oversized\n");
            $this->tempFiles[] = $path2;
            Yii::$app->db->createCommand()->update('{{%data_lampiran}}', ['dokumen_lampiran' => $pdf2], ['id_dokumen' => $id])->execute();

            $err = BrailleDokumen::proses($doc, static function () {
                throw new \RuntimeException('PDF berisi 400 halaman; batasnya 300.');
            });
            $this->assertSame('PDF berisi 400 halaman; batasnya 300.', $err);

            $info2 = BrailleDokumen::untukDokumen($id);
            $this->assertSame('meta', $info2['brf_sumber']);
            $this->assertSame('PDF berisi 400 halaman; batasnya 300.', $info2['baris']['galat']);
            $content = (string) file_get_contents($brfPath);
            $this->assertStringNotContainsString(',,ISI ,,LAMA', $content);
        } finally {
            $tx->rollBack();
        }
    }

    public function testBersihkanRemovesAutoBrfOnUnpublishButKeepsStaffUploads(): void
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $id = $this->makeDoc(['is_publish' => 1]);
            $doc = (new Query())->from('{{%document}}')->where(['id' => $id])->one();
            BrailleDokumen::proses($doc);

            $info = BrailleDokumen::untukDokumen($id);
            $autoPath = Yii::getAlias('@common/dokumen/') . $info['brf'];
            $this->tempFiles[] = $autoPath;

            $staffPdf = 'uji-staf-braille-' . uniqid() . '.pdf';
            $staffPath = Yii::getAlias('@common/dokumen/') . $staffPdf;
            file_put_contents($staffPath, "%PDF-1.4\n%braille-pdf\n");
            $this->tempFiles[] = $staffPath;
            Yii::$app->db->createCommand()->update('{{%dokumen_braille}}', ['berkas_pdf' => $staffPdf], ['id_dokumen' => $id])->execute();

            Yii::$app->db->createCommand()->update('{{%document}}', ['is_publish' => 0], ['id' => $id])->execute();
            $cleaned = BrailleDokumen::bersihkan();
            $this->assertGreaterThanOrEqual(1, $cleaned);

            $row = (new Query())->from('{{%dokumen_braille}}')->where(['id_dokumen' => $id])->one();
            $this->assertSame('', $row['berkas_otomatis']);
            $this->assertSame($staffPdf, $row['berkas_pdf']);
            $this->assertFileDoesNotExist($autoPath);
            $this->assertFileExists($staffPath);
        } finally {
            $tx->rollBack();
        }
    }
}
