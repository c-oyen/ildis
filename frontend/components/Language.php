<?php

namespace frontend\components;

use Yii;
use yii\web\Cookie;

/**
 * Language of the public site. Indonesian is the source and the default;
 * visitors switch with ?lang=xx and the choice is kept in a cookie.
 */
class Language
{
    public const ALL = ['id' => 'Indonesia', 'en' => 'English', 'zh-CN' => '中文'];

    private const COOKIE = 'lang';

    /** Attached to the application's beforeRequest event. */
    public static function apply(): void
    {
        $request = Yii::$app->request;
        $chosen = $request->get('lang');
        if (is_string($chosen) && isset(self::ALL[$chosen])) {
            Yii::$app->response->cookies->add(new Cookie([
                'name' => self::COOKIE,
                'value' => $chosen,
                'expire' => time() + 31536000,
                'httpOnly' => true,
                'secure' => $request->isSecureConnection,
                'sameSite' => Cookie::SAME_SITE_LAX,
            ]));
        } else {
            $chosen = $request->cookies->getValue(self::COOKIE);
        }

        if (is_string($chosen) && isset(self::ALL[$chosen])) {
            Yii::$app->language = $chosen;
        }
    }
}
