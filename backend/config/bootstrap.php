<?php

use common\components\LoginLink;
use common\components\PasswordPolicy;
use yii\base\Event;
use yii\base\Model;

PasswordPolicy::attach('mdm\admin\models\form\Signup', 'password');
// New accounts use an allowed office mailbox
Event::on('mdm\admin\models\form\Signup', Model::EVENT_BEFORE_VALIDATE, static function (Event $event) {
    $problem = LoginLink::emailProblem((string) $event->sender->email);
    if ($problem !== null) {
        $event->sender->addError('email', $problem);
    }
});
PasswordPolicy::attach('mdm\admin\models\form\ResetPassword', 'password');
PasswordPolicy::attach('mdm\admin\models\form\ChangePassword', 'newPassword');
