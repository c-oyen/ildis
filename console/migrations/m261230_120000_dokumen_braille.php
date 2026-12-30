<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * Per-document Braille files (auto-generated .brf, optional staff .brf, and optional staff Braille PDF).
 * Kept separate from data_lampiran so Braille files never enter the JDIHN Connect feed or jdihn_gabungan.
 */
class m261230_120000_dokumen_braille extends Migration
{
    public function safeUp()
    {
        $options = $this->db->driverName === 'mysql' ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB' : null;

        if ($this->db->getTableSchema('{{%dokumen_braille}}', true) === null) {
            $this->createTable('{{%dokumen_braille}}', [
                'id' => $this->primaryKey(),
                'id_dokumen' => $this->integer()->notNull(),
                'sumber' => $this->string(255)->notNull()->defaultValue(''),
                'sidik_meta' => $this->char(40)->notNull()->defaultValue(''),
                'berkas_otomatis' => $this->string(255)->notNull()->defaultValue(''),
                'sumber_teks' => $this->string(20)->notNull()->defaultValue(''),
                'galat' => $this->string(255)->null(),
                'berkas_brf' => $this->string(255)->notNull()->defaultValue(''),
                'berkas_pdf' => $this->string(255)->notNull()->defaultValue(''),
                'dibuat_pada' => $this->dateTime()->null(),
                'diunggah_oleh' => $this->integer()->null(),
                'diunggah_pada' => $this->dateTime()->null(),
            ], $options);
            $this->createIndex('uq_dokumen_braille_dokumen', '{{%dokumen_braille}}', 'id_dokumen', true);
            $this->addForeignKey('fk_dokumen_braille_dokumen', '{{%dokumen_braille}}', 'id_dokumen', '{{%document}}', 'id', 'CASCADE', 'CASCADE');
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema('{{%dokumen_braille}}', true) !== null) {
            $this->dropTable('{{%dokumen_braille}}');
        }
    }
}
