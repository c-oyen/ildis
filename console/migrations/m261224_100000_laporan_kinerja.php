<?php

namespace console\migrations;

use yii\db\Migration;
use yii\db\Query;

/**
 * What the yearly JDIHN performance report (Pedoman PHN-HN.03.05-61) needs and ILDIS did not keep:
 * dissemination of each regulation, the figures staff enter for the report, public input on drafts,
 * and the three formation types JDIHN accepts for "NA/keterangan/penjelasan/naskah urgensi".
 */
class m261224_100000_laporan_kinerja extends Migration
{
    private const TYPES = [
        'NASKAH URGENSI' => 'naskah-urgensi',
        'NASKAH KETERANGAN' => 'naskah-keterangan',
        'NASKAH PENJELASAN' => 'naskah-penjelasan',
    ];

    private const MENU = [
        '/laporan/kinerja' => ['Laporan Kinerja JDIHN', 'fa fa-check-square-o', 0],
        '/masukan-publik/index' => ['Masukan Publik', 'fa fa-comment-o', 4],
    ];

    public function safeUp()
    {
        $options = $this->db->driverName === 'mysql' ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB' : null;

        $this->createTable('{{%diseminasi}}', [
            'id' => $this->primaryKey(),
            'id_dokumen' => $this->integer()->notNull(),
            'bentuk' => $this->string(40)->notNull(),
            'judul' => $this->string(255)->notNull(),
            'url' => $this->string(1000)->notNull(),
            'tanggal' => $this->date()->notNull(),
            'created_at' => $this->dateTime(),
            '_created_by' => $this->string(255),
        ], $options);
        $this->createIndex('idx_diseminasi_dokumen', '{{%diseminasi}}', 'id_dokumen');
        $this->createIndex('idx_diseminasi_tanggal', '{{%diseminasi}}', 'tanggal');
        $this->addForeignKey('fk_diseminasi_dokumen', '{{%diseminasi}}', 'id_dokumen', '{{%document}}', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('{{%laporan_kinerja}}', [
            'tahun' => $this->smallInteger()->notNull(),
            'kunci' => $this->string(64)->notNull(),
            'nilai' => $this->text(),
            'updated_at' => $this->dateTime(),
            '_updated_by' => $this->string(255),
            'PRIMARY KEY (tahun, kunci)',
        ], $options);

        $this->createTable('{{%masukan_publik}}', [
            'id' => $this->primaryKey(),
            'id_dokumen' => $this->integer()->notNull(),
            'nama' => $this->string(100)->notNull(),
            'email' => $this->string(255),
            'isi' => $this->text()->notNull(),
            'dibaca' => $this->boolean()->notNull()->defaultValue(false),
            'created_at' => $this->dateTime()->notNull(),
        ], $options);
        $this->createIndex('idx_masukan_publik_dokumen', '{{%masukan_publik}}', 'id_dokumen');
        $this->createIndex('idx_masukan_publik_dibaca', '{{%masukan_publik}}', 'dibaca');
        $this->addForeignKey('fk_masukan_publik_dokumen', '{{%masukan_publik}}', 'id_dokumen', '{{%document}}', 'id', 'CASCADE', 'CASCADE');

        foreach (self::TYPES as $name => $slug) {
            if ((new Query())->from('{{%document_type}}')->where(['name' => $name])->exists($this->db)) {
                continue;
            }
            $this->insert('{{%document_type}}', [
                'second_id' => "2:$slug", // becomes "2:<id>" below, like the other types
                'parent_id' => 2,
                'name' => $name,
                'singkatan' => $name,
                'document_group_label' => 'legislation_formation',
                'slug' => $slug,
                'integrasi' => 1,
                'created_by' => 1,
                'updated_by' => 1,
            ]);
            $id = $this->db->getLastInsertID();
            $this->update('{{%document_type}}', ['second_id' => "2:$id"], ['id' => $id]);
        }

        $parent = (new Query())->select('parent')->from('{{%menu}}')->where(['route' => '/laporan/koleksi'])->scalar($this->db) ?: null;
        foreach (self::MENU as $route => [$name, $icon, $order]) {
            $this->insert('{{%menu}}', ['name' => $name, 'parent' => $parent, 'route' => $route, 'order' => $order, 'data' => $icon]);
        }
    }

    public function safeDown()
    {
        $this->delete('{{%menu}}', ['route' => array_keys(self::MENU)]);
        // A type that documents already use stays: deleting it would leave them without a type
        foreach (self::TYPES as $name => $slug) {
            if (!(new Query())->from('{{%document}}')->where(['jenis_peraturan' => $name])->exists($this->db)) {
                $this->delete('{{%document_type}}', ['name' => $name, 'slug' => $slug]);
            }
        }
        $this->dropTable('{{%masukan_publik}}');
        $this->dropTable('{{%laporan_kinerja}}');
        $this->dropTable('{{%diseminasi}}');
    }
}
