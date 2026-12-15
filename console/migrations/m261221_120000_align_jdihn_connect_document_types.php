<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * Aligns document_type names and migrated document records with the official names accepted by connect.jdihn.go.id.
 */
class m261221_120000_align_jdihn_connect_document_types extends Migration
{
    private const TYPE_RENAMES = [
        78 => ['from' => 'PENELITIAN HUKUM', 'to' => 'PENELITIAN/KAJIAN HUKUM'],
        83 => ['from' => 'ANALISIS DAN EVALUASI', 'to' => 'HASIL ANALISIS DAN EVALUASI'],
        102 => ['from' => 'PERJANJIAN KERJASAMA', 'to' => 'PERJANJIAN KERJA SAMA'],
        147 => ['from' => 'RISALAH PEMBAHASAN', 'to' => 'RISALAH/NOTULA PEMBAHASAN PUU'],
    ];

    public function safeUp()
    {
        foreach (self::TYPE_RENAMES as $id => $map) {
            $this->update(
                '{{%document_type}}',
                ['name' => $map['to'], 'singkatan' => $map['to']],
                ['id' => $id, 'name' => $map['from']]
            );
            foreach (['jenis_peraturan', 'bentuk_peraturan', 'singkatan_jenis'] as $column) {
                $this->update('{{%document}}', [$column => $map['to']], [$column => $map['from']]);
            }
        }

        // Consolidate PENGKAJIAN HUKUM (id 79) into PENELITIAN/KAJIAN HUKUM (id 78) to avoid duplicate menu items
        foreach (['jenis_peraturan', 'bentuk_peraturan', 'singkatan_jenis'] as $column) {
            $this->update('{{%document}}', [$column => 'PENELITIAN/KAJIAN HUKUM'], [$column => 'PENGKAJIAN HUKUM']);
        }
        $this->update('{{%document}}', ['dokumen_type_id' => 78], ['dokumen_type_id' => 79]);
        $this->update('{{%document_type}}', ['document_group_label' => null], ['id' => 79]);
    }

    public function safeDown()
    {
        $this->update('{{%document_type}}', ['document_group_label' => 'legislation_formation'], ['id' => 79]);

        foreach (self::TYPE_RENAMES as $id => $map) {
            $this->update(
                '{{%document_type}}',
                ['name' => $map['from'], 'singkatan' => $map['from']],
                ['id' => $id, 'name' => $map['to']]
            );
            foreach (['jenis_peraturan', 'bentuk_peraturan', 'singkatan_jenis'] as $column) {
                $this->update('{{%document}}', [$column => $map['from']], [$column => $map['to']]);
            }
        }
    }
}
