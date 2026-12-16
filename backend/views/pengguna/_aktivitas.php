<?php

use yii\helpers\Html;

/* @var $activity backend\models\LogPustakawan[] */
?>
<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Aktivitas terakhir</h2></div>
    <?php if ($activity): ?>
        <ul class="doc-rows">
            <?php foreach ($activity as $row): ?>
                <li>
                    <span><?= Html::encode($row->aksi) ?><span class="doc-meta"><?= Html::encode($row->controller) ?></span></span>
                    <time class="text-muted nowrap"><?= Html::encode(substr((string) $row->created_at, 0, 16)) ?></time>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="box-body text-muted">Belum ada aktivitas.</p>
    <?php endif; ?>
</section>
