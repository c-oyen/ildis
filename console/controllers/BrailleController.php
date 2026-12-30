<?php

namespace console\controllers;

use common\components\BrailleDokumen;
use common\components\PdfTeks;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Generates and refreshes Indonesian Grade 1 Braille (.brf) files for all published documents
 * (Peraturan, Dokumen Pembentukan PUU, Monografi, Artikel, Putusan). Run as nginx from cron, never by php-fpm:
 *   runuser -u nginx -- php yii braille/isi
 *   runuser -u nginx -- php yii braille/status
 */
class BrailleController extends Controller
{
    /**
     * @param int $batas most PDF documents processed per run; the next run continues with the rest
     * @param int $waktu stop starting new PDF documents after this many seconds
     */
    public function actionIsi(int $batas = 50, int $waktu = 1500): int
    {
        if (!PdfTeks::tersedia()) {
            Console::error('[braille] paket poppler-utils belum terpasang di server.');

            return ExitCode::UNAVAILABLE;
        }
        \yii\helpers\FileHelper::createDirectory(Yii::getAlias('@runtime'));
        $kunci = fopen(Yii::getAlias('@runtime/braille.lock'), 'c');
        if ($kunci === false || !flock($kunci, LOCK_EX | LOCK_NB)) {
            Console::output('[braille] proses lain masih berjalan.');

            return ExitCode::OK;
        }

        try {
            $akhir = time() + $waktu;
            $dihapus = BrailleDokumen::bersihkan();

            // Fast pass: metadata-only header refreshes (<1ms each, zero re-OCR)
            $segarkan = 0;
            foreach (BrailleDokumen::antreHeader() as $doc) {
                try {
                    BrailleDokumen::proses($doc);
                    $segarkan++;
                } catch (\Throwable $e) {
                    Yii::warning("[braille] gagal menyegarkan header dokumen #{$doc['id']}: {$e->getMessage()}", 'braille');
                }
            }

            $selesai = $gagal = 0;
            foreach (BrailleDokumen::antre() as $doc) {
                if ($selesai + $gagal >= $batas || time() >= $akhir) {
                    break;
                }
                try {
                    $galat = BrailleDokumen::proses($doc);
                } catch (\Throwable $e) {
                    $galat = 'Berkas Braille tidak dapat disimpan (' . get_class($e) . ').';
                }
                if ($galat === null) {
                    $selesai++;
                    continue;
                }
                $gagal++;
                Yii::warning("[braille] dokumen #{$doc['id']}: $galat", 'braille');
                Console::error("[braille] dokumen #{$doc['id']}: $galat");
            }
            Console::output("[braille] $selesai dibuat/diperbarui, $segarkan header disegarkan, $gagal ringkasan metadata (PDF gagal dibaca), $dihapus dibersihkan.");
        } finally {
            flock($kunci, LOCK_UN);
            fclose($kunci);
        }

        return ExitCode::OK;
    }

    public function actionStatus(): int
    {
        $s = BrailleDokumen::status();
        $r = $s['rincian'];
        $t = $s['per_tipe'];
        Console::output("{$s['siap']} dari {$s['total']} dokumen terbit memiliki .brf otomatis (PDF: {$r['pdf']}, OCR: {$r['ocr']}, metadata: {$r['meta']}), {$s['antre']} menunggu.");
        Console::output("Cakupan terbit: Peraturan {$t['peraturan']}, Pembentukan PUU {$t['pembentukan_puu']}, Monografi {$t['monografi']}, Artikel {$t['artikel']}, Putusan {$t['putusan']}.");
        Console::output("Unggahan petugas: {$r['petugas_brf']} berkas .brf terverifikasi, {$r['petugas_pdf']} PDF Braille.");
        foreach ($s['galat'] as $pesan => $jumlah) {
            Console::output("$jumlah dokumen: $pesan");
        }

        return ExitCode::OK;
    }
}
