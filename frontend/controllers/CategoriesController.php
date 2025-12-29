<?php

namespace frontend\controllers;

use Yii;
use common\models\Category;
use common\components\JwtAuth;
use yii\data\ActiveDataProvider;

/**
 * Categories API Controller
 *
 * Endpoints:
 * - GET /api/categories - Get all categories
 * - POST /api/categories - Create category
 * - PUT /api/categories/{id} - Update category
 * - DELETE /api/categories/{id} - Delete category
 */
class CategoriesController extends BaseApiController
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        // Add JWT authentication
        $behaviors['authenticator'] = [
            'class' => JwtAuth::class,
            'except' => ['options'],
        ];

        return $behaviors;
    }

    /**
     * GET /api/categories
     * Get all user categories
     *
     * @return array
     */
    public function actionIndex()
    {
        $categories = Category::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->orderBy([
                'type' => SORT_ASC,
                'usage_count' => SORT_DESC,
                'name' => SORT_ASC
            ])
            ->all();

        return $this->success($categories);
    }

    /**
     * POST /api/categories
     * Create new category
     *
     * @return array
     */
    public function actionCreate()
    {
        $category = new Category();
        $category->load(Yii::$app->request->post(), '');

        if ($category->validate() && $category->save(false)) {
            return $this->success($category, 'Category created successfully', 201);
        }

        return $this->validationError($category);
    }

    /**
     * PUT /api/categories/{id}
     * Update category
     *
     * @param string $id
     * @return array
     */
    public function actionUpdate($id)
    {
        $category = Category::findOne([
            'id' => $id,
            'user_id' => Yii::$app->user->id,
        ]);

        if (!$category) {
            return $this->error('Category not found', 404);
        }

        $category->load(Yii::$app->request->getBodyParams(), '');

        if ($category->validate() && $category->save(false)) {
            return $this->success($category, 'Category updated successfully');
        }

        return $this->validationError($category);
    }

    /**
     * DELETE /api/categories/{id}
     * Delete category
     *
     * @param string $id
     * @return array
     */
    public function actionDelete($id)
    {
        $category = Category::findOne([
            'id' => $id,
            'user_id' => Yii::$app->user->id,
        ]);

        if (!$category) {
            return $this->error('Category not found', 404);
        }

        if ($category->delete()) {
            return $this->success(null, 'Category deleted successfully');
        }

        // Check if error is about existing transactions
        if ($category->hasErrors('id')) {
            return $this->error('Cannot delete category with existing transactions', 400);
        }

        return $this->error('Failed to delete category', 500);
    }
}
