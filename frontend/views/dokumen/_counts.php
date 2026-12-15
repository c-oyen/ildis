<?php

/* @var $views int|null */
/* @var $downloads int|null */
?>
<p class="counts">
    <span><i class="bi bi-eye" aria-hidden="true"></i> <?= Yii::t('app', '{n, number} dilihat', ['n' => (int) $views]) ?></span>
    <span><i class="bi bi-download" aria-hidden="true"></i> <?= Yii::t('app', '{n, number} diunduh', ['n' => (int) $downloads]) ?></span>
</p>
