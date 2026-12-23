<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\GambarKecil;
use Yii;

/** Small WebP copies of uploaded pictures. */
class GambarKecilTest extends Unit
{
    private array $files = [];

    protected function _after()
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    public function testLargePictureGetsAWebpCopyOnce()
    {
        $name = 'uji-kecil-' . uniqid() . '.png';
        $path = Yii::getAlias('@common/dokumen/') . $name;
        $img = imagecreatetruecolor(600, 400);
        for ($y = 0; $y < 400; $y++) { // random pixels do not compress, so the PNG is well over the size threshold
            for ($x = 0; $x < 600; $x++) {
                imagesetpixel($img, $x, $y, random_int(0, 0xFFFFFF));
            }
        }
        imagepng($img, $path);
        $this->files[] = $path;

        $this->assertGreaterThan(40 * 1024, filesize($path));
        $url = GambarKecil::url($name, 300);
        $this->assertStringStartsWith('/common/dokumen/kecil/', $url);
        $copy = Yii::getAlias('@common') . substr($url, strlen('/common'));
        $this->files[] = $copy;
        $info = getimagesize($copy);
        $this->assertSame([300, 200, IMAGETYPE_WEBP], [$info[0], $info[1], $info[2]]);
        $this->assertLessThan(filesize($path), filesize($copy));
        $this->assertSame($url, GambarKecil::url($name, 300), 'made once, then reused');
    }

    public function testOtherNamesAreServedAsTheyAre()
    {
        $this->assertSame('/common/dokumen/', GambarKecil::url(null, 640));
        $this->assertSame('/common/dokumen/..%2F..%2Fetc%2Fpasswd', GambarKecil::url('../../etc/passwd', 640));
        $this->assertSame('/common/dokumen/tidak-ada.png', GambarKecil::url('tidak-ada.png', 640));
        // logo_jdihn.png ships with the app and is small: no copy needed
        $this->assertSame('/common/dokumen/logo_jdihn.png', GambarKecil::url('logo_jdihn.png', 640));
    }
}
