<?php

namespace console\migrations;

use yii\db\Migration;
use yii\db\Query;

/** "Profil Instansi" replaces "Konfigurasi Portal". Details of the institution are loaded with `php yii profil/isi <folder>`. */
class m261220_120000_site_profile extends Migration
{
    private const ROWS = [22 => 'kontak-faks-footer', 23 => 'unit-pengelola', 24 => 'profil', 25 => 'tugas-fungsi'];

    public function safeUp()
    {
        foreach (self::ROWS as $id => $name) {
            $this->insert('{{%frontend_config}}', ['id' => $id, 'nama_konfig' => $name, 'isi_konfig' => '', 'jenis' => 'profil']);
        }

        $now = time();
        $this->insert('{{%auth_item}}', ['name' => '/profil/*', 'type' => 2, 'created_at' => $now, 'updated_at' => $now]);
        // Who managed the old page manages the new one
        foreach ((new Query())->select('parent')->distinct()->from('{{%auth_item_child}}')->where(['child' => '/frontend-config/*'])->column($this->db) as $role) {
            $this->insert('{{%auth_item_child}}', ['parent' => $role, 'child' => '/profil/*']);
        }
        $this->update('{{%menu}}', ['name' => 'Profil Instansi', 'route' => '/profil/index', 'order' => 0, 'data' => 'fa fa-building-o'], ['route' => '/frontend-config/index']);
    }

    public function safeDown()
    {
        $this->update('{{%menu}}', ['name' => 'Konfigurasi Portal', 'route' => '/frontend-config/index', 'order' => 2], ['route' => '/profil/index']);
        $this->delete('{{%auth_item_child}}', ['child' => '/profil/*']);
        $this->delete('{{%auth_item}}', ['name' => '/profil/*']);
        $this->delete('{{%frontend_config}}', ['id' => array_keys(self::ROWS)]);
    }
}
