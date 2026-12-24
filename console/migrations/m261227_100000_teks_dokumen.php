<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * Text of the PDFs of regulations, one row per page, for searching inside documents (common\components\TeksDokumen).
 * Filled by `php yii teks/isi` from cron. It holds nothing that cannot be read again from the PDFs.
 */
class m261227_100000_teks_dokumen extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%teks_dokumen}}', [
            'id' => $this->primaryKey(),
            'id_dokumen' => $this->integer()->notNull(),
            'id_lampiran' => $this->integer()->notNull(),
            'halaman' => $this->integer()->notNull()->comment('Page of the PDF from 1; 0: the file has no text here, see galat'),
            'sidik' => $this->string(80)->notNull()->comment('Fingerprint of the file: sha1 of its name, size, time'),
            'teks' => 'MEDIUMTEXT NOT NULL',
            'galat' => $this->string(255)->comment('Why the file could not be read'),
            'created_at' => $this->dateTime()->notNull(),
        ], 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');
        $this->createIndex('uq_teks_dokumen', '{{%teks_dokumen}}', ['id_lampiran', 'halaman'], true);
        // A deleted document or file takes its text along at once, whichever page deleted it
        $this->addForeignKey('fk_teks_dokumen_dokumen', '{{%teks_dokumen}}', 'id_dokumen', '{{%document}}', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_teks_dokumen_lampiran', '{{%teks_dokumen}}', 'id_lampiran', '{{%data_lampiran}}', 'id', 'CASCADE', 'CASCADE');
        $this->execute('CREATE FULLTEXT INDEX ft_teks_dokumen ON {{%teks_dokumen}} (teks)');
    }

    public function safeDown()
    {
        $this->dropTable('{{%teks_dokumen}}');
    }
}
