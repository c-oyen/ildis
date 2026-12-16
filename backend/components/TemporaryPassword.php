<?php

namespace backend\components;

use common\models\User;
use Yii;
use yii\base\ActionFilter;

/**
 * A password handed out by the superadmin works for three days and only to choose a new one:
 * until then every page leads to "Ganti kata sandi". Attached to the whole application.
 */
class TemporaryPassword extends ActionFilter
{
    public const DAYS = 3;
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789'; // without characters that look alike

    public $except = ['akun/sandi', 'site/logout', 'site/error'];

    public function beforeAction($action)
    {
        // isset: the column is missing until the migration has run
        if (isset(Yii::$app->user->identity->temp_password_until)) {
            Yii::$app->response->redirect(['/akun/sandi']);

            return false;
        }

        return parent::beforeAction($action);
    }

    /** Sets a new random password, ends every session of the account, and returns the password to show once. */
    public static function assign(User $user): string
    {
        $groups = [];
        for ($i = 0; $i < 4; $i++) {
            $group = '';
            for ($j = 0; $j < 5; $j++) {
                $group .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $groups[] = $group;
        }
        $password = implode('-', $groups);
        $user->setPassword($password);
        $user->generateAuthKey();
        $user->temp_password_until = date('Y-m-d H:i:s', time() + self::DAYS * 86400);

        return $password;
    }
}
