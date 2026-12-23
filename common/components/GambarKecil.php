<?php

namespace common\components;

use Yii;

/**
 * Small WebP copies of uploaded pictures for lists and headers: a news photo sent from a phone is often 0.2-1 MB
 * but is shown a few hundred pixels wide. The copy is made with GD on first use, kept in @common/dokumen/kecil/
 * (Penyimpanan Berkas lists only files, so it skips the folder), and renamed when the original changes.
 */
class GambarKecil
{
    /** Smaller pictures are served as they are */
    private const MIN_BYTES = 40 * 1024;
    /** Larger pictures would need too much memory to decode in a page request */
    private const MAX_PIXELS = 25_000_000;

    /** URL path of a WebP copy at most $width pixels wide; the original's path when no copy can be made */
    public static function url(?string $name, int $width): string
    {
        $name = (string) $name;
        $original = '/common/dokumen/' . rawurlencode($name);
        $folder = Yii::getAlias('@common/dokumen/');
        // Names come from the database: only plain files of the folder
        if ($name === '' || basename($name) !== $name || $name[0] === '.' || !is_file($folder . $name)
            || filesize($folder . $name) < self::MIN_BYTES || !function_exists('imagewebp')) {
            return $original;
        }
        // The modification time is in the name, so a replaced picture gets a new copy
        $copy = substr(sha1($name . '|' . filemtime($folder . $name)), 0, 20) . "-$width.webp";
        if (!is_file($folder . 'kecil/' . $copy) && !self::buat($folder . $name, $folder . 'kecil/' . $copy, $width)) {
            return $original;
        }

        return '/common/dokumen/kecil/' . $copy;
    }

    private static function buat(string $path, string $target, int $width): bool
    {
        $info = @getimagesize($path);
        if (!$info || $info[0] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            return false;
        }
        $source = match ($info[2]) {
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
        if (!$source instanceof \GdImage) {
            return false;
        }
        $w = min($width, $info[0]);
        $h = max(1, (int) round($info[1] * $w / $info[0]));
        $copy = imagecreatetruecolor($w, $h);
        imagealphablending($copy, false);
        imagesavealpha($copy, true); // the emblem is a PNG with transparency
        imagecopyresampled($copy, $source, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);

        if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0775) && !is_dir(dirname($target))) {
            return false;
        }
        // Through a temporary file, so two visitors at once never see half a picture
        $tmp = $target . '.tmp-' . bin2hex(random_bytes(6));
        $done = imagewebp($copy, $tmp, 80) && rename($tmp, $target);
        if (is_file($tmp)) {
            @unlink($tmp);
        }

        return $done;
    }
}
