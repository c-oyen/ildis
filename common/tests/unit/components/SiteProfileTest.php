<?php

namespace common\tests\unit\components;

use backend\models\FrontendConfig;
use backend\models\ProfilInstansi;
use Codeception\Test\Unit;
use common\components\SiteProfile;
use Yii;

class SiteProfileTest extends Unit
{
    private $transaction;

    protected function _before()
    {
        $this->transaction = Yii::$app->db->beginTransaction();
        FrontendConfig::updateAll(['isi_konfig' => 'JDIH NAMA INSTANSI'], ['id' => FrontendConfig::NAMA]);
        FrontendConfig::updateAll(['isi_konfig' => '(021) -'], ['id' => FrontendConfig::TELEPON]);
        FrontendConfig::forget();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
        FrontendConfig::forget();
    }

    public function testSampleTextIsNeverShownAsOurs()
    {
        $this->assertSame('', FrontendConfig::text(FrontendConfig::NAMA));
        $this->assertNull(FrontendConfig::value(FrontendConfig::TELEPON));
    }

    public function testFillReplacesTheSampleAndKeepsWhatStaffWrote()
    {
        FrontendConfig::updateAll(['isi_konfig' => 'Alamat dari petugas'], ['id' => FrontendConfig::ALAMAT]);
        FrontendConfig::forget();
        $folder = Yii::getAlias('@common/tests/_data/profil');

        $this->assertContains('instansi', SiteProfile::fill($folder));
        $this->assertSame('JDIH Kabupaten Contoh', FrontendConfig::text(FrontendConfig::NAMA));
        $this->assertSame('(0711) 123456', FrontendConfig::text(FrontendConfig::TELEPON));
        $this->assertSame('Alamat dari petugas', FrontendConfig::text(FrontendConfig::ALAMAT));
        $this->assertSame([], SiteProfile::fill($folder), 'a second run has nothing to do');
    }

    public function testLostPictureIsRestoredButNotTheOneStaffChose()
    {
        $folder = sys_get_temp_dir() . '/profil-' . uniqid();
        $name = 'uji-lambang-' . uniqid() . '.png';
        $target = Yii::getAlias('@common/dokumen/') . $name;
        mkdir($folder);
        file_put_contents("$folder/$name", 'gambar');
        file_put_contents("$folder/data.php", '<?php return ["image" => [' . FrontendConfig::LOGO . ' => "' . $name . '"]];');
        try {
            FrontendConfig::updateAll(['isi_konfig' => $name], ['id' => FrontendConfig::LOGO]);
            $this->assertStringContainsString('berkas dipulihkan', implode(', ', SiteProfile::fill($folder)));
            $this->assertFileExists($target);

            unlink($target);
            FrontendConfig::updateAll(['isi_konfig' => 'pilihan-petugas.png'], ['id' => FrontendConfig::LOGO]);
            SiteProfile::fill($folder);
            $this->assertFileDoesNotExist($target);
        } finally {
            @unlink($target);
            unlink("$folder/$name");
            unlink("$folder/data.php");
            rmdir($folder);
        }
    }

    public function testFolderWithoutDataIsRefused()
    {
        $this->expectException(\InvalidArgumentException::class);
        SiteProfile::fill(Yii::getAlias('@common/tests/_data'));
    }

    public function testFormChecksItsInput()
    {
        $form = new ProfilInstansi();
        $form->setAttributes(['nama' => 'JDIH A & B', 'alamat' => 'Jl. X', 'telepon' => 'telepon saya', 'email' => 'bukan-email', 'sosial' => [1 => 'javascript:alert(1)']], false);
        $this->assertFalse($form->save());
        $this->assertEqualsCanonicalizing(['telepon', 'email', 'sosial'], array_keys($form->errors));

        $form->setAttributes(['telepon' => '+62 718 440034', 'email' => 'a@contoh.go.id', 'sosial' => []], false);
        $this->assertTrue($form->save());
        $this->assertSame('JDIH A & B', FrontendConfig::text(FrontendConfig::NAMA));
    }
}
