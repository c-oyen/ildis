<?php

namespace console\migrations;

use yii\db\Migration;
use yii\db\Query;

/**
 * Infographics on the portal: generated from a regulation's data or uploaded by staff. A published infographic of a
 * regulation is also recorded as its dissemination (e-Report Variabel 1, diseminasi produk hukum).
 */
class m261224_120000_infografis extends Migration
{
    public function safeUp()
    {
        $options = $this->db->driverName === 'mysql' ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB' : null;
        $this->createTable('{{%infografis}}', [
            'id' => $this->primaryKey(),
            'id_dokumen' => $this->integer()->null(),
            'judul' => $this->string(255)->notNull(),
            'gambar' => $this->string(255)->notNull(),
            'gambar_kecil' => $this->string(255)->null()->comment('WebP thumbnail for lists'),
            'teks' => $this->text()->notNull()->comment('Text version of the picture, for screen readers'),
            'sumber' => $this->string(10)->notNull()->defaultValue('otomatis')->comment('otomatis or unggah'),
            'is_publish' => $this->boolean()->notNull()->defaultValue(false),
            'tanggal' => $this->date()->notNull(),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(),
            '_created_by' => $this->string(255),
        ], $options);
        $this->createIndex('idx_infografis_dokumen', '{{%infografis}}', 'id_dokumen');
        $this->createIndex('idx_infografis_publish', '{{%infografis}}', ['is_publish', 'tanggal']);
        $this->addForeignKey('fk_infografis_dokumen', '{{%infografis}}', 'id_dokumen', '{{%document}}', 'id', 'CASCADE', 'CASCADE');

        $this->insert('{{%menu}}', [
            'name' => 'Infografis',
            'parent' => (new Query())->select('parent')->from('{{%menu}}')->where(['route' => '/laporan/koleksi'])->scalar($this->db) ?: null,
            'route' => '/infografis/index',
            'order' => 5,
            'data' => 'fa fa-image',
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%menu}}', ['route' => '/infografis/index']);
        $this->dropTable('{{%infografis}}');
    }
}
