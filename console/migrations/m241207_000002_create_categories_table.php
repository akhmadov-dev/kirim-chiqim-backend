<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%categories}}`.
 */
class m241207_000002_create_categories_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%categories}}', [
            'id' => $this->char(36)->notNull(),
            'user_id' => $this->integer()->notNull(),
            'name' => $this->string(50)->notNull(),
            'icon' => $this->string(10)->notNull(),
            'color' => $this->string(7)->notNull(),
            'type' => "ENUM('income', 'expense') NOT NULL",
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'PRIMARY KEY(id)',
        ]);

        // Creates index for user_id
        $this->createIndex(
            'idx-categories-user_id',
            '{{%categories}}',
            'user_id'
        );

        // Creates index for type
        $this->createIndex(
            'idx-categories-type',
            '{{%categories}}',
            'type'
        );

        // Add foreign key for table `user`
        $this->addForeignKey(
            'fk-categories-user_id',
            '{{%categories}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        // Unique constraint for user_id + name
        $this->createIndex(
            'idx-categories-user_id-name-unique',
            '{{%categories}}',
            ['user_id', 'name'],
            true
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-categories-user_id', '{{%categories}}');
        $this->dropIndex('idx-categories-user_id-name-unique', '{{%categories}}');
        $this->dropIndex('idx-categories-type', '{{%categories}}');
        $this->dropIndex('idx-categories-user_id', '{{%categories}}');
        $this->dropTable('{{%categories}}');
    }
}
