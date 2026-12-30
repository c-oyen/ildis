<?php

namespace backend\controllers;

use kartik\grid\controllers\ExportController;
use kartik\mpdf\Pdf;

/**
 * Hardened Krajee GridView export controller for the admin panel.
 * Prevents arbitrary file writes via mPDF destination='F' or unsafe methods[] injection.
 */
class GridExportController extends ExportController
{
    private const ALLOWED_KEYS = [
        'mode', 'format', 'orientation', 'cssInline', 'options',
        'marginLeft', 'marginRight', 'marginTop', 'marginBottom', 'marginHeader', 'marginFooter',
    ];

    private const ALLOWED_METHODS = [
        'SetHeader', 'SetFooter', 'SetTitle', 'SetSubject', 'SetKeywords',
    ];

    public static function sanitizePdfConfig(array $config): array
    {
        $safe = array_intersect_key($config, array_flip(self::ALLOWED_KEYS));
        $safe['destination'] = Pdf::DEST_DOWNLOAD;
        if (isset($config['methods']) && is_array($config['methods'])) {
            $safe['methods'] = array_intersect_key($config['methods'], array_flip(self::ALLOWED_METHODS));
        }

        return $safe;
    }

    protected function generatePDF($content, $filename, $config = [])
    {
        $safeName = basename(str_replace(['\\', "\0"], '', (string) $filename));
        if ($safeName === '' || !str_ends_with(strtolower($safeName), '.pdf')) {
            $safeName = 'export.pdf';
        }

        return parent::generatePDF($content, $safeName, self::sanitizePdfConfig(is_array($config) ? $config : []));
    }
}
