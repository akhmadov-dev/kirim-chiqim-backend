<?php
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-frontend',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'frontend\controllers',
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-frontend',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
            'enableCsrfCookie' => false,
            'enableCookieValidation' => false,
        ],
        'user' => [
            'identityClass' => 'common\models\User',
            'enableAutoLogin' => false,
            'enableSession' => false,
            'loginUrl' => null,
        ],
        'session' => [
            'name' => 'advanced-frontend',
        ],
        'response' => [
            'class' => 'yii\web\Response',
            'format' => \yii\web\Response::FORMAT_JSON,
            'charset' => 'UTF-8',
            'on beforeSend' => function ($event) {
                $response = $event->sender;
                if ($response->data !== null && !isset($response->data['success'])) {
                    $response->data = [
                        'success' => $response->isSuccessful,
                        'data' => $response->data,
                    ];
                }
                $response->headers->set('Access-Control-Allow-Origin', '*');
                $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
                $response->headers->set('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept, Authorization');
                $response->headers->set('Access-Control-Allow-Credentials', 'true');
            },
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'errorHandler' => [
            'class' => 'yii\web\ErrorHandler',
            'errorAction' => null,
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'enableStrictParsing' => false,
            'showScriptName' => false,
            'rules' => [
                // Auth
                'POST api/auth/telegram' => 'auth/telegram',
                'OPTIONS api/auth/telegram' => 'auth/options',

                // Categories
                'GET api/categories' => 'categories/index',
                'POST api/categories' => 'categories/create',
                'PUT api/categories/<id:[a-f0-9\-]{36}>' => 'categories/update',
                'DELETE api/categories/<id:[a-f0-9\-]{36}>' => 'categories/delete',
                'OPTIONS api/categories' => 'categories/options',
                'OPTIONS api/categories/<id:[a-f0-9\-]{36}>' => 'categories/options',

                // Transactions
                'GET api/transactions' => 'transactions/index',
                'GET api/transactions/search' => 'transactions/search',
                'POST api/transactions' => 'transactions/create',
                'PUT api/transactions/<id:[a-f0-9\-]{36}>' => 'transactions/update',
                'DELETE api/transactions/<id:[a-f0-9\-]{36}>' => 'transactions/delete',
                'OPTIONS api/transactions' => 'transactions/options',
                'OPTIONS api/transactions/<id:[a-f0-9\-]{36}>' => 'transactions/options',

                // Templates
                'GET api/templates' => 'templates/index',
                'POST api/templates' => 'templates/create',
                'PUT api/templates/<id:[a-f0-9\-]{36}>' => 'templates/update',
                'DELETE api/templates/<id:[a-f0-9\-]{36}>' => 'templates/delete',
                'OPTIONS api/templates' => 'templates/options',
                'OPTIONS api/templates/<id:[a-f0-9\-]{36}>' => 'templates/options',

                // Statistics
                'GET api/statistics/dashboard' => 'statistics/dashboard',
                'GET api/statistics/monthly' => 'statistics/monthly',
                'GET api/statistics/categories' => 'statistics/categories',
                'OPTIONS api/statistics/<action>' => 'statistics/options',
            ],
        ],
    ],
    'params' => $params,
];
