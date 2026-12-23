<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * A document may send JDIHN all its PDFs merged into one file instead of one chosen PDF
 * (JDIHN Connect takes one file per document). Berkas::bangunGabungan() builds it.
 */
class m261224_110000_jdihn_gabungan extends Migration
{
    private const COLUMNS = ['jdihn_gabung', 'jdihn_gabungan', 'jdihn_gabungan_sumber', 'jdihn_gabung_galat'];

    public function safeUp()
    {
        $have = $this->db->getTableSchema('{{%document}}', true)->columnNames;
        $columns = [
            'jdihn_gabung' => $this->boolean()->notNull()->defaultValue(false)->comment('Staff chose to send all PDFs merged'),
            'jdihn_gabungan' => $this->string(255)->null()->comment('File name of the merged PDF'),
            'jdihn_gabungan_sumber' => $this->char(64)->null()->comment('Fingerprint of the PDFs it was built from'),
            'jdihn_gabung_galat' => $this->string(500)->null()->comment('Why the last merge failed'),
        ];
        foreach ($columns as $name => $type) {
            if (!in_array($name, $have, true)) {
                $this->addColumn('{{%document}}', $name, $type);
            }
        }
    }

    public function safeDown()
    {
        $have = $this->db->getTableSchema('{{%document}}', true)->columnNames;
        foreach (array_intersect(self::COLUMNS, $have) as $name) {
            $this->dropColumn('{{%document}}', $name);
        }
    }
}
