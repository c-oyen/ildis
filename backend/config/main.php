<?php

$params = array_merge(
    require(__DIR__ . '/../../common/config/params.php'),
    require(__DIR__ . '/../../common/config/params-local.php'),
    require(__DIR__ . '/params.php'),
    require(__DIR__ . '/params-local.php')
);

return [
    'id' => 'app-backend',
    'name' => 'ildis',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'backend\controllers',
    'bootstrap' => ['log'],
    'modules' => [
        'gridview' => [
            'class' => '\kartik\grid\Module',
            'exportEncryptSalt' => hash_hmac('sha256', 'gridview-export', (string) getenv('COOKIE_VALIDATION_KEY_BE') ?: __FILE__),
            'controllerMap' => [
                'export' => \backend\controllers\GridExportController::class,
            ],
        ],
    ],

    'aliases' => [
        '@adminlte/widgets' => '@vendor/adminlte/yii2-widgets'
    ],

    'container' => [
        'definitions' => [
            // Hints and formatting load files from third-party hosts
            'kartik\editors\Summernote' => ['enableHintEmojis' => false, 'autoFormatCode' => false, 'language' => 'id-ID'],
            // The package ships an empty Indonesian translation
            'kartik\dialog\Dialog' => [
                'overrideYiiConfirm' => false, // site.js asks every question in one style
                'dialogDefaults' => [
                    'confirm' => ['title' => 'Konfirmasi', 'btnOKLabel' => 'Ya, lanjutkan', 'btnCancelLabel' => 'Batal'],
                    'alert' => ['title' => 'Informasi', 'buttonLabel' => 'Tutup'],
                ],
            ],
            'kartik\grid\GridView' => [
                'summary' => 'Menampilkan {begin}–{end} dari {totalCount} data',
                'export' => [
                    'options' => ['title' => 'Unduh data', 'class' => 'btn btn-default'],
                    'header' => '<li role="presentation" class="dropdown-header">Unduh halaman ini</li>',
                ],
            ],
        ],
    ],

    'components' => [
        'db' => ['charset' => 'utf8mb4'], // over an older main-local.php: "utf8" cannot compare or store emoji

        'assetManager' => [
            // Browsers fetch changed CSS and JS after an update
            'appendTimestamp' => true,
            'bundles' => [
                'kartik\editors\assets\SummernoteAsset' => [
                    'basePath' => '@webroot/assets_b/summernote-0.8.18',
                    'baseUrl' => '@web/assets_b/summernote-0.8.18',
                ],
                'kartik\editors\assets\CodemirrorAsset' => ['class' => 'backend\assets_b\PlainCodeViewAsset'],
            ],
        ],

        'reCaptcha' => [
            'class' => 'himiklab\yii2\recaptcha\ReCaptchaConfig',
            'siteKeyV3' => $params['recaptcha.siteKey'] ?? '',
            'secretV3' => $params['recaptcha.secretKey'] ?? '',
        ],
        //  'formatter' => [
        //   'class' => 'yii\i18n\Formatter',
        //   'nullDisplay' => '',
        // ],

        'formatter' => [
            'class' => 'yii\i18n\Formatter',
            //'dateFormat' =>'MM/dd/yyyy',
            'nullDisplay' => '',
            'dateFormat' => 'php:Y-m-d',
            'datetimeFormat' => 'php:d-M-Y H:i:s',
            'timeFormat' => 'php:H:i:s',

        ],
        
        'response' => ['on beforeSend' => ['common\components\SecurityHeaders', 'send']],
        'request' => [
            'csrfParam' => '_csrf-backend',
            'csrfCookie' => ['httpOnly' => true, 'secure' => getenv('YII_ENV') !== 'dev', 'sameSite' => 'Strict'],
        ],
        'user' => [
            'class' => 'backend\components\User',
            'identityClass' => 'common\models\User',
            'enableAutoLogin' => false,
            'authTimeout' => 1800, // idle time; long forms were lost after the former 5 minutes
            'absoluteAuthTimeout' => 43200, // at most a working day, also when never idle
            'on afterLogin' => static function ($event) {
                \common\components\AuthLogger::log('login');
                \common\models\User::updateAll(['last_login_at' => date('Y-m-d H:i:s')], ['id' => $event->identity->getId()]);
            },
            'identityCookie' => ['name' => '_identity-backend', 'httpOnly' => true, 'secure' => getenv('YII_ENV') !== 'dev', 'sameSite' => 'Strict'],
        ],
        'session' => [
            'name' => 'ildis-backend',
            'cookieParams' => [
                'httponly' => true,
                'secure' => getenv('YII_ENV') !== 'dev',
                'sameSite' => 'Strict',
            ],
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'common\components\LogAman',
                    'levels' => ['error', 'warning'],
                    'except' => ['auth', 'yii\web\User::*'], // the latter writes sign-in keys; sign-ins are in auth.log
                ],
                // Sign-ins, failed sign-ins and rejected uploads
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['info', 'warning'],
                    'categories' => ['auth'],
                    'logFile' => '@runtime/logs/auth.log',
                    'logVars' => [],
                    'maxFileSize' => 10240,
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            //'suffix' => '.html',
            'rules' => [

                // 'article/<id:\d+>/<slug>' => 'article/view',
                //'<controller:\w+>/<id:\d+>/' => '<controller>/view',

                //   '<controller:\w+>/<id:\d+>/<slug>' => '<controller>/view',
                //   '<controller:\w+>/<action:\w+>/<id:\d+>'=>'<controller>/<action>',
                //   '<controller:\w+>/<action:\w+>'=>'<controller>/<action>',
            ],
        ],
    ],

    'as access' => [
        'class' => 'mdm\admin\components\AccessControl',
        'allowActions' => [
            'site/cek-email', 'site/tautan-masuk', // sign-in steps of a guest
        ],
    ],
    'as temporaryPassword' => ['class' => 'backend\components\TemporaryPassword'],
    'as postOnly' => ['class' => 'backend\components\PostOnly'],
    'as uploadGuard' => ['class' => 'backend\components\UploadGuard'],
    'params' => $params,
];
