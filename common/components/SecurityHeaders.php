<?php

namespace common\components;

use Yii;
use yii\base\Event;
use yii\web\Response;

/**
 * Content-Security-Policy of the pages PHP builds. Nginx adds its own policy only to responses without one
 * (files, downloads), so a page carries one policy. An injected <script> has no nonce and does not run on the public site.
 */
class SecurityHeaders
{
    private static ?string $nonce = null;

    /** Random value that marks our own inline script. */
    public static function nonce(): string
    {
        return self::$nonce ??= base64_encode(random_bytes(16));
    }

    /** Attached to the response's beforeSend event of both web applications. */
    public static function send(Event $event): void
    {
        /** @var Response $response */
        $response = $event->sender;
        // The debug error page is full of inline code
        if ($response->format === Response::FORMAT_HTML && !YII_DEBUG) {
            $policy = Yii::$app->id === 'app-backend' ? self::adminPolicy() : self::publicPolicy();
            $response->headers->set('Content-Security-Policy', implode('; ', $policy));
        }
    }

    private static function publicPolicy(): array
    {
        // Same test as the view that prints the measurement ID
        $analytics = preg_match('/^G-(?!X+$)[A-Z0-9]+$/i', (string) (Yii::$app->params['ga.measurementId'] ?? ''));

        return [
            "default-src 'none'",
            "script-src 'self' 'nonce-" . self::nonce() . "'" . ($analytics ? ' https://www.googletagmanager.com' : ''),
            "style-src 'self'",
            "style-src-attr 'unsafe-inline'", // bar lengths, and the layout of news articles
            "img-src 'self' data: https:",
            "font-src 'self'",
            "manifest-src 'self'",
            "worker-src 'self'", // the service worker at /sw.js
            "connect-src 'self'" . ($analytics ? ' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com' : ''),
            "frame-src 'self'", // PDF preview
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];
    }

    private static function adminPolicy(): array
    {
        $recaptcha = empty(Yii::$app->params['recaptcha.enabled']) ? '' : ' https://www.google.com https://www.gstatic.com';

        return [
            "default-src 'self'",
            // shortcut: Yii and the Kartik widgets print inline scripts; a nonce needs those widgets replaced first
            "script-src 'self' 'unsafe-inline'" . $recaptcha,
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https:",
            "connect-src 'self'" . $recaptcha,
            "frame-src 'self'" . $recaptcha,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];
    }
}
