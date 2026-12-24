<?php

namespace console\migrations;

use yii\db\Migration;
use yii\db\Query;

/**
 * Topics of the home page ("Cari menurut topik"), until now a fixed list in the code. Staff edit them at
 * /administrasi/topik; the keywords also suggest a subject in the form of a regulation (common\components\Topik).
 */
class m261228_100000_topik extends Migration
{
    /** name, search word, keywords in titles, icon */
    private const AWAL = [
        ['APBD', 'APBD', 'apbd, anggaran pendapatan dan belanja daerah', 'cash-coin'],
        ['Desa', 'desa', 'desa, bumdes, apbdes, badan permusyawaratan desa', 'house-door'],
        ['Organisasi perangkat daerah', 'organisasi', 'organisasi, tata kerja, kelembagaan', 'diagram-3'],
        ['Perizinan', 'izin', 'izin, perizinan, persetujuan bangunan gedung', 'patch-check'],
        ['Retribusi', 'retribusi', 'retribusi', 'receipt'],
        ['Pajak daerah', 'pajak', 'pajak, bphtb, pbb, pdrd, opsen', 'receipt'],
        ['Kepegawaian', 'pegawai', 'pegawai, kepegawaian, asn, aparatur sipil negara, pns, pppk, tpp', 'person-badge'],
        ['Kesehatan', 'kesehatan', 'kesehatan, rumah sakit, puskesmas, stunting, gizi', 'heart-pulse'],
        ['Pendidikan', 'pendidikan', 'pendidikan, sekolah, guru, beasiswa, paud', 'mortarboard'],
        ['Kependudukan', 'penduduk', 'kependudukan, penduduk, catatan sipil, pencatatan sipil', 'people'],
        ['Pertanian', 'pertanian', 'pertanian, perkebunan, peternakan, pupuk', 'flower1'],
        ['Investasi', 'investasi', 'investasi, penanaman modal', 'shop'],
        ['Panitia khusus', 'pansus', 'pansus, panitia khusus', 'people'],
        ['Tata tertib', 'tata tertib', 'tata tertib', 'journal-check'],
    ];

    public function safeUp()
    {
        $options = $this->db->driverName === 'mysql' ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB' : null;
        $this->createTable('{{%topik}}', [
            'id' => $this->primaryKey(),
            'nama' => $this->string(60)->notNull()->unique(),
            'kata' => $this->string(60)->notNull()->comment('Search word the topic opens on the portal'),
            'kata_kunci' => $this->string(500)->notNull()->defaultValue('')->comment('Comma separated; in a title they suggest the topic as subject'),
            'ikon' => $this->string(40)->notNull()->defaultValue('tag'),
            'tampil' => $this->boolean()->notNull()->defaultValue(true),
            'updated_at' => $this->dateTime(),
            '_updated_by' => $this->string(255),
        ], $options);
        $this->batchInsert('{{%topik}}', ['nama', 'kata', 'kata_kunci', 'ikon'], self::AWAL);

        $parent = (new Query())->select('parent')->from('{{%menu}}')->where(['route' => '/profil/index'])->scalar($this->db) ?: null;
        $this->insert('{{%menu}}', ['name' => 'Topik Beranda', 'parent' => $parent, 'route' => '/topik/index', 'order' => 2, 'data' => 'fa fa-search']);
    }

    public function safeDown()
    {
        $this->delete('{{%menu}}', ['route' => '/topik/index']);
        $this->dropTable('{{%topik}}');
    }
}
