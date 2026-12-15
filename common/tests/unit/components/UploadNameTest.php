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
