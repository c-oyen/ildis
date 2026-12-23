<?php

namespace common\components;

use Yii;
use yii\db\Query;

/** The legal glossary staff edit at /administrasi/glosarium: sent to LibreTranslate and checked in review. */
class Glosarium
{
    private static array $memo = [];

    /** @return array<string, string> Indonesian term => translation; the built-in list until the table exists */
    public static function daftar(string $bahasa): array
    {
        if (isset(self::$memo[$bahasa])) {
            return self::$memo[$bahasa];
        }
        $rows = Yii::$app->db->getTableSchema('{{%glosarium}}') === null ? null
            : (new Query())->select(['terjemahan', 'istilah'])->from('{{%glosarium}}')->where(['bahasa' => $bahasa])->orderBy('istilah')->indexBy('istilah')->column();

        return self::$memo[$bahasa] = $rows ?: (TerjemahanMesin::GLOSARIUM[$bahasa] ?? []);
    }

    public static function lupakan(): void
    {
        self::$memo = [];
    }
}
