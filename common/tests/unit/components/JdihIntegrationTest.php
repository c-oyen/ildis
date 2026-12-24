<?php

namespace common\tests\unit\components;

use backend\models\DataStatus;
use Codeception\Test\Unit;
use common\components\JdihnFeed;
use common\components\StatusTransition;
use frontend\models\Dokumen;
use frontend\models\DokumenSearch;
use Yii;

/**
 * Needs the migrated test database. Every test runs in a transaction that is rolled back.
 */
class JdihIntegrationTest extends Unit
{
    private $transaction;

    protected function _before()
    {
        putenv('PUBLIC_DOMAIN=https://jdih.example.go.id');
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
    }

    public function testFeedRowFollowsTheJdihnContract(): void
    {
        $id = $this->document(['bidang_hukum' => null, 'abstrak' => 'Abstrak A&B.pdf', 'isbn' => null]);
        $this->insert('data_subyek', ['id_dokumen' => $id, 'subyek' => 'Pajak']);
        $this->insert('data_subyek', ['id_dokumen' => $id, 'subyek' => 'Retribusi']);
        $this->insert('data_lampiran', ['id_dokumen' => $id, 'dokumen_lampiran' => 'Lampiran.pdf', 'urutan' => 2]);
        $this->insert('data_lampiran', ['id_dokumen' => $id, 'dokumen_lampiran' => 'Perda No. 1 #2.pdf', 'urutan' => 1]);

        $row = JdihnFeed::rows(JdihnFeed::query()->andWhere(['d.id' => $id]))[0];

        $this->assertSame([], JdihnFeed::schemaErrors($row));
        $this->assertSame((string) $id, $row['idData']);
        $this->assertSame('', $row['bidangHukum']);
        $this->assertNull($row['isbn']);
        $this->assertSame('Pajak, Retribusi', $row['subjek']);
        $this->assertSame('Perda No. 1 #2.pdf', $row['fileDownload']);
        $this->assertSame('https://jdih.example.go.id/common/dokumen/Perda%20No.%201%20%232.pdf', $row['urlDownload']);
        $this->assertSame('https://jdih.example.go.id/common/dokumen/Abstrak%20A%26B.pdf', $row['urlAbstrak']);
        $this->assertStringStartsWith("https://jdih.example.go.id/dokumen/{$id}-", $row['urlDetailPeraturan']);
    }

    public function testFeedKeepsExternalLinksAndReportsMissingDates(): void
    {
        $id = $this->document(['tanggal_pengundangan' => null]);
        $this->insert('data_lampiran', [
            'id_dokumen' => $id, 'dokumen_lampiran' => 'a.pdf', 'url_lampiran' => 'https://peraturan.go.id/x%20y z.pdf',
        ]);

        $row = JdihnFeed::rows(JdihnFeed::query()->andWhere(['d.id' => $id]))[0];

        $this->assertSame('https://peraturan.go.id/x%20y%20z.pdf', $row['urlDownload']);
        $this->assertSame(['tanggal_pengundangan: belum diisi'], JdihnFeed::schemaErrors($row));
    }

    public function testDraftsAreNeverPublic(): void
    {
        $draft = $this->document(['is_publish' => 0, 'judul' => 'Rancangan rahasia zqx']);

        $this->assertNull(Dokumen::findPublished($draft));
        $this->assertSame([], JdihnFeed::rows(JdihnFeed::query()->andWhere(['d.id' => $draft])));
        foreach ([['judul' => 'rahasia zqx'], ['tahun_dari' => 'abc'], ['judul' => ['x']], ['is_publish' => 0]] as $filter) {
            $ids = (new DokumenSearch())->search(['DokumenSearch' => $filter])->query->select('id')->column();
            $this->assertNotContains($draft, array_map('intval', $ids), json_encode($filter));
        }
    }

