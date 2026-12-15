<?php

namespace common\components;

/**
 * The visitor's cookie choice, made in the consent banner (opt-in: no choice means no).
 */
class Consent
{
    public const COOKIE = 'jdih_consent';

    public static function allowsAnalytics(): bool
    {
        // JavaScript writes this cookie. Yii's cookie collection drops cookies it did not sign, so read it directly.
        $raw = $_COOKIE[self::COOKIE] ?? null;
        $choice = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($choice)
            && ($choice['analytics'] ?? false) === true
            && ($_SERVER['HTTP_SEC_GPC'] ?? '') !== '1'; // Global Privacy Control
    }
}
