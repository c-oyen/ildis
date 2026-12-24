<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\KualitasData;
use Yii;

/** Regulations whose data contradicts itself. Rolled back after each test. */
class KualitasDataTest extends Unit
{
    private $transaction;

    protected function _before()
    {
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
    }

    public function testNumberInTheTitle(): void
    {
        foreach ([
            'Peraturan Bupati Bangka Nomor 27 A Tahun 2018 tentang Batas Desa' => '27A',
            'Perbup Bangka No. 05 Thn 2013 Ttg Perubahan' => '5',
            'Peraturan Bupati Bangka Nomor 1 Tahun 2018 tentang Perubahan atas Peraturan Bupati Nomor 9 Tahun 2016' => '1',
            'PERUBAHAN KEDUA ATAS PERATURAN BUPATI BANGKA NOMOR 28 TAHUN 2014 TENTANG APBD' => null,
            'Perubahan tentang Peraturan Bupati Nomor 9 Tahun 2016' => null,
            'Keputusan DPRD Nomor 188.34/12 Tahun 2024 tentang Pansus' => null,
        ] as $judul => $nomor) {
            $this->assertSame($nomor, KualitasData::nomorDiJudul($judul), $judul);
        }
    }

    public function testContradictionsAreFoundPerCause(): void
    {
        $baik = $this->dokumen('901');
        $lama = $this->dokumen('902');
        $baru = $this->dokumen('903', ['tanggal_penetapan' => '2024-06-01', 'tanggal_pengundangan' => '2024-06-01']);
        $this->catat($baru, 'mencabut', $lama);
        $keliru = $this->dokumen('904');
        $this->catat($keliru, 'dicabut', null, 'dan dinyatakan tidak berlaku');
        $mustahil = $this->dokumen('905', ['tanggal_penetapan' => '2024-09-01', 'tanggal_pengundangan' => '2024-08-31']);
        $this->catat($mustahil, 'diubah', $lama);
        $huruf = $this->dokumen('906', ['judul' => 'Peraturan Bupati Bangka Nomor 906A Tahun 2024 tentang Uji']);
        $kembar = [$this->dokumen('907'), $this->dokumen('907')];
        $tanpaDasar = $this->dokumen('908', ['status' => 'Tidak Berlaku']);
        $jenis = $this->dokumen('909', ['jenis_peraturan' => 'SURAT EDARAN']);
        $draf = $this->dokumen('910', ['is_publish' => 0, 'status' => 'Tidak Berlaku']);

        $temuan = KualitasData::periksa();

        $this->assertContains($lama, $temuan['berlaku-padahal-dicabut']);
        $this->assertContains($baru, $temuan['hubungan-sepihak']);
        $this->assertContains($keliru, $temuan['catatan-dicabut-keliru']);
        $this->assertNotContains($keliru, $temuan['berlaku-padahal-dicabut'], 'a cut sentence is no revocation');
        $this->assertContains($mustahil, $temuan['hubungan-mustahil']);
        $this->assertContains($mustahil, $temuan['diundangkan-sebelum-ditetapkan']);
        $this->assertContains($huruf, $temuan['nomor-berbeda']);
        $this->assertSame([], array_diff($kembar, $temuan['nomor-kembar']));
        $this->assertNotContains($huruf, $temuan['nomor-kembar']);
        $this->assertContains($tanpaDasar, $temuan['tidak-berlaku-tanpa-dasar']);
        $this->assertContains($jenis, $temuan['jenis-ditolak-jdihn']);
        $semua = array_merge(...array_values($temuan));
        $this->assertNotContains($baik, $semua);
        $this->assertNotContains($draf, $semua, 'only what visitors see');
        $this->assertSame([], array_diff_key($temuan, KualitasData::SEBAB), 'every cause is explained');
    }

    private function dokumen(string $nomor, array $values = []): int
    {
        Yii::$app->db->createCommand()->insert('document', $values + [
            'tipe_dokumen' => 1,
            'judul' => "Peraturan Bupati Bangka Nomor {$nomor} Tahun 2024 tentang Uji",
            'jenis_peraturan' => 'PERATURAN BUPATI',
            'nomor_peraturan' => $nomor,
            'tahun_terbit' => '2024',
            'tanggal_penetapan' => '2024-01-02',
            'tanggal_pengundangan' => '2024-01-02',
            'status' => 'Berlaku',
            'is_publish' => 1,
        ])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }

    private function catat(int $id, string $status, ?int $target, ?string $catatan = null): void
    {
        Yii::$app->db->createCommand()->insert('data_status', [
            'id_dokumen' => $id, 'status_peraturan' => $status, 'id_dokumen_target' => $target, 'catatan_status_peraturan' => $catatan,
        ])->execute();
    }
}
