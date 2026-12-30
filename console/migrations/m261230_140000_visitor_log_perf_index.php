<?php

namespace console\migrations;

use yii\db\Migration;

/**
 * Adds covering indexes on visitor_log so per-visit deduplication and periodic pruning stay fast.
 */
class m261230_140000_visitor_log_perf_index extends Migration
{
    public function safeUp()
    {
        $this->createIndex(
            'idx_visitor_log_fp_doc_date',
            '{{%visitor_log}}',
            ['visitor_fingerprint', 'document_id', 'visit_date']
        );
        $this->createIndex(
            'idx_visitor_log_visit_date',
            '{{%visitor_log}}',
            'visit_date'
        );
    }

    public function safeDown()
    {
        $this->dropIndex('idx_visitor_log_visit_date', '{{%visitor_log}}');
        $this->dropIndex('idx_visitor_log_fp_doc_date', '{{%visitor_log}}');
    }
}
