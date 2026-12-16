<?php

namespace backend\assets_b;

use yii\web\AssetBundle;

/**
 * Admin theme: plain CSS and JS served from this application (no build step, no CDN).
 */
class AppAsset extends AssetBundle
{
    public $basePath = '@webroot/assets_b';
    public $baseUrl = '@web/assets_b';
    public $css = [
        '/frontend/assets/vendor/bootstrap-icons/bootstrap-icons.css', // the icon set of the portal; site.css maps the old names to it
        'css/site.css',
    ];
    public $js = ['js/site.js'];
    public $depends = [
        'backend\assets_b\FontawesomeAsset',
        'yii\web\YiiAsset',
        'yii\bootstrap\BootstrapAsset',
        'yii\bootstrap\BootstrapPluginAsset',
    ];
}
