<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * The seed names the satisfaction answers "Satu" to "Lima", which says nothing to visitors.
 * Answers an admin already renamed are left alone.
 */
class m261216_120000_name_survey_answers extends Migration
{
    private const NAMES = [
        'Satu' => 'Sangat tidak puas',
        'Dua' => 'Tidak puas',
        'Tiga' => 'Cukup puas',
        'Empat' => 'Puas',
        'Lima' => 'Sangat puas',
    ];

    public function safeUp()
    {
        foreach (self::NAMES as $old => $new) {
            $this->update('{{%master_kepuasan}}', ['keterangan' => $new], ['keterangan' => $old]);
        }
    }

    public function safeDown()
    {
        foreach (self::NAMES as $old => $new) {
            $this->update('{{%master_kepuasan}}', ['keterangan' => $old], ['keterangan' => $new]);
        }
    }
}
