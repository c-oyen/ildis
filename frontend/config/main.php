<?php
$params = array_merge(
    require(__DIR__ . '/../../common/config/params.php'),
    require(__DIR__ . '/../../common/config/params-local.php'),
    require(__DIR__ . '/params.php'),
    require(__DIR__ . '/params-local.php'),
    // Settings of one deployment (e.g. the "Jaringan" links), copied in by its scripts and ignored by git
    is_file(__DIR__ . '/params-situs.php') ? require(__DIR__ . '/params-situs.php') : []
);

return [
    'id' => 'app-frontend',
    'basePath' => dirname(__DIR__),
    'name' => 'Jaringan Dokumentasi dan Informasi Hukum',
    'bootstrap' => ['log', 'visitorCounter'],
    'controllerNamespace' => 'frontend\controllers',
    'modules' => [
        'gridview' =>  [
            'class' => '\kartik\grid\Module',
        ],


    ],
    'on beforeRequest' => ['frontend\components\Language', 'apply'],
    'components' => [
        'db' => ['charset' => 'utf8mb4'], // over an older main-local.php: "utf8" cannot compare or store emoji
        'i18n' => [
            'translations' => [
                // Texts are written in Indonesian; frontend/messages holds the other languages
                'app' => [
                    'class' => 'yii\i18n\PhpMessageSource',
                    'sourceLanguage' => 'id',
                    'basePath' => '@frontend/messages',
                ],
            ],
        ],

        'visitorCounter' => [
            'class' => 'common\components\VisitorCounter',
            'deduplicateWindowMinutes' => 30,
            'cookieName' => '__visitor_id',
            'cookieExpiryDays' => 180,
        ],

        'response' => ['on beforeSend' => ['common\components\SecurityHeaders', 'send']],
        'request' => [
            'csrfParam' => '_csrf-frontend',
            'csrfCookie' => ['httpOnly' => true, 'secure' => getenv('YII_ENV') !== 'dev', 'sameSite' => 'Lax'],
        ],
        'user' => [
            'identityClass' => 'common\models\Member',
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => '_identity-frontend', 'httpOnly' => true, 'secure' => getenv('YII_ENV') !== 'dev', 'sameSite' => 'Lax'],
        ],
        'session' => [
            'name' => 'ildis-frontend',
            'cookieParams' => [
                'httponly' => true,
                'secure' => getenv('YII_ENV') !== 'dev',
                'sameSite' => 'Lax',
            ],
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'common\components\LogAman',
                    'levels' => ['error', 'warning'],
                    'except' => ['yii\web\HttpException:404', 'yii\web\User::*'],
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => array_merge(
                require __DIR__ . '/../../common/config/document-url-rules.php',
                [
                    '/' => 'site/index',
                    'kontak' => 'site/kontak',
                    'ikm' => 'site/survey',
                    'privasi' => 'site/privasi',
                    'kebijakan-privasi' => 'site/privasi',
                    'sitemap.xml' => 'sitemap/index',
                    'manifest.webmanifest' => 'site/manifest',
                    'sw.js' => 'site/service-worker',
                    'offline' => 'site/offline',
                    'peraturan.atom' => 'dokumen/atom',
                    'tersimpan' => 'dokumen/tersimpan',
                    'aksesibilitas' => 'site/aksesibilitas',
                    '/rancangan' => 'rancangan/index',
                ]
            ),
        ],
    ],
    'params' => $params,


];
