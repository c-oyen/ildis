<?php

use backend\components\Berkas;
use backend\components\KelengkapanReport;
use backend\models\DataLampiran;
use backend\models\DokumenJdih;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/**
 * Head of every document page: what it is, its state, what JDIHN still misses, and the actions.
 *
 * @var yii\web\View $this
 * @var yii\db\ActiveRecord $model
 * @var bool $verify opened from the verification pages
 */

$verify = $verify ?? false;
$published = (bool) $model->is_publish;
$route = $verify ? '/' . KelengkapanReport::ROUTES[(int) $model->tipe_dokumen] : '/' . Yii::$app->controller->uniqueId;
$this->title = html_entity_decode($model->judul, ENT_QUOTES | ENT_HTML5);
$meta = array_filter([$model->jenis_peraturan, $model->nomor_peraturan ? "Nomor {$model->nomor_peraturan}" : null, $model->tahun_terbit]);

// Where each gap is filled in; a missing file on disk is replaced on the page of the file JDIHN gets
$report = KelengkapanReport::ofDocument((int) $model->id);
$files = DataLampiran::ofDocument((int) $model->id)->all();
$main = Berkas::keJdihn($files);
$fixes = ['tanggal' => 'update', 'schema' => 'update', 'pdf' => 'tambah-lampiran', 'file' => $main ? 'ubah-lampiran' : 'tambah-lampiran', 'abstrak' => 'ubah-abstrak', 'subjek' => 'tambah-subyek', 'bidang' => 'update'];
$fixIds = ['file' => $main->id ?? $model->id];

$button = static fn (string $label, string $route, string $class = 'btn-default', array $options = []) => Helper::checkRoute($route)
    ? Html::a($label, [$route, 'id' => $model->id], $options + ['class' => "btn $class"]) : '';
$ask = static fn (string $question) => ['data-method' => 'post', 'data-confirm' => $question];
?>
<section class="box doc-head">
    <div class="doc-head-main">
        <div>
            <p class="doc-meta"><?= Html::encode(implode(' · ', $meta), false) ?></p>
            <p class="doc-badges">
                <span class="label <?= $published ? 'label-success' : 'label-warning' ?>"><?= $published ? 'Terbit' : 'Menunggu verifikasi' ?></span>
                <?php if ((int) $model->tipe_dokumen === DokumenJdih::TYPE_PERATURAN && $model->status): ?>
                    <span class="label <?= $model->status === 'Berlaku' ? 'label-success' : 'label-default' ?>"><?= Html::encode($model->status) ?></span>
                <?php endif; ?>
            </p>
        </div>
        <div class="doc-actions">
            <?php if ($published): ?>
                <?= Html::a('Lihat di portal', '/dokumen/view?id=' . $model->id, ['class' => 'btn btn-default', 'target' => '_blank']) ?>
            <?php endif; ?>
            <?php if ($verify): ?>
                <?= $button('Tulis catatan', '/catatan-verifikasi/create') ?>
                <?= $published
                    ? $button('Batalkan publikasi', 'unpublish-view', 'btn-danger', $ask('Dokumen ini akan hilang dari portal publik dan feed JDIHN. Lanjutkan?'))
                    : $button('Terbitkan', 'publish-view', 'btn-primary', $ask('Terbitkan dokumen ini di portal publik?')) ?>
            <?php else: ?>
                <?= $button('<i class="fa fa-upload" aria-hidden="true"></i> Unggah berkas', "$route/tambah-lampiran") ?>
                <?= $button('<i class="fa fa-language" aria-hidden="true"></i> Terjemahan', '/terjemahan/dokumen') ?>
                <?= $published ? '' : $button('Periksa dan terbitkan', '/verifikasi/view') ?>
                <?= $button('Ubah data', "$route/update", 'btn-primary') ?>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($report['issues']): ?>
        <div class="doc-gaps">
            <h2>Perlu dilengkapi untuk JDIHN</h2>
            <ul>
                <?php foreach ($report['issues'] as $issue): ?>
                    <li>
                        <?= Html::encode($issue === 'schema' ? ucfirst(str_replace('_', ' ', $report['schema'])) : KelengkapanReport::ISSUES[$issue]) ?>
                        <?php if (Helper::checkRoute("$route/{$fixes[$issue]}")): ?>
                            <?= Html::a('Lengkapi', ["$route/{$fixes[$issue]}", 'id' => $fixIds[$issue] ?? $model->id]) ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php else: ?>
        <p class="doc-complete"><i class="fa fa-check" aria-hidden="true"></i> Data untuk JDIHN sudah lengkap.</p>
    <?php endif; ?>
    <?= $this->render('/document/_pratinjau', ['model' => $model, 'report' => $report, 'files' => $files]) ?>
</section>
