<?php

use backend\models\CatatanVerifikasi;
use backend\models\DataLampiran;
use backend\models\DokumenJdih;
use kartik\grid\GridView;
use mdm\admin\components\Helper;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

/**
 * The document list of every type, and of the verification pages.
 *
 * @var yii\web\View $this
 * @var yii\base\Model $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var string $title
 * @var array<string, string> $kinds filter options for jenis_peraturan
 * @var string|null $note route that publishes a document with a verification note
 * @var int $type tipe_dokumen, 0 for all
 */

$verify = $verify ?? false;
$note = $note ?? null;
$this->title = $title;
$this->params['breadcrumbs'][] = $title;

$isRegulation = $type === DokumenJdih::TYPE_PERATURAN;
$years = DokumenJdih::find()->select('tahun_terbit')->distinct()
    ->where(['not', ['tahun_terbit' => [null, '', '0']]])->andFilterWhere(['tipe_dokumen' => $type ?: null])
    ->orderBy(['tahun_terbit' => SORT_DESC])->column();
$filters = [
    'jenis_peraturan' => ['Semua jenis', $kinds],
    'tahun_terbit' => ['Semua tahun', array_combine($years, $years)],
];
if ($isRegulation && !$verify) {
    $filters['status'] = ['Semua keberlakuan', ['Berlaku' => 'Berlaku', 'Tidak Berlaku' => 'Tidak berlaku']];
}
if (!$verify) {
    $filters['is_publish'] = ['Semua publikasi', [1 => 'Terbit', 0 => 'Menunggu verifikasi']];
}
$active = array_filter(
    array_intersect_key($searchModel->attributes, $filters + ['judul' => 1]),
    static fn ($value) => (string) $value !== ''
);

// One query per fact for the whole page
$ids = $dataProvider->getKeys();
$withPdf = array_flip(DataLampiran::find()->select('id_dokumen')->where(['id_dokumen' => $ids])
    ->andWhere(['not', ['dokumen_lampiran' => [null, '']]])->column());
$notes = ArrayHelper::map(
    CatatanVerifikasi::find()->where(['dokumen_id' => $ids])->orderBy(['id' => SORT_ASC])->all(),
    'dokumen_id',
    'catatan'
);

