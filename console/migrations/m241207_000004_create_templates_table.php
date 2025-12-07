<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%templates}}`.
 */
class m241207_000004_create_templates_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%templates}}', [
            'id' => $this->char(36)->notNull(),
            'user_id' => $this->integer()->notNull(),
            'name' => $this->string(100)->notNull(),
            'amount' => $this->decimal(15, 2)->notNull(),
            'type' => "ENUM('income', 'expense') NOT NULL",
            'category_id' => $this->char(36)->notNull(),
            'note' => $this->text(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'PRIMARY KEY(id)',
        ]);

        // Creates index for user_id
        $this->createIndex(
            'idx-templates-user_id',
            '{{%templates}}',
            'user_id'
        );

        // Creates index for category_id
        $this->createIndex(
            'idx-templates-category_id',
            '{{%templates}}',
            'category_id'
        );

        // Add foreign key for table `user`
        $this->addForeignKey(
            'fk-templates-user_id',
            '{{%templates}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        // Add foreign key for table `categories`
        $this->addForeignKey(
            'fk-templates-category_id',
            '{{%templates}}',
            'category_id',
            '{{%categories}}',
            'id',
            'RESTRICT'
        );

        // Unique constraint for user_id + name
        $this->createIndex(
            'idx-templates-user_id-name-unique',
            '{{%templates}}',
            ['user_id', 'name'],
            true
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-templates-category_id', '{{%templates}}');
        $this->dropForeignKey('fk-templates-user_id', '{{%templates}}');
        $this->dropIndex('idx-templates-user_id-name-unique', '{{%templates}}');
        $this->dropIndex('idx-templates-category_id', '{{%templates}}');
        $this->dropIndex('idx-templates-user_id', '{{%templates}}');
        $this->dropTable('{{%templates}}');
    }
}
