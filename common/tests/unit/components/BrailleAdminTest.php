<?php

namespace common\tests\unit\components;

use backend\components\Berkas;
use backend\components\PostOnly;
use backend\controllers\PeraturanController;
use Codeception\Test\Unit;
use common\components\Access;
use common\components\JdihnFeed;
use Yii;
use yii\base\InlineAction;
use yii\web\BadRequestHttpException;

class BrailleAdminTest extends Unit
{
    public function testAccessPermissionsCoverAllFiveDocumentControllers(): void
    {
        foreach (['peraturan', 'dokumen-pembentukan-puu', 'monografi', 'artikel', 'putusan'] as $controller) {
            $this->assertSame('dokumen.kelola', Access::permissionFor("/$controller/unggah-braille"), $controller);
            $this->assertSame('dokumen.kelola', Access::permissionFor("/$controller/hapus-braille"), $controller);
        }
    }

    public function testPostOnlyProtectsHapusBraille(): void
    {
        $filter = new PostOnly();
        $controller = new PeraturanController('peraturan', Yii::$app);
        $action = new InlineAction('hapus-braille', $controller, 'actionHapusBraille');
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->expectException(\yii\web\MethodNotAllowedHttpException::class);
        $filter->beforeAction($action);
    }

    public function testStaffBraillePdfDoesNotAffectJdihnFeedOrKeJdihn(): void
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            Yii::$app->db->createCommand()->insert('{{%document}}', [
                'tipe_dokumen' => 1,
                'judul' => 'Peraturan Uji JDIHN Braille ' . uniqid(),
                'jenis_peraturan' => 'PERATURAN BUPATI',
                'nomor_peraturan' => '99',
                'tahun_terbit' => '2026',
                'status' => 'Berlaku',
                'is_publish' => 1,
            ])->execute();
            $id = (int) Yii::$app->db->getLastInsertID();

            Yii::$app->db->createCommand()->insert('{{%data_lampiran}}', [
                'id_dokumen' => $id,
                'judul_lampiran' => 'Salinan Resmi',
                'dokumen_lampiran' => 'salinan-resmi-uji.pdf',
                'urutan' => 1,
            ])->execute();
            Yii::$app->db->createCommand()->insert('{{%dokumen_braille}}', [
                'id_dokumen' => $id,
                'sumber' => 'none',
                'sidik_meta' => str_repeat('a', 40),
                'berkas_otomatis' => "braille-{$id}.brf",
                'sumber_teks' => 'meta',
                'berkas_brf' => '',
                'berkas_pdf' => 'braille-staf-uji.pdf',
            ])->execute();

            $files = \backend\models\DataLampiran::ofDocument($id)->all();
            $this->assertSame('salinan-resmi-uji.pdf', Berkas::keJdihn($files)?->dokumen_lampiran);

            $rows = JdihnFeed::rows(JdihnFeed::query()->andWhere(['d.id' => $id]));
            $this->assertCount(1, $rows);
            $this->assertSame('salinan-resmi-uji.pdf', $rows[0]['fileDownload'] ?? null);
        } finally {
            $tx->rollBack();
        }
    }

    public function testHapusBrailleRejectsInvalidJenis(): void
    {
        $controller = new PeraturanController('peraturan', Yii::$app);
        $this->expectException(BadRequestHttpException::class);
        $controller->actionHapusBraille(1, 'docx');
    }
}
