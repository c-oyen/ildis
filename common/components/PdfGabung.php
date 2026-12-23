<?php

namespace common\components;

use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use Yii;

/**
 * Merges PDFs into one file, keeping text and vector content (pages are copied, not rendered as pictures).
 *
 * Two engines. qpdf reads every PDF and streams large ones, but needs proc_open, which php-fpm forbids on the servers:
 * only the console (cron, php yii berkas/gabung) uses it. FPDI runs in plain PHP, so the admin can merge at once,
 * but its free parser cannot read PDFs with compressed cross-reference tables (most PDF 1.5+ files): those, and
 * anything over the web limits, are left to the console (PERLU_QPDF).
 */
class PdfGabung
{
    /** Returned when only qpdf can do it; not an error */
    public const PERLU_QPDF = 'perlu-qpdf';

    /** In a web request: memory_limit is 256M and the admin waits */
    public const BATAS_WEB = 25 * 1024 * 1024;
    private const HALAMAN_WEB = 500;
    /** From the console with qpdf */
    public const BATAS = 500 * 1024 * 1024;
    private const WAKTU = 300; // seconds qpdf may run

    private const QPDF = ['/usr/bin/qpdf', '/usr/local/bin/qpdf', '/opt/homebrew/bin/qpdf'];

    /**
     * Changes when a PDF is added, removed, reordered or replaced: a merged file is only sent while it matches.
     *
     * @param string[] $paths
     */
    public static function sumber(array $paths): string
    {
        clearstatcache();
        $parts = array_map(static fn ($path) => basename($path) . '|' . (int) @filesize($path) . '|' . (int) @filemtime($path), $paths);

        return hash('sha256', implode("\n", $parts));
    }

    public static function bisaQpdf(): bool
    {
        return self::qpdf() !== null;
    }

    /**
     * Writes the merged file through a temporary file, so a reader never gets half a file.
     *
     * @param string[] $paths absolute paths, in order
     * @param bool $console true from the console: qpdf when available, the larger limit
     * @return string|null null when done, PERLU_QPDF, or the reason it failed
     */
    public static function gabung(array $paths, string $target, bool $console): ?string
    {
        if (count($paths) < 2) {
            return 'Perlu dua PDF atau lebih.';
        }
        $size = array_sum(array_map(static fn ($path) => is_file($path) ? filesize($path) : 0, $paths));
        if ($size > self::BATAS) {
            return 'Total ukuran PDF melebihi ' . Yii::$app->formatter->asShortSize(self::BATAS) . '.';
        }
        $qpdf = $console ? self::qpdf() : null;
        if ($qpdf === null && $size > self::BATAS_WEB) {
            return self::PERLU_QPDF;
        }

        $tmp = $target . '.tmp-' . bin2hex(random_bytes(6));
        try {
            $error = $qpdf ? self::withQpdf($qpdf, $paths, $tmp) : self::withFpdi($paths, $tmp, $console);
            if ($error !== null) {
                return $error;
            }
            $head = (string) @file_get_contents($tmp, false, null, 0, 5);
            if ($head !== '%PDF-') {
                return 'Hasil gabungan bukan PDF yang valid.';
            }

            return rename($tmp, $target) ? null : 'Hasil gabungan tidak dapat disimpan.';
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    private static function qpdf(): ?string
    {
        if (!function_exists('proc_open')) {
            return null;
        }
        foreach (self::QPDF as $bin) {
            if (is_executable($bin)) {
                return $bin;
            }
        }

        return null;
    }

    /** No shell: the arguments go to qpdf as they are. Paths are absolute, so none can pass for an option. */
    private static function withQpdf(string $bin, array $paths, string $out): ?string
    {
        $command = array_merge([$bin, '--empty', '--warning-exit-0', '--object-streams=generate', '--pages'], $paths, ['--', $out]);
        $process = proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            return 'qpdf tidak dapat dijalankan.';
        }
        stream_set_blocking($pipes[2], false);
        $stderr = '';
        $started = time();
        do {
            $stderr .= (string) stream_get_contents($pipes[2]);
            $status = proc_get_status($process);
            if ($status['running'] && time() - $started > self::WAKTU) {
                proc_terminate($process, 9);
                fclose($pipes[2]);
                proc_close($process);

                return 'Penggabungan melebihi batas waktu ' . self::WAKTU . ' detik.';
            }
            if ($status['running']) {
                usleep(100000);
            }
        } while ($status['running']);
        $stderr .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        proc_close($process);

        if ($status['exitcode'] === 0) {
            return null;
        }
        if (stripos($stderr, 'password') !== false) {
            return 'Ada PDF yang dikunci kata sandi. Simpan ulang tanpa kata sandi lalu unggah lagi.';
        }

        return 'qpdf gagal membaca PDF: ' . self::tanpaFolder($stderr, $paths);
    }

    private static function withFpdi(array $paths, string $out, bool $console): ?string
    {
        $maxPages = $console ? PHP_INT_MAX : self::HALAMAN_WEB;
        $tempDir = Yii::getAlias('@runtime/mpdf');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }
        try {
            $pdf = new Mpdf(['tempDir' => $tempDir, 'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0]);
            $pdf->SetCompression(true);
            $pages = 0;
            foreach ($paths as $path) {
                $count = $pdf->setSourceFile($path);
                for ($i = 1; $i <= $count; $i++) {
                    if (++$pages > $maxPages) {
                        return self::PERLU_QPDF;
                    }
                    $page = $pdf->importPage($i);
                    $size = $pdf->getTemplateSize($page);
                    $pdf->AddPageByArray([
                        'orientation' => $size['width'] > $size['height'] ? 'L' : 'P',
                        'sheet-size' => [$size['width'], $size['height']],
                    ]);
                    $pdf->useTemplate($page);
                }
            }
            $pdf->Output($out, Destination::FILE);

            return null;
        } catch (\Throwable $e) {
            Yii::warning('[gabung] ' . $e->getMessage(), 'berkas');
            if (!$console) {
                return self::PERLU_QPDF; // the console has the last word: qpdf reads what the free parser cannot
            }

            return $e instanceof CrossReferenceException
                ? 'PDF memakai kompresi yang hanya dapat dibaca qpdf: pasang paket qpdf di server.'
                : 'PDF tidak dapat dibaca: ' . self::tanpaFolder($e->getMessage(), $paths);
        }
    }

    /** Error text without server paths */
    private static function tanpaFolder(string $text, array $paths): string
    {
        $text = str_replace(array_map('dirname', $paths), '', trim($text));

        return mb_substr(preg_replace('/\s+/', ' ', $text), 0, 300);
    }
}
