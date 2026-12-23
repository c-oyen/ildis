<?php

namespace console\controllers;

use backend\components\Berkas;
use backend\models\DokumenJdih;
use common\components\PdfGabung;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Builds the merged PDFs the admin could not build in the browser (large files, or compression only qpdf reads).
 * Runs before every feed: php yii feed/generate-document calls it. By hand: runuser -u nginx -- php yii berkas/gabung
 */
class BerkasController extends Controller
{
    public function actionGabung(): int
    {
        $failed = self::gabungSemua();

        return $failed === 0 ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }

    /** @return int how many documents failed */
    public static function gabungSemua(): int
    {
        // A failed merge waits for new files or a new try from the admin, so a broken PDF is not retried every hour
        $ids = DokumenJdih::find()->select('id')->where(['jdihn_gabung' => 1, 'jdihn_gabung_galat' => null])->column();
        if ($ids === []) {
            return 0;
        }
        if (!PdfGabung::bisaQpdf()) {
            Console::output('[gabung] qpdf tidak ada: PDF dengan kompresi baru tidak dapat digabung (dnf install -y qpdf).');
        }
        $built = $failed = 0;
        foreach ($ids as $id) {
            [$type, $message] = Berkas::bangunGabungan((int) $id, true);
            if ($type === 'error') {
                $failed++;
                \Yii::warning("[gabung] dokumen #$id: $message", 'berkas');
                Console::error("[gabung] dokumen #$id: $message");
            } elseif ($type === 'success' && $message !== Berkas::GABUNGAN_SESUAI) {
                $built++;
            }
        }
        Console::output("[gabung] " . count($ids) . " dokumen diperiksa, $built dibuat ulang, $failed gagal.");

        return $failed;
    }
}
