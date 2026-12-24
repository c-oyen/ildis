<?php

use backend\components\KinerjaReport;
use backend\components\Ui;
use backend\models\InfografisSearch;
use common\components\JdihnFeed;
use common\models\Infografis;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var InfografisSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 */

$years = array_combine(range((int) date('Y'), (int) date('Y') - 5), range((int) date('Y'), (int) date('Y') - 5));
$default = KinerjaReport::defaultYear();
$can = static fn (string $action) => Helper::checkRoute("/infografis/$action");
?>
<section class="box infografis-buat">
    <div class="box-body">
        <p class="doc-meta">
            Infografis yang terbit tampil di portal (<?= Html::a('halaman Infografis', JdihnFeed::publicUrls()->createAbsoluteUrl(['infografis/index']), ['target' => '_blank', 'rel' => 'noopener']) ?>).
            Infografis sebuah peraturan juga tercatat sebagai <strong>diseminasi</strong> peraturan itu dan dihitung di Laporan Kinerja JDIHN.
            Gambar otomatis dibuat dari data dokumen; ganti dengan desain sendiri kapan saja lewat tombol ubah.
        </p>
        <div class="infografis-actions">
            <?php if ($can('buat-puu')): ?>
                <?= Html::beginForm(['buat-puu'], 'post', ['class' => 'inline-add']) ?>
                    <label for="inf-tahun-puu">Infografis tiap peraturan tahun</label>
                    <?= Html::dropDownList('tahun', $default, $years, ['id' => 'inf-tahun-puu', 'class' => 'form-control']) ?>
                    <label class="checkbox-inline"><?= Html::checkbox('terbit', true) ?> langsung terbitkan</label>
                    <button type="submit" class="btn btn-primary">Buat untuk yang belum punya</button>
                <?= Html::endForm() ?>
            <?php endif; ?>
            <?php if ($can('buat-ringkasan')): ?>
                <?= Html::beginForm(['buat-ringkasan'], 'post', ['class' => 'inline-add']) ?>
                    <label for="inf-tahun-ring">Ringkasan portal tahun</label>
                    <?= Html::dropDownList('tahun', $default, $years, ['id' => 'inf-tahun-ring', 'class' => 'form-control']) ?>
                    <label class="checkbox-inline"><?= Html::checkbox('terbit', true) ?> langsung terbitkan</label>
                    <button type="submit" class="btn btn-default">Buat atau perbarui</button>
                <?= Html::endForm() ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?= $this->render('/master/_list', [
    'title' => 'Infografis',
    'searchModel' => $searchModel,
    'dataProvider' => $dataProvider,
    'search' => 'cari',
    'placeholder' => 'Cari judul infografis',
    'add' => 'Unggah infografis sendiri',
    'filters' => ['status' => ['Semua status', InfografisSearch::STATUS], 'sumber' => ['Semua sumber', InfografisSearch::SUMBER]],
    'empty' => 'Belum ada infografis. Buat dari tombol di atas.',
    'columns' => [
        [
            'label' => 'Infografis',
            'format' => 'raw',
            'contentOptions' => ['class' => 'doc-cell infografis-cell'],
            'value' => static fn (Infografis $m) => Html::a(
                Html::img('/common/dokumen/' . rawurlencode($m->kecil()), ['alt' => '', 'class' => 'infografis-thumb', 'loading' => 'lazy', 'width' => 72, 'height' => 90]),
                '/common/dokumen/' . rawurlencode($m->gambar),
                ['target' => '_blank', 'rel' => 'noopener', 'aria-label' => 'Lihat gambar ' . $m->judul]
            ) . Html::tag('div', Html::encode($m->judul)
                . Html::tag('span', Html::encode(($m->id_dokumen ? 'Peraturan #' . $m->id_dokumen : 'Ringkasan portal') . ' · ' . InfografisSearch::SUMBER[$m->sumber]), ['class' => 'doc-meta'])),
        ],
        ['attribute' => 'tanggal', 'label' => 'Tanggal', 'contentOptions' => ['class' => 'nowrap'], 'value' => static fn (Infografis $m) => Yii::$app->formatter->asDate($m->tanggal, 'php:d-m-Y')],
        ['label' => 'Status', 'format' => 'raw', 'value' => static fn (Infografis $m) => Ui::state((bool) $m->is_publish, 'Terbit', 'Belum terbit')],
        [
            'label' => 'Aksi',
            'format' => 'raw',
            'contentOptions' => ['class' => 'row-actions'],
            'value' => static fn (Infografis $m) => implode('', array_filter([
                $m->is_publish && $can('unpublish')
                    ? Ui::action('fa-eye-slash', 'Sembunyikan dari portal', ['unpublish', 'id' => $m->id], ['data-method' => 'post'])
                    : (!$m->is_publish && $can('publish') ? Ui::action('fa-check', 'Terbitkan di portal', ['publish', 'id' => $m->id], ['data-method' => 'post']) : null),
                $m->sumber === Infografis::OTOMATIS && $can('buat-ulang')
                    ? Ui::action('fa-refresh', 'Gambar ulang dari data terbaru', ['buat-ulang', 'id' => $m->id], ['data-method' => 'post', 'data-confirm' => 'Gambar ulang infografis ini dari data dokumen terbaru?'])
                    : null,
                $can('update') ? Ui::action('fa-pencil', 'Ubah teks atau ganti gambar', ['update', 'id' => $m->id]) : null,
                $can('hapus') ? Ui::delete(['hapus', 'id' => $m->id], 'Hapus infografis ini? Catatan diseminasinya ikut terhapus.') : null,
            ])),
        ],
    ],
]) ?>
