<?php

/* @var $this \yii\web\View */
/* @var $content string */

use common\components\Agency;
use backend\assets_b\AppAsset;
use yii\helpers\Html;

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="<?= Yii::$app->charset ?>"/>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?= Agency::icon('icon-32.png') ?>" sizes="32x32" type="image/png">
    <link rel="icon" href="<?= Agency::icon('icon-48.png') ?>" sizes="48x48" type="image/png">
    <link rel="apple-touch-icon" href="<?= Agency::icon('apple-touch-icon.png') ?>">
    <meta name="robots" content="noindex, nofollow">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title . ' - Administrasi ' . Agency::portalName()) ?></title>
    <?php $this->head() ?>
</head>
<body class="login-page">

<?php $this->beginBody() ?>

    <aside class="login-brand">
        <img src="<?= Html::encode(Agency::logo()) ?>" alt="">
        <div>
            <h2><?= Html::encode(Agency::portalName()) ?></h2>
            <p>Tempat mengelola peraturan, putusan, dan dokumen hukum sebelum tampil di portal publik.</p>
        </div>
        <a href="/"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke portal</a>
    </aside>
    <?= $content ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
