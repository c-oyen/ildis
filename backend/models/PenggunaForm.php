<?php

namespace backend\models;

use common\components\Access;
use common\components\LoginLink;
use common\models\User;
use Yii;
use yii\base\Model;

/** Name, e-mail and role of an account. The name cannot change later: the audit trail refers to it. */
class PenggunaForm extends Model
{
    public $username;
    public $email;
    public $peran;

    private ?User $user;

    public function __construct(?User $user = null, $config = [])
    {
        $this->user = $user;
        if ($user !== null) {
            $this->username = $user->username;
            $this->email = $user->email;
            $this->peran = array_key_first(Yii::$app->authManager->getRolesByUser($user->id));
        }
        parent::__construct($config);
    }

    public function scenarios()
    {
        return [self::SCENARIO_DEFAULT => $this->user === null ? ['username', 'email', 'peran'] : ['email', 'peran']];
    }

    public function rules()
    {
        return [
            [['username', 'email'], 'trim'],
            [['username', 'email', 'peran'], 'required'],
            ['username', 'match', 'pattern' => '/^[a-z0-9._-]{3,50}$/i', 'message' => 'Pakai 3 sampai 50 huruf, angka, titik, garis bawah, atau tanda hubung, tanpa spasi.'],
            ['username', 'unique', 'targetClass' => User::class, 'message' => 'Nama pengguna ini sudah dipakai.'],
            ['email', 'string', 'max' => 255],
            ['email', function (string $attribute) {
                $problem = LoginLink::emailProblem((string) $this->email);
                if ($problem !== null && ($this->user === null || $this->email !== $this->user->email)) {
                    $this->addError($attribute, $problem);
                }
            }],
            ['email', 'unique', 'targetClass' => User::class, 'message' => 'Email ini sudah dipakai akun lain.',
                'filter' => $this->user === null ? null : ['<>', 'id', $this->user->id]],
            ['peran', 'in', 'range' => array_keys(Access::roles())],
        ];
    }

    public function attributeLabels()
    {
        return ['username' => 'Nama pengguna', 'email' => 'Email kantor', 'peran' => 'Peran'];
    }
}
