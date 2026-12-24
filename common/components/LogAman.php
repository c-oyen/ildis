<?php

namespace common\components;

use Yii;
use yii\log\FileTarget;

/**
 * app.log without secrets. Yii's own target adds $_POST, $_COOKIE, $_SESSION and $_SERVER to every warning: passwords,
 * session ids and, on the console, the settings of .env. This one keeps what helps to find an error: address, user, page.
 */
class LogAman extends FileTarget
{
    public $logVars = [];

    public function getMessagePrefix($message)
    {
        $request = Yii::$app->request;
        if (!$request instanceof \yii\web\Request) {
            return '[console]';
        }
        $user = Yii::$app->has('user', true) ? Yii::$app->user : null;
        $id = $user !== null && ($identity = $user->getIdentity(false)) ? $identity->getId() : '-';

        // No query string: it can hold a sign-in link or what a visitor searched for
        return "[{$request->userIP}][$id][{$request->method} /" . ltrim(explode('?', (string) ($_SERVER['REQUEST_URI'] ?? ''))[0], '/') . ']';
    }
}
