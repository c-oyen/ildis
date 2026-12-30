<?php

namespace common\components;

use Yii;
use yii\web\NotFoundHttpException;

class SafeDownload
{
    private static $allowedBasePaths = [
        '@common/dokumen',
        '@common/uploads',
    ];

    /** Internal Nginx prefixes for X-Accel-Redirect when NGINX_X_ACCEL=1 */
    private static $internalPrefixes = [
        '@common/dokumen' => '/_internal/dokumen/',
        '@common/uploads' => '/_internal/uploads/',
    ];

    private static $allowedExtensions = [
        'pdf', 'jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'doc', 'docx',
        'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'rtf', 'odt', 'ods', 'zip', 'brf',
    ];

    public static function sendFile($baseAlias, $filename)
    {
        if (!in_array($baseAlias, self::$allowedBasePaths, true)) {
            throw new NotFoundHttpException('Direktori tidak diizinkan.');
        }

        $basePath = Yii::getAlias($baseAlias);
        $realBasePath = realpath($basePath);

        if ($realBasePath === false) {
            throw new NotFoundHttpException('Direktori tidak ditemukan.');
        }

        $filename = basename((string) $filename);

        if ($filename === '' || $filename === '.' || $filename === '..') {
            throw new NotFoundHttpException('Nama file tidak valid.');
        }

        $fullPath = $realBasePath . DIRECTORY_SEPARATOR . $filename;
        $realFilePath = realpath($fullPath);

        if ($realFilePath === false || !is_file($realFilePath)) {
            throw new NotFoundHttpException('File tidak ditemukan.');
        }

        if (!str_starts_with($realFilePath, $realBasePath . DIRECTORY_SEPARATOR)) {
            throw new NotFoundHttpException('Akses file ditolak.');
        }

        $ext = strtolower(pathinfo($realFilePath, PATHINFO_EXTENSION));
        if (!in_array($ext, self::$allowedExtensions, true)) {
            throw new NotFoundHttpException('Tipe file tidak diizinkan.');
        }

        if (self::usesXAccel() && isset(self::$internalPrefixes[$baseAlias])) {
            return self::sendViaXAccel(self::$internalPrefixes[$baseAlias], $realFilePath, $filename, $ext);
        }

        if ($ext === 'brf') {
            $response = Yii::$app->response->sendFile($realFilePath, $filename, [
                'mimeType' => 'text/plain; charset=US-ASCII',
                'inline' => false,
            ]);
            $response->headers->set('X-Content-Type-Options', 'nosniff');

            return $response;
        }

        return Yii::$app->response->sendFile($realFilePath);
    }

    /** True when the web server is configured to serve internal X-Accel-Redirect paths. */
    public static function usesXAccel(): bool
    {
        $flag = strtolower(trim((string) getenv('NGINX_X_ACCEL')));

        return in_array($flag, ['1', 'true', 'yes', 'on'], true);
    }

    private static function sendViaXAccel(string $prefix, string $realFilePath, string $filename, string $ext)
    {
        $response = Yii::$app->response;
        $mime = $ext === 'brf'
            ? 'text/plain; charset=US-ASCII'
            : (\yii\helpers\FileHelper::getMimeTypeByExtension($realFilePath) ?: 'application/octet-stream');

        $safeHeaderName = str_replace(['"', "\r", "\n", '\\'], '', $filename);
        $response->headers->set('Content-Type', $mime);
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $safeHeaderName . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Accel-Redirect', $prefix . rawurlencode($filename));
        $response->format = \yii\web\Response::FORMAT_RAW;
        $response->content = '';

        return $response;
    }
}