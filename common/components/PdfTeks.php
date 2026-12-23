<?php

namespace common\components;

use Yii;

/**
 * Reads the text of a PDF page by page with poppler (pdftotext); pages without a text layer (scans) are read with
 * Tesseract OCR (Indonesian model). Console only: see Proses. Packages: poppler-utils, tesseract, tesseract-langpack-ind.
 */
class PdfTeks
{
    public const MAKS_HALAMAN = 300;
    /** A page with fewer letters than this is treated as a scan */
    private const MIN_HURUF = 40;
    private const BIN = '/usr/bin/';

    public static function tersedia(): bool
    {
        return function_exists('proc_open') && is_executable(self::BIN . 'pdftotext') && is_executable(self::BIN . 'pdfinfo');
    }

    public static function bisaOcr(): bool
    {
        return is_executable(self::BIN . 'pdftoppm') && is_executable(self::BIN . 'tesseract');
    }

    /**
     * @return array{halaman: array<int, string>, ocr: int} page number => text, and how many pages needed OCR
     * @throws \RuntimeException with a message for staff (no server paths)
     */
    public static function baca(string $path, int $maksHalaman = self::MAKS_HALAMAN): array
    {
        if (!self::tersedia()) {
            throw new \RuntimeException('Paket poppler-utils belum terpasang di server (runbook Section 8.13).');
        }
        [$code, $info] = Proses::jalankan([self::BIN . 'pdfinfo', $path], 30);
        if ($code !== 0 || !preg_match('/^Pages:\s+(\d+)/m', $info, $m)) {
            throw new \RuntimeException('PDF tidak dapat dibuka. Mungkin rusak atau dikunci kata sandi.');
        }
        $pages = (int) $m[1];
        if ($pages < 1 || $pages > $maksHalaman) {
            throw new \RuntimeException("PDF berisi $pages halaman; batasnya $maksHalaman.");
        }

        $hasil = [];
        $ocr = 0;
        $tmp = null;
        try {
            for ($p = 1; $p <= $pages; $p++) {
                [, $teks] = Proses::jalankan([self::BIN . 'pdftotext', '-f', (string) $p, '-l', (string) $p, '-enc', 'UTF-8', '-nopgbrk', $path, '-'], 60);
                if (mb_strlen(preg_replace('/[^\p{L}]+/u', '', $teks) ?? '') < self::MIN_HURUF) {
                    if (!self::bisaOcr()) {
                        throw new \RuntimeException('Halaman ' . $p . ' berupa hasil pindai, tetapi Tesseract belum terpasang di server.');
                    }
                    $tmp ??= self::folderSementara();
                    $teks = self::ocr($path, $p, $tmp);
                    $ocr++;
                }
                $hasil[$p] = $teks;
            }
        } finally {
            if ($tmp !== null) {
                array_map('unlink', glob($tmp . '/*') ?: []);
                @rmdir($tmp);
            }
        }

        return ['halaman' => $hasil, 'ocr' => $ocr];
    }

    private static function ocr(string $path, int $page, string $tmp): string
    {
        $image = $tmp . '/halaman';
        [$code] = Proses::jalankan([self::BIN . 'pdftoppm', '-f', (string) $page, '-l', (string) $page, '-r', '300', '-gray', '-png', '-singlefile', $path, $image], 120);
        if ($code !== 0 || !is_file($image . '.png')) {
            throw new \RuntimeException("Halaman $page tidak dapat diubah menjadi gambar untuk OCR.");
        }
        [$code, $teks] = Proses::jalankan([self::BIN . 'tesseract', $image . '.png', 'stdout', '-l', 'ind'], 180);
        @unlink($image . '.png');
        if ($code !== 0) {
            throw new \RuntimeException("OCR halaman $page gagal.");
        }

        return $teks;
    }

    private static function folderSementara(): string
    {
        $dir = Yii::getAlias('@runtime') . '/ocr-' . bin2hex(random_bytes(8));
        if (!mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException('Folder sementara OCR tidak dapat dibuat.');
        }

        return $dir;
    }
}
