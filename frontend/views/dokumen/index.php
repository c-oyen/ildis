<?php

use common\components\TerjemahanMesin;
use frontend\models\DataLampiran;
use yii\widgets\ListView;

/* @var $this yii\web\View */
/* @var $searchModel frontend\models\DokumenSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $title string */
/* @var $description string */

$this->title = $title;
$this->registerMetaTag(['name' => 'description', 'content' => $description], 'description');
$this->registerMetaTag(['property' => 'og:description', 'content' => $description], 'og:description');
$active = $searchModel->activeFilterCount();
if ($active > 0) {
    // Prevent indexing near-duplicate faceted query combinations.
    $this->registerMetaTag(['name' => 'robots', 'content' => 'noindex, follow'], 'robots');
}

// The first file of every document on this page, in one query
$files = DataLampiran::find()->select(['dokumen_lampiran', 'id_dokumen'])->where(['id_dokumen' => array_column($dataProvider->getModels(), 'id')])
    ->orderBy(['urutan' => SORT_DESC, 'id' => SORT_DESC])->indexBy('id_dokumen')->column();
TerjemahanMesin::muat(array_merge(array_column($dataProvider->getModels(), 'judul'), array_column($dataProvider->getModels(), 'jenis_peraturan')));
?>
<div class="container page">
    <?= $this->render('/layouts/_page-header', ['title' => $title, 'lead' => $description]) ?>

    <div class="split split--start">
        <aside class="card filters">
            <button type="button" class="filters__toggle" data-toggle-panel aria-expanded="<?= $active ? 'true' : 'false' ?>" aria-controls="filters">
                <i class="bi bi-sliders" aria-hidden="true"></i>
                <?= Yii::t('app', 'Filter pencarian') ?>
                <?php if ($active): ?><span class="badge"><?= $active ?></span><?php endif; ?>
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>
            <div id="filters" class="filters__body"><?= $this->render('_search', ['model' => $searchModel]) ?></div>
        </aside>

        <section class="card" aria-label="<?= Yii::t('app', 'Hasil pencarian') ?>">
            <p class="muted"><?= $this->render('_results-summary', ['dataProvider' => $dataProvider]) ?></p>
            <?= ListView::widget([
                'dataProvider' => $dataProvider,
                'options' => ['class' => 'doc-list'],
                'itemOptions' => ['tag' => false],
                'itemView' => '_data',
                'viewParams' => ['files' => $files],
                'layout' => "{items}\n{pager}",
                'emptyText' => Yii::t('app', 'Coba kurangi filter atau gunakan kata kunci lain.'),
                'emptyTextOptions' => ['class' => 'empty'],
                'pager' => require __DIR__ . '/_pager.php',
            ]) ?>
        </section>
    </div>
</div>
