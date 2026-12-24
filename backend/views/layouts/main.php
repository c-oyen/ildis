<?php

/* @var $this \yii\web\View */
/* @var $content string */

use common\components\Agency;
use backend\assets_b\AppAsset;
use yii\helpers\Html;
use yii\helpers\Url;

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?= Agency::icon('icon-32.png') ?>" sizes="32x32" type="image/png">
    <link rel="icon" href="<?= Agency::icon('icon-48.png') ?>" sizes="48x48" type="image/png">
    <link rel="apple-touch-icon" href="<?= Agency::icon('apple-touch-icon.png') ?>">
    <meta name="robots" content="noindex, nofollow">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title . ' - Administrasi ' . Agency::portalName()) ?></title>
    <?php $this->head() ?>
</head>
<body class="app" data-sesi="<?= (int) Yii::$app->user->authTimeout ?>" data-sesi-url="<?= Html::encode(Url::to(['/akun/index'])) ?>">
<?php // Runs before the first paint, so a hidden sidebar does not flash ?>
<script>try { if (localStorage.getItem('sidebar') === 'closed') document.body.classList.add('sidebar-closed'); } catch (e) {}</script>
<?php $this->beginBody() ?>

<a class="skip-link" href="#content">Langsung ke konten</a>
<?= $this->render('leftside') ?>
<div class="app-main">
    <?= $this->render('header', ['sidebar' => true]) ?>
    <?= $this->render('content', ['content' => $content]) ?>
    <?= $this->render('footer') ?>
</div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
