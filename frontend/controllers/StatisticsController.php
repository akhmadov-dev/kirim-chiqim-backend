<?php

namespace frontend\controllers;

use Yii;
use common\models\Transaction;
use common\models\Category;
use common\components\JwtAuth;
use yii\db\Expression;

/**
 * Statistics API Controller
 *
 * Endpoints:
 * - GET /api/statistics/dashboard - Dashboard statistics
 * - GET /api/statistics/monthly - Monthly report
 * - GET /api/statistics/categories - Category statistics
 */
class StatisticsController extends BaseApiController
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
     * GET /api/statistics/dashboard
     * Dashboard statistics for current month
     *
     * Query params:
     * - month: YYYY-MM (default: current month)
     *
     * @return array
     */
    public function actionDashboard()
    {
        $month = Yii::$app->request->get('month');

        if ($month) {
            $date = \DateTime::createFromFormat('Y-m', $month);
        } else {
            $date = new \DateTime();
        }

        $startDate = $date->format('Y-m-01 00:00:00');
        $endDate = $date->format('Y-m-t 23:59:59');

        $userId = Yii::$app->user->id;

        // Get income and expense totals
        $income = (float) Transaction::find()
            ->where(['user_id' => $userId, 'type' => Transaction::TYPE_INCOME])
            ->andWhere(['between', 'date', $startDate, $endDate])
            ->sum('amount') ?: 0;

        $expense = (float) Transaction::find()
            ->where(['user_id' => $userId, 'type' => Transaction::TYPE_EXPENSE])
            ->andWhere(['between', 'date', $startDate, $endDate])
            ->sum('amount') ?: 0;

        $balance = $income - $expense;

        // Get top expense categories (top 3)
        $topCategories = Yii::$app->db->createCommand("
            SELECT
                c.id as category_id,
                c.name as category_name,
                c.icon as category_icon,
                c.color as category_color,
                SUM(t.amount) as amount,
                COUNT(t.id) as transaction_count,
                (SUM(t.amount) / :total_expense * 100) as percentage
            FROM {{%transactions}} t
            INNER JOIN {{%categories}} c ON t.category_id = c.id
            WHERE t.user_id = :user_id
                AND t.type = 'expense'
                AND t.date BETWEEN :start_date AND :end_date
            GROUP BY c.id, c.name, c.icon, c.color
            ORDER BY amount DESC
            LIMIT 3
        ", [
            ':user_id' => $userId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':total_expense' => $expense ?: 1, // Avoid division by zero
        ])->queryAll();

        // Format top categories
        $formattedTopCategories = array_map(function ($cat) {
            return [
                'category_id' => $cat['category_id'],
                'category_name' => $cat['category_name'],
                'category_icon' => $cat['category_icon'],
                'category_color' => $cat['category_color'],
                'amount' => (float) $cat['amount'],
                'percentage' => round((float) $cat['percentage'], 2),
                'transaction_count' => (int) $cat['transaction_count'],
            ];
        }, $topCategories);

        // Get spending trend (cumulative by day)
        $spendingTrend = $this->getSpendingTrend($userId, $startDate, $endDate);

        // Get previous month for comparison
        $prevDate = (clone $date)->modify('-1 month');
        $prevStartDate = $prevDate->format('Y-m-01 00:00:00');
        $prevEndDate = $prevDate->format('Y-m-t 23:59:59');

        $prevExpense = (float) Transaction::find()
            ->where(['user_id' => $userId, 'type' => Transaction::TYPE_EXPENSE])
            ->andWhere(['between', 'date', $prevStartDate, $prevEndDate])
            ->sum('amount') ?: 0;

        $prevSpendingTrend = $this->getSpendingTrend($userId, $prevStartDate, $prevEndDate);

        // Daily average
        $daysInMonth = (int) $date->format('t');
        $dailyAverage = $daysInMonth > 0 ? round($expense / $daysInMonth, 2) : 0;

        // Spending comparison
        $difference = $expense - $prevExpense;
        $percentageChange = $prevExpense > 0 ? round(($difference / $prevExpense) * 100, 2) : 0;

        return $this->success([
            'balance' => $balance,
            'income' => $income,
            'expense' => $expense,
            'period' => [
                'start' => date('c', strtotime($startDate)),
                'end' => date('c', strtotime($endDate)),
            ],
            'top_categories' => $formattedTopCategories,
            'spending_trend' => [
                'current_month' => $spendingTrend,
                'previous_month' => $prevSpendingTrend,
            ],
            'daily_average' => $dailyAverage,
            'spending_comparison' => [
                'current_month' => $expense,
                'previous_month' => $prevExpense,
                'difference' => $difference,
                'percentage_change' => $percentageChange,
            ],
        ]);
    }

    /**
     * Get cumulative spending trend by day
     *
     * @param int $userId
     * @param string $startDate
     * @param string $endDate
     * @return array
     */
    protected function getSpendingTrend($userId, $startDate, $endDate)
    {
        $data = Yii::$app->db->createCommand("
            SELECT
                DAY(date) as day,
                SUM(amount) as daily_amount
            FROM {{%transactions}}
            WHERE user_id = :user_id
                AND type = 'expense'
                AND date BETWEEN :start_date AND :end_date
            GROUP BY DAY(date)
            ORDER BY day
        ", [
            ':user_id' => $userId,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
        ])->queryAll();

        // Calculate cumulative amounts
        $cumulative = 0;
        $result = [];

        foreach ($data as $row) {
            $cumulative += (float) $row['daily_amount'];
            $result[] = [
                'day' => (int) $row['day'],
                'amount' => $cumulative,
            ];
        }

        return $result;
    }

    /**
     * GET /api/statistics/monthly
     * Monthly report for the year
     *
     * Query params:
     * - year: YYYY (default: current year)
     *
     * @return array
     */
    public function actionMonthly()
    {
        $year = (int) Yii::$app->request->get('year', date('Y'));
        $userId = Yii::$app->user->id;

        $months = [];
        $totalIncome = 0;
        $totalExpense = 0;
        $totalTransactions = 0;

        $monthNames = [
            1 => 'Yanvar', 2 => 'Fevral', 3 => 'Mart', 4 => 'Aprel',
            5 => 'May', 6 => 'Iyun', 7 => 'Iyul', 8 => 'Avgust',
            9 => 'Sentyabr', 10 => 'Oktyabr', 11 => 'Noyabr', 12 => 'Dekabr',
        ];

        for ($month = 1; $month <= 12; $month++) {
            $startDate = sprintf('%d-%02d-01 00:00:00', $year, $month);
            $endDate = date('Y-m-t 23:59:59', strtotime($startDate));

            $income = (float) Transaction::find()
                ->where(['user_id' => $userId, 'type' => Transaction::TYPE_INCOME])
                ->andWhere(['between', 'date', $startDate, $endDate])
                ->sum('amount') ?: 0;

            $expense = (float) Transaction::find()
                ->where(['user_id' => $userId, 'type' => Transaction::TYPE_EXPENSE])
                ->andWhere(['between', 'date', $startDate, $endDate])
                ->sum('amount') ?: 0;

            $transactionCount = Transaction::find()
                ->where(['user_id' => $userId])
                ->andWhere(['between', 'date', $startDate, $endDate])
                ->count();

            $totalIncome += $income;
            $totalExpense += $expense;
            $totalTransactions += $transactionCount;

            $months[] = [
                'month' => $month,
                'month_name' => $monthNames[$month],
                'income' => $income,
                'expense' => $expense,
                'balance' => $income - $expense,
                'transaction_count' => (int) $transactionCount,
            ];
        }

        $monthsWithData = count(array_filter($months, fn($m) => $m['transaction_count'] > 0));

        return $this->success([
            'year' => $year,
            'months' => $months,
            'totals' => [
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'balance' => $totalIncome - $totalExpense,
                'transaction_count' => $totalTransactions,
            ],
            'averages' => [
                'monthly_income' => $monthsWithData > 0 ? round($totalIncome / $monthsWithData, 2) : 0,
                'monthly_expense' => $monthsWithData > 0 ? round($totalExpense / $monthsWithData, 2) : 0,
                'monthly_balance' => $monthsWithData > 0 ? round(($totalIncome - $totalExpense) / $monthsWithData, 2) : 0,
            ],
        ]);
    }

    /**
     * GET /api/statistics/categories
     * Category statistics with breakdown
     *
     * Query params:
     * - from_date: ISO 8601 datetime
     * - to_date: ISO 8601 datetime
     * - type: 'income' | 'expense'
     *
     * @return array
     */
    public function actionCategories()
    {
        $request = Yii::$app->request;
        $userId = Yii::$app->user->id;

        $from_date = $request->get('from_date');
        $to_date = $request->get('to_date');
        $type = $request->get('type');

        $query = "
            SELECT
                c.id as category_id,
                c.name as category_name,
                c.icon as category_icon,
                c.color as category_color,
                c.type,
                SUM(t.amount) as total_amount,
                COUNT(t.id) as transaction_count,
                AVG(t.amount) as average_transaction,
                MIN(t.date) as first_transaction,
                MAX(t.date) as last_transaction
            FROM {{%categories}} c
            LEFT JOIN {{%transactions}} t ON c.id = t.category_id AND t.user_id = :user_id
            WHERE c.user_id = :user_id
        ";

        $params = [':user_id' => $userId];

        if ($from_date) {
            $query .= " AND (t.date IS NULL OR t.date >= :from_date)";
            $params[':from_date'] = date('Y-m-d H:i:s', strtotime($from_date));
        }

        if ($to_date) {
            $query .= " AND (t.date IS NULL OR t.date <= :to_date)";
            $params[':to_date'] = date('Y-m-d H:i:s', strtotime($to_date));
        }

        if ($type) {
            $query .= " AND c.type = :type";
            $params[':type'] = $type;
        }

        $query .= " GROUP BY c.id, c.name, c.icon, c.color, c.type ORDER BY total_amount DESC";

        $categories = Yii::$app->db->createCommand($query, $params)->queryAll();

        $totalAmount = array_sum(array_column($categories, 'total_amount'));
        $totalCount = array_sum(array_column($categories, 'transaction_count'));

        $formattedCategories = array_map(function ($cat) use ($totalAmount) {
            $amount = (float) ($cat['total_amount'] ?: 0);
            $percentage = $totalAmount > 0 ? round(($amount / $totalAmount) * 100, 2) : 0;

            return [
                'category_id' => $cat['category_id'],
                'category_name' => $cat['category_name'],
                'category_icon' => $cat['category_icon'],
                'category_color' => $cat['category_color'],
                'type' => $cat['type'],
                'total_amount' => $amount,
                'transaction_count' => (int) $cat['transaction_count'],
                'percentage' => $percentage,
                'average_transaction' => round((float) ($cat['average_transaction'] ?: 0), 2),
                'first_transaction' => $cat['first_transaction'] ? date('c', strtotime($cat['first_transaction'])) : null,
                'last_transaction' => $cat['last_transaction'] ? date('c', strtotime($cat['last_transaction'])) : null,
            ];
        }, $categories);

        return $this->success([
            'categories' => $formattedCategories,
            'totals' => [
                'total_amount' => $totalAmount,
                'transaction_count' => $totalCount,
                'category_count' => count($categories),
            ],
        ]);
    }
}
