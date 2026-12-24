<?php

/* @var $this \yii\web\View */
/* @var $sidebar bool whether the page has a sidebar to toggle */

use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\widgets\Breadcrumbs;

$user = Yii::$app->user->identity;
?>
<header class="app-header">
    <?php if ($sidebar): ?>
        <button type="button" class="icon-btn" id="sidebar-toggle" aria-controls="sidebar" aria-label="Buka atau tutup menu">
            <i class="fa fa-bars" aria-hidden="true"></i>
        </button>
    <?php endif; ?>

    <?= Breadcrumbs::widget([
        'homeLink' => ['label' => 'Beranda', 'url' => ['/site/index']],
        'links' => $this->params['breadcrumbs'] ?? [],
    ]) ?>

    <?php if ($user): ?>
        <?= Html::beginForm(['/site/cari'], 'get', ['class' => 'app-search', 'role' => 'search', 'aria-label' => 'Semua dokumen']) ?>
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" id="app-search" class="form-control" autocomplete="off"
                   placeholder="Cari semua dokumen" aria-label="Cari semua dokumen" title="Tekan / untuk mencari"
                   value="<?= Html::encode(Yii::$app->controller->route === 'site/cari' ? (string) Yii::$app->request->get('q') : '') ?>">
        <?= Html::endForm() ?>
        <div class="dropdown user-menu">
            <button type="button" class="user-menu-btn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <?= $this->render('/pengguna/_avatar', ['user' => $user]) ?>
                <span class="hidden-xs"><?= Html::encode($user->username) ?></span>
                <span class="sr-only visible-xs-inline">Akun <?= Html::encode($user->username) ?></span>
                <i class="fa fa-angle-down" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-right">
                <li class="user-menu-info">
                    <strong><?= Html::encode($user->username) ?></strong>
                    <span title="<?= Html::encode($user->email) ?>"><?= Html::encode(StringHelper::truncate((string) $user->email, 40)) ?></span>
                </li>
                <li class="divider"></li>
                <li><?= Html::a('<i class="fa fa-user-o" aria-hidden="true"></i> Akun Saya', ['/akun/index']) ?></li>
                <li><?= Html::a('<i class="fa fa-sign-out" aria-hidden="true"></i> Keluar', ['/site/logout'], ['data-method' => 'post']) ?></li>
            </ul>
        </div>
    <?php endif; ?>
</header>
