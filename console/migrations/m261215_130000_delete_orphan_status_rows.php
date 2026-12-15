<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * The seed data holds over 10,000 status rows of documents that are not in it. New documents
 * are given those same ids and would show the legal status of an unrelated regulation.
 */
class m261215_130000_delete_orphan_status_rows extends Migration
{
    public function safeUp()
    {
        foreach (['{{%data_status}}', '{{%hasil_uji_materi}}'] as $table) {
            $this->execute("DELETE r FROM $table r LEFT JOIN {{%document}} d ON d.id = r.id_dokumen WHERE d.id IS NULL");
        }
    }

    public function safeDown()
    {
        echo "The deleted rows belonged to no document; there is nothing to restore.\n";
    }
}
