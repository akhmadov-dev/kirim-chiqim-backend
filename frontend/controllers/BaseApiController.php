<?php

namespace frontend\controllers;

use Yii;
use yii\rest\Controller;
use yii\filters\ContentNegotiator;
use yii\web\Response;

/**
 * Base API Controller
 *
 * Barcha API controllerlar shu klassdan extend qilishi kerak
 */
class BaseApiController extends Controller
{
    /**
     * Disable CSRF validation for all API controllers
     */
    public $enableCsrfValidation = false;

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        // CORS handled in response config (main.php)
        // No need for separate CORS filter here

        // Content negotiator - JSON format
        $behaviors['contentNegotiator'] = [
            'class' => ContentNegotiator::class,
            'formats' => [
                'application/json' => Response::FORMAT_JSON,
            ],
        ];

        // Authentication - agar kerak bo'lsa yoqiladi
        // $behaviors['authenticator'] = [
        //     'class' => HttpBearerAuth::class,
        //     'except' => ['options'], // OPTIONS so'rovlari uchun auth kerak emas
        // ];

        return $behaviors;
    }

    /**
     * OPTIONS method handler
     * CORS preflight requests uchun
     */
    public function actionOptions()
    {
        Yii::$app->response->statusCode = 200;
        return ['success' => true];
    }

    /**
     * Success response helper
     *
     * @param mixed $data
     * @param string $message
     * @param int $code
     * @return array
     */
    protected function success($data = null, $message = 'Success', $code = 200)
    {
        Yii::$app->response->statusCode = $code;
        return [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];
    }

    /**
     * Error response helper
     *
     * @param string $message
     * @param int $code
     * @param mixed $errors
     * @return array
     */
    protected function error($message = 'Error', $code = 400, $errors = null)
    {
        Yii::$app->response->statusCode = $code;
        return [
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ];
    }

    /**
     * Validation error response helper
     *
     * @param \yii\base\Model $model
     * @return array
     */
    protected function validationError($model)
    {
        return $this->error('Validation failed', 422, $model->getErrors());
    }
}
