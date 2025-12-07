<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%transactions}}`.
 */
class m241207_000003_create_transactions_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%transactions}}', [
            'id' => $this->char(36)->notNull(),
            'user_id' => $this->integer()->notNull(),
            'category_id' => $this->char(36)->notNull(),
            'amount' => $this->decimal(15, 2)->notNull(),
            'type' => "ENUM('income', 'expense') NOT NULL",
            'date' => $this->dateTime()->notNull(),
            'note' => $this->text(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'PRIMARY KEY(id)',
        ]);

        // Creates index for user_id
        $this->createIndex(
            'idx-transactions-user_id',
            '{{%transactions}}',
            'user_id'
        );

        // Creates index for category_id
        $this->createIndex(
            'idx-transactions-category_id',
            '{{%transactions}}',
            'category_id'
        );

        // Creates index for date
        $this->createIndex(
            'idx-transactions-date',
            '{{%transactions}}',
            'date'
        );

        // Creates composite index for user_id and date (for faster queries)
        $this->createIndex(
            'idx-transactions-user_id-date',
            '{{%transactions}}',
            ['user_id', 'date']
        );

        // Creates index for type
        $this->createIndex(
            'idx-transactions-type',
            '{{%transactions}}',
            'type'
        );

        // Add foreign key for table `user`
        $this->addForeignKey(
            'fk-transactions-user_id',
            '{{%transactions}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        // Add foreign key for table `categories`
        $this->addForeignKey(
            'fk-transactions-category_id',
            '{{%transactions}}',
            'category_id',
            '{{%categories}}',
            'id',
            'RESTRICT'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-transactions-category_id', '{{%transactions}}');
        $this->dropForeignKey('fk-transactions-user_id', '{{%transactions}}');
        $this->dropIndex('idx-transactions-type', '{{%transactions}}');
        $this->dropIndex('idx-transactions-user_id-date', '{{%transactions}}');
        $this->dropIndex('idx-transactions-date', '{{%transactions}}');
        $this->dropIndex('idx-transactions-category_id', '{{%transactions}}');
        $this->dropIndex('idx-transactions-user_id', '{{%transactions}}');
        $this->dropTable('{{%transactions}}');
    }
}
