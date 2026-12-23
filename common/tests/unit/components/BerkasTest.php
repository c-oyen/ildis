<?php

namespace common\tests\unit\components;

use backend\components\Berkas;
use backend\components\UploadGuard;
use backend\models\DataLampiran;
use Codeception\Test\Unit;
use common\components\JdihnFeed;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\UploadedFile;

/**
 * Several files per document; JDIHN gets one, the first PDF, which staff can change. Rolled back after each test.
 */
class BerkasTest extends Unit
{
    private $transaction;
    private array $stored = [];

    protected function _before()
    {
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
        foreach ($this->stored as $name) {
            @unlink(Yii::getAlias('@common/dokumen/') . $name);
        }
    }

    public function testNewFilesFollowTheFileJdihnGetsWhichCanBeChanged()
    {
        $id = $this->document();
        Yii::$app->db->createCommand()->insert('data_lampiran', ['id_dokumen' => $id, 'judul_lampiran' => 'Lama', 'dokumen_lampiran' => 'lama.pdf'])->execute();

        $this->assertSame([], Berkas::simpan($id, [$this->upload('Uji Satu.pdf'), $this->upload('Uji Dua.pdf')], 'Diabaikan untuk dua berkas'));
        $files = DataLampiran::ofDocument($id)->all();
        $this->stored = array_column($files, 'dokumen_lampiran');
        // A file without urutan (migrated data) stays the main file
        $this->assertSame(['Lama', 'Uji Satu', 'Uji Dua'], array_column($files, 'judul_lampiran'));
        $this->assertFileExists(Yii::getAlias('@common/dokumen/') . $files[1]->dokumen_lampiran);
        $this->assertSame('lama.pdf', $this->feedFile($id));

        Berkas::kirimKeJdihn($files[2]);
        $this->assertSame([$files[2]->id, $files[0]->id, $files[1]->id], array_map('intval', DataLampiran::ofDocument($id)->select('id')->column()));
        $this->assertSame($files[2]->dokumen_lampiran, $this->feedFile($id));
    }

    public function testOneFileKeepsTheTitleGiven()
    {
        $id = $this->document();
        $this->assertSame([], Berkas::simpan($id, [$this->upload('salinan.pdf')], ' Salinan resmi '));
        $file = DataLampiran::ofDocument($id)->one();
        $this->stored[] = $file->dokumen_lampiran;
        $this->assertSame('Salinan resmi', $file->judul_lampiran);
        $this->assertSame(1, (int) $file->urutan);
        $this->assertSame([], Berkas::simpan($id, []));
    }

    public function testOnlyListedTypesAreStored()
    {
        $errors = Berkas::simpan($this->document(), [$this->upload('skrip.php')]);
        $this->assertCount(1, $errors);
        $this->assertStringContainsString('tidak dapat diunggah', $errors[0]);
    }

    public function testOfficeFileKeepsItsExtension()
    {
        $id = $this->document();
        $this->assertSame([], Berkas::simpan($id, [$this->upload('Tabel Lampiran.XLSX')]));
        $file = DataLampiran::ofDocument($id)->one();
        $this->stored[] = $file->dokumen_lampiran;
        $this->assertSame('Tabel Lampiran.xlsx', $file->dokumen_lampiran);
    }

    public function testJdihnGetsTheFirstPdfElseTheFirstFile()
    {
        $id = $this->document();
        $insert = fn (string $name, int $urutan) => Yii::$app->db->createCommand()->insert('data_lampiran', ['id_dokumen' => $id, 'judul_lampiran' => $name, 'dokumen_lampiran' => $name, 'urutan' => $urutan])->execute();
        $insert('tabel.xlsx', 1);
        $this->assertSame('tabel.xlsx', $this->feedFile($id));
        $this->assertSame('tabel.xlsx', Berkas::keJdihn(DataLampiran::ofDocument($id)->all())->dokumen_lampiran);
        $insert('naskah.PDF', 2);
        $this->assertSame('naskah.PDF', $this->feedFile($id));
        $this->assertSame('naskah.PDF', Berkas::keJdihn(DataLampiran::ofDocument($id)->all())->dokumen_lampiran);
        $this->assertNull(Berkas::keJdihn([]));
    }

    public function testMergePreviewListsThePdfsOnDiskInOrder()
    {
        $id = $this->document();
        $folder = Yii::getAlias('@common/dokumen/');
        $real = ['uji-gabung-' . $id . '-a.pdf', 'uji-gabung-' . $id . '-b.pdf'];
        foreach ($real as $i => $name) {
            file_put_contents($folder . $name, str_repeat('x', 10 + $i));
            $this->stored[] = $name;
        }
        $insert = fn (string $name, int $urutan) => Yii::$app->db->createCommand()->insert('data_lampiran', ['id_dokumen' => $id, 'judul_lampiran' => $name, 'dokumen_lampiran' => $name, 'urutan' => $urutan])->execute();
        $insert($real[1], 1);
        $insert('tidak-ada-' . $id . '.pdf', 2);
        $insert('../' . $real[0], 3); // never a path outside the folder
        $insert('tabel.xlsx', 4);
        $insert($real[0], 5);

        $parts = Berkas::isiGabungan(DataLampiran::ofDocument($id)->all());
        $this->assertSame([$real[1], $real[0]], array_map(static fn ($p) => $p['file']->dokumen_lampiran, $parts));
        $this->assertSame([11, 10], array_column($parts, 'size'));
        $this->assertSame([$folder . $real[1], $folder . $real[0]], Berkas::pathPdf($id), 'the preview lists what gabungkan() merges');
    }

