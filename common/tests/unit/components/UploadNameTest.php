<?php

namespace common\tests\unit\components;

use backend\web\components\FileHelper;
use Codeception\Test\Unit;
use Yii;

class UploadNameTest extends Unit
{
    public function testExistingFileIsNotReplaced()
    {
        $taken = Yii::getAlias('@common/dokumen/uji-nama-berkas.pdf');
        file_put_contents($taken, 'x');
        try {
            $this->assertSame('uji-nama-berkas-2.pdf', FileHelper::sanitizeFilename('uji-nama-berkas.PDF'));
        } finally {
            unlink($taken);
        }
    }

    public function testPictureInTextBecomesAFile()
    {
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $html = FileHelper::storeInlineImages('<p>a<img src="data:image/jpeg;base64,' . $png . '">b</p>');
        $this->assertSame(1, preg_match('~^<p>a<img src="/common/dokumen/(foto-isi-[\d-]+\.png)">b</p>$~', $html, $match));
        $file = Yii::getAlias('@common/dokumen/') . $match[1];
        $this->assertSame(base64_decode($png), file_get_contents($file));
        unlink($file);

        $php = 'data:image/png;base64,' . base64_encode('<?php system("id");');
        $this->assertSame('<img src="">', FileHelper::storeInlineImages('<img src="' . $php . '">'));
    }

    public function testUnsafeNames()
    {
        $this->assertSame('shell.txt', FileHelper::sanitizeFilename('shell.php'));
        $this->assertSame('a.php.txt', FileHelper::sanitizeFilename('a.php.phtml'));
        $this->assertSame('dokumen.pdf', FileHelper::sanitizeFilename('...pdf'));
        $this->assertSame('Perda No. 1 (salinan).pdf', FileHelper::sanitizeFilename('Perda No. 1 (salinan).pdf'));
        $this->assertStringNotContainsString('/', FileHelper::sanitizeFilename('../../x/<b>.pdf'));
        $this->assertSame(204, mb_strlen(FileHelper::sanitizeFilename(str_repeat('a', 400) . '.pdf')));
    }
}
