<?php

use yii\db\Migration;

/**
 * Make email, password_hash, password_reset_token nullable for Telegram auth
 */
class m241208_000001_make_user_fields_nullable_for_telegram extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Make email nullable (Telegram users don't have email)
        $this->alterColumn('{{%user}}', 'email', $this->string()->null()->unique());

        // Make password_hash nullable (Telegram users don't use password)
        $this->alterColumn('{{%user}}', 'password_hash', $this->string()->null());

        // Make password_reset_token nullable (already nullable but explicit)
        $this->alterColumn('{{%user}}', 'password_reset_token', $this->string()->null()->unique());

        // Make auth_key nullable (will be generated on save)
        $this->alterColumn('{{%user}}', 'auth_key', $this->string(32)->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Revert back to NOT NULL (be careful - this might fail if there are null values)
        $this->alterColumn('{{%user}}', 'email', $this->string()->notNull()->unique());
        $this->alterColumn('{{%user}}', 'password_hash', $this->string()->notNull());
        $this->alterColumn('{{%user}}', 'auth_key', $this->string(32)->notNull());
    }
}
