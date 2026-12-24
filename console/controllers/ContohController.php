<?php

namespace console\controllers;

use backend\components\Berkas;
use backend\components\InfografisKelola;
use backend\components\KinerjaReport;
use backend\models\DokumenJdih;
use common\components\PdfTeks;
use common\components\TerjemahanMesin;
use common\components\TerjemahDokumen;
use common\models\Infografis;
use common\models\TerjemahanDokumen;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\Expression;

/** First drafts, so staff see what a feature makes. Drawn from the portal's own documents and never published here. */
class ContohController extends Controller
{
    /**
     * `php yii contoh/isi`: a few hidden infographics and one queued translation, each only where there is none yet.
     */
    public function actionIsi(int $jumlah = 3)
    {
        $this->catat('Infografis', Infografis::find()->exists() ? 'sudah ada, dilewati' : $this->infografis($jumlah));
        $this->catat('Terjemahan', TerjemahanDokumen::find()->exists() ? 'sudah ada, dilewati' : $this->terjemahan());

        return ExitCode::OK;
    }

    private function infografis(int $jumlah): string
    {
        $tahun = (int) DokumenJdih::find()->where(['is_publish' => 1, 'tipe_dokumen' => DokumenJdih::TYPE_PERATURAN, 'jenis_peraturan' => KinerjaReport::PUU_JENIS])
            ->max(new Expression('COALESCE(YEAR(tanggal_penetapan), tahun_terbit)'));
        $made = $tahun > 0 ? InfografisKelola::buatPuu($tahun, false, max(1, min($jumlah, InfografisKelola::BATCH)))[0] : 0;
        InfografisKelola::buatRingkasan(KinerjaReport::defaultYear(), false);

        return "$made peraturan dan 1 ringkasan dibuat, belum terbit. Lihat di /administrasi/infografis";
    }

    /** The smallest PDF among the newest regulations: ready soonest, and short to review */
    private function terjemahan(): string
    {
        if (!TerjemahanMesin::aktif() || !PdfTeks::tersedia()) {
            return 'dilewati, server belum siap (runbook Section 8.12 dan 8.13)';
        }
        $ukuran = [];
        foreach (DokumenJdih::find()->select('id')->where(['is_publish' => 1, 'tipe_dokumen' => DokumenJdih::TYPE_PERATURAN, 'jenis_peraturan' => KinerjaReport::PUU_JENIS])
            ->orderBy(['id' => SORT_DESC])->limit(50)->column() as $id) {
            foreach (Berkas::pathPdf((int) $id) as $path) {
                $ukuran["$id/" . basename($path)] = filesize($path);
            }
        }
        if ($ukuran === []) {
            return 'dilewati, tidak ada PDF peraturan';
        }
        [$id, $sumber] = explode('/', array_search(min($ukuran), $ukuran, true), 2);

        return TerjemahDokumen::antrekan((int) $id, 'en', $sumber, null) ?? "dokumen #$id masuk antrean. Tinjau di /administrasi/terjemahan";
    }

    private function catat(string $fitur, string $pesan): void
    {
        $this->stdout("[contoh] $fitur: $pesan\n");
    }
}