    public function testSearchBoxSortAndCounts(): void
    {
        Yii::$app->cache->flush();
        $a = $this->document(['judul' => 'Peraturan Bupati tentang zqx parkir', 'jenis_peraturan' => 'PERATURAN BUPATI', 'nomor_peraturan' => '38', 'tahun_terbit' => '2026', 'hit_see' => 1]);
        $b = $this->document(['judul' => 'Peraturan Daerah tentang zqx parkir 2026', 'tahun_terbit' => '2025', 'hit_see' => 9]);
        $c = $this->document(['judul' => 'zqx tanpa tahun', 'tahun_terbit' => null, 'status' => 'Tidak Berlaku']);
        $draft = $this->document(['judul' => 'zqx parkir rahasia', 'is_publish' => 0]);
        $ids = static function (array $filter, string $sort = 'terbaru', ?int $tipe = null) {
            $_GET['sort'] = $sort;
            Yii::$app->request->setQueryParams(['sort' => $sort]);

            return array_map('intval', array_column((new DokumenSearch())->search(['DokumenSearch' => $filter], $tipe)->getModels(), 'id'));
        };

        $this->assertSame([$a], $ids(['judul' => 'perbup 38 2026 zqx']));
        $this->assertSame([$b], $ids(['judul' => 'perda zqx 2026']), 'the year may be in the title');
        $this->assertSame([$a, $b], $ids(['judul' => 'parkir zqx']), 'words in any order, no drafts');
        $this->assertSame([$a, $b, $c], $ids(['judul' => 'zqx']));
        $this->assertSame([$b, $a, $c], $ids(['judul' => 'zqx'], 'terlama'), 'an unknown year stays last');
        $this->assertSame([$b, $a, $c], $ids(['judul' => 'zqx'], 'dilihat'));
        $this->assertSame([], $ids(['judul' => 'zqx', 'tipe_dokumen' => 1], 'terbaru', 2), 'a page keeps its type');

        $this->assertSame([$b], $ids(['judul' => 'perda zqx parkir 2019']), 'no such year: the closest instead');
        $this->assertSame([], $ids(['judul' => 'perbup 77 2026 zqx']), 'another number is not close');

        $search = new DokumenSearch();
        $search->search(['DokumenSearch' => ['judul' => 'zqx', 'jenis_peraturan' => 'PERATURAN BUPATI']]);
        $this->assertSame([1 => 3], $search->jumlahPer('tipe_dokumen'));
        $this->assertSame(['PERATURAN DAERAH' => 2, 'PERATURAN BUPATI' => 1], $search->jumlahPer('jenis_peraturan'));
        $this->assertSame(['Berlaku' => 1], $search->jumlahPer('status'));
    }

    public function testRevokingUpdatesBothRegulationsAndCanBeUndone(): void
    {
        $new = $this->document();
        $old = $this->document();

        $relation = $this->relation($new, 'mencabut', $old);
        $this->assertTrue(StatusTransition::apply($relation), json_encode($relation->errors));
        $this->assertSame(['Berlaku', 'mencabut'], $this->statusOf($new));
        $this->assertSame(['Tidak Berlaku', 'dicabut'], $this->statusOf($old));
        $this->assertTrue(DataStatus::find()->where([
            'id_dokumen' => $old, 'id_dokumen_target' => $new, 'status_peraturan' => 'dicabut',
        ])->exists());

        StatusTransition::revert($relation);
        $this->assertSame(['Berlaku', ''], $this->statusOf($old));
        $this->assertFalse(DataStatus::find()->where(['id_dokumen' => [$new, $old]])->exists());
    }

    public function testRevokedRegulationCannotBeChangedAgainOrRevived(): void
    {
        [$first, $second, $old] = [$this->document(), $this->document(), $this->document()];
        StatusTransition::apply($this->relation($first, 'mencabut', $old));

        $again = $this->relation($second, 'mencabut', $old);
        $this->assertFalse(StatusTransition::apply($again));
        $this->assertSame(1, (int) DataStatus::find()->where(['id_dokumen' => $old])->count());

        // Recording an older amendment must not bring a revoked regulation back into force
        $this->assertTrue(StatusTransition::apply($this->relation($old, 'diubah', $second)));
        $this->assertSame('Tidak Berlaku', $this->statusOf($old)[0]);
    }

    private function document(array $values = []): int
    {
        return $this->insert('document', $values + [
            'tipe_dokumen' => 1,
            'judul' => 'Peraturan Daerah Nomor 1 Tahun 2024',
            'jenis_peraturan' => 'PERATURAN DAERAH',
            'singkatan_jenis' => 'PERDA',
            'nomor_peraturan' => '1',
            'tahun_terbit' => '2024',
            'tanggal_penetapan' => '2024-01-01',
            'tanggal_pengundangan' => '2024-01-02',
            'tempat_terbit' => 'Kota Contoh',
            'sumber' => 'LD',
            'bahasa' => 'Indonesia',
            'bidang_hukum' => 'Hukum Pajak',
            'status' => 'Berlaku',
            'is_publish' => 1,
            'updated_at' => '2024-01-02 00:00:00',
        ]);
    }

    private function relation(int $from, string $action, int $to): DataStatus
    {
        return new DataStatus(['id_dokumen' => $from, 'status_peraturan' => $action, 'id_dokumen_target' => (string) $to]);
    }

    private function statusOf(int $id): array
    {
        $row = Yii::$app->db->createCommand('SELECT status, status_terakhir FROM document WHERE id = :id', [':id' => $id])->queryOne();

        return array_values($row);
    }

    private function insert(string $table, array $values): int
    {
        $required = [
            'data_subyek' => ['tipe_subyek' => '-', 'jenis_subyek' => '-'],
            'data_lampiran' => ['judul_lampiran' => '-'],
        ];
        Yii::$app->db->createCommand()->insert($table, $values + ($required[$table] ?? []))->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }
}
