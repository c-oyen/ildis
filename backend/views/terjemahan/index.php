<?php

use backend\components\KelengkapanReport;
use common\components\TerjemahDokumen;
use kartik\grid\GridView;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $status string|null */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $siap bool */

$this->title = 'Terjemahan Dokumen';
$this->params['breadcrumbs'][] = $this->title;
$labels = ['antri' => ['Menunggu server', 'warning'], 'proses' => ['Sedang dikerjakan', 'info'], 'siap' => ['Siap ditinjau', 'primary'], 'galat' => ['Gagal', 'danger']];
$columns = [
    ['label' => 'Dokumen', 'format' => 'raw', 'value' => static fn ($r) => Html::a(Html::encode($r['judul']), ['dokumen', 'id' => $r['id_dokumen']])],
    ['label' => 'Bahasa', 'value' => static fn ($r) => TerjemahDokumen::BAHASA[$r['bahasa']] ?? $r['bahasa']],
    ['label' => 'Status', 'format' => 'raw', 'value' => static fn ($r) => Html::tag('span', $r['terbit'] ? 'Terbit' : $labels[$r['status']][0], ['class' => 'label label-' . ($r['terbit'] ? 'success' : $labels[$r['status']][1])])],
    ['label' => 'Ditinjau', 'contentOptions' => ['class' => 'nowrap'], 'value' => static fn ($r) => $r['jumlah'] ? "{$r['disetujui']} / {$r['jumlah']}" : '-'],
    ['attribute' => 'updated_at', 'label' => 'Diubah', 'contentOptions' => ['class' => 'nowrap'], 'value' => static fn ($r) => Yii::$app->formatter->asDatetime($r['updated_at'], 'php:d-m-Y H:i')],
];
?>
<p class="doc-meta storage-summary">
    Terjemahan dokumen dibuat mesin di server sendiri lalu ditinjau staf. Hasilnya dapat diunduh sebagai konsep terjemahan untuk
    diajukan ke Ditjen PP Kemenkum dan diterbitkan sebagai terjemahan tidak resmi. Mulai dari tombol <strong>Terjemahan</strong> di halaman dokumen.
    Istilah baku diatur di <?= Html::a('Glosarium Terjemahan', ['/glosarium/index']) ?>.
</p>
<?php if (!$siap): ?>
    <p class="alert alert-warning">Server belum siap: perlu LibreTranslate (runbook Section 8.12) dan poppler-utils serta Tesseract (Section 8.13).</p>
<?php endif; ?>
<p class="tinjau-saring">
    <?= Html::a('Semua', ['index'], ['class' => 'btn btn-sm ' . ($status ? 'btn-default' : 'btn-primary')]) ?>
    <?php foreach ($labels as $key => [$label]): ?>
        <?= Html::a($label, ['index', 'status' => $key], ['class' => 'btn btn-sm ' . ($status === $key ? 'btn-primary' : 'btn-default')]) ?>
    <?php endforeach; ?>
</p>
<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'bordered' => false,
    'striped' => false,
    'summary' => 'Ditampilkan {begin} - {end} dari {totalCount}',
    'emptyText' => 'Belum ada terjemahan.',
    'columns' => $columns,
]) ?>
<?php if (!$status && $dataProvider->getTotalCount() === 0): ?>
    <?= $this->render('/master/_contoh', ['columns' => $columns, 'rows' => [
        ['id_dokumen' => 0, 'judul' => 'Peraturan Bupati Bangka tentang Contoh Pertama', 'bahasa' => 'en', 'status' => 'siap', 'terbit' => 0, 'disetujui' => 12, 'jumlah' => 40, 'updated_at' => date('Y-m-d 09:15:00')],
        ['id_dokumen' => 0, 'judul' => 'Peraturan Daerah tentang Contoh Kedua', 'bahasa' => 'zh-CN', 'status' => 'antri', 'terbit' => 0, 'disetujui' => 0, 'jumlah' => 0, 'updated_at' => date('Y-m-d 08:00:00')],
    ]]) ?>
<?php endif; ?>