    public function testPickerTellsTheBrowserWhatThePreviewChecks()
    {
        $options = Berkas::picker(true, true)['options'];
        $this->assertSame(implode(',', Berkas::JENIS), $options['data-pratinjau']);
        $this->assertSame('1', $options['data-jdihn']);
        $this->assertSame(Berkas::bytes(ini_get('upload_max_filesize')), $options['data-maks']);
        $this->assertSame('0', Berkas::picker(false)['options']['data-jdihn']);
    }

    public function testOfficeFilesAreCheckedForContentAndMacros()
    {
        $docx = ['[Content_Types].xml' => '<Types/>', 'word/document.xml' => '<w:document/>'];
        $this->assertTrue(UploadGuard::matches($this->zip($docx), 'surat.docx'));
        $this->assertFalse(UploadGuard::matches($this->zip($docx + ['word/vbaProject.bin' => 'x']), 'surat.docx'), 'macros');
        $this->assertFalse(UploadGuard::matches($this->zip($docx), 'tabel.xlsx'), 'a Word file named .xlsx');
        $this->assertFalse(UploadGuard::matches($this->zip(['a.txt' => 'x']), 'surat.docx'), 'any ZIP');
        $this->assertTrue(UploadGuard::matches($this->zip(['mimetype' => 'application/vnd.oasis.opendocument.spreadsheet', 'content.xml' => '<x/>']), 'tabel.ods'));
        $this->assertFalse(UploadGuard::matches($this->zip(['mimetype' => 'application/vnd.oasis.opendocument.text', 'Basic/Standard/Module1.xml' => 'x']), 'surat.odt'), 'macros');
        $text = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($text, '<?php echo 1;');
        $this->assertFalse(UploadGuard::matches($text, 'surat.docx'), 'not a ZIP');
        $this->assertFalse(UploadGuard::matches($text, 'surat.doc'), 'old Office formats are refused');
    }

    public function testSizesFromPhpIni()
    {
        $this->assertSame(52428800, Berkas::bytes('50M'));
        $this->assertSame(1073741824, Berkas::bytes('1G'));
        $this->assertSame(524288, Berkas::bytes('512k'));
        $this->assertSame(100, Berkas::bytes('100'));
        $this->assertMatchesRegularExpression('/^maksimal \d+ MB per berkas, \d+ MB sekali kirim$/', Berkas::batas());
    }

    public function testTooLargeUploadGetsAClearMessage()
    {
        $guard = new UploadGuard();
        $action = new \yii\base\Action('uji', Yii::$app->controller ?? new \yii\web\Controller('uji', Yii::$app));
        $_FILES = ['DataLampiran' => ['name' => ['dokumen_lampiran' => ['Buku.pdf']], 'tmp_name' => ['dokumen_lampiran' => ['']], 'error' => ['dokumen_lampiran' => [UPLOAD_ERR_INI_SIZE]]]];
        try {
            $guard->beforeAction($action);
            $this->fail('A file over upload_max_filesize must be refused');
        } catch (BadRequestHttpException $e) {
            $this->assertStringContainsString('"Buku.pdf" terlalu besar', $e->getMessage());
        } finally {
            $_FILES = [];
        }
    }

    /** @param array<string, string> $entries */
    private function zip(array $entries): string
    {
        $path = tempnam(sys_get_temp_dir(), 'uji');
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::OVERWRITE);
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return $path;
    }

    private function feedFile(int $id): string
    {
        return JdihnFeed::rows(JdihnFeed::query()->andWhere(['d.id' => $id]))[0]['fileDownload'];
    }

    private function upload(string $name): UploadedFile
    {
        $resource = fopen('php://memory', 'r+');
        fwrite($resource, "%PDF-1.4\n%%EOF\n");
        rewind($resource);

        return new UploadedFile(['name' => $name, 'tempResource' => $resource, 'error' => UPLOAD_ERR_OK, 'size' => 15]);
    }

    private function document(): int
    {
        Yii::$app->db->createCommand()->insert('document', [
            'tipe_dokumen' => 2,
            'judul' => 'Monografi Uji Berkas',
            'jenis_peraturan' => 'MONOGRAFI HUKUM',
            'tahun_terbit' => '2026',
            'tempat_terbit' => 'Sungailiat',
            'is_publish' => 1,
        ])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }
}
