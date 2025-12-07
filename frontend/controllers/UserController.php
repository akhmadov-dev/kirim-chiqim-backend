<?php

namespace frontend\controllers;

use Yii;
use common\models\User;
use yii\data\ActiveDataProvider;

/**
 * User API Controller
 *
 * Endpoint: /api/user
 */
class UserController extends BaseApiController
{
    /**
     * GET /api/user
     * Barcha userlarni olish (pagination bilan)
     *
     * @return array
     */
    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => User::find(),
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        return $this->success([
            'items' => $dataProvider->getModels(),
            'total' => $dataProvider->getTotalCount(),
            'page' => Yii::$app->request->get('page', 1),
        ]);
    }

    /**
     * GET /api/user/{id}
     * Bitta userni olish
     *
     * @param int $id
     * @return array
     */
    public function actionView($id)
    {
        $user = User::findOne($id);

        if (!$user) {
            return $this->error('User not found', 404);
        }

        return $this->success($user);
    }

    /**
     * POST /api/user
     * Yangi user yaratish
     *
     * @return array
     */
    public function actionCreate()
    {
        $user = new User();
        $user->load(Yii::$app->request->post(), '');

        if ($user->validate() && $user->save()) {
            return $this->success($user, 'User created successfully', 201);
        }

        return $this->validationError($user);
    }

    /**
     * PUT/PATCH /api/user/{id}
     * Userni yangilash
     *
     * @param int $id
     * @return array
     */
    public function actionUpdate($id)
    {
        $user = User::findOne($id);

        if (!$user) {
            return $this->error('User not found', 404);
        }

        $user->load(Yii::$app->request->getBodyParams(), '');

        if ($user->validate() && $user->save()) {
            return $this->success($user, 'User updated successfully');
        }

        return $this->validationError($user);
    }

    /**
     * DELETE /api/user/{id}
     * Userni o'chirish
     *
     * @param int $id
     * @return array
     */
    public function actionDelete($id)
    {
        $user = User::findOne($id);

        if (!$user) {
            return $this->error('User not found', 404);
        }

        if ($user->delete()) {
            return $this->success(null, 'User deleted successfully');
        }

        return $this->error('Failed to delete user', 500);
    }
}
