<?php

namespace common\components;

use Yii;
use yii\filters\auth\AuthMethod;
use yii\web\UnauthorizedHttpException;

/**
 * JWT Authentication Filter
 *
 * Usage in controller:
 * public function behaviors()
 * {
 *     $behaviors = parent::behaviors();
 *     $behaviors['authenticator'] = [
 *         'class' => JwtAuth::class,
 *         'except' => ['options'], // Skip auth for OPTIONS
 *     ];
 *     return $behaviors;
 * }
 */
class JwtAuth extends AuthMethod
{
    /**
     * {@inheritdoc}
     */
    public function authenticate($user, $request, $response)
    {
        $authHeader = $request->getHeaders()->get('Authorization');

        if ($authHeader === null) {
            return null;
        }

        // Extract token from "Bearer {token}"
        if (preg_match('/^Bearer\s+(.*?)$/', $authHeader, $matches)) {
            $token = $matches[1];
        } else {
            return null;
        }

        // Decode token
        $decoded = JwtHelper::decodeToken($token);

        if ($decoded === null) {
            throw new UnauthorizedHttpException('Invalid or expired token');
        }

        // Find user
        $identity = $user->loginByAccessToken($decoded, get_class($this));

        if ($identity === null) {
            throw new UnauthorizedHttpException('User not found');
        }

        return $identity;
    }
}
