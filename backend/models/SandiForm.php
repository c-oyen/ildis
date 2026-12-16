<?php

namespace backend\models;

use common\components\PasswordPolicy;
use Yii;
use yii\base\Model;

/** The signed-in user chooses a new password. */
class SandiForm extends Model
{
    public $lama;
    public $baru;
    public $ulangi;

    public function rules()
    {
        return [
            [['lama', 'baru', 'ulangi'], 'required'],
            [['lama', 'baru', 'ulangi'], 'string'],
            ['lama', function (string $attribute) {
                if (!Yii::$app->user->identity->validatePassword($this->lama)) {
                    $this->addError($attribute, 'Kata sandi lama salah.');
                }
            }],
            ['baru', function (string $attribute) {
                $problem = $this->baru === $this->lama
                    ? 'Kata sandi baru harus berbeda dari yang lama.'
                    : PasswordPolicy::problem($this->baru, Yii::$app->user->identity->username);
                if ($problem !== null) {
                    $this->addError($attribute, $problem);
                }
            }],
            ['ulangi', 'compare', 'compareAttribute' => 'baru', 'message' => 'Kedua kata sandi baru tidak sama.'],
        ];
    }

    public function attributeLabels()
    {
        return ['lama' => 'Kata sandi lama', 'baru' => 'Kata sandi baru', 'ulangi' => 'Ulangi kata sandi baru'];
    }
}
