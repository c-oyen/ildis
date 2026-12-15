<?php

namespace console\migrations;

use yii\db\Migration;

/** Names the access-control menus in Indonesian, unless an admin has renamed them. */
class m261216_130000_indonesian_access_menu extends Migration
{
    private const NAMES = [
        '/admin/user/index' => ['User', 'Pengguna'],
        '/admin/route/index' => ['Route', 'Rute'],
        '/admin/role/index' => ['Role', 'Peran'],
    ];

    public function safeUp()
    {
        foreach (self::NAMES as $route => [$old, $new]) {
            $this->update('{{%menu}}', ['name' => $new], ['route' => $route, 'name' => $old]);
        }
    }

    public function safeDown()
    {
        foreach (self::NAMES as $route => [$old, $new]) {
            $this->update('{{%menu}}', ['name' => $old], ['route' => $route, 'name' => $new]);
        }
    }
}
