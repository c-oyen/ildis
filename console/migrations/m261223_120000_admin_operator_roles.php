<?php

namespace console\migrations;

use common\components\Access;
use Yii;
use yii\db\Migration;
use yii\db\Query;

/**
 * Two roles only: admin (every permission) and operator (every permission but accounts and sign-in security).
 * superadmin becomes admin. Every other role goes; who held one becomes admin if the role could manage
 * accounts, operator otherwise. The role editor page goes too.
 */
class m261223_120000_admin_operator_roles extends Migration
{
    public function safeUp()
    {
        $auth = Yii::$app->authManager;
        $targets = [];
        // Assignments may name a role that no longer exists (verifikator on a new installation): they move too
        $held = (new Query())->select('item_name')->distinct()->from('{{%auth_assignment}}')->column($this->db);
        foreach (array_unique(array_merge(array_keys($auth->getRoles()), $held)) as $name) {
            $admin = $name === 'superadmin' || isset($auth->getPermissionsByRole($name)[Access::SYSTEM]);
            $targets[$name] = $admin ? Access::ADMIN : Access::OPERATOR;
        }

        Access::sync(); // both roles exist before accounts move to them
        foreach ($targets as $old => $new) {
            if ($old === $new) {
                continue;
            }
            // Plain SQL: DbManager leaves renames and removals to foreign keys this table does not have
            $this->execute('INSERT IGNORE INTO {{%auth_assignment}} (item_name, user_id, created_at) SELECT :new, user_id, created_at FROM {{%auth_assignment}} WHERE item_name = :old', [':new' => $new, ':old' => $old]);
            $this->delete('{{%auth_assignment}}', ['item_name' => $old]);
            $this->delete('{{%auth_item_child}}', ['or', ['parent' => $old], ['child' => $old]]);
            $this->delete('{{%auth_item}}', ['name' => $old, 'type' => 1]);
            echo "    > role $old -> $new\n";
        }
        // One role per account: admin covers operator
        $this->execute('DELETE o FROM {{%auth_assignment}} o JOIN {{%auth_assignment}} a ON a.user_id = o.user_id AND a.item_name = :admin WHERE o.item_name = :operator', [':admin' => Access::ADMIN, ':operator' => Access::OPERATOR]);
        $auth->invalidateCache();
        Access::sync(); // again, in case a former role was called admin

        $this->delete('{{%menu}}', ['route' => '/peran/index']);
        $this->update('{{%menu}}', ['order' => 2], ['route' => '/keamanan/index']);
        $this->update('{{%menu}}', ['order' => 3], ['route' => '/log-pustakawan/index']);
    }

    public function safeDown()
    {
        echo "The former roles and who held them are not kept; restore the database backup instead.\n";

        return false;
    }
}
