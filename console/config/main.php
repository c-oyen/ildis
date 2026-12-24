<?php
$params = array_merge(
    require __DIR__ . '/../../common/config/params.php',
    require __DIR__ . '/../../common/config/params-local.php',
    require __DIR__ . '/params.php',
    require __DIR__ . '/params-local.php'
);

return [
    'id' => 'app-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'console\controllers',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'controllerMap' => [
        // Dev-only generator of migrations from an existing database (bizley/migration is in require-dev, absent on servers)
        ...class_exists(\bizley\migration\controllers\MigrationController::class) ? ['migration' => [
            'class' => \bizley\migration\controllers\MigrationController::class,
            'db' => 'db',
        ]] : [],
        'fixture' => [
            'class' => 'yii\console\controllers\FixtureController',
            'namespace' => 'common\fixtures',
        ],
        'migrate' => [
            'class' => 'yii\console\controllers\MigrateController',
            'migrationNamespaces' => [
                'console\migrations',
            ],
            'migrationPath' => null,
        ],
    ],
    'components' => [
        'db' => ['charset' => 'utf8mb4'], // over an older main-local.php: "utf8" cannot compare or store emoji
        'log' => [
            'targets' => [
                [
                    'class' => 'common\components\LogAman',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'user' => [
            'class' => 'yii\web\User',
            'identityClass' => 'common\models\User',
            'enableAutoLogin' => false,
        ],
        'urlManager' => [
            'class' => 'yii\web\UrlManager',
            'baseUrl' => getenv('PUBLIC_DOMAIN'),
            'hostInfo' => getenv('public_domain'),
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => require __DIR__ . '/../../common/config/document-url-rules.php',
        ],

    ],
    'params' => $params,
];
