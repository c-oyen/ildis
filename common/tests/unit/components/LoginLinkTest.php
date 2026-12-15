<?php

namespace common\tests\unit\components;

use backend\components\KelengkapanReport;
use Codeception\Test\Unit;
use common\components\LoginLink;
use Yii;

class LoginLinkTest extends Unit
{
    private $transaction;

    protected function _before()
    {
        $this->transaction = Yii::$app->db->beginTransaction();
    }

    protected function _after()
    {
        $this->transaction->rollBack();
    }

    public function testOnlyListedDomainsPass()
    {
        $this->assertNull(LoginLink::saveDomains("@contoh.go.id, jdih.contoh.go.id\n"));
        $this->assertSame(['contoh.go.id', 'jdih.contoh.go.id'], array_values(LoginLink::domains()));
        foreach (['a@contoh.go.id', 'a@JDIH.contoh.go.id'] as $email) {
            $this->assertNull(LoginLink::emailProblem($email), $email);
        }
        foreach (['a@gmail.com', 'a@mail.contoh.go.id', 'a@contoh.go.id.evil.com', 'a@evilcontoh.go.id', 'contoh.go.id', ''] as $email) {
            $this->assertNotNull(LoginLink::emailProblem($email), $email);
        }
        $this->assertNotNull(LoginLink::saveDomains('contoh'));
        $this->assertCount(2, LoginLink::domains(), 'a wrong list must not replace the saved one');
    }

    public function testMissingDatesAreReportedWhereTheyExist()
    {
        $check = new \ReflectionMethod(KelengkapanReport::class, 'missesDate');
        $row = static fn ($jenis, $set, $promulgated) => ['jenis' => $jenis, 'tanggal_penetapan' => $set, 'tanggal_pengundangan' => $promulgated];
        $this->assertTrue($check->invoke(null, $row('PERATURAN BUPATI', '2024-02-01', '-'), 1));
        $this->assertFalse($check->invoke(null, $row('KEPUTUSAN DPRD', '2024-02-01', '-'), 1));
        $this->assertFalse($check->invoke(null, $row('PERJANJIAN KERJA SAMA', '2024-02-01', '-'), 1));
        $this->assertTrue($check->invoke(null, $row('KEPUTUSAN DPRD', '-', '-'), 1));
        $this->assertFalse($check->invoke(null, $row('NASKAH AKADEMIK', '-', '-'), 2));
    }
}
