<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use frontend\controllers\SiteController;
use Yii;

class PwaTest extends Unit
{
    protected function _before()
    {
        // The public site's web root is the repository
        Yii::setAlias('@webroot', dirname(Yii::getAlias('@frontend')));
        Yii::setAlias('@web', '');
    }

    public function testServiceWorkerIsFreshJavascriptThatStoresOnlyTheThemeAndTheOfflinePage(): void
    {
        $response = (new SiteController('site', Yii::$app))->actionServiceWorker();

        $this->assertSame('application/javascript; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertSame('no-cache', $response->headers->get('Cache-Control'));
        $this->assertMatchesRegularExpression('/^var VERSION = "[0-9a-f]{12}";$/m', $response->content);

        $this->assertSame(1, preg_match('/^var SHELL = (.+);$/m', $response->content, $match));
        $shell = json_decode($match[1], true);
        $this->assertStringContainsString('offline', $shell[0]);
        $this->assertMatchesRegularExpression('~^/frontend/assets/css/site\.css\?v=\d+$~m', implode("\n", $shell));
        $root = dirname(Yii::getAlias('@frontend'));
        foreach (array_slice($shell, 1) as $url) {
            $this->assertStringStartsWith('/', $url, 'same site only');
            $this->assertDoesNotMatchRegularExpression('~administrasi|common/dokumen|dokumen/download~', $url);
            // One missing file and browsers never install the worker
            $this->assertFileExists($root . parse_url($url, PHP_URL_PATH));
        }

        // Pages, the admin, documents and anything but GET go to the network untouched
        foreach (["request.method !== 'GET'", "url.origin !== self.location.origin", "'administrasi'", "'common/dokumen/'", "'dokumen/download'"] as $rule) {
            $this->assertStringContainsString($rule, $response->content);
        }
        // Only theme files are ever written to the cache, never a page
        $this->assertSame(1, substr_count($response->content, 'cache.put('));
        $this->assertGreaterThan(strpos($response->content, "under(url, ['frontend/assets/', 'images/'])"), strpos($response->content, 'cache.put('));
    }

    public function testManifestOffersShortcutsInsideTheSite(): void
    {
        $manifest = json_decode((new SiteController('site', Yii::$app))->actionManifest()->content, true);

        $this->assertCount(3, $manifest['shortcuts']);
        foreach ($manifest['shortcuts'] as $shortcut) {
            $this->assertStringStartsWith('/', $shortcut['url']);
            $this->assertStringNotContainsString('administrasi', $shortcut['url']);
        }
    }
}
