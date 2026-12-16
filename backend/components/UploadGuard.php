<?php

namespace backend\components;

use Yii;
use yii\base\ActionFilter;
use yii\web\BadRequestHttpException;

/**
 * Accepts an upload only when its content is what the extension says. The folder is public, and the file
 * pickers check names in the browser only. Attached to the whole application, like PostOnly.
 */
class UploadGuard extends ActionFilter
{
    private const IMAGES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];

    public function beforeAction($action)
    {
        if (Yii::$app->errorHandler->exception !== null) {
            return parent::beforeAction($action); // the error page of a rejected upload
        }
        foreach ($_FILES as $field) {
            $names = $paths = [];
            $name = (array) $field['name'];
            $path = (array) $field['tmp_name'];
            array_walk_recursive($name, static function ($value) use (&$names) { $names[] = (string) $value; });
            array_walk_recursive($path, static function ($value) use (&$paths) { $paths[] = (string) $value; });
            foreach ($paths as $i => $file) {
                if ($file !== '' && !self::matches($file, $names[$i])) {
                    Yii::warning("Rejected upload: {$names[$i]}", 'auth');
                    throw new BadRequestHttpException("Berkas \"{$names[$i]}\" bukan PDF atau gambar yang valid. Kembali ke halaman sebelumnya dan pilih berkas lain.");
                }
            }
        }

        return parent::beforeAction($action);
    }

    public static function matches(string $file, string $name): bool
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($extension === 'pdf') {
            // Some scanners write a few bytes before the signature; PDF readers accept 1024
            return str_contains((string) file_get_contents($file, false, null, 0, 1024), '%PDF-');
        }

        // Phones and browsers save PNG or WebP pictures as .jpg; browsers show them anyway
        return isset(self::IMAGES[$extension]) && in_array(mime_content_type($file), self::IMAGES, true);
    }
}
