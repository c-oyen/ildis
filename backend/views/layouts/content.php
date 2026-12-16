<?php

/* @var $this \yii\web\View */
/* @var $content string */

use adminlte\widgets\Alert;
use yii\helpers\Html;

?>
<main class="app-content" id="content" tabindex="-1">
    <?php if (isset($this->blocks['content-header'])): ?>
        <h1 class="page-title"><?= $this->blocks['content-header'] ?></h1>
    <?php elseif ((string) $this->title !== '' && empty($this->params['ownHeading'])): ?>
        <h1 class="page-title"><?= Html::encode($this->title) ?></h1>
    <?php endif; ?>

    <?= Alert::widget() ?>
    <?= $content ?>
</main>
