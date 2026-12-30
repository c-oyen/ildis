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
}
