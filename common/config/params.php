<?php
return [
    'adminEmail' => 'admin@example.com',
    'supportEmail' => 'support@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
    'user.passwordResetTokenExpire' => 3600,
    'user.passwordMinLength' => 8,

    // JWT Settings
    'jwtSecret' => 'your-secret-key-here-change-this-in-production',

    // Telegram Bot Settings
    'telegramBotToken' => getenv('TELEGRAM_BOT_TOKEN') ?: '7946033916:AAFgVDHkHE8RTpnyN61Yh_22DhBf9CCKLtE',
];
