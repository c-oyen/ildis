<?php

namespace common\tests\unit\components;

use backend\models\DataStatus;
use Codeception\Test\Unit;
use common\components\StatusTransition;
use Yii;

/** Repairing relations that came from the old site. Rolled back after each test; JdihIntegrationTest has the normal cases. */
class StatusTransitionTest extends Unit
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

    public function testAddingTheMissingSideDoesNotDoubleTheOther(): void
    {
        [$baru, $lama] = [$this->dokumen('Berlaku'), $this->dokumen('Berlaku')];
        $this->catat($baru, 'mencabut', $lama);

        $relation = new DataStatus(['id_dokumen' => $lama, 'status_peraturan' => 'dicabut', 'id_dokumen_target' => (string) $baru]);
        $this->assertTrue(StatusTransition::apply($relation), json_encode($relation->errors));

        $this->assertSame('Tidak Berlaku', $this->statusOf($lama));
        $this->assertSame('Berlaku', $this->statusOf($baru));
        $this->assertSame(1, (int) DataStatus::find()->where(['id_dokumen' => $baru])->count());
    }

    public function testRemovingAMigratedNoteDoesNotReviveARegulation(): void
    {
        $id = $this->dokumen('Tidak Berlaku');
        StatusTransition::revert($this->catat($id, '-', null));

        $this->assertSame('Tidak Berlaku', $this->statusOf($id));
    }

    private function dokumen(string $status): int
    {
        Yii::$app->db->createCommand()->insert('document', [
            'tipe_dokumen' => 1, 'judul' => 'Peraturan Uji', 'jenis_peraturan' => 'PERATURAN BUPATI', 'status' => $status, 'is_publish' => 1,
        ])->execute();

        return (int) Yii::$app->db->getLastInsertID();
    }

    private function catat(int $id, string $status, ?int $target): DataStatus
    {
        Yii::$app->db->createCommand()->insert('data_status', [
            'id_dokumen' => $id, 'status_peraturan' => $status, 'id_dokumen_target' => $target,
        ])->execute();

        return DataStatus::findOne(Yii::$app->db->getLastInsertID());
    }

    private function statusOf(int $id): string
    {
        return Yii::$app->db->createCommand('SELECT status FROM document WHERE id = :id', [':id' => $id])->queryScalar();
    }
}
