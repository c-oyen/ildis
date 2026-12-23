<?php

use backend\components\PembentukanActions;
use backend\components\Ui;
use backend\models\Diseminasi;
use backend\models\DokumenJdih;
use backend\models\DokumenTerkait;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/**
 * "Pembentukan & Diseminasi" tab of a regulation (PembentukanActions). The JDIHN performance report reads it.
 *
 * @var yii\web\View $this
 * @var yii\db\ActiveRecord $model the regulation
 */

$route = '/' . Yii::$app->controller->uniqueId;
$can = static fn (string $action) => Helper::checkRoute("$route/$action");
$links = DokumenTerkait::find()->where(['id_dokumen' => $model->id])->orderBy(['id' => SORT_ASC])->all();
$docs = DokumenJdih::find()->select(['id', 'judul', 'jenis_peraturan', 'tahun_terbit', 'is_publish'])
    ->where(['id' => array_filter(array_column($links, 'id_dokumen_terkait')) ?: [0]])->indexBy('id')->all();
$choices = [];
foreach (DokumenJdih::find()->select(['id', 'judul', 'jenis_peraturan', 'tahun_terbit'])
    ->where(['tipe_dokumen' => DokumenJdih::TYPE_MONOGRAFI, 'jenis_peraturan' => PembentukanActions::pembentukanJenis()])
    ->andWhere(['not in', 'id', array_keys($docs) ?: [0]])
    ->orderBy(['jenis_peraturan' => SORT_ASC, 'tahun_terbit' => SORT_DESC, 'judul' => SORT_ASC])->asArray()->all() as $doc) {
    $choices[ucwords(strtolower($doc['jenis_peraturan']))][$doc['id']] = mb_strimwidth(($doc['tahun_terbit'] ? "{$doc['tahun_terbit']} · " : '') . $doc['judul'], 0, 150, '…');
}
$spread = Diseminasi::find()->where(['id_dokumen' => $model->id])->orderBy(['tanggal' => SORT_DESC, 'id' => SORT_DESC])->all();
$form = new Diseminasi(['tanggal' => date('Y-m-d')]);
?>
<div class="pembentukan">
    <section>
        <h3 class="section-title">Dokumen pembentukan</h3>
        <p class="doc-meta">
            Rancangan, naskah akademik/keterangan/penjelasan/naskah urgensi, dan risalah pembahasan peraturan ini.
            Tampil di halaman publik dan dihitung di <?= Html::a('Laporan Kinerja JDIHN', ['/laporan/kinerja']) ?>.
        </p>
        <?php if ($links === []): ?>
            <p class="empty">Belum ada dokumen pembentukan yang ditautkan.</p>
        <?php else: ?>
            <table class="table berkas-list">
                <thead><tr><th scope="col">Dokumen</th><th scope="col">Portal</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                <?php foreach ($links as $link): ?>
                    <?php $doc = $docs[$link->id_dokumen_terkait] ?? null; ?>
                    <tr>
                        <td class="berkas-name">
                            <?php if ($doc): ?>
                                <?= Html::a(Html::encode($doc->judul), ['/monografi/view', 'id' => $doc->id]) ?>
                                <span class="doc-meta"><?= Html::encode(implode(' · ', array_filter([$doc->jenis_peraturan, $doc->tahun_terbit]))) ?></span>
                            <?php else: ?>
                                <?= Html::encode($link->document_terkait ?: 'Dokumen sudah dihapus') ?>
                            <?php endif; ?>
                        </td>
                        <td><?= $doc ? Ui::state((bool) $doc->is_publish, 'Terpublikasi', 'Belum terbit') : '-' ?></td>
                        <td class="row-actions">
                            <?php if ($can('hapus-pembentukan')): ?>
                                <?= Ui::delete(["$route/hapus-pembentukan", 'id' => $link->id], 'Lepas tautan ini? Dokumennya tetap ada.') ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($can('tautkan-pembentukan')): ?>
            <?php if ($choices === []): ?>
                <p class="doc-meta">Belum ada dokumen pembentukan lain. Unggah dulu di menu <?= Html::a('Dokumen Pembentukan PUU', ['/dokumen-pembentukan-puu/index']) ?>.</p>
            <?php else: ?>
                <?= Html::beginForm(["$route/tautkan-pembentukan", 'id' => $model->id], 'post', ['class' => 'inline-add']) ?>
                    <label for="pembentukan-dokumen">Tautkan dokumen</label>
                    <?= Html::dropDownList('dokumen', null, $choices, ['id' => 'pembentukan-dokumen', 'class' => 'form-control', 'prompt' => 'Pilih rancangan, naskah, risalah, ...', 'required' => true]) ?>
                    <button type="submit" class="btn btn-primary">Tautkan</button>
                <?= Html::endForm() ?>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section>
        <h3 class="section-title">Diseminasi</h3>
        <p class="doc-meta">Infografis, video, artikel, berita, atau unggahan media sosial yang menyebarluaskan peraturan ini. Tampil di halaman publik.</p>
        <?php if ($spread === []): ?>
            <p class="empty">Belum ada diseminasi.</p>
        <?php else: ?>
            <table class="table berkas-list">
                <thead><tr><th scope="col">Konten</th><th scope="col" class="berkas-date">Tanggal</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                <?php foreach ($spread as $item): ?>
                    <tr>
                        <td class="berkas-name">
                            <?= Html::a(Html::encode($item->judul), $item->url, ['target' => '_blank', 'rel' => 'noopener noreferrer']) ?>
                            <span class="doc-meta"><?= Html::encode($item->bentuk . ' · ' . $item->url) ?></span>
                        </td>
                        <td class="berkas-date"><?= Yii::$app->formatter->asDate($item->tanggal, 'php:d-m-Y') ?></td>
                        <td class="row-actions">
                            <?php if ($can('hapus-diseminasi')): ?>
                                <?= Ui::delete(["$route/hapus-diseminasi", 'id' => $item->id], 'Hapus diseminasi ini dari peraturan?') ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($can('tambah-diseminasi')): ?>
            <?= Html::beginForm(["$route/tambah-diseminasi", 'id' => $model->id], 'post', ['class' => 'diseminasi-form']) ?>
                <div class="form-group">
                    <?= Html::activeLabel($form, 'bentuk', ['for' => 'diseminasi-bentuk']) ?>
                    <?= Html::activeDropDownList($form, 'bentuk', array_combine(Diseminasi::BENTUK, Diseminasi::BENTUK), ['id' => 'diseminasi-bentuk', 'class' => 'form-control', 'required' => true]) ?>
                </div>
                <div class="form-group">
                    <?= Html::activeLabel($form, 'judul', ['for' => 'diseminasi-judul']) ?>
                    <?= Html::activeTextInput($form, 'judul', ['id' => 'diseminasi-judul', 'class' => 'form-control', 'maxlength' => 255, 'required' => true]) ?>
                </div>
                <div class="form-group">
                    <?= Html::activeLabel($form, 'url', ['for' => 'diseminasi-url']) ?>
                    <?= Html::activeInput('url', $form, 'url', ['id' => 'diseminasi-url', 'class' => 'form-control', 'maxlength' => 1000, 'required' => true, 'placeholder' => 'https://']) ?>
                </div>
                <div class="form-group">
                    <?= Html::activeLabel($form, 'tanggal', ['for' => 'diseminasi-tanggal']) ?>
                    <?= Html::activeInput('date', $form, 'tanggal', ['id' => 'diseminasi-tanggal', 'class' => 'form-control', 'required' => true]) ?>
                </div>
                <button type="submit" class="btn btn-primary">Tambah diseminasi</button>
            <?= Html::endForm() ?>
        <?php endif; ?>
    </section>
</div>
