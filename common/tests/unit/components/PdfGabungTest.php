<?php

namespace common\tests\unit\components;

use backend\components\Berkas;
use backend\models\DataLampiran;
use Codeception\Test\Unit;
use common\components\JdihnFeed;
use common\components\PdfGabung;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Yii;

/** Merging a document's PDFs into the one file JDIHN takes. Rolled back after each test; files are removed. */
class PdfGabungTest extends Unit
{
    private $transaction;
    private array $files = [];

    protected function _before()
    {
        putenv('PUBLIC_DOMAIN=https://jdih.example.go.id');
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    public function testMergesEveryPageInOrderInPlainPhp()
    {
        $target = $this->path('gabung-web.pdf');
        $this->assertNull(PdfGabung::gabung([$this->pdf('satu.pdf', 1), $this->pdf('dua.pdf', 2)], $target, false));

        $this->assertSame(3, $this->pages($target));
        $this->assertSame([], glob($target . '.tmp-*'), 'no temporary file is left');
    }

    public function testConsoleUsesQpdfWhenInstalled()
    {
        if (!PdfGabung::bisaQpdf()) {
            $this->markTestSkipped('qpdf is not installed');
        }
        $target = $this->path('gabung-qpdf.pdf');
        $this->assertNull(PdfGabung::gabung([$this->pdf('a.pdf', 2), $this->pdf('b.pdf', 3)], $target, true));
        $this->assertSame(5, $this->qpdfPages($target));
    }

    public function testCompressedPdfIsLeftToTheConsole()
    {
        if (!PdfGabung::bisaQpdf()) {
            $this->markTestSkipped('qpdf is not installed');
        }
        // A merge by qpdf has compressed cross-reference streams, which the free FPDI parser cannot read
        $compressed = $this->path('kompres.pdf');
        $this->assertNull(PdfGabung::gabung([$this->pdf('c.pdf', 1), $this->pdf('d.pdf', 1)], $compressed, true));
        $target = $this->path('gabung-kompres.pdf');

        $this->assertSame(PdfGabung::PERLU_QPDF, PdfGabung::gabung([$compressed, $this->pdf('e.pdf', 1)], $target, false));
        $this->assertFileDoesNotExist($target);
        $this->assertNull(PdfGabung::gabung([$compressed, $this->pdf('f.pdf', 1)], $target, true));
        $this->assertSame(3, $this->qpdfPages($target));
    }

    public function testBrokenPdfFailsWithoutPathsAndLeavesNothing()
    {
        $broken = $this->path('rusak.pdf');
        file_put_contents($broken, "%PDF-1.4\nbukan isi PDF yang sah");
        $target = $this->path('gabung-rusak.pdf');

        $this->assertSame(PdfGabung::PERLU_QPDF, PdfGabung::gabung([$broken, $this->pdf('g.pdf', 1)], $target, false), 'the admin leaves it to the console');
        $error = PdfGabung::gabung([$broken, $this->pdf('h.pdf', 1)], $target, true);
        $this->assertIsString($error);
        $this->assertNotSame(PdfGabung::PERLU_QPDF, $error);
        $this->assertStringNotContainsString(dirname($broken), $error, 'no server path in the message');
        $this->assertFileDoesNotExist($target);
        $this->assertSame('Perlu dua PDF atau lebih.', PdfGabung::gabung([$broken], $target, true));
    }

    public function testFingerprintFollowsOrderAndContent()
    {
        $a = $this->pdf('i.pdf', 1);
        $b = $this->pdf('j.pdf', 1);
        $before = PdfGabung::sumber([$a, $b]);
        $this->assertNotSame($before, PdfGabung::sumber([$b, $a]));
        file_put_contents($b, ' ', FILE_APPEND);
        $this->assertNotSame($before, PdfGabung::sumber([$a, $b]));
    }

    public function testDocumentSendsItsMergedPdfOnlyWhileItMatches()
    {
        $id = $this->document();
        $first = $this->attach($id, 'Perda Uji Gabung Bagian 1.pdf', 1, 1);
        $this->attach($id, 'Perda Uji Gabung Bagian 2.pdf', 2, 2);
        // Someone's upload already has the name a merge would take: it must stay as it is
        $taken = $this->path("jdihn-gabungan-$id.pdf");
        file_put_contents($taken, 'milik orang lain');

        [$type] = Berkas::gabungkan($id);
        $this->assertSame('success', $type);
        $status = Berkas::statusGabungan($id);
        $this->assertSame('siap', $status['state']);
        $this->assertNotSame(basename($taken), $status['file']);
        $this->path($status['file']);
        $this->assertSame('milik orang lain', file_get_contents($taken));
        $this->assertSame(3, $this->pages($this->path($status['file'])));
        $this->assertSame($status['file'], $this->feedFile($id));

        // A new PDF makes the merged file stale: the feed goes back to the first PDF until it is rebuilt
        $this->attach($id, 'Perda Uji Gabung Bagian 3.pdf', 1, 3);
        $this->assertSame('antri', Berkas::statusGabungan($id)['state']);
        $this->assertSame($first, $this->feedFile($id));
        $this->assertSame('success', Berkas::perbaruiGabungan($id)[0]);
        $this->assertSame(4, $this->pages($this->path(Berkas::statusGabungan($id)['file'])));
        $this->assertSame($status['file'], $this->feedFile($id), 'a rebuild keeps the name');

        // Choosing one PDF ends the merge
        Berkas::kirimKeJdihn(DataLampiran::findOne(['id_dokumen' => $id, 'dokumen_lampiran' => $first]));
        $this->assertSame('satu', Berkas::statusGabungan($id)['state']);
        $this->assertSame($first, $this->feedFile($id));
    }

    public function testMergeStopsWhenFewerThanTwoPdfsRemain()
    {
        $id = $this->document();
        $this->attach($id, 'Perbup Uji Sisa Bagian 1.pdf', 1, 1);
        $second = $this->attach($id, 'Perbup Uji Sisa Bagian 2.pdf', 1, 2);
        Berkas::gabungkan($id);
        $this->path((string) Berkas::statusGabungan($id)['file']);

        DataLampiran::deleteAll(['id_dokumen' => $id, 'dokumen_lampiran' => $second]);
        $this->assertSame('warning', Berkas::perbaruiGabungan($id)[0]);
        $this->assertSame('satu', Berkas::statusGabungan($id)['state']);
        $this->assertNull(Berkas::perbaruiGabungan($id), 'nothing to do for a document that sends one PDF');
    }

    private function document(): int
    {
        Yii::$app->db->createCommand()->insert('document', [
            'tipe_dokumen' => 1, 'jenis_peraturan' => 'PERATURAN BUPATI', 'judul' => 'Perbup Uji Gabung', 'tahun_terbit' => '2026', 'is_publish' => 1,
        ])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }

    private function attach(int $id, string $name, int $pages, int $order): string
    {
        $name = uniqid() . " $name";
        $this->pdf($name, $pages);
        Yii::$app->db->createCommand()->insert('data_lampiran', ['id_dokumen' => $id, 'judul_lampiran' => 'Uji', 'dokumen_lampiran' => $name, 'urutan' => $order])->execute();

        return $name;
    }

    private function feedFile(int $id): string
    {
        return JdihnFeed::rows(JdihnFeed::query()->andWhere(['d.id' => $id]))[0]['fileDownload'];
    }

    /** Every file a test names is removed afterwards */
    private function path(string $name): string
    {
        return $this->files[] = Yii::getAlias('@common/dokumen/') . $name;
    }

    /** A PDF made by mPDF, one line of text per page */
    private function pdf(string $name, int $pages): string
    {
        $path = $this->path(str_contains($name, ' ') ? $name : "uji-gabung-$name");
        $pdf = new Mpdf(['tempDir' => Yii::getAlias('@runtime/mpdf')]);
        for ($i = 1; $i <= $pages; $i++) {
            if ($i > 1) {
                $pdf->AddPage();
            }
            $pdf->WriteHTML("<p>$name halaman $i</p>");
        }
        $pdf->Output($path, Destination::FILE);

        return $path;
    }

    private function pages(string $path): int
    {
        return (new Mpdf(['tempDir' => Yii::getAlias('@runtime/mpdf')]))->setSourceFile($path);
    }

    private function qpdfPages(string $path): int
    {
        $process = proc_open(['/usr/bin/qpdf', '--show-npages', $path], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $out = stream_get_contents($pipes[1]);
        proc_close($process);

        return (int) trim($out);
    }
}
