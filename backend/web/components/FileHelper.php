<?php

namespace backend\web\components;

use Yii;

class FileHelper
{
    /**
     * Name under which an upload is stored in common/dokumen. Never the name of an existing file,
     * because that would replace the PDF of another document.
     */
    public static function sanitizeFilename($filename, $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'])
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            $extension = 'txt';
        }
        $base = preg_replace('/[^\pL\pN ()_.-]+/u', '-', mb_scrub(pathinfo($filename, PATHINFO_FILENAME)));
        // data_lampiran.dokumen_lampiran holds 255 characters
        $base = trim(mb_substr($base, 0, 200), ' .-') ?: 'dokumen';

        $folder = Yii::getAlias('@common/dokumen/');
        $name = "$base.$extension";
        for ($i = 2; file_exists($folder . $name); $i++) {
            $name = "$base-$i.$extension";
        }

        return $name;
    }

    /**
     * The editor puts a picture into the text itself, where it is too large for the column. Keeps each one
     * as a file in common/dokumen and leaves its address in the text.
     */
    public static function storeInlineImages(string $html): string
    {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

        return preg_replace_callback('~data:image/[a-z+.-]+;base64,([A-Za-z0-9+/=]++)~', static function ($match) use ($types) {
            $bytes = base64_decode($match[1]);
            $extension = $types[(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes)] ?? null;
            if ($extension === null) {
                return ''; // not a picture
            }
            $name = self::sanitizeFilename('foto-isi-' . date('Ymd-His') . ".$extension");
            if (file_put_contents(Yii::getAlias('@common/dokumen/') . $name, $bytes) === false) {
                throw new \RuntimeException("Foto $name tidak dapat disimpan.");
            }

            return '/common/dokumen/' . $name;
        }, $html) ?? $html;
    }
}
