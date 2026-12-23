<?php

namespace console\migrations;

use common\components\TerjemahanMesin;
use yii\db\Migration;
use yii\db\Query;

/**
 * Reviewed translation of a document's text: a job per document and language, its segments (pasal, ayat,
 * paragraphs), the memory of translations staff approved (reused everywhere the same text appears), and the legal
 * glossary staff can edit (sent to LibreTranslate, checked in review).
 */
class m261226_100000_terjemahan_dokumen extends Migration
{
    private const MENU = [
        '/terjemahan/index' => ['Terjemahan Dokumen', 'fa fa-language', 6],
        '/glosarium/index' => ['Glosarium Terjemahan', 'fa fa-book', 7],
    ];

    public function safeUp()
    {
        $options = $this->db->driverName === 'mysql' ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB' : null;

        $this->createTable('{{%terjemahan_dokumen}}', [
            'id' => $this->primaryKey(),
            'id_dokumen' => $this->integer()->notNull(),
            'bahasa' => $this->string(5)->notNull(),
            'sumber' => $this->string(255)->notNull()->comment('The PDF it is read from'),
            'status' => $this->string(10)->notNull()->defaultValue('antri')->comment('antri, proses, siap, galat'),
            'galat' => $this->string(500),
            'metode' => $this->string(10)->comment('teks or ocr: how the PDF was read'),
            'jumlah' => $this->integer()->notNull()->defaultValue(0),
            'disetujui' => $this->integer()->notNull()->defaultValue(0),
            'terbit' => $this->boolean()->notNull()->defaultValue(false),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
            '_created_by' => $this->string(255),
        ], $options);
        $this->createIndex('uq_terjemahan_dokumen', '{{%terjemahan_dokumen}}', ['id_dokumen', 'bahasa'], true);
        $this->createIndex('idx_terjemahan_dokumen_status', '{{%terjemahan_dokumen}}', 'status');
        $this->addForeignKey('fk_terjemahan_dokumen_dokumen', '{{%terjemahan_dokumen}}', 'id_dokumen', '{{%document}}', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('{{%terjemahan_segmen}}', [
            'id' => $this->primaryKey(),
            'id_terjemahan' => $this->integer()->notNull(),
            'urutan' => $this->integer()->notNull(),
            'halaman' => $this->integer()->notNull(),
            'sumber' => $this->text()->notNull(),
            'sumber_hash' => $this->char(64)->notNull(),
            'mesin' => $this->text(),
            'hasil' => $this->text(),
            'status' => $this->string(10)->notNull()->defaultValue('mesin')->comment('mesin or ditinjau'),
            'dari_memori' => $this->boolean()->notNull()->defaultValue(false),
            'peringatan' => $this->text(),
            'updated_at' => $this->dateTime(),
            '_updated_by' => $this->string(255),
        ], $options);
        $this->createIndex('idx_terjemahan_segmen_urutan', '{{%terjemahan_segmen}}', ['id_terjemahan', 'urutan']);
        $this->createIndex('idx_terjemahan_segmen_hash', '{{%terjemahan_segmen}}', 'sumber_hash');
        $this->addForeignKey('fk_terjemahan_segmen_terjemahan', '{{%terjemahan_segmen}}', 'id_terjemahan', '{{%terjemahan_dokumen}}', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('{{%memori_terjemahan}}', [
            'id' => $this->primaryKey(),
            'sumber_hash' => $this->char(64)->notNull(),
            'bahasa' => $this->string(5)->notNull(),
            'sumber' => $this->text()->notNull(),
            'hasil' => $this->text()->notNull(),
            'dipakai' => $this->integer()->notNull()->defaultValue(0),
            'updated_at' => $this->dateTime(),
            '_updated_by' => $this->string(255),
        ], $options);
        $this->createIndex('uq_memori_terjemahan', '{{%memori_terjemahan}}', ['sumber_hash', 'bahasa'], true);

        $this->createTable('{{%glosarium}}', [
            'id' => $this->primaryKey(),
            'istilah' => $this->string(150)->notNull()->comment('Indonesian term'),
            'bahasa' => $this->string(5)->notNull(),
            'terjemahan' => $this->string(150)->notNull(),
            'catatan' => $this->string(255),
            'updated_at' => $this->dateTime(),
            '_updated_by' => $this->string(255),
        ], $options);
        $this->createIndex('uq_glosarium', '{{%glosarium}}', ['istilah', 'bahasa'], true);

        // The terms the portal already sent to LibreTranslate become editable
        foreach (TerjemahanMesin::GLOSARIUM as $bahasa => $terms) {
            foreach ($terms as $istilah => $terjemahan) {
                $this->insert('{{%glosarium}}', ['istilah' => $istilah, 'bahasa' => $bahasa, 'terjemahan' => $terjemahan, 'updated_at' => date('Y-m-d H:i:s')]);
            }
        }

        $parent = (new Query())->select('parent')->from('{{%menu}}')->where(['route' => '/laporan/koleksi'])->scalar($this->db) ?: null;
        foreach (self::MENU as $route => [$name, $icon, $order]) {
            $this->insert('{{%menu}}', ['name' => $name, 'parent' => $parent, 'route' => $route, 'order' => $order, 'data' => $icon]);
        }
    }

    public function safeDown()
    {
        $this->delete('{{%menu}}', ['route' => array_keys(self::MENU)]);
        $this->dropTable('{{%glosarium}}');
        $this->dropTable('{{%memori_terjemahan}}');
        $this->dropTable('{{%terjemahan_segmen}}');
        $this->dropTable('{{%terjemahan_dokumen}}');
    }
}
