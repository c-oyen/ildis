<?php

namespace common\tests\unit\components;

use backend\components\KelengkapanReport;
use Codeception\Test\Unit;
use common\components\JdihnFeed;
use Yii;

/** What the document page tells staff about JDIHN: the feed row it previews and the gaps explained. Rolled back after each test. */
class KelengkapanReportTest extends Unit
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

    public function testEveryGapIsExplained()
    {
        $this->assertSame(array_keys(KelengkapanReport::ISSUES), array_keys(KelengkapanReport::PENJELASAN));
        $this->assertNotContains('', KelengkapanReport::PENJELASAN);
    }

    public function testPreviewIsTheFeedRowAlsoBeforePublishing()
    {
        Yii::$app->db->createCommand()->insert('document', [
            'tipe_dokumen' => 1,
            'judul' => 'Peraturan Uji Pratinjau',
            'jenis_peraturan' => 'PERATURAN BUPATI',
            'nomor_peraturan' => '7',
            'tahun_terbit' => '2026',
            'is_publish' => 0,
        ])->execute();
        $id = (int) Yii::$app->db->getLastInsertID();

        $report = KelengkapanReport::ofDocument($id);
        $this->assertSame([], JdihnFeed::rows(JdihnFeed::query()->andWhere(['d.id' => $id])), 'not in the feed yet');
        $this->assertSame(JdihnFeed::rows(JdihnFeed::query()->where(['d.id' => $id]))[0], $report['row']);
        $this->assertSame((string) $id, $report['row']['idData']);
        $this->assertSame('-', $report['row']['fileDownload']);
        $this->assertContains('pdf', $report['issues']);
        $this->assertContains('tanggal', $report['issues']);
    }
}
