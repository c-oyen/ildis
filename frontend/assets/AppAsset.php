<?php

namespace frontend\assets;

use yii\web\AssetBundle;

/**
 * Public theme: one stylesheet and one script, without jQuery, Bootstrap or a build step.
 */
class AppAsset extends AssetBundle
{
    public $basePath = '@webroot/frontend/assets';
    public $baseUrl = '@web/frontend/assets';
    public $css = [
        'vendor/bootstrap-icons/bootstrap-icons.css',
        ['css/site.css', 'appendTimestamp' => true],
    ];
    public $js = [
        ['js/site.js', 'appendTimestamp' => true],
    ];
    public $jsOptions = ['defer' => true];
}
