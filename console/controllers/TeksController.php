<?php

namespace console\controllers;

use common\components\PdfTeks;
use common\components\TeksDokumen;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Text of the regulations' PDFs for the search inside documents. Run as nginx from cron, never by php-fpm:
 *   runuser -u nginx -- php yii teks/isi      reads PDFs that are new or replaced (OCR for scans)
 *   runuser -u nginx -- php yii teks/status   how much is done, and why files failed
 */
class TeksController extends Controller
{
    /**
     * @param int $batas most files per run; the next run goes on with the rest
     * @param int $waktu stop starting new files after this many seconds
     */
    public function actionIsi(int $batas = 50, int $waktu = 1500): int
    {
        if (!PdfTeks::tersedia()) {
            Console::error('[teks] paket poppler-utils belum terpasang di server.');

            return ExitCode::UNAVAILABLE;
        }
        \yii\helpers\FileHelper::createDirectory(Yii::getAlias('@runtime'));
        $kunci = fopen(Yii::getAlias('@runtime/teks.lock'), 'c');
        if (!flock($kunci, LOCK_EX | LOCK_NB)) {
            Console::output('[teks] proses lain masih berjalan.');

            return ExitCode::OK;
        }

        $akhir = time() + $waktu;
        $dihapus = TeksDokumen::bersihkan();
        $selesai = $gagal = 0;
        foreach (TeksDokumen::antre() as $lampiran) {
            if ($selesai + $gagal >= $batas || time() >= $akhir) {
                break;
            }
            try {
                $galat = TeksDokumen::isi($lampiran);
            } catch (\Throwable $e) {
                // Such as a document deleted while its PDF was read. Without the message: a database error quotes the text
                $galat = 'Teks tidak dapat disimpan (' . get_class($e) . ').';
            }
            if ($galat === null) {
                $selesai++;
                continue;
            }
            $gagal++;
            Yii::warning("[teks] dokumen #{$lampiran['id_dokumen']}, berkas #{$lampiran['id']}: $galat", 'teks');
            Console::error("[teks] dokumen #{$lampiran['id_dokumen']}, berkas #{$lampiran['id']}: $galat");
        }
        flock($kunci, LOCK_UN);
        Console::output("[teks] $selesai berkas dibaca, $gagal gagal, $dihapus dihapus dari indeks.");

        return ExitCode::OK;
    }

    public function actionStatus(): int
    {
        $status = TeksDokumen::status();
        Console::output("{$status['terindeks']} dari {$status['berkas']} PDF peraturan terindeks ({$status['halaman']} halaman), {$status['antre']} menunggu, {$status['hilang']} tidak ada di server.");
        foreach ($status['galat'] as $galat => $jumlah) {
            Console::output("$jumlah berkas: $galat");
        }

        return ExitCode::OK;
    }
}
