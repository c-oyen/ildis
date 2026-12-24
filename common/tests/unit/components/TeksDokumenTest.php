<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\PdfTeks;
use common\components\TeksDokumen;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Yii;

/** Search inside the text of regulations: reading the query, what is found, passages, and what leaves the index. */
class TeksDokumenTest extends Unit
{
    /** @var int[] */
    private array $dokumen = [];
    /** @var string[] */
    private array $files = [];

    protected function _before()
    {
        // A FULLTEXT index finds only committed rows, and Codeception starts a transaction when the connection opens
        Yii::$app->db->open();
        while (($transaction = Yii::$app->db->getTransaction()) !== null) {
            $transaction->commit();
        }
    }

    protected function _after()
    {
        Yii::$app->db->createCommand()->delete('data_lampiran', ['id_dokumen' => $this->dokumen])->execute();
        Yii::$app->db->createCommand()->delete('document', ['id' => $this->dokumen])->execute();
        array_map('unlink', array_filter($this->files, 'is_file'));
    }

    public function testQueryIsReadAsWordsAndPhrases()
    {
        $baca = static fn (string $q) => array_map(static fn ($i) => implode(' ', $i['kata']) . ($i['awalan'] ? '*' : ''), TeksDokumen::istilah($q));

        $this->assertSame(['pajak*', 'reklame*'], $baca('Pajak dan REKLAME di'));
        $this->assertSame(['tarif retribusi', 'dana'], $baca('"tarif retribusi" dana'));
        $this->assertSame(['pasal 5', 'reklame*'], $baca('pasal 5 reklame'), 'a short number stays with the word before it');
        foreach (['nomor 28 tahun 2009', 'UU No. 28 Tahun 2009', 'uu 28/2009'] as $sitasi) {
            $this->assertSame(['nomor 28 tahun 2009'], $baca($sitasi), 'a citation is one phrase');
        }
        $this->assertSame(['tahun*', '2009'], $baca('tahun 2009'));
        $this->assertSame(['pajak*'], $baca('"pajak'), 'a quote that is never closed');
        $this->assertSame([], $baca('di ke 5 "di 5" dan'));
        $this->assertSame(['pajak*', 'reklame*'], $baca('+pajak* -("reklame) @~<>'), 'operators do not reach MariaDB');
        $this->assertSame(['pajak*'], $baca("\xff\xfe pajak 😀"));
        $this->assertCount(8, $baca(implode(' ', range(1000, 1100))));
        $this->assertSame([], TeksDokumen::temukan('+-><()~*"@'));
        $this->assertSame([], TeksDokumen::cuplikan('pajak', []));
    }

    public function testTextIsCleanedBeforeItIsStored()
    {
        $this->assertSame('pelaksanaan undang-undang verifikasi', TeksDokumen::rapikan("pe-\nlaksanaan  undang-\r\n undang\f veri\u{FB01}kasi\n"));
        $this->assertSame('NIP. , NIK , Rp1.000.000.000.000.000', TeksDokumen::rapikan('NIP. 19680101 199503 1 002, NIK 1901010101010001, Rp1.000.000.000.000.000'));
        $this->assertSame('? teks', TeksDokumen::rapikan("\xff teks"));
    }

    public function testBestPageAndPassageAreFound()
    {
        $nama = $this->berkas();
        $id = $this->dokumen();
        $lampiran = $this->lampiran($id, $nama);
        TeksDokumen::simpan($lampiran, [
            1 => 'Pasal 5 Tarif zirkonologi ditetapkan Bupati.',
            2 => str_repeat('Kata pengantar é yang panjang. ', 20) . 'Pasal 50 <b>zirkonologinya</b> & retribusi kuarsit zirkonologi. ' . str_repeat('Penutup. ', 60),
            3 => " \n ",
        ]);

        $temuan = TeksDokumen::temukan('zirkonologi kuarsit');
        $this->assertSame([$id], array_keys($temuan));
        $this->assertSame([2, $nama], [$temuan[$id]['halaman'], $temuan[$id]['berkas']]);
        $html = TeksDokumen::cuplikan('zirkonologi kuarsit', $temuan)[$id];
        $this->assertStringContainsString('&lt;b&gt;<mark>zirkonologinya</mark>&lt;/b&gt; &amp; retribusi <mark>kuarsit zirkonologi</mark>', $html);
        $this->assertStringStartsWith('… ', $html);
        $this->assertStringEndsWith(' …', $html);
        $this->assertTrue(mb_check_encoding($html, 'UTF-8'));

        $this->assertSame(1, TeksDokumen::temukan('zirkonologi pasal 5')[$id]['halaman'], 'not Pasal 50');
        $this->assertSame([], TeksDokumen::temukan('"kuarsit retribusi"'));
        $this->assertArrayHasKey($id, TeksDokumen::temukan('"retribusi kuarsit"'));
    }

