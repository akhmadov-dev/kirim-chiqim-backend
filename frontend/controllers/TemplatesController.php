<?php

namespace frontend\controllers;

use Yii;
use common\models\Template;
use common\components\JwtAuth;

/**
 * Templates API Controller
 *
 * Endpoints:
 * - GET /api/templates - Get all templates
 * - POST /api/templates - Create template
 * - PUT /api/templates/{id} - Update template
 * - DELETE /api/templates/{id} - Delete template
 */
class TemplatesController extends BaseApiController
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
     * GET /api/templates
     * Get all user templates
     *
     * @return array
     */
    public function actionIndex()
    {
        $templates = Template::find()
            ->where(['user_id' => Yii::$app->user->id])
            ->orderBy(['name' => SORT_ASC])
            ->all();

        return $this->success($templates);
    }

    /**
     * POST /api/templates
     * Create new template
     *
     * @return array
     */
    public function actionCreate()
    {
        $template = new Template();
        $template->load(Yii::$app->request->post(), '');

        if ($template->validate() && $template->save()) {
            return $this->success($template, 'Template created successfully', 201);
        }

        return $this->validationError($template);
    }

    /**
     * PUT /api/templates/{id}
     * Update template
     *
     * @param string $id
     * @return array
     */
    public function actionUpdate($id)
    {
        $template = Template::findOne([
            'id' => $id,
            'user_id' => Yii::$app->user->id,
        ]);

        if (!$template) {
            return $this->error('Template not found', 404);
        }

        $template->load(Yii::$app->request->getBodyParams(), '');

        if ($template->validate() && $template->save()) {
            return $this->success($template, 'Template updated successfully');
        }

        return $this->validationError($template);
    }

    /**
     * DELETE /api/templates/{id}
     * Delete template
     *
     * @param string $id
     * @return array
     */
    public function actionDelete($id)
    {
        $template = Template::findOne([
            'id' => $id,
            'user_id' => Yii::$app->user->id,
        ]);

        if (!$template) {
            return $this->error('Template not found', 404);
        }

        if ($template->delete()) {
            return $this->success(null, 'Template deleted successfully');
        }

        return $this->error('Failed to delete template', 500);
    }
}
