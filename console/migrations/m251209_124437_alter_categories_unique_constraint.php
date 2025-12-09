<?php

use yii\db\Migration;

/**
 * Alters unique constraint on categories table to include type field.
 * This allows users to have categories with the same name for different types (income/expense).
 */
class m251209_124437_alter_categories_unique_constraint extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Drop old unique constraint (user_id + name)
        $this->dropIndex('idx-categories-user_id-name-unique', '{{%categories}}');

        // Create new unique constraint (user_id + name + type)
        $this->createIndex(
            'idx-categories-user_id-name-type-unique',
            '{{%categories}}',
            ['user_id', 'name', 'type'],
            true
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Drop new unique constraint
        $this->dropIndex('idx-categories-user_id-name-type-unique', '{{%categories}}');

        // Restore old unique constraint
        $this->createIndex(
            'idx-categories-user_id-name-unique',
            '{{%categories}}',
            ['user_id', 'name'],
            true
        );
    }
}
