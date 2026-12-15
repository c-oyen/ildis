<?php

namespace console\controllers;

use common\components\SiteProfile;
use yii\console\Controller;
use yii\console\ExitCode;

/** Details of the institution (name, address, profile pages, logo). */
class ProfilController extends Controller
{
    /**
     * Fills in what is still empty or ILDIS sample text from a folder with data.php,
     * e.g. `php yii profil/isi /opt/situs/jdih.contoh.go.id/profil`. Safe to run again.
     */
    public function actionIsi(string $folder)
    {
        try {
            $done = SiteProfile::fill($folder);
        } catch (\InvalidArgumentException $e) {
            $this->stderr('[profil] ' . $e->getMessage() . "\n");

            return ExitCode::DATAERR;
        }
        $this->stdout('[profil] ' . ($done ? 'Terisi: ' . implode(', ', $done) : 'Tidak ada yang perlu diisi.') . "\n");

        return ExitCode::OK;
    }
}
