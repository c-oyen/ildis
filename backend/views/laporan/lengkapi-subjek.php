<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;

/* @var $this yii\web\View */
/* @var $tahun int|null */
/* @var $kosong int published regulations without a subject */
/* @var $data yii\data\ArrayDataProvider rows of SaranSubjek::tanpaSubjek() that have a suggestion */

$this->title = 'Lengkapi Subjek';
$this->params['breadcrumbs'][] = ['label' => 'Asisten Kelengkapan', 'url' => ['lengkapi']];
$this->params['breadcrumbs'][] = $this->title;
$years = range((int) date('Y'), 1990);
$rows = $data->getModels();
$page = Yii::$app->request->get('page');
?>
<div class="kinerja asisten">
    <form class="kinerja-year" method="get" action="<?= Html::encode(Url::to(['lengkapi-subjek'])) ?>">
        <label for="subjek-tahun">Tahun peraturan</label>
        <?= Html::dropDownList('tahun', $tahun, array_combine($years, $years), ['id' => 'subjek-tahun', 'class' => 'form-control', 'prompt' => 'Semua tahun']) ?>
        <button type="submit" class="btn btn-default">Tampilkan</button>
    </form>

    <p class="doc-meta">
        <?= $kosong ?> peraturan terbit belum punya subjek; <?= $data->getTotalCount() ?> di antaranya punya usulan dari judulnya.
        Sisanya diisi sendiri di formulir ubah peraturan. Tidak ada yang tersimpan sebelum tombol simpan diklik.
    </p>

    <?= Html::beginForm(['lengkapi-subjek', 'tahun' => $tahun, 'page' => $page], 'post', ['class' => 'box']) ?>
        <div class="box-header with-border"><h2 class="box-title">Usulan subjek</h2></div>
        <div class="box-body">
            <?php if ($rows === []): ?>
                <p class="empty">Tidak ada usulan<?= $tahun ? ' untuk tahun ' . $tahun : '' ?>.</p>
            <?php else: ?>
                <p class="help-block">
                    Yang dicentang lebih dulu diambil dari kata kunci di <?= Html::a('Topik Beranda', ['/topik/index']) ?>. Yang belum dicentang dipakai
                    peraturan lain dengan judul serupa. Hapus centang yang tidak cocok.
                </p>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <fieldset class="asisten-puu">
                    <legend><?= Html::a(Html::encode($row['judul']), ['/peraturan/view', 'id' => $row['id']], ['target' => '_blank', 'rel' => 'noopener']) ?></legend>
                    <?php foreach ($row['saran'] as $saran): ?>
                        <div class="checkbox">
                            <label>
                                <?= Html::checkbox("subjek[{$row['id']}][]", $saran['yakin'], ['value' => $saran['subyek']]) ?>
                                <?= Html::encode($saran['subyek']) ?>
                                <span class="doc-meta"><?= Html::encode($saran['alasan']) ?></span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
        </div>
        <?php if ($rows !== []): ?>
            <div class="box-footer"><button type="submit" class="btn btn-primary">Simpan yang dicentang di halaman ini</button></div>
        <?php endif; ?>
    <?= Html::endForm() ?>
    <?= LinkPager::widget(['pagination' => $data->getPagination()]) ?>
</div>