$can = array_filter(array_combine(
    $routes = ['update', 'delete', 'inactive', 'active', 'update-peraturan'],
    array_map([Helper::class, 'checkRoute'], $routes)
));
$action = static fn (string $icon, string $label, array|string $url, array $options = []) => Html::a(
    '<i class="fa ' . $icon . '" aria-hidden="true"></i>',
    $url,
    $options + ['class' => 'row-action', 'title' => $label, 'aria-label' => $label]
);
$post = static fn (string $question) => ['data-method' => 'post', 'data-confirm' => $question];
?>
<div class="box doc-list">
    <?= Html::beginForm([''], 'get', ['class' => 'list-filter', 'role' => 'search']) ?>
        <?php if (!empty($searchModel->documentTypeId)): ?>
            <?= Html::activeHiddenInput($searchModel, 'documentTypeId') ?>
        <?php endif; ?>
        <div class="search-field">
            <i class="fa fa-search" aria-hidden="true"></i>
            <?= Html::activeInput('search', $searchModel, 'judul', ['class' => 'form-control', 'placeholder' => 'Cari judul', 'aria-label' => 'Cari judul']) ?>
        </div>
        <button type="submit" class="btn btn-default">Cari</button>
        <?php if (!$verify && Helper::checkRoute('create')): ?>
            <?= Html::a('<i class="fa fa-plus" aria-hidden="true"></i> Tambah', ['create'], ['class' => 'btn btn-primary list-add']) ?>
        <?php endif; ?>
        <div class="list-selects">
        <?php foreach ($filters as $attribute => [$prompt, $options]): ?>
            <?php if ($options): ?>
                <?= Html::activeDropDownList($searchModel, $attribute, $options, ['class' => 'form-control', 'prompt' => $prompt, 'aria-label' => $prompt, 'data-autosubmit' => true]) ?>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($active): ?>
            <?= Html::a('Hapus filter', ['', $searchModel->formName() => array_filter(['documentTypeId' => $searchModel->documentTypeId ?? null])]) ?>
        <?php endif; ?>
        </div>
    <?= Html::endForm() ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'bordered' => false,
        'striped' => false,
        'responsiveWrap' => false,
        'layout' => "<div class=\"list-info\">{summary}<div class=\"btn-toolbar\">{toggleData}{export}</div></div>\n{items}\n{pager}",
        'emptyText' => $active ? 'Tidak ada dokumen yang cocok. Coba kurangi filter.' : ($verify ? 'Tidak ada dokumen yang menunggu verifikasi.' : 'Belum ada dokumen.'),
        'columns' => array_values(array_filter([
            [
                'attribute' => 'judul',
                'label' => 'Dokumen',
                'format' => 'raw',
                'contentOptions' => ['class' => 'doc-cell'],
                'value' => static function ($d) use ($notes) {
                    $meta = array_filter([$d->jenis_peraturan, $d->nomor_peraturan ? "Nomor {$d->nomor_peraturan}" : null, $d->tahun_terbit]);

                    return Html::a(Html::encode($d->judul, false), ['view', 'id' => $d->id])
                        . Html::tag('span', Html::encode(implode(' · ', $meta), false), ['class' => 'doc-meta'])
                        . (!$d->is_publish && isset($notes[$d->id])
                            ? Html::tag('span', '<i class="fa fa-comment-o" aria-hidden="true"></i> ' . Html::encode($notes[$d->id]), ['class' => 'doc-note'])
                            : '');
                },
            ],
            $isRegulation ? [
                'attribute' => 'status',
                'label' => 'Keberlakuan',
                'format' => 'raw',
                'value' => static fn ($d) => $d->status
                    ? Html::tag('span', Html::encode($d->status), ['class' => 'label ' . ($d->status === 'Berlaku' ? 'label-success' : 'label-default')])
                        . ($d->status_terakhir ? Html::tag('span', Html::encode(ucfirst($d->status_terakhir)), ['class' => 'doc-meta']) : '')
                    : '',
            ] : null,
            [
                'label' => 'Berkas',
                'format' => 'raw',
                'value' => static fn ($d) => isset($withPdf[$d->id])
                    ? 'PDF' . ($d->abstrak ? ' + abstrak' : '')
                    : Html::tag('span', 'Belum ada PDF', ['class' => 'text-danger']),
            ],
            $verify ? null : [
                'attribute' => 'is_publish',
                'label' => 'Publikasi',
                'format' => 'raw',
                'value' => static fn ($d) => $d->is_publish
                    ? '<span class="label label-success">Terbit</span>'
                    : '<span class="label label-warning">Menunggu verifikasi</span>',
            ],
            [
                'attribute' => 'updated_at',
                'label' => 'Diubah',
                'contentOptions' => ['class' => 'nowrap'],
                'value' => static fn ($d) => $d->updated_at ? Yii::$app->formatter->asDate($d->updated_at, 'd MMM y') : '',
            ],
            [
                'label' => 'Aksi',
                'format' => 'raw',
                'hiddenFromExport' => true,
                'contentOptions' => ['class' => 'row-actions'],
                'value' => static function ($d) use ($verify, $can, $action, $post, $note) {
                    if ($verify) {
                        return Html::a('Periksa', ['view', 'id' => $d->id], ['class' => 'btn btn-default'])
                            . (isset($can['update-peraturan']) && (int) $d->tipe_dokumen === DokumenJdih::TYPE_PERATURAN
                                ? $action('fa-pencil', 'Ubah', ['update-peraturan', 'id' => $d->id]) : '')
                            . (isset($can['active'])
                                ? Html::a('Terbitkan', ['active', 'id' => $d->id, 'tahun' => $d->tahun_terbit], ['class' => 'btn btn-primary'] + $post('Terbitkan dokumen ini di portal publik?')) : '');
                    }

                    return (isset($can['update']) ? $action('fa-pencil', 'Ubah', ['update', 'id' => $d->id]) : '')
                        . ($d->is_publish
                            ? $action('fa-external-link', 'Lihat di portal publik', '/dokumen/view?id=' . $d->id, ['target' => '_blank'])
                                . (isset($can['inactive']) ? $action('fa-eye-slash', 'Batalkan publikasi', ['inactive', 'id' => $d->id], $post('Dokumen ini akan hilang dari portal publik dan feed JDIHN. Lanjutkan?')) : '')
                            : ($note && Helper::checkRoute($note) ? $action('fa-check', 'Terbitkan dengan catatan', [$note, 'id' => $d->id]) : ''))
                        . (isset($can['delete']) ? $action('fa-trash-o', 'Hapus', ['delete', 'id' => $d->id], ['class' => 'row-action row-action--danger'] + $post('Hapus dokumen ini? Tindakan ini tidak dapat dibatalkan.')) : '');
                },
            ],
        ])),
    ]) ?>
</div>
