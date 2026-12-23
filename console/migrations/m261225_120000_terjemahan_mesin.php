<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * Machine translations of portal data (self-hosted LibreTranslate), made by `php yii terjemah/isi` from cron.
 * Pages only read these tables; a text without a row is shown in Indonesian.
 */
class m261225_120000_terjemahan_mesin extends Migration
{
    public function safeUp()
    {
        $options = $this->db->driverName === 'mysql' ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB' : null;

        if ($this->db->getTableSchema('{{%terjemahan_mesin}}', true) === null) {
            $this->createTable('{{%terjemahan_mesin}}', [
                'id' => $this->primaryKey(),
                'sumber_hash' => $this->char(64)->notNull()->comment('sha256 of format + Indonesian text'),
                'bahasa' => $this->string(10)->notNull()->comment('Portal language: en, zh-CN'),
                'teks' => ($this->db->driverName === 'mysql' ? 'MEDIUMTEXT' : 'TEXT') . ' NOT NULL',
                'mesin' => $this->string(60)->notNull(),
                'created_at' => $this->dateTime()->notNull(),
            ], $options);
            $this->createIndex('uq_terjemahan_mesin', '{{%terjemahan_mesin}}', ['sumber_hash', 'bahasa'], true);
        }

        if ($this->db->getTableSchema('{{%terjemahan_berkas}}', true) === null) {
            $this->createTable('{{%terjemahan_berkas}}', [
                'id' => $this->primaryKey(),
                'id_dokumen' => $this->integer()->notNull(),
                'bahasa' => $this->string(10)->notNull(),
                'sumber' => $this->string(255)->notNull()->comment('The PDF it was made from'),
                'berkas' => $this->string(255)->notNull()->defaultValue('')->comment('Translated copy in common/dokumen; empty when it could not be made'),
                'mesin' => $this->string(60)->notNull(),
                'created_at' => $this->dateTime()->notNull(),
            ], $options);
            $this->createIndex('uq_terjemahan_berkas', '{{%terjemahan_berkas}}', ['id_dokumen', 'bahasa'], true);
            $this->addForeignKey('fk_terjemahan_berkas_dokumen', '{{%terjemahan_berkas}}', 'id_dokumen', '{{%document}}', 'id', 'CASCADE', 'CASCADE');
        }
    }

    public function safeDown()
    {
        foreach (['{{%terjemahan_berkas}}', '{{%terjemahan_mesin}}'] as $table) {
            if ($this->db->getTableSchema($table, true) !== null) {
                $this->dropTable($table);
            }
        }
    }
}
