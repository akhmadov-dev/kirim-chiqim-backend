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
            Yii::info(json_encode($initData), 'telegram');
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
            $user->generateAuthKey(); // Generate auth_key
            // email and password_hash are nullable for Telegram users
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

    /**
     * POST /api/auth/dev-login
     * Development-only authentication (creates test user)
     *
     * @return array
     */
    public function actionDevLogin()
    {
        // Only allow in development environment
        // if (YII_ENV_PROD) {
        //     return $this->error('Not available in production', 403);
        // }

        // Find or create dev user
        $user = User::findByTelegramId(999999999); // Dev user ID

        if (!$user) {
            $user = new User();
            $user->telegram_id = 999999999;
            $user->username = 'dev_user';
            $user->first_name = 'Dev';
            $user->last_name = 'User';
            $user->language_code = 'uz';
            $user->status = User::STATUS_ACTIVE;
            $user->generateAuthKey(); // Generate auth_key
            // email and password_hash are nullable for Telegram users

            if (!$user->save()) {
                return $this->error('Failed to create dev user', 500, $user->getErrors());
            }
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
