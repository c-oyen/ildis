<?php

namespace common\components;

use yii\helpers\Html;

/**
 * Helpers for performant image delivery (lazy loading, LCP hints).
 */
class LazyImage
{
    /**
     * Renders an img tag with sensible loading defaults.
     *
     * @param string $src
     * @param array $options HTML attributes
     * @param bool $lazy When false, marks image as high-priority (LCP candidates).
     */
    public static function img(string $src, array $options = [], bool $lazy = true): string
    {
        if ($lazy) {
            $options['loading'] = $options['loading'] ?? 'lazy';
            $options['decoding'] = $options['decoding'] ?? 'async';
        } else {
            $options['loading'] = $options['loading'] ?? 'eager';
            $options['fetchpriority'] = $options['fetchpriority'] ?? 'high';
            $options['decoding'] = $options['decoding'] ?? 'async';
        }

        return Html::img($src, $options);
    }
}
