<?php

/** Pager of the public lists. */
return [
    'class' => frontend\components\Halaman::class,
    'options' => ['class' => 'pager'],
    'activePageCssClass' => 'is-active',
    'disabledPageCssClass' => 'is-disabled',
    'prevPageLabel' => '<i class="bi bi-chevron-left" aria-hidden="true"></i><span class="visually-hidden">'
        . Yii::t('app', 'Halaman sebelumnya') . '</span>',
    'nextPageLabel' => '<i class="bi bi-chevron-right" aria-hidden="true"></i><span class="visually-hidden">'
        . Yii::t('app', 'Halaman berikutnya') . '</span>',
    'maxButtonCount' => 5,
];
