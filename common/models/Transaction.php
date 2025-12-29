<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%transactions}}".
 *
 * @property string $id
 * @property int $user_id
 * @property string $category_id
 * @property string $amount
 * @property string $type
 * @property string $date
 * @property string|null $note
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Category $category
 * @property User $user
 */
class Transaction extends ActiveRecord
{
    const TYPE_INCOME = 'income';
    const TYPE_EXPENSE = 'expense';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%transactions}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['amount', 'type', 'category_id', 'date'], 'required'],
            [['user_id', 'created_at', 'updated_at'], 'integer'],
            [['amount'], 'number', 'min' => 0],
            [['type'], 'string'],
            [['type'], 'in', 'range' => [self::TYPE_INCOME, self::TYPE_EXPENSE]],
            [['date'], 'safe'],
            [['note'], 'string', 'max' => 500],
            [['category_id'], 'string', 'max' => 36],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['category_id'], 'exist', 'skipOnError' => true, 'targetClass' => Category::class, 'targetAttribute' => ['category_id' => 'id']],
            [['category_id'], 'validateCategoryType'],
        ];
    }

    /**
     * Validate that category type matches transaction type
     */
    public function validateCategoryType($attribute, $params)
    {
        if (!$this->hasErrors()) {
            $category = Category::findOne($this->category_id);
            if ($category && $category->type !== $this->type) {
                $this->addError($attribute, 'Category type must match transaction type');
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'category_id' => 'Category ID',
            'amount' => 'Amount',
            'type' => 'Type',
            'date' => 'Date',
            'note' => 'Note',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Before save - generate UUID and set user_id
     */
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if ($insert && empty($this->id)) {
                $this->id = $this->generateUuid();
            }
            if ($insert && empty($this->user_id)) {
                $this->user_id = Yii::$app->user->id;
            }
            // Convert date to MySQL datetime format if needed
            if (is_string($this->date)) {
                $this->date = date('Y-m-d H:i:s', strtotime($this->date));
            }
            return true;
        }
        return false;
    }

    /**
     * After save - increment category usage_count
     */
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($insert) {
            // Increment usage_count for new transaction
            Category::updateAllCounters(['usage_count' => 1], ['id' => $this->category_id]);
        } elseif (isset($changedAttributes['category_id']) && $changedAttributes['category_id'] !== $this->category_id) {
            // If category changed, decrement old category and increment new one
            Category::updateAllCounters(['usage_count' => -1], ['id' => $changedAttributes['category_id']]);
            Category::updateAllCounters(['usage_count' => 1], ['id' => $this->category_id]);
        }
    }

    /**
     * After delete - decrement category usage_count
     */
    public function afterDelete()
    {
        parent::afterDelete();

        // Decrement usage_count when transaction is deleted
        Category::updateAllCounters(['usage_count' => -1], ['id' => $this->category_id]);
    }

    /**
     * Generate UUID v4
     * @return string
     */
    protected function generateUuid()
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }

    /**
     * Gets query for [[Category]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCategory()
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * {@inheritdoc}
     */
    public function fields()
    {
        return [
            'id',
            'amount' => function ($model) {
                return (float) $model->amount;
            },
            'type',
            'category_id',
            'date' => function ($model) {
                return date('c', strtotime($model->date));
            },
            'note',
            'user_id',
            'created_at' => function ($model) {
                return date('c', $model->created_at);
            },
            'updated_at' => function ($model) {
                return date('c', $model->updated_at);
            },
        ];
    }
}
