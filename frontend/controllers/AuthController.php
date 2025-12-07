<?php

namespace frontend\controllers;

use Yii;
use common\models\User;
use common\components\JwtHelper;

/**
 * Auth API Controller
 *
 * Endpoints:
 * - POST /api/auth/telegram - Telegram authentication
 */
class AuthController extends BaseApiController
{
    /**
     * {@inheritdoc}
     * Skip authentication for all actions in this controller
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        // No authentication required for this controller
        unset($behaviors['authenticator']);
        return $behaviors;
    }

    /**
     * POST /api/auth/telegram
     * Authenticate via Telegram Mini App
     *
     * @return array
     */
    public function actionTelegram()
    {
        $initData = Yii::$app->request->post('initData');

        if (empty($initData)) {
            return $this->error('initData is required', 400);
        }

        // Validate Telegram data
        $userData = JwtHelper::validateTelegramAuth($initData);

        if ($userData === false) {
            return $this->error('Invalid Telegram data', 401, [
                'initData' => ['Invalid hash signature']
            ]);
        }

        // Find or create user
        $user = User::findByTelegramId($userData['id']);

        if (!$user) {
            $user = new User();
            $user->telegram_id = $userData['id'];
            $user->status = User::STATUS_ACTIVE;
        }

        // Update user data
        $user->username = $userData['username'] ?? 'user_' . $userData['id'];
        $user->first_name = $userData['first_name'] ?? '';
        $user->last_name = $userData['last_name'] ?? '';
        $user->language_code = $userData['language_code'] ?? 'en';

        if (!$user->save()) {
            return $this->error('Failed to save user', 500, $user->getErrors());
        }

        // Generate JWT token
        $token = JwtHelper::generateToken($user);

        return $this->success([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'telegram_id' => $user->telegram_id,
                'username' => $user->username,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'created_at' => date('c', $user->created_at),
            ],
        ]);
    }
}
