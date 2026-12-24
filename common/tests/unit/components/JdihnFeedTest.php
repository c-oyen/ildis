<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\JdihnFeed;

/** The document types JDIHN accepts. */
class JdihnFeedTest extends Unit
{
    public function testOnlyTheExactSpellingIsAccepted(): void
    {
        $this->assertNull(JdihnFeed::jenisError(['jenis' => 'PERJANJIAN KERJA SAMA']));
        foreach (['PERJANJIAN KERJASAMA', 'Peraturan Bupati', 'PUTUSAN', ''] as $jenis) {
            $this->assertStringContainsString('tidak ada di daftar JDIHN', (string) JdihnFeed::jenisError(['jenis' => $jenis]));
        }
    }

    public function testListEqualsTheWorkspaceList(): void
    {
        $file = dirname(__DIR__, 5) . '/jdihn_jenis_dokumen/jenis_dokumen.json';
        if (!is_file($file)) {
            $this->markTestSkipped('Outside the workspace');
        }
        $this->assertSame(array_column(json_decode(file_get_contents($file), true)['jenis_dokumen'], 'nama'), JdihnFeed::JENIS);
    }
}
