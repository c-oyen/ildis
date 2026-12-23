<?php

namespace backend\components;

use Yii;
use yii\base\ActionFilter;
use yii\web\MethodNotAllowedHttpException;

/**
 * Actions that delete or (un)publish only run on POST, where Yii checks the CSRF token.
 * Attached to the whole application, so a new controller cannot forget it.
 */
class PostOnly extends ActionFilter
{
    private const PATTERN = '/^(hapus|delete|active|inactive|publish|unpublish|generate-feed|jdihn)/';

    public function beforeAction($action)
    {
        if (preg_match(self::PATTERN, $action->id) && !Yii::$app->request->isPost) {
            Yii::$app->response->headers->set('Allow', 'POST');
            throw new MethodNotAllowedHttpException('Aksi ini hanya dapat dijalankan dari tombol di halaman admin.');
        }

        return parent::beforeAction($action);
    }
}
