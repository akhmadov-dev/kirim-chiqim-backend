<?php

namespace common\components;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Yii;

/**
 * JWT Helper Component
 *
 * Handles JWT token creation and validation
 */
class JwtHelper
{
    /**
     * Generate JWT token for user
     *
     * @param \common\models\User $user
     * @return string
     */
    public static function generateToken($user)
    {
        $secret = Yii::$app->params['jwtSecret'];
        $issuedAt = time();
        $expire = $issuedAt + (7 * 24 * 60 * 60); // 7 days

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'uid' => $user->id,
            'telegram_id' => $user->telegram_id,
        ];

        return JWT::encode($payload, $secret, 'HS256');
    }

    /**
     * Decode and validate JWT token
     *
     * @param string $token
     * @return array|null
     */
    public static function decodeToken($token)
    {
        try {
            $secret = Yii::$app->params['jwtSecret'];
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));
            return (array) $decoded;
        } catch (\Exception $e) {
            Yii::error('JWT decode error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Validate Telegram WebApp initData
     *
     * @param string $initData
     * @return array|false
     */
    public static function validateTelegramAuth($initData)
    {
        $botToken = Yii::$app->params['telegramBotToken'];

        if (empty($botToken)) {
            Yii::error('Telegram bot token not configured');
            return false;
        }

        // Parse initData
        parse_str($initData, $params);

        if (!isset($params['hash'])) {
            return false;
        }

        $hash = $params['hash'];
        unset($params['hash']);

        // Sort params
        ksort($params);

        // Create data check string
        $dataCheckArray = [];
        foreach ($params as $key => $value) {
            $dataCheckArray[] = $key . '=' . $value;
        }
        $dataCheckString = implode("\n", $dataCheckArray);

        // Calculate secret key
        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);

        // Calculate hash
        $calculatedHash = hash_hmac('sha256', $dataCheckString, $secretKey);

        // Verify hash
        if (!hash_equals($calculatedHash, $hash)) {
            return false;
        }

        // Check auth_date (не старше 1 дня)
        if (isset($params['auth_date'])) {
            $authDate = (int) $params['auth_date'];
            if (time() - $authDate > 86400) {
                return false;
            }
        }

        // Parse user data
        if (isset($params['user'])) {
            $userData = json_decode($params['user'], true);
            return $userData;
        }

        return false;
    }
}
