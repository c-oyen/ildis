<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * The seed assigns roles, superadmin included, to user ids that do not exist. A new user who gets such an id
 * would silently receive those rights.
 */
class m261217_120000_delete_orphan_role_assignments extends Migration
{
    public function safeUp()
    {
        $this->execute('DELETE a FROM {{%auth_assignment}} a LEFT JOIN {{%user}} u ON u.id = a.user_id WHERE u.id IS NULL');
    }

    public function safeDown()
    {
        // Nothing to bring back: the rights belonged to nobody
        return true;
    }
}
