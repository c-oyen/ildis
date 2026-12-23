<?php

namespace backend\components;

use backend\models\DataLampiran;
use backend\models\DokumenJdih;
use backend\web\components\FileHelper;
use Yii;
use yii\db\Expression;
use yii\web\UploadedFile;

/**
 * The files of a document: PDFs, pictures and Office files. The portal shows them all. The JDIHN feed carries one
 * file per document (fileDownload, urlDownload): keJdihn(), which staff choose with kirimKeJdihn().
 */
class Berkas
{
    /** Extensions a document file may have; UploadGuard checks that the content matches */
    public const JENIS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'docx', 'xlsx', 'pptx', 'odt', 'ods'];

    /**
     * Stores uploads after the files the document already has, so the first PDF of a new document goes to JDIHN.
     *
     * @param UploadedFile[] $uploads
     * @return string[] one line per file that could not be stored
     */
    public static function simpan(int $idDokumen, array $uploads, string $judul = '', string $deskripsi = ''): array
    {
        if ($uploads === []) {
            return [];
        }
        $errors = [];
        $urutan = (int) DataLampiran::find()->where(['id_dokumen' => $idDokumen])->max('urutan');
        foreach ($uploads as $upload) {
            $file = new DataLampiran([
                'id_dokumen' => $idDokumen,
                // One title cannot name several files; each then keeps its own name
                'judul_lampiran' => count($uploads) === 1 && trim($judul) !== '' ? trim($judul) : mb_substr(pathinfo($upload->name, PATHINFO_FILENAME), 0, 255),
                'deskripsi_lampiran' => trim($deskripsi) === '' ? null : trim($deskripsi),
                'urutan' => ++$urutan,
            ]);
            $error = self::taruh($file, $upload);
            if ($error === null && !$file->save()) {
                @unlink(Yii::getAlias('@common/dokumen/') . $file->dokumen_lampiran);
                $error = "Berkas \"{$upload->name}\": " . implode(' ', $file->getErrorSummary(true));
            }
            if ($error !== null) {
                $errors[] = $error;
            }
        }
        self::sentuh($idDokumen);

        return $errors;
    }

    /**
     * Puts an upload in the public folder under a new name and points the file row at it; does not save the row.
     * The old file stays on disk: related documents may link to it by name.
     *
     * @return string|null what went wrong
     */
    public static function taruh(DataLampiran $file, UploadedFile $upload): ?string
    {
        if (!in_array(strtolower(pathinfo($upload->name, PATHINFO_EXTENSION)), self::JENIS, true)) {
            return "Berkas \"{$upload->name}\" tidak dapat diunggah. Yang diterima: " . strtoupper(implode(', ', self::JENIS)) . '.';
        }
        $name = FileHelper::sanitizeFilename($upload->name, self::JENIS);
        if (!$upload->saveAs(Yii::getAlias('@common/dokumen/') . $name)) {
            return "Berkas \"{$upload->name}\" gagal disimpan. Coba lagi; bila tetap gagal, hubungi pengelola server.";
        }
        $file->dokumen_lampiran = $name;
        $file->url_lampiran = null; // the feed builds the address of a file held here; this column is for links to other sites

        return null;
    }

    /** Makes a PDF the file JDIHN gets by numbering the document's files again, this one first. */
    public static function kirimKeJdihn(DataLampiran $main): void
    {
        $others = DataLampiran::ofDocument((int) $main->id_dokumen)->select('id')->andWhere(['<>', 'id', $main->id])->column();
        foreach (array_merge([$main->id], $others) as $i => $id) {
            DataLampiran::updateAll(['urutan' => $i + 1], ['id' => $id]);
        }
        self::sentuh((int) $main->id_dokumen);
    }

    /** JDIHN fetches a document again when its last_updated changes; the file it gets may have changed. */
    public static function sentuh(int $idDokumen): void
    {
        DokumenJdih::updateAll(['updated_at' => new Expression('NOW()')], ['id' => $idDokumen]);
    }

    public static function isPdf(?string $name): bool
    {
        return strtolower(pathinfo((string) $name, PATHINFO_EXTENSION)) === 'pdf';
    }

    /**
     * @param DataLampiran[] $files of one document, in DataLampiran::ORDER
     * @return DataLampiran|null the file the JDIHN feed sends: the first PDF, else the first file (as JdihnFeed)
     */
    public static function keJdihn(array $files): ?DataLampiran
    {
        $named = array_filter($files, static fn ($file) => (string) $file->dokumen_lampiran !== '');
        foreach ($named as $file) {
            if (self::isPdf($file->dokumen_lampiran)) {
                return $file;
            }
        }

        return reset($named) ?: null;
    }

    /** Old fa-* icon name for a file (site.css draws them) */
    public static function ikon(?string $name): string
    {
        return match (strtolower(pathinfo((string) $name, PATHINFO_EXTENSION))) {
            'pdf' => 'fa-file-pdf-o',
            'jpg', 'jpeg', 'png', 'webp' => 'fa-file-image-o',
            'docx', 'odt' => 'fa-file-word-o',
            'xlsx', 'ods' => 'fa-file-excel-o',
            'pptx' => 'fa-file-powerpoint-o',
            default => 'fa-file-o',
        };
    }

    /** Options of the kartik FileInput that picks files; checks type, size and count in the browser before sending. */
    public static function picker(bool $multiple = true): array
    {
        return [
            'options' => ['multiple' => $multiple, 'accept' => '.' . implode(',.', self::JENIS)],
            'pluginOptions' => [
                'allowedFileExtensions' => self::JENIS,
                'showUpload' => false,
                'showPreview' => false,
                'maxFileSize' => intdiv(self::bytes(ini_get('upload_max_filesize')), 1024), // KB
                'maxFileCount' => $multiple ? (int) ini_get('max_file_uploads') : 1,
                'msgSizeTooLarge' => 'Berkas "{name}" ({size} KB) melebihi batas {maxSize} KB.',
            ],
        ];
    }

    /** e.g. "maksimal 50 MB per berkas, 100 MB sekali kirim" */
    public static function batas(): string
    {
        $mb = static fn (string $key) => round(self::bytes(ini_get($key)) / 1048576);

        return sprintf('maksimal %d MB per berkas, %d MB sekali kirim', $mb('upload_max_filesize'), $mb('post_max_size'));
    }

    /** Bytes of a php.ini size such as "50M" */
    public static function bytes(string|false $value): int
    {
        $value = trim((string) $value);
        $number = (int) $value;

        return match (strtoupper(substr($value, -1))) {
            'G' => $number * 1073741824,
            'M' => $number * 1048576,
            'K' => $number * 1024,
            default => $number,
        };
    }
}
