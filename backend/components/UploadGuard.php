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
    /** Office files are ZIP packages: extension => the part every real one holds (ODF: its "mimetype" entry) */
    private const OFFICE = [
        'docx' => 'word/document.xml', 'xlsx' => 'xl/workbook.xml', 'pptx' => 'ppt/presentation.xml',
        'odt' => 'application/vnd.oasis.opendocument.text', 'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
    ];

    public function beforeAction($action)
    {
        if (Yii::$app->errorHandler->exception !== null) {
            return parent::beforeAction($action); // the error page of a rejected upload
        }
        // Over post_max_size PHP drops the whole form, which would come back empty or fail the CSRF check
        if ($_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
            && str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data')) {
            throw new BadRequestHttpException('Berkas yang dikirim terlalu besar (' . Berkas::batas() . '). Kembali ke halaman sebelumnya dan kirim lebih sedikit atau lebih kecil.');
        }
        foreach ($_FILES as $field) {
            $names = $paths = $errors = [];
            $name = (array) $field['name'];
            $path = (array) $field['tmp_name'];
            $error = (array) $field['error'];
            array_walk_recursive($name, static function ($value) use (&$names) { $names[] = (string) $value; });
            array_walk_recursive($path, static function ($value) use (&$paths) { $paths[] = (string) $value; });
            array_walk_recursive($error, static function ($value) use (&$errors) { $errors[] = (int) $value; });
            foreach ($paths as $i => $file) {
                if (in_array($errors[$i], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
                    throw new BadRequestHttpException("Berkas \"{$names[$i]}\" terlalu besar (" . Berkas::batas() . '). Kembali ke halaman sebelumnya dan pilih berkas yang lebih kecil.');
                }
                if ($file !== '' && !self::matches($file, $names[$i])) {
                    Yii::warning("Rejected upload: {$names[$i]}", 'auth');
                    throw new BadRequestHttpException("Berkas \"{$names[$i]}\" bukan PDF, gambar, atau dokumen Office yang valid, atau berisi makro. Kembali ke halaman sebelumnya dan pilih berkas lain.");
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

        if (isset(self::OFFICE[$extension])) {
            return self::isOffice($file, self::OFFICE[$extension]);
        }

        // Phones and browsers save PNG or WebP pictures as .jpg; browsers show them anyway
        return isset(self::IMAGES[$extension]) && in_array(mime_content_type($file), self::IMAGES, true);
    }

    /** A real Word, Excel, PowerPoint or OpenDocument package without macros (the public download them) */
    private static function isOffice(string $file, string $mark): bool
    {
        $zip = new \ZipArchive();
        if ($zip->open($file, \ZipArchive::RDONLY) !== true) {
            return false;
        }
        $ok = str_starts_with($mark, 'application/')
            ? $zip->getFromName('mimetype') === $mark
            : $zip->locateName($mark) !== false && $zip->locateName('[Content_Types].xml') !== false;
        for ($i = 0; $ok && $i < $zip->numFiles; $i++) {
            $name = strtolower((string) $zip->getNameIndex($i));
            $ok = !str_ends_with($name, 'vbaproject.bin') && !str_starts_with($name, 'basic/') && !str_starts_with($name, 'scripts/');
        }
        $zip->close();

        return $ok;
    }
}
