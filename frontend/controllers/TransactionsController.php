<?php

namespace frontend\controllers;

use Yii;
use common\models\Transaction;
use common\components\JwtAuth;
use yii\data\ActiveDataProvider;
use yii\db\Expression;

/**
 * Transactions API Controller
 *
 * Endpoints:
 * - GET /api/transactions - Get all transactions
 * - GET /api/transactions/search - Search transactions
 * - POST /api/transactions - Create transaction
 * - PUT /api/transactions/{id} - Update transaction
 * - DELETE /api/transactions/{id} - Delete transaction
 */
class TransactionsController extends BaseApiController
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
     * GET /api/transactions
     * Get all user transactions with pagination and filters
     *
     * Query params:
     * - page: int (default 1)
     * - limit: int (default 50, max 100)
     * - from_date: ISO 8601 datetime
     * - to_date: ISO 8601 datetime
     * - type: 'income' | 'expense'
     * - category_id: UUID
     *
     * @return array
     */
    public function actionIndex()
    {
        $query = Transaction::find()
            ->where(['user_id' => Yii::$app->user->id]);

        // Apply filters
        $request = Yii::$app->request;

        // Default: filter by current month if no date filters provided
        $from_date = $request->get('from_date');
        $to_date = $request->get('to_date');

        if (!$from_date && !$to_date) {
            // Get current month start and end
            $currentMonthStart = date('Y-m-01 00:00:00');
            $currentMonthEnd = date('Y-m-t 23:59:59');

            $query->andWhere(['>=', 'date', $currentMonthStart]);
            $query->andWhere(['<=', 'date', $currentMonthEnd]);
        } else {
            if ($from_date) {
                $query->andWhere(['>=', 'date', date('Y-m-d H:i:s', strtotime($from_date))]);
            }

            if ($to_date) {
                $query->andWhere(['<=', 'date', date('Y-m-d H:i:s', strtotime($to_date))]);
            }
        }

        if ($type = $request->get('type')) {
            $query->andWhere(['type' => $type]);
        }

        if ($category_id = $request->get('category_id')) {
            $query->andWhere(['category_id' => $category_id]);
        }

        // Order by date DESC
        $query->orderBy(['date' => SORT_DESC]);

        // Get all records without pagination
        $transactions = $query->all();

        return $this->success([
            'items' => $transactions,
            'total' => count($transactions),
        ]);
    }

    /**
     * GET /api/transactions/search
     * Search transactions with advanced filters
     *
     * Query params:
     * - q: string (search in notes)
     * - min_amount: number
     * - max_amount: number
     * - from_date: ISO 8601 datetime
     * - to_date: ISO 8601 datetime
     * - type: 'income' | 'expense'
     * - category_ids: comma-separated UUIDs
     * - page: int
     * - limit: int
     *
     * @return array
     */
    public function actionSearch()
    {
        $query = Transaction::find()
            ->where(['user_id' => Yii::$app->user->id]);

        $request = Yii::$app->request;

        // Search in notes
        if ($q = $request->get('q')) {
            $query->andWhere(['like', 'note', $q]);
        }

        // Amount range
        if ($min_amount = $request->get('min_amount')) {
            $query->andWhere(['>=', 'amount', $min_amount]);
        }

        if ($max_amount = $request->get('max_amount')) {
            $query->andWhere(['<=', 'amount', $max_amount]);
        }

        // Date range
        if ($from_date = $request->get('from_date')) {
            $query->andWhere(['>=', 'date', date('Y-m-d H:i:s', strtotime($from_date))]);
        }

        if ($to_date = $request->get('to_date')) {
            $query->andWhere(['<=', 'date', date('Y-m-d H:i:s', strtotime($to_date))]);
        }

        // Type filter
        if ($type = $request->get('type')) {
            $query->andWhere(['type' => $type]);
        }

        // Category filter (multiple)
        if ($category_ids = $request->get('category_ids')) {
            $ids = explode(',', $category_ids);
            $query->andWhere(['category_id' => $ids]);
        }

        // Order by date DESC
        $query->orderBy(['date' => SORT_DESC]);

        // Pagination
        $page = (int) $request->get('page', 1);
        $limit = min((int) $request->get('limit', 50), 100);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'page' => $page - 1,
                'pageSize' => $limit,
            ],
        ]);

        return $this->success([
            'items' => $dataProvider->getModels(),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $dataProvider->getTotalCount(),
                'pages' => ceil($dataProvider->getTotalCount() / $limit),
            ],
        ]);
    }

    /**
     * POST /api/transactions
     * Create new transaction
     *
     * @return array
     */
    public function actionCreate()
    {
        $transaction = new Transaction();
        $transaction->load(Yii::$app->request->post(), '');

        if ($transaction->validate() && $transaction->save()) {
            return $this->success($transaction, 'Transaction created successfully', 201);
        }

        return $this->validationError($transaction);
    }

    /**
     * PUT /api/transactions/{id}
     * Update transaction
     *
     * @param string $id
     * @return array
     */
    public function actionUpdate($id)
    {
        $transaction = Transaction::findOne([
            'id' => $id,
            'user_id' => Yii::$app->user->id,
        ]);

        if (!$transaction) {
            return $this->error('Transaction not found', 404);
        }

        $transaction->load(Yii::$app->request->getBodyParams(), '');

        if ($transaction->validate() && $transaction->save()) {
            return $this->success($transaction, 'Transaction updated successfully');
        }

        return $this->validationError($transaction);
    }

    /**
     * DELETE /api/transactions/{id}
     * Delete transaction
     *
     * @param string $id
     * @return array
     */
    public function actionDelete($id)
    {
        $transaction = Transaction::findOne([
            'id' => $id,
            'user_id' => Yii::$app->user->id,
        ]);

        if (!$transaction) {
            return $this->error('Transaction not found', 404);
        }

        if ($transaction->delete()) {
            return $this->success(null, 'Transaction deleted successfully');
        }

        return $this->error('Failed to delete transaction', 500);
    }
}
