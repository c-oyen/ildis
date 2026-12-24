<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\models\MasukanPublik;
use frontend\components\Beranda;

class BerandaTest extends Unit
{
    public function testChangesOnlyNamePublishedRegulations(): void
    {
        $perubahan = Beranda::perubahan();
        $this->assertNotEmpty($perubahan);
        foreach ($perubahan as $p) {
            $sasaran = array_merge($p['mencabut'], $p['mengubah']);
            $this->assertNotEmpty($sasaran);
            foreach ([$p['dokumen'], ...$sasaran] as $dokumen) {
                $this->assertSame(1, (int) $dokumen->is_publish);
            }
        }
    }

    public function testDraftsTakeInputAndTopicsHaveResults(): void
    {
        foreach (Beranda::rancangan() as $dokumen) {
            $this->assertTrue(MasukanPublik::opensFor($dokumen->jenis_peraturan));
            $this->assertSame(1, (int) $dokumen->is_publish);
        }
        $this->assertGreaterThan(0, min(array_column(Beranda::topik(), 'jumlah')));
    }
}
