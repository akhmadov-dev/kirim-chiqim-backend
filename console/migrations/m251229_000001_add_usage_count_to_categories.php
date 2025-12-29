<?php

use yii\db\Migration;

/**
 * Handles adding usage_count to table `{{%categories}}`.
 */
class m251229_000001_add_usage_count_to_categories extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Add usage_count column
        $this->addColumn('{{%categories}}', 'usage_count', $this->integer()->notNull()->defaultValue(0)->after('type'));

        // Create index for usage_count (for sorting)
        $this->createIndex(
            'idx-categories-usage_count',
            '{{%categories}}',
            'usage_count'
        );

        // Update usage_count for existing categories based on transaction count
        $this->execute("
            UPDATE {{%categories}} c
            SET usage_count = (
                SELECT COUNT(*)
                FROM {{%transactions}} t
                WHERE t.category_id = c.id
            )
        ");
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropIndex('idx-categories-usage_count', '{{%categories}}');
        $this->dropColumn('{{%categories}}', 'usage_count');
    }
}
