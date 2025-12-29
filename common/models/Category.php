<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\helpers\StringHelper;

/**
 * This is the model class for table "{{%categories}}".
 *
 * @property string $id
 * @property int $user_id
 * @property string $name
 * @property string $icon
 * @property string $color
 * @property string $type
 * @property int $usage_count
 * @property int $created_at
 * @property int $updated_at
 *
 * @property User $user
 * @property Transaction[] $transactions
 * @property Template[] $templates
 */
class Category extends ActiveRecord
{
    const TYPE_INCOME = 'income';
    const TYPE_EXPENSE = 'expense';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%categories}}';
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
            [['name', 'icon', 'color', 'type'], 'required'],
            [['user_id', 'usage_count', 'created_at', 'updated_at'], 'integer'],
            [['type'], 'string'],
            [['type'], 'in', 'range' => [self::TYPE_INCOME, self::TYPE_EXPENSE]],
            [['name'], 'string', 'max' => 50],
            [['icon'], 'string', 'max' => 10],
            [['color'], 'string', 'max' => 7],
            [['color'], 'match', 'pattern' => '/^#[0-9A-Fa-f]{6}$/', 'message' => 'Invalid color format. Use #RRGGBB'],
            [['user_id', 'name', 'type'], 'unique', 'targetAttribute' => ['user_id', 'name', 'type'], 'message' => 'Category name must be unique for this type'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'name' => 'Name',
            'icon' => 'Icon',
            'color' => 'Color',
            'type' => 'Type',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Before save - generate UUID
     */
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            if ($insert && empty($this->id)) {
                $this->id = $this->generateUuid();
            }
            // Set user_id from current user if not set
            if ($insert && empty($this->user_id)) {
                $this->user_id = Yii::$app->user->id;
            }
            return true;
        }
        return false;
    }

    /**
     * Before delete - check if has transactions
     */
    public function beforeDelete()
    {
        if (parent::beforeDelete()) {
            // Check if category has transactions
            if ($this->getTransactions()->count() > 0) {
                $this->addError('id', 'Cannot delete category with existing transactions');
                return false;
            }
            return true;
        }
        return false;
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
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Gets query for [[Transactions]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTransactions()
    {
        return $this->hasMany(Transaction::class, ['category_id' => 'id']);
    }

    /**
     * Gets query for [[Templates]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTemplates()
    {
        return $this->hasMany(Template::class, ['category_id' => 'id']);
    }

    /**
     * {@inheritdoc}
     */
    public function fields()
    {
        return [
            'id',
            'name',
            'icon',
            'color',
            'type',
            'usage_count',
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
