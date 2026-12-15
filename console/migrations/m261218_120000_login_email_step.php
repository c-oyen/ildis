<?php

namespace console\migrations;

use yii\db\Migration;
use yii\db\Query;

/** Settings of the e-mail step at sign-in, and its page in the access menu. The step starts switched off. */
class m261218_120000_login_email_step extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%security_setting}}', [
            'name' => $this->string(64)->notNull(),
            'value' => $this->text(),
            'PRIMARY KEY(name)',
        ], 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB');

        $now = time();
        $this->insert('{{%auth_item}}', ['name' => '/keamanan/*', 'type' => 2, 'created_at' => $now, 'updated_at' => $now]);
        $this->insert('{{%menu}}', [
            'name' => 'Keamanan Login',
            'parent' => (new Query())->select('parent')->from('{{%menu}}')->where(['route' => '/admin/user/index'])->scalar($this->db) ?: null,
            'route' => '/keamanan/index',
            'order' => 93,
            'data' => 'fa fa-shield',
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%menu}}', ['route' => '/keamanan/index']);
        $this->delete('{{%auth_item}}', ['name' => '/keamanan/*']);
        $this->dropTable('{{%security_setting}}');
    }
}
