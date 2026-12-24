<?php

use common\components\TeksDokumen;
use common\components\TerjemahanMesin;
use frontend\models\DataLampiran;
use yii\helpers\Html;
use yii\widgets\ListView;

/* @var $this yii\web\View */
/* @var $searchModel frontend\models\DokumenSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $title string */
/* @var $description string */

$this->title = $title;
$this->registerMetaTag(['name' => 'description', 'content' => $description], 'description');
$this->registerMetaTag(['property' => 'og:description', 'content' => $description], 'og:description');
$aktif = $searchModel->filterAktif();
$sort = array_key_first($dataProvider->sort->attributeOrders);
$sortBiasa = array_key_first($dataProvider->sort->defaultOrder); // 'terbaru', or 'relevan' for a search inside documents
$urutan = ($sortBiasa === 'relevan' ? ['relevan' => Yii::t('app', 'Paling sesuai')] : []) + $searchModel::urutan();
// The usual order has an empty value, so that it follows the kind of search
$urutan = ['' => $urutan[$sortBiasa]] + array_diff_key($urutan, [$sortBiasa => 0]);
// The address of this list without filters: every form, tag and link of the page starts from it
$halaman = array_filter(['/' . Yii::$app->controller->route, 'slug' => Yii::$app->request->get('slug')]);
$pilihanUrut = $sort === $sortBiasa ? [] : ['sort' => $sort];
if ($aktif || Yii::$app->request->get('sort') !== null) {
    // Prevent indexing near-duplicate faceted query combinations.
    $this->registerMetaTag(['name' => 'robots', 'content' => 'noindex, follow'], 'robots');
}

// The first file of every document on this page, in one query
$files = DataLampiran::find()->select(['dokumen_lampiran', 'id_dokumen'])->where(['id_dokumen' => array_column($dataProvider->getModels(), 'id')])
    ->orderBy(['urutan' => SORT_DESC, 'id' => SORT_DESC])->indexBy('id_dokumen')->column();
TerjemahanMesin::muat(array_column($dataProvider->getModels(), 'judul'));
$temuan = array_intersect_key($searchModel->diIsi, array_flip(array_column($dataProvider->getModels(), 'id')));
$kutipan = TeksDokumen::cuplikan($searchModel->kueriIsi, $temuan);
?>
<div class="container page">
    <?= $this->render('/layouts/_page-header', ['title' => $title, 'lead' => $description]) ?>

    <a class="skip-link" href="#dokumen-hasil"><?= Yii::t('app', 'Langsung ke hasil') ?></a>
    <div class="split split--start">
        <aside class="card filters">
            <button type="button" class="filters__toggle" data-toggle-panel aria-expanded="false" aria-controls="filters">
                <i class="bi bi-sliders" aria-hidden="true"></i>
                <?= Yii::t('app', 'Filter pencarian') ?>
                <span id="dokumen-jumlah"><?php if ($aktif): ?><span class="badge"><?= count($aktif) ?></span><?php endif; ?></span>
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>
            <div id="filters" class="filters__body"><?= $this->render('_search', ['model' => $searchModel, 'halaman' => $halaman]) ?></div>
        </aside>

        <section class="card" aria-label="<?= Yii::t('app', 'Hasil pencarian') ?>">
            <div class="field list-tools">
                <label for="urutkan"><?= Yii::t('app', 'Urutkan') ?></label>
                <?= Html::dropDownList('sort', $sort === $sortBiasa ? '' : $sort, $urutan, ['id' => 'urutkan', 'form' => 'cari-dokumen']) ?>
            </div>
            <p class="visually-hidden" role="status" id="dokumen-status"></p>
            <div id="dokumen-hasil" tabindex="-1">
                <p class="muted" data-ringkasan><?= $this->render('_results-summary', ['dataProvider' => $dataProvider]) ?></p>
                <?php if ($aktif): ?>
                    <?= $this->render('_aktif', ['model' => $searchModel, 'aktif' => $aktif, 'halaman' => $halaman + $pilihanUrut]) ?>
                <?php endif; ?>
                <?= ListView::widget([
                    'dataProvider' => $dataProvider,
                    'options' => ['class' => 'doc-list'],
                    'itemOptions' => ['tag' => false],
                    'itemView' => '_data',
                    'viewParams' => ['files' => $files, 'temuan' => $temuan, 'kutipan' => $kutipan],
                    'layout' => "{items}\n{pager}",
                    'emptyText' => Yii::t('app', 'Coba kurangi filter atau gunakan kata kunci lain.')
                        . ($searchModel->tipeTetap && $aktif ? ' ' . Html::a(Yii::t('app', 'Cari di semua dokumen'), ['/dokumen/index', 'DokumenSearch' => $aktif]) : ''),
                    'emptyTextOptions' => ['class' => 'empty'],
                    'pager' => require __DIR__ . '/_pager.php',
                ]) ?>
            </div>
        </section>
    </div>
</div>
