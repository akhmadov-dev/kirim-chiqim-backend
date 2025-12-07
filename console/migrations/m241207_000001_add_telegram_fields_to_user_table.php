<?php

use yii\db\Migration;

/**
 * Add Telegram fields to user table
 */
class m241207_000001_add_telegram_fields_to_user_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%user}}', 'telegram_id', $this->bigInteger()->unique()->after('id'));
        $this->addColumn('{{%user}}', 'first_name', $this->string()->after('username'));
        $this->addColumn('{{%user}}', 'last_name', $this->string()->after('first_name'));
        $this->addColumn('{{%user}}', 'language_code', $this->string(10)->after('last_name'));

        // Create index for telegram_id
        $this->createIndex(
            'idx-user-telegram_id',
            '{{%user}}',
            'telegram_id'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropIndex('idx-user-telegram_id', '{{%user}}');
        $this->dropColumn('{{%user}}', 'language_code');
        $this->dropColumn('{{%user}}', 'last_name');
        $this->dropColumn('{{%user}}', 'first_name');
        $this->dropColumn('{{%user}}', 'telegram_id');
    }
}
