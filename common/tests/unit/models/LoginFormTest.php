<?php

namespace common\tests\unit\models;

use Yii;
use common\models\LoginForm;
use common\fixtures\UserFixture;

/**
 * Login form test
 */
class LoginFormTest extends \Codeception\Test\Unit
{
    /**
     * @var \common\tests\UnitTester
     */
    protected $tester;

    /**
     * @return array
     */
    public function _fixtures()
    {
        return [
            'user' => [
                'class' => UserFixture::className(),
                'dataFile' => codecept_data_dir() . 'user.php'
            ]
        ];
    }

    public function testLoginNoUser()
    {
        $model = new LoginForm([
            'username' => 'not_existing_username',
            'password' => 'not_existing_password',
        ]);

        $this->assertFalse($model->login(), 'model should not login user');
        $this->assertTrue(Yii::$app->user->isGuest, 'user should not be logged in');
    }

    public function testLoginWrongPassword()
    {
        $model = new LoginForm([
            'username' => 'bayer.hudson',
            'password' => 'wrong_password',
        ]);

        $this->assertFalse($model->login(), 'model should not login user');
        $this->assertArrayHasKey('password', $model->errors, 'error message should be set');
        $this->assertTrue(Yii::$app->user->isGuest, 'user should not be logged in');
    }

    public function testLoginCorrect()
    {
        $model = new LoginForm([
            'username' => 'bayer.hudson',
            'password' => 'password_0',
        ]);

        $this->assertTrue($model->login(), 'model should login user');
        $this->assertArrayNotHasKey('password', $model->errors, 'error message should not be set');
        $this->assertFalse(Yii::$app->user->isGuest, 'user should be logged in');
    }
}
