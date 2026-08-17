<?php

namespace app\models;

use yii\db\ActiveRecord;
use yii\web\IdentityInterface;
use Yii;

class User extends ActiveRecord implements IdentityInterface
{
    public $first_name;
    public $middle_name;
    public $last_name;
    public $documentFile;
    public $photoFile;
    public $password;

    const EVENT_USER_CREATED = 'userCreated';
    const EVENT_USER_UPDATED = 'userUpdated';
    const EVENT_USER_DELETED = 'userDeleted';
    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);

        if ($insert) {
            // CREATE
            $this->trigger(self::EVENT_USER_CREATED);
        } else {
            // UPDATE
            $this->trigger(self::EVENT_USER_UPDATED);
        }
    }
    public function afterDelete()
    {
        parent::afterDelete();

        // DELETE
        $this->trigger(self::EVENT_USER_DELETED);
    }

    public static function tableName()
    {
        return 'user';
    }

    public function rules()
    {
        return [
            // Required fields
            [['first_name', 'last_name', 'email', 'mobile_no', 'gender'], 'required', 'on' => 'create'],
            [['first_name', 'last_name', 'email', 'mobile_no', 'gender'], 'required', 'on' => 'update'],
            // Safe fields
            [['middle_name'], 'safe'],
            // Trim
            [['first_name', 'middle_name', 'last_name', 'email', 'mobile_no'], 'trim'],
            // String length
            [['first_name', 'middle_name', 'last_name'], 'string', 'max' => 50],
            ['mobile_no', 'string', 'max' => 13],
            // Hobbies validation
            ['hobbies', 'required', 'message' => 'Please select at least one hobby.'],
            [
                'hobbies',
                'each',
                'rule' => ['in', 'range' => ['reading', 'writing', 'travelling', 'drawing']],
                'message' => 'Invalid hobby selected.'
            ],
            // Email
            ['email', 'email'],
            [
                'email',
                'match',
                'pattern' => '/^[a-zA-Z0-9._%+-]+@gmail\.com$/',
                'message' => 'Only Gmail addresses are allowed (e.g., xyz@gmail.com).',
            ],
            [
                'email',
                'unique',
                'filter' => function ($query) {
                    if (!$this->isNewRecord) {
                        $query->andWhere(['<>', 'id', $this->id]);
                    }
                },
                'message' => 'This email address has already been taken.',
            ],
            // Mobile number
            [
                'mobile_no',
                'match',
                'pattern' => '/^\+91(?!([6-9])\1{9})[6-9][0-9]{9}$/',
                'message' => 'Enter a valid Indian mobile number (+91), starting with 6-9 and number must be 10 digits.',
            ],
            [
                'mobile_no',
                'unique',
                'filter' => function ($query) {
                    if (!$this->isNewRecord) {
                        $query->andWhere(['<>', 'id', $this->id]);
                    }
                },
                'message' => 'This mobile number is already registered.',
            ],
            // Gender
            ['gender', 'in', 'range' => ['male', 'female']],
            // File uploads
            ['documentFile', 'file', 'skipOnEmpty' => true, 'extensions' => 'pdf, doc, docx', 'maxSize' => 1024 * 1024], // 1MB
            ['photoFile', 'file', 'skipOnEmpty' => true, 'extensions' => 'jpg, jpeg, png', 'maxSize' => 1024 * 1024], // 1MB
            ['password', 'required', 'on' => ['api-signup']],
            ['password', 'string', 'min' => 6, 'on' => ['api-signup']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'first_name' => 'First Name',
            'middle_name' => 'Middle Name',
            'last_name' => 'Last Name',
            'email' => 'Email',
            'mobile_no' => 'Mobile No',
            'gender' => 'Gender',
            'hobbies' => 'Hobbies',
        ];
    }

    /* ---------------- SAVE HANDLING ---------------- */

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        /* Combine full name into single DB column */
        $this->name = trim(
            $this->first_name . ' ' .
                $this->middle_name . ' ' .
                $this->last_name
        );

        /* Store hobbies as string */
        if (is_array($this->hobbies)) {
            $this->hobbies = implode(', ', $this->hobbies);
        }

        return true;
    }

    /* ---------------- LOAD HANDLING ---------------- */

    public function afterFind()
    {
        parent::afterFind();

        /* Split name into parts */
        if (!empty($this->name)) {
            $parts = preg_split('/\s+/', $this->name, 3);
            $count = count($parts);

            if ($count === 2) {
                $this->first_name  = $parts[0];
                $this->middle_name = '';
                $this->last_name   = $parts[1];
            } else {
                $this->first_name  = $parts[0];
                $this->middle_name = $parts[1];
                $this->last_name   = $parts[2];
            }
        }

        if (!empty($this->hobbies) && is_string($this->hobbies)) {
            $this->hobbies = explode(', ', $this->hobbies);
        }
    }

    /* ---------------- AUTHENTICATION METHODS ---------------- */

    /**
     * Finds user by username (email in this case)
     * @param string $username
     * @return static|null
     */
    public static function findByUsername($username)
    {
        return static::findOne(['email' => $username]);
    }

    /**
     * @inheritdoc
     */
    public static function findIdentity($id)
    {
        return static::findOne($id);
    }

    /**
     * @inheritdoc
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @inheritdoc
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        return static::findOne(['access_token' => $token]);
    }

    /**
     * @inheritdoc
     */
    public function getAuthKey()
    {
        return $this->auth_key;
    }

    /**
     * @inheritdoc
     */
    public function validateAuthKey($authKey)
    {
        return $this->getAuthKey() === $authKey;
    }

    public function validatePassword($password)
    {
        if (empty($this->password_hash)) {
            return false;
        }

        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    public function generateAuthKey()
    {
        $this->auth_key = Yii::$app->security->generateRandomString();
    }

    public function generateAccessToken()
    {
        $this->access_token = Yii::$app->security->generateRandomString(64);
    }
}
