<?php

namespace common\components;

use yii\base\Event;
use yii\base\Model;

/**
 * Passwords of admin accounts (NIST SP 800-63B-4): length counts, not the mix of characters.
 */
class PasswordPolicy
{
    public const MIN_LENGTH = 15;

    /** @return string|null what is wrong, or null */
    public static function problem(string $password, string $username = ''): ?string
    {
        if (mb_strlen($password) < self::MIN_LENGTH) {
            return 'Kata sandi minimal ' . self::MIN_LENGTH . ' karakter. Gunakan beberapa kata yang mudah Anda ingat.';
        }
        if ($username !== '' && mb_stripos($password, $username) !== false) {
            return 'Kata sandi tidak boleh memuat nama pengguna.';
        }
        if (count(array_unique(mb_str_split($password))) < 5) {
            return 'Kata sandi terlalu mudah ditebak.';
        }

        return null;
    }

    /** Adds the policy to a form of the admin module, whose own rule accepts 6 characters. */
    public static function attach(string $formClass, string $attribute): void
    {
        Event::on($formClass, Model::EVENT_BEFORE_VALIDATE, static function (Event $event) use ($attribute) {
            $form = $event->sender;
            $problem = self::problem((string) $form->$attribute, (string) ($form->username ?? ''));
            if ($problem !== null) {
                $form->addError($attribute, $problem);
            }
        });
    }
}
