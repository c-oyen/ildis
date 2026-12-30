<?php

namespace common\tests\unit\components;

use backend\models\FrontendConfig;
use Codeception\Test\Unit;
use common\components\SafeDownload;
use common\components\VisitorCounter;
use Yii;
use yii\web\NotFoundHttpException;

class PerformanceOptimizationTest extends Unit
{
    private array $cleanup = [];

    protected function _after(): void
    {
        putenv('NGINX_X_ACCEL');
        foreach ($this->cleanup as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->cleanup = [];
        FrontendConfig::forget();
    }

    public function testSafeDownloadUsesXAccelRedirectWhenEnabled(): void
    {
        $dir = Yii::getAlias('@common/dokumen');
        $pdfName = 'uji xaccel ' . uniqid() . '.pdf';
        $brfName = 'uji xaccel ' . uniqid() . '.brf';
        file_put_contents($dir . '/' . $pdfName, "%PDF-1.4\n%%EOF\n");
        file_put_contents($dir . '/' . $brfName, ",UJI\r\n");
        $this->cleanup[] = $dir . '/' . $pdfName;
        $this->cleanup[] = $dir . '/' . $brfName;

        putenv('NGINX_X_ACCEL=1');
        $this->assertTrue(SafeDownload::usesXAccel());

        $pdfRes = SafeDownload::sendFile('@common/dokumen', $pdfName);
        $this->assertSame('/_internal/dokumen/' . rawurlencode($pdfName), $pdfRes->headers->get('X-Accel-Redirect'));
        $this->assertSame('nosniff', $pdfRes->headers->get('X-Content-Type-Options'));
        $this->assertSame('application/pdf', $pdfRes->headers->get('Content-Type'));
        $this->assertSame('', $pdfRes->content);

        $brfRes = SafeDownload::sendFile('@common/dokumen', $brfName);
        $this->assertSame('/_internal/dokumen/' . rawurlencode($brfName), $brfRes->headers->get('X-Accel-Redirect'));
        $this->assertSame('text/plain; charset=US-ASCII', $brfRes->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $brfRes->headers->get('Content-Disposition'));
    }

    public function testSafeDownloadRejectsDisallowedAliasEvenWithXAccel(): void
    {
        putenv('NGINX_X_ACCEL=1');
        $this->expectException(NotFoundHttpException::class);
        SafeDownload::sendFile('@common/config', 'main.php');
    }

    public function testVisitorCounterBotDetectionAndHeadSkip(): void
    {
        $this->assertTrue(VisitorCounter::isBot(''));
        $this->assertTrue(VisitorCounter::isBot('Mozilla/5.0 (compatible; SemrushBot/7~bl; +http://www.semrush.com/bot.html)'));
        $this->assertTrue(VisitorCounter::isBot('Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'));
        $this->assertTrue(VisitorCounter::isBot('curl/8.12.1'));
        $this->assertTrue(VisitorCounter::isBot('GPTBot/1.0'));

        $this->assertFalse(VisitorCounter::isBot('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/126.0 Safari/537.36'));
        $this->assertFalse(VisitorCounter::isBot('Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Mobile Safari/537.36'));

        $counter = new class extends VisitorCounter {
            public function skips($app): bool
            {
                return $this->shouldSkipBootstrapTracking($app);
            }
        };

        $botApp = (object) [
            'request' => new class {
                public string $pathInfo = 'dokumen/peraturan';
                public bool $isAjax = false;
                public string $userAgent = 'Mozilla/5.0 (compatible; SemrushBot/7~bl)';
                public function getMethod(): string { return 'GET'; }
            },
        ];
        $headApp = (object) [
            'request' => new class {
                public string $pathInfo = 'dokumen/peraturan';
                public bool $isAjax = false;
                public string $userAgent = 'Mozilla/5.0 (X11; Linux x86_64) Chrome/159.0.0.0 Safari/537.36';
                public function getMethod(): string { return 'HEAD'; }
            },
        ];
        $humanApp = (object) [
            'request' => new class {
                public string $pathInfo = 'dokumen/peraturan';
                public bool $isAjax = false;
                public string $userAgent = 'Mozilla/5.0 (X11; Linux x86_64) Chrome/159.0.0.0 Safari/537.36';
                public function getMethod(): string { return 'GET'; }
            },
        ];

        $this->assertTrue($counter->skips($botApp));
        $this->assertTrue($counter->skips($headApp));
        $this->assertFalse($counter->skips($humanApp));
    }

    public function testFrontendConfigUsesCacheAndInvalidatesOnForget(): void
    {
        FrontendConfig::forget();
        $first = FrontendConfig::value(FrontendConfig::NAMA);
        $second = FrontendConfig::value(FrontendConfig::NAMA);
        $this->assertSame($first, $second);
        FrontendConfig::forget();
        $third = FrontendConfig::value(FrontendConfig::NAMA);
        $this->assertSame($first, $third);
    }

    public function testVisitorCleanBotsRemovesOnlyBotsAndPreservesHumans(): void
    {
        $db = Yii::$app->db;
        $date = '2002-03-15';
        $feKey = 'test-clean-bots-key';
        putenv('COOKIE_VALIDATION_KEY_FE=' . $feKey);

        $humanFp = VisitorCounter::fingerprintWithKey("{$date}|10.1.1.1", 'Mozilla/5.0 Chrome/126.0', $feKey);
        $botFp = VisitorCounter::fingerprintWithKey("{$date}|10.2.2.2", 'Mozilla/5.0 (compatible; SemrushBot/7~bl)', $feKey);
        $crawlerFp = 'crawler-fp-' . uniqid();

        $logPath = tempnam(sys_get_temp_dir(), 'nginx_acc_');
        file_put_contents($logPath, implode("\n", [
            '10.1.1.1 - - [15/Mar/2002:10:00:00 +0700] "GET / HTTP/1.1" 200 1000 "-" "Mozilla/5.0 Chrome/126.0"',
            '10.2.2.2 - - [15/Mar/2002:10:00:01 +0700] "GET /dokumen/1 HTTP/1.1" 200 1000 "-" "Mozilla/5.0 (compatible; SemrushBot/7~bl)"',
        ]) . "\n");
        $this->cleanup[] = $logPath;

        $tx = $db->beginTransaction();
        try {
            $db->createCommand()->delete('{{%visitor_log}}')->execute();
            $db->createCommand()->delete('{{%visitor_stats}}')->execute();
            $insert = static function (string $fp, ?string $doc, string $url) use ($db, $date) {
                $db->createCommand()->insert('{{%visitor_log}}', [
                    'visitor_fingerprint' => $fp,
                    'visitor_cookie_id' => 'no-consent-20020315',
                    'document_id' => $doc,
                    'page_url' => $url,
                    'visit_date' => $date,
                    'visit_time' => $date . ' 10:00:00',
                    'is_unique' => 1,
                ])->execute();
            };
            // Genuine human visit (site + 1 doc)
            $insert($humanFp, null, 'https://jdih.bangka.go.id/');
            $insert($humanFp, '10', 'https://jdih.bangka.go.id/dokumen/10');
            // Bot matched via Nginx access log
            $insert($botFp, null, 'https://jdih.bangka.go.id/dokumen/1');
            // Exploit probe URL
            $insert($humanFp, null, 'https://jdih.bangka.go.id/gridview/export/download');
            // High-frequency crawler (3 hits >= threshold 3)
            for ($i = 0; $i < 3; $i++) {
                $insert($crawlerFp, null, "https://jdih.bangka.go.id/dokumen/{$i}");
            }

            $ctrl = new class('visitor', Yii::$app) extends \console\controllers\VisitorController {
                public string $out = '';
                public function stdout($string) { $this->out .= $string; return strlen($string); }
                protected function acquireLock() {}
                protected function releaseLock() {}
            };
            $ctrl->maxDailyHits = 3;
            $ctrl->accessLog = $logPath;
            $ctrl->dryRun = true;
            $ctrl->actionCleanBots();
            $this->assertSame(7, (int) (new \yii\db\Query())->from('{{%visitor_log}}')->count(), 'dry-run must not delete anything');

            $ctrl->dryRun = false;
            $ctrl->actionCleanBots();

            $remaining = (new \yii\db\Query())->from('{{%visitor_log}}')->all();
            $this->assertCount(2, $remaining, 'only the 2 genuine human rows must survive');
            $this->assertSame([$humanFp, $humanFp], array_column($remaining, 'visitor_fingerprint'));

            $pengunjung = \common\components\StatistikService::pengunjung(strtotime($date . ' 12:00'));
            $this->assertSame(1, $pengunjung['situs']);
            $this->assertSame(1, $pengunjung['dokumen']);
            $this->assertSame($date, $pengunjung['mulai']);
            $this->assertSame(1, $pengunjung['hariIni']['situs']);
            $this->assertSame(1, $pengunjung['tujuhHari']['situs']);
        } finally {
            $tx->rollBack();
            putenv('COOKIE_VALIDATION_KEY_FE');
        }
    }
}
