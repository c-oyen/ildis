<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use frontend\assets\AppAsset;
use Yii;

class JdihUiTest extends Unit
{
    public function testEveryPublicTextIsTranslated(): void
    {
        $used = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(Yii::getAlias('@frontend')));
        foreach ($files as $file) {
            if ($file->getExtension() === 'php' && !str_contains($file->getPathname(), '/runtime/')) {
                preg_match_all("/Yii::t\('app', '([^']+)'/", file_get_contents($file->getPathname()), $matches);
                $used = array_merge($used, $matches[1]);
            }
        }
        $this->assertGreaterThan(100, count($used));

        foreach (['en', 'zh-CN'] as $language) {
            $messages = require Yii::getAlias("@frontend/messages/{$language}/app.php");
            $this->assertSame([], array_values(array_diff(array_unique($used), array_keys($messages))), $language);
        }
    }

    public function testThemeFilesExistAndLoadNothingFromOtherSites(): void
    {
        $root = dirname(Yii::getAlias('@frontend'));
        $bundle = new AppAsset(['sourcePath' => null]);
        foreach (array_merge($bundle->css, $bundle->js) as $file) {
            $path = $root . '/frontend/assets/' . (is_array($file) ? $file[0] : $file);
            $this->assertFileExists($path);
            $this->assertDoesNotMatchRegularExpression('~(@import|url\(["\']?)\s*["\']?(https?:)?//~', file_get_contents($path));
        }
    }
}
