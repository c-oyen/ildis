<?php

namespace backend\components;

use backend\models\DataLampiran;
use backend\models\DokumenJdih;
use backend\web\components\FileHelper;
use common\components\PdfGabung;
use Yii;
use yii\db\Expression;
use yii\web\UploadedFile;

/**
 * The files of a document: PDFs, pictures and Office files. The portal shows them all. The JDIHN feed carries one
 * file per document (fileDownload, urlDownload): keJdihn(), which staff choose with kirimKeJdihn(), or all its PDFs
 * merged into one (gabungkan(), PdfGabung). A merged file is only sent while it matches its PDFs (PdfGabung::sumber).
 */
class Berkas
{
    /** Extensions a document file may have; UploadGuard checks that the content matches */
    public const JENIS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'docx', 'xlsx', 'pptx', 'odt', 'ods'];

    /** bangunGabungan() found nothing to do */
    public const GABUNGAN_SESUAI = 'Gabungan PDF sudah sesuai dengan berkasnya.';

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
        self::satuPdf((int) $main->id_dokumen);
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

    /** @return string[] absolute paths of the document's PDFs that are on disk, in DataLampiran::ORDER */
    public static function pathPdf(int $idDokumen): array
    {
        return array_values(array_filter(array_map(self::pathOf(...), DataLampiran::ofDocument($idDokumen)->select('dokumen_lampiran')->column())));
    }

    /**
     * What gabungkan() merges, in that order; for the preview staff see before they choose it.
     *
     * @param DataLampiran[] $files of one document, in DataLampiran::ORDER
     * @return array{file: DataLampiran, size: int}[]
     */
    public static function isiGabungan(array $files): array
    {
        $parts = [];
        foreach ($files as $file) {
            if (($path = self::pathOf($file->dokumen_lampiran)) !== null) {
                $parts[] = ['file' => $file, 'size' => (int) filesize($path)];
            }
        }

        return $parts;
    }

    /** Absolute path of a PDF of the folder, null when the name is no PDF there */
    private static function pathOf(?string $name): ?string
    {
        $path = Yii::getAlias('@common/dokumen/') . $name;

        // Names come from the database: only plain files of the folder, never a path elsewhere
        return self::isPdf($name) && basename((string) $name) === $name && is_file($path) ? $path : null;
    }

    /**
     * Staff choose to send all PDFs merged. Merges at once when plain PHP can; else the console does it within the hour.
     *
     * @return array{0: string, 1: string} flash type and message
     */
    public static function gabungkan(int $idDokumen): array
    {
        DokumenJdih::updateAll(['jdihn_gabung' => 1, 'jdihn_gabung_galat' => null], ['id' => $idDokumen]);

        return self::bangunGabungan($idDokumen, false);
    }

    /** Back to one PDF. The merged file stays on disk until deleted at Penyimpanan Berkas. */
    public static function satuPdf(int $idDokumen): void
    {
        $changed = DokumenJdih::updateAll(
            ['jdihn_gabung' => 0, 'jdihn_gabungan' => null, 'jdihn_gabungan_sumber' => null, 'jdihn_gabung_galat' => null],
            ['and', ['id' => $idDokumen], ['or', ['jdihn_gabung' => 1], ['not', ['jdihn_gabungan' => null]]]]
        );
        if ($changed) {
            self::sentuh($idDokumen);
        }
    }

    /**
     * After the files of a document changed: rebuild its merged file, if it sends one.
     *
     * @return array{0: string, 1: string}|null flash type and message, null when the document sends one PDF
     */
    public static function perbaruiGabungan(int $idDokumen): ?array
    {
        if (!DokumenJdih::find()->where(['id' => $idDokumen, 'jdihn_gabung' => 1])->exists()) {
            return null;
        }
        DokumenJdih::updateAll(['jdihn_gabung_galat' => null], ['id' => $idDokumen]);

        return self::bangunGabungan($idDokumen, false);
    }

    /**
     * Builds the merged file when it is missing or older than the PDFs.
     *
     * @param bool $console from the console: qpdf, larger limit, and the final word on errors
     * @return array{0: string, 1: string} flash type and message
     */
    public static function bangunGabungan(int $idDokumen, bool $console): array
    {
        $doc = DokumenJdih::find()->select(['id', 'jdihn_gabung', 'jdihn_gabungan', 'jdihn_gabungan_sumber'])->where(['id' => $idDokumen])->one();
        if ($doc === null || !$doc->jdihn_gabung) {
            return ['info', 'Dokumen ini mengirim satu PDF ke JDIHN.'];
        }
        $paths = self::pathPdf($idDokumen);
        if (count($paths) < 2) {
            self::satuPdf($idDokumen);

            return ['warning', 'Penggabungan dimatikan: dokumen ini kurang dari dua PDF. JDIHN menerima PDF-nya saja.'];
        }
        $folder = Yii::getAlias('@common/dokumen/');
        $sumber = PdfGabung::sumber($paths);
        if ($doc->jdihn_gabungan && $doc->jdihn_gabungan_sumber === $sumber && is_file($folder . $doc->jdihn_gabungan)) {
            return ['success', self::GABUNGAN_SESUAI];
        }
        // A name of its own, never an existing file of someone else; kept for later rebuilds
        $name = $doc->jdihn_gabungan ?: FileHelper::sanitizeFilename("jdihn-gabungan-{$idDokumen}.pdf", ['pdf']);

        $error = PdfGabung::gabung($paths, $folder . $name, $console);
        if ($error === null) {
            DokumenJdih::updateAll(['jdihn_gabungan' => $name, 'jdihn_gabungan_sumber' => $sumber, 'jdihn_gabung_galat' => null], ['id' => $idDokumen]);
            self::sentuh($idDokumen);

            return ['success', count($paths) . ' PDF digabung menjadi satu berkas untuk JDIHN.'];
        }
        if ($error === PdfGabung::PERLU_QPDF) {
            return ['info', 'PDF ini besar atau memakai kompresi baru, jadi server menggabungkannya otomatis paling lambat satu jam lagi. Sementara itu JDIHN menerima PDF pertama.'];
        }
        DokumenJdih::updateAll(['jdihn_gabung_galat' => mb_substr($error, 0, 500)], ['id' => $idDokumen]);

        return ['error', "Penggabungan gagal: $error JDIHN tetap menerima PDF pertama."];
    }

    /**
     * @return array{state: string, pdfs: int, file: ?string, size: ?int, time: ?int, galat: ?string}
     *   state: satu (one PDF), siap (merged file is sent), antri (waiting for the console), galat (failed)
     */
    public static function statusGabungan(int $idDokumen): array
    {
        $doc = DokumenJdih::find()->select(['jdihn_gabung', 'jdihn_gabungan', 'jdihn_gabungan_sumber', 'jdihn_gabung_galat'])
            ->where(['id' => $idDokumen])->asArray()->one();
        $paths = self::pathPdf($idDokumen);
        $status = ['state' => 'satu', 'pdfs' => count($paths), 'file' => null, 'size' => null, 'time' => null, 'galat' => null];
        if (empty($doc['jdihn_gabung'])) {
            return $status;
        }
        $path = $doc['jdihn_gabungan'] ? Yii::getAlias('@common/dokumen/') . $doc['jdihn_gabungan'] : null;
        if ($path && is_file($path) && $doc['jdihn_gabungan_sumber'] === PdfGabung::sumber($paths)) {
            return ['state' => 'siap', 'file' => $doc['jdihn_gabungan'], 'size' => filesize($path), 'time' => filemtime($path)] + $status;
        }

        return ['state' => $doc['jdihn_gabung_galat'] ? 'galat' : 'antri', 'galat' => $doc['jdihn_gabung_galat']] + $status;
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

    /**
     * Options of the kartik FileInput that picks files; checks type, size and count in the browser before sending.
     * site.js lists the picked files under it (data-pratinjau).
     *
     * @param bool $pdfKeJdihn the first PDF picked becomes the file JDIHN gets (the document has no PDF yet)
     */
    public static function picker(bool $multiple = true, bool $pdfKeJdihn = false): array
    {
        return [
            'options' => [
                'multiple' => $multiple,
                'accept' => '.' . implode(',.', self::JENIS),
                'data-pratinjau' => implode(',', self::JENIS),
                'data-maks' => self::bytes(ini_get('upload_max_filesize')),
                'data-maks-total' => self::bytes(ini_get('post_max_size')),
                'data-jdihn' => $pdfKeJdihn ? '1' : '0',
            ],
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
