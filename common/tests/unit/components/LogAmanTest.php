<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\LogAman;
use frontend\models\DokumenSearch;
use Yii;

class LogAmanTest extends Unit
{
    public function testLogHoldsNoFormValuesOrSession(): void
    {
        $_POST['LoginForm']['password'] = 'rahasia-sekali';
        $_COOKIE['ildis-backend'] = 'sesi-rahasia';
        $berkas = sys_get_temp_dir() . '/log-aman-' . uniqid() . '.log';
        $target = new LogAman(['logFile' => $berkas, 'levels' => ['warning']]);
        $target->collect([['pesan', \yii\log\Logger::LEVEL_WARNING, 'app', microtime(true), []]], true);
        $isi = file_get_contents($berkas);
        unlink($berkas);
        unset($_POST['LoginForm'], $_COOKIE['ildis-backend']);

        $this->assertStringContainsString('pesan', $isi);
        $this->assertStringNotContainsString('rahasia', $isi);
    }

    public function testSearchTakesEmojiAndBrokenText(): void
    {
        Yii::$app->db->close();
        Yii::$app->db->charset = 'utf8mb4'; // as in the config of every application
        foreach (["pajak \u{1F600}", "\xff\xfe", "pajak \xff", "\u{20BB7}"] as $teks) {
            $this->assertIsInt((new DokumenSearch())->search(['DokumenSearch' => ['judul' => $teks, 'pemrakarsa' => $teks]])->getTotalCount());
        }
    }
}