    public function testOnlyPublishedRegulationsAreFound()
    {
        $nama = $this->berkas();
        $id = $this->dokumen();
        $lampiran = $this->lampiran($id, $nama);
        TeksDokumen::simpan($lampiran, [1 => 'Ketentuan zirkonologi.']);
        $db = Yii::$app->db;
        $ada = static fn () => isset(TeksDokumen::temukan('zirkonologi')[$id]);
        $this->assertTrue($ada());

        foreach ([['is_publish' => 0], ['jenis_peraturan' => 'KEPUTUSAN BUPATI'], ['tipe_dokumen' => 2]] as $ubah) {
            $db->createCommand()->update('document', $ubah, ['id' => $id])->execute();
            $this->assertFalse($ada(), key($ubah) . ' counts at once');
            $db->createCommand()->update('document', ['is_publish' => 1, 'jenis_peraturan' => 'PERATURAN BUPATI', 'tipe_dokumen' => 1], ['id' => $id])->execute();
        }
        $db->createCommand()->update('data_lampiran', ['dokumen_lampiran' => 'lain.pdf'], ['id' => $lampiran['id']])->execute();
        $this->assertFalse($ada(), 'text of a replaced file');
        $db->createCommand()->update('data_lampiran', ['dokumen_lampiran' => $nama], ['id' => $lampiran['id']])->execute();
        $this->assertTrue($ada());

        $db->createCommand()->update('document', ['is_publish' => 0], ['id' => $id])->execute();
        TeksDokumen::bersihkan();
        $this->assertSame(0, $this->baris($id), 'the cron run removes text of unpublished documents');
    }

    public function testDeletingTheFileDeletesItsText()
    {
        $id = $this->dokumen();
        $lampiran = $this->lampiran($id, $this->berkas());
        TeksDokumen::simpan($lampiran, [1 => 'Satu', 2 => 'Dua']);
        $this->assertSame(2, $this->baris($id));
        Yii::$app->db->createCommand()->delete('data_lampiran', ['id' => $lampiran['id']])->execute();
        $this->assertSame(0, $this->baris($id));
    }

    public function testOnlyNewAndReplacedFilesAreReadAgain()
    {
        $nama = $this->berkas();
        $id = $this->dokumen();
        $lampiran = $this->lampiran($id, $nama);
        $antre = static fn () => array_values(array_filter(TeksDokumen::antre(), static fn ($l) => $l['id_dokumen'] === $id));

        $this->assertSame($nama, $antre()[0]['berkas']);
        TeksDokumen::simpan($antre()[0], [1 => 'Isi']);
        $this->assertSame([], $antre());

        file_put_contents(Yii::getAlias('@common/dokumen/') . $nama, 'berkas baru');
        clearstatcache();
        $this->assertCount(1, $antre());

        // A broken PDF is remembered, and tried again after some days
        TeksDokumen::simpan($antre()[0], [], 'PDF rusak');
        $this->assertSame([], $antre());
        $this->assertArrayHasKey('PDF rusak', TeksDokumen::status()['galat']);
        Yii::$app->db->createCommand()->update('teks_dokumen', ['created_at' => '2020-01-01 00:00:00'], ['id_lampiran' => $lampiran['id']])->execute();
        $this->assertCount(1, $antre());

        unlink(Yii::getAlias('@common/dokumen/') . $nama);
        clearstatcache();
        $this->assertSame([], $antre(), 'a file that is not on disk cannot be read');
    }

    public function testPdfIsReadIntoTheIndex()
    {
        if (!PdfTeks::tersedia()) {
            $this->markTestSkipped('poppler-utils is not installed');
        }
        $nama = $this->berkas();
        $pdf = new Mpdf(['tempDir' => Yii::getAlias('@runtime/mpdf')]);
        $pdf->WriteHTML('<p>Pasal 1 Ketentuan umum peraturan ini berlaku di seluruh wilayah kabupaten.</p><pagebreak><p>Pasal 2 Retribusi zirkonologi dipungut kepada pelaku usaha di wilayah kabupaten.</p>');
        $pdf->Output(Yii::getAlias('@common/dokumen/') . $nama, Destination::FILE);
        clearstatcache();
        $id = $this->dokumen();
        $this->lampiran($id, $nama);
        $antre = array_values(array_filter(TeksDokumen::antre(), static fn ($l) => $l['id_dokumen'] === $id));

        $this->assertNull(TeksDokumen::isi($antre[0]));
        $this->assertSame(2, TeksDokumen::temukan('zirkonologi')[$id]['halaman']);

        file_put_contents(Yii::getAlias('@common/dokumen/') . $nama, 'bukan PDF');
        $this->assertStringContainsString('tidak dapat dibuka', (string) TeksDokumen::isi($antre[0]));
        $this->assertSame([], TeksDokumen::temukan('zirkonologi'));
    }

    private function dokumen(): int
    {
        Yii::$app->db->createCommand()->insert('document', ['tipe_dokumen' => 1, 'jenis_peraturan' => 'PERATURAN BUPATI', 'judul' => 'Perbup Uji Teks', 'tahun_terbit' => '2026', 'is_publish' => 1])->execute();

        return $this->dokumen[] = (int) Yii::$app->db->getLastInsertID();
    }

    /** @return array{id: int, id_dokumen: int, sidik: string} */
    private function lampiran(int $idDokumen, string $nama): array
    {
        Yii::$app->db->createCommand()->insert('data_lampiran', ['id_dokumen' => $idDokumen, 'judul_lampiran' => 'Uji', 'dokumen_lampiran' => $nama, 'urutan' => 1])->execute();

        return ['id' => (int) Yii::$app->db->getLastInsertID(), 'id_dokumen' => $idDokumen, 'sidik' => sha1($nama) . '-1-1'];
    }

    private function baris(int $idDokumen): int
    {
        return (int) (new \yii\db\Query())->from('teks_dokumen')->where(['id_dokumen' => $idDokumen])->count();
    }

    private function berkas(): string
    {
        $nama = 'uji-teks-' . uniqid() . '.pdf';
        file_put_contents($this->files[] = Yii::getAlias('@common/dokumen/') . $nama, 'x');

        return $nama;
    }
}
