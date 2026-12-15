<?php

namespace common\components;

use Yii;

/**
 * Sign-ins and failed sign-ins, written to backend/runtime/logs/auth.log (never passwords).
 */
class AuthLogger
{
    /**
     * @param string $event Short event name, e.g. login
     * @param array<string, mixed> $context
     */
    public static function log(string $event, array $context = []): void
    {
        unset($context['password'], $context['password_hash'], $context['password_reset_token']);

        $payload = array_merge([
            'event' => $event,
            'app' => Yii::$app->id ?? null,
            'user' => Yii::$app->has('user') && !Yii::$app->user->isGuest ? Yii::$app->user->identity->username : null,
            'remote_addr' => Yii::$app->request->userIP ?? null,
        ], $context);

        Yii::warning($payload, 'auth');
    }
}
