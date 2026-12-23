<?php

namespace common\tests\unit\components;

use backend\components\Penyimpanan;
use Codeception\Test\Unit;
use Yii;

/** Penyimpanan Berkas: where a file is used, and deleting only files nothing uses. Rolled back after each test. */
class PenyimpananTest extends Unit
{
    private $transaction;
    private array $names = [];

    protected function _before()
    {
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
        foreach ($this->names as $name) {
            @unlink(Penyimpanan::folder() . $name);
        }
    }

    public function testNamesLinkedFromText()
    {
        $this->assertSame(
            ['foto baru.jpg', 'perda.pdf', 'logo.png'],
            Penyimpanan::namaDalam('<img src="/common/dokumen/foto%20baru.jpg"> <a href="https://x.go.id/common/dokumen/perda.pdf?v=1">x</a> logo.png')
        );
        $this->assertSame([], Penyimpanan::namaDalam('Versi 1.2 dari 3 Mei.'));
    }

    public function testFileInUseIsKeptAndUnusedFileIsDeleted()
    {
        $used = $this->file('uji-dipakai.pdf');
        $loose = $this->file('uji-lepas.pdf');
        $inText = $this->file('uji foto.jpg');
        Yii::$app->db->createCommand()->insert('document', ['tipe_dokumen' => 2, 'judul' => 'Monografi Uji Penyimpanan', 'is_publish' => 0])->execute();
        $id = (int) Yii::$app->db->getLastInsertID();
        Yii::$app->db->createCommand()->insert('data_lampiran', ['id_dokumen' => $id, 'judul_lampiran' => 'Uji', 'dokumen_lampiran' => $used])->execute();
        Yii::$app->db->createCommand()->insert('berita', ['tanggal' => '2026-12-23', 'judul' => 'Uji', 'isi' => '<p><img src="/common/dokumen/uji%20foto.jpg"></p>'])->execute();

        $uses = Penyimpanan::dipakaiDi($used);
        $this->assertSame('Berkas dokumen: Monografi Uji Penyimpanan', $uses[0]['label']);
        $this->assertSame(['/monografi/view', 'id' => $id], $uses[0]['url']);
        $this->assertSame('Isi berita', Penyimpanan::dipakaiDi($inText)[0]['label']);
        $listed = array_column(Penyimpanan::daftar(), 'uses', 'name');
        $this->assertSame([], $listed[$loose]);

        $this->assertStringContainsString('masih dipakai', Penyimpanan::hapus($used));
        $this->assertStringContainsString('masih dipakai', Penyimpanan::hapus($inText));
        $this->assertFileExists(Penyimpanan::folder() . $used);
        $this->assertNull(Penyimpanan::hapus($loose));
        $this->assertFileDoesNotExist(Penyimpanan::folder() . $loose);
    }

    public function testOnlyFilesInTheFolderCanBeDeleted()
    {
        $this->assertSame('Berkas tidak ditemukan.', Penyimpanan::hapus('../index.php'));
        $this->assertSame('Berkas tidak ditemukan.', Penyimpanan::hapus('.gitignore'));
        $this->assertSame('Berkas tidak ditemukan.', Penyimpanan::hapus('tidak-ada.pdf'));
        $this->assertContains('Bawaan aplikasi', array_column(Penyimpanan::dipakaiDi('logo_jdihn.png'), 'label'));
    }

    private function file(string $name): string
    {
        file_put_contents(Penyimpanan::folder() . $name, "%PDF-1.4\n");
        $this->names[] = $name;

        return $name;
    }
}
