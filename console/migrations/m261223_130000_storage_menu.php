<?php

namespace console\migrations;

use yii\db\Migration;
use yii\db\Query;

/** Menu entry of Penyimpanan Berkas (every file in the public folder), under Dokumen Hukum. */
class m261223_130000_storage_menu extends Migration
{
    public function safeUp()
    {
        $this->insert('{{%menu}}', [
            'name' => 'Penyimpanan Berkas',
            'parent' => (new Query())->select('parent')->from('{{%menu}}')->where(['route' => '/peraturan/index'])->scalar($this->db) ?: null,
            'route' => '/penyimpanan/index',
            'order' => 20,
            'data' => 'fa fa-hdd-o',
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%menu}}', ['route' => '/penyimpanan/index']);
    }
}
