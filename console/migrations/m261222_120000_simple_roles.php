<?php

namespace console\migrations;

use common\components\Access;
use yii\db\Migration;
use yii\db\Query;

/**
 * Roles made of a few permissions with a meaning, instead of hundreds of page addresses. The pages of each
 * permission are in common\components\Access. Accounts keep their work: pustakawan becomes operator and
 * koordinator pustakawan becomes verifikator; other roles in use get the matching permissions.
 */
class m261222_120000_simple_roles extends Migration
{
    private const RENAMED = ['pustakawan' => 'operator', 'koordinator pustakawan' => 'verifikator'];

    /** Who could open one of these pages gets the permission */
    private const MARKERS = [
        'dokumen.kelola' => ['/peraturan/update', '/monografi/update', '/artikel/update', '/putusan/update', '/dokumen-pembentukan-puu/update'],
        'dokumen.terbitkan' => ['/verifikasi/active'],
        'dokumen.hapus' => ['/peraturan/delete', '/monografi/delete', '/artikel/delete', '/putusan/delete'],
        'metadata.kelola' => ['/tipe-dokumen/update', '/bidang-hukum/update'],
        'berita.kelola' => ['/berita/update'],
        'profil.kelola' => ['/profil/index'],
        'laporan.lihat' => ['/visitor-report/index', '/survey-kepuasan/index'],
        'audit.lihat' => ['/log-pustakawan/index'],
    ];

    public function up()
    {
        // MySQL commits before each change of a table, so these come first
        $columns = $this->db->getTableSchema('{{%user}}', true)->columns;
        if (!isset($columns['temp_password_until'])) {
            $this->addColumn('{{%user}}', 'temp_password_until', $this->dateTime()->null());
        }
        if (!isset($columns['last_login_at'])) {
            $this->addColumn('{{%user}}', 'last_login_at', $this->dateTime()->null());
        }

        return parent::up();
    }

    public function safeUp()
    {
        $roles = (new Query())->select('name')->from('{{%auth_item}}')->where(['type' => 1])->column($this->db);
        $inUse = (new Query())->select('item_name')->distinct()->from('{{%auth_assignment}}')->column($this->db);
        $granted = [];
        foreach ($roles as $role) {
            $pages = (new Query())->select('child')->from('{{%auth_item_child}}')->where(['parent' => $role])->column($this->db);
            $granted[$role] = array_keys(array_filter(self::MARKERS, static function (array $markers) use ($pages) {
                foreach ($markers as $marker) {
                    if (array_intersect([$marker, dirname($marker) . '/*', '/*'], $pages)) {
                        return true;
                    }
                }

                return false;
            }));
        }

        // Pages are no longer items. This also removes the leftovers of roles that do not exist.
        $this->delete('{{%auth_item_child}}');
        $this->delete('{{%auth_assignment}}', ['like', 'item_name', '/%', false]);
        $this->delete('{{%auth_item}}', ['type' => 2]);
        if (!in_array('peraturan', $inUse, true)) {
            $this->delete('{{%auth_item}}', ['name' => 'peraturan', 'type' => 1]); // sample role of ILDIS
        }
        foreach (self::RENAMED as $old => $new) {
            $this->execute('INSERT IGNORE INTO {{%auth_assignment}} (item_name, user_id, created_at) SELECT :new, user_id, created_at FROM {{%auth_assignment}} WHERE item_name = :old', [':new' => $new, ':old' => $old]);
            $this->delete('{{%auth_assignment}}', ['item_name' => $old]);
            $this->delete('{{%auth_item}}', ['name' => $old]);
        }

        Access::sync();
        foreach ($granted as $role => $permissions) {
            $name = self::RENAMED[$role] ?? $role;
            // The literal and [] keep this runnable after m261223_120000_admin_operator_roles, which redoes the roles
            if ($name === 'superadmin' || \Yii::$app->authManager->getRole($name) === null) {
                continue;
            }
            Access::setPermissions($name, $permissions);
            echo "    > role $role -> $name: " . implode(', ', array_keys(\Yii::$app->authManager->getPermissionsByRole($name))) . "\n";
        }

        $this->delete('{{%menu}}', ['route' => ['/admin/route/index', '/admin/menu/index', '/admin/permission/index', '/admin/rule/index', '/admin/assignment/index']]);
        $this->update('{{%menu}}', ['route' => '/pengguna/index', 'order' => 1], ['route' => '/admin/user/index']);
        $this->update('{{%menu}}', ['name' => 'Peran & Izin', 'route' => '/peran/index', 'order' => 2], ['route' => '/admin/role/index']);
        $this->update('{{%menu}}', ['order' => 3], ['route' => '/keamanan/index']);
        $this->update('{{%menu}}', ['order' => 4], ['route' => '/log-pustakawan/index']);
    }

    public function safeDown()
    {
        echo "The former page list is not kept; restore the database backup instead.\n";

        return false;
    }
}
