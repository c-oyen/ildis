<?php

use backend\models\FrontendConfig;
use yii\helpers\Html;

/* @var $this yii\web\View */

$this->title = Yii::t('app', 'Kontak');

$rows = array_filter([
    Yii::t('app', 'Instansi') => FrontendConfig::text(FrontendConfig::NAMA),
    Yii::t('app', 'Unit pengelola') => FrontendConfig::text(FrontendConfig::UNIT),
    Yii::t('app', 'Alamat') => FrontendConfig::text(FrontendConfig::ALAMAT),
    Yii::t('app', 'Telepon') => FrontendConfig::text(FrontendConfig::TELEPON),
    Yii::t('app', 'Faks') => FrontendConfig::text(FrontendConfig::FAKS),
    Yii::t('app', 'Email') => FrontendConfig::text(FrontendConfig::EMAIL),
]);
?>
<div class="container page page--narrow">
    <?= $this->render('/layouts/_page-header', ['title' => $this->title]) ?>
    <article class="card">
        <dl class="facts facts--single">
            <?php foreach ($rows as $label => $value): ?>
                <div>
                    <dt><?= $label ?></dt>
                    <dd><?= filter_var($value, FILTER_VALIDATE_EMAIL) ? Html::mailto(Html::encode($value), $value) : Html::encode($value) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
        <?php if ($address = FrontendConfig::text(FrontendConfig::ALAMAT)): ?>
            <?= Html::a(
                '<i class="bi bi-geo-alt" aria-hidden="true"></i> ' . Yii::t('app', 'Buka di Google Maps'),
                'https://www.google.com/maps/search/?' . http_build_query(['api' => 1, 'query' => $address]),
                ['class' => 'btn', 'target' => '_blank', 'rel' => 'noopener noreferrer']
            ) ?>
        <?php endif; ?>
    </article>
</div>
