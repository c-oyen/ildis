<?php

namespace console\controllers;

use common\components\KualitasData;
use yii\console\Controller;
use yii\console\ExitCode;

/** Published regulations whose data contradicts itself, grouped by cause. Changes nothing. */
class KualitasController extends Controller
{
    /** Prints per cause how many documents have it, their ids, and what staff should do. */
    public function actionIndex(): int
    {
        $temuan = KualitasData::periksa();
        foreach ($temuan as $sebab => $ids) {
            [$masalah, $tindakan] = KualitasData::SEBAB[$sebab];
            $this->stdout("\n" . count($ids) . " dokumen: {$masalah} [{$sebab}]\n  Yang dilakukan: {$tindakan}\n  Id: " . implode(', ', $ids) . "\n");
        }
        $this->stdout("\n[kualitas] " . count(array_unique(array_merge([], ...array_values($temuan)))) . " dokumen perlu diperiksa petugas.\n");

        return ExitCode::OK;
    }
}
