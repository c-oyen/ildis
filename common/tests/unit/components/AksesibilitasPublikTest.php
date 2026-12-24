<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use frontend\components\Halaman;
use Yii;
use yii\data\Pagination;

/** What a screen reader needs from the public pages and an automated scan does not notice. */
class AksesibilitasPublikTest extends Unit
{
    public function testPagerNamesItsPagesAndMarksTheCurrentOne(): void
    {
        $halaman = static fn (int $total) => Halaman::widget([
            'pagination' => new Pagination(['totalCount' => $total, 'pageSize' => 10, 'page' => 1, 'route' => '/dokumen/index', 'params' => [], 'urlManager' => Yii::$app->urlManager]),
            'prevPageLabel' => 'Sebelumnya',
        ]);
        $html = $halaman(30);

        $this->assertStringStartsWith('<nav aria-label="Halaman hasil">', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        $this->assertMatchesRegularExpression('/<a [^>]*aria-label="Halaman 2"[^>]*aria-current="page"|<a [^>]*aria-current="page"[^>]*aria-label="Halaman 2"/', $html);
        $this->assertSame(3, substr_count($html, 'aria-label="Halaman ') - 1, 'the arrows keep their own words');
        $this->assertSame('', $halaman(5), 'no empty landmark for a single page');
    }

    /** The header is sticky, so it is always in view: a link to an anchor on it goes nowhere. */
    public function testBackToTopHasNoAnchorOnTheStickyHeader(): void
    {
        $this->assertStringNotContainsString('id="top"', file_get_contents(dirname(__DIR__, 4) . '/frontend/views/layouts/main.php'));
    }
}
