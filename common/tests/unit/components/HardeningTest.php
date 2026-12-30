<?php

namespace common\tests\unit\components;

use backend\components\UploadGuard;
use Codeception\Test\Unit;
use common\components\PasswordPolicy;
use common\components\VisitorCounter;
use common\models\VisitorStats;
use Yii;

class HardeningTest extends Unit
{
    public function testPasswordPolicy()
    {
        $this->assertNotNull(PasswordPolicy::problem('Pendek-123'));
        $this->assertNotNull(PasswordPolicy::problem('operator-jdih-contoh', 'operator'));
        $this->assertNotNull(PasswordPolicy::problem('aaaaaaaaaaaaaaaaaaaa'));
        $this->assertNull(PasswordPolicy::problem('hujan turun di kota lama', 'operator'));
    }

    public function testUploadContentMustMatchItsName()
    {
        $file = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($file, '<?php system("id");');
        $this->assertFalse(UploadGuard::matches($file, 'salinan.pdf'));
        $this->assertFalse(UploadGuard::matches($file, 'foto.jpg'));
        $this->assertFalse(UploadGuard::matches($file, 'shell.php'));
        file_put_contents($file, "\xEF\xBB\xBF%PDF-1.4\n");
        $this->assertTrue(UploadGuard::matches($file, 'Salinan.PDF'));
        $this->assertFalse(UploadGuard::matches($file, 'foto.png'));
        file_put_contents($file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $this->assertTrue(UploadGuard::matches($file, 'png-bernama.jpg'));
        $this->assertFalse(UploadGuard::matches($file, 'foto.php'));
        unlink($file);
    }

    public function testVisitIsCountedOncePerVisitorButEveryTimeInTotal()
    {
        $_SERVER['REMOTE_ADDR'] = '10.9.8.7';
        $_SERVER['HTTP_USER_AGENT'] = 'HardeningTest';
        $document = 'uji-' . uniqid();
        $counter = new VisitorCounter();
        $transaction = Yii::$app->db->beginTransaction();
        $this->assertTrue($counter->trackVisit($document, '/uji'));
        $this->assertTrue($counter->trackVisit($document, '/uji'));
        $rows = VisitorStats::find()->where(['document_id' => $document])->asArray()->all();
        $transaction->rollBack();

        $this->assertCount(5, $rows);
        foreach ($rows as $row) {
            $this->assertSame([2, 1], [(int) $row['total_visits'], (int) $row['unique_visits']], $row['stat_type']);
        }
    }

    public function testGridViewExportIsDisabledOnFrontendAndHardenedOnBackend()
    {
        $frontend = require Yii::getAlias('@frontend/config/main.php');
        $this->assertArrayNotHasKey('gridview', $frontend['modules'] ?? []);

        $backend = require Yii::getAlias('@backend/config/main.php');
        $gridview = $backend['modules']['gridview'] ?? [];
        $this->assertNotEmpty($gridview['exportEncryptSalt'] ?? '');
        $this->assertNotSame('SET_A_SALT_FOR_YII2_GRID', $gridview['exportEncryptSalt'] ?? '');
        $this->assertSame(\backend\controllers\GridExportController::class, $gridview['controllerMap']['export'] ?? null);

        $sanitized = \backend\controllers\GridExportController::sanitizePdfConfig([
            'destination' => 'F',
            'filename' => '../backups/w_evil.php',
            'tempPath' => '/tmp/evil',
            'methods' => [
                'SetHeader' => ['Laporan'],
                'Output' => ['/var/www/evil.php', 'F'],
            ],
        ]);
        $this->assertSame(\kartik\mpdf\Pdf::DEST_DOWNLOAD, $sanitized['destination']);
        $this->assertArrayNotHasKey('filename', $sanitized);
        $this->assertArrayNotHasKey('tempPath', $sanitized);
        $this->assertSame(['SetHeader' => ['Laporan']], $sanitized['methods']);
    }
}
