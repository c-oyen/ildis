<?php

use common\components\TerjemahDokumen;
use yii\helpers\Html;
use yii\widgets\LinkPager;

/* @var $this yii\web\View */
/* @var $job common\models\TerjemahanDokumen */
/* @var $dokumen backend\models\DokumenJdih|null */
/* @var $saring string */
/* @var $dataProvider yii\data\ActiveDataProvider */

$nama = TerjemahDokumen::BAHASA[$job->bahasa];
$this->title = "Tinjau terjemahan bahasa $nama";
$this->params['breadcrumbs'][] = ['label' => 'Terjemahan Dokumen', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => 'Terjemahan', 'url' => ['dokumen', 'id' => $job->id_dokumen]];
$this->params['breadcrumbs'][] = 'Tinjau';
$filters = ['' => 'Semua segmen', 'belum' => 'Belum ditinjau', 'peringatan' => 'Ada peringatan'];
$segments = $dataProvider->getModels();
?>
<div class="tinjau">
    <section class="box tinjau-head">
        <div class="box-body">
            <div>
                <p class="doc-meta"><?= Html::encode((string) $dokumen?->judul) ?></p>
                <p><strong><?= $job->disetujui ?> dari <?= $job->jumlah ?></strong> segmen ditinjau</p>
                <progress class="stat-bar" max="<?= max(1, $job->jumlah) ?>" value="<?= $job->disetujui ?>" aria-label="Kemajuan tinjauan"></progress>
            </div>
            <nav class="tinjau-saring" aria-label="Saring segmen">
                <?php foreach ($filters as $key => $label): ?>
                    <?= Html::a($label, ['tinjau', 'id' => $job->id, 'saring' => $key], ['class' => 'btn btn-sm ' . ($saring === $key ? 'btn-primary' : 'btn-default'), 'aria-current' => $saring === $key ? 'page' : null]) ?>
                <?php endforeach; ?>
                <?= Html::a('<i class="fa fa-download" aria-hidden="true"></i> Konsep PDF', ['konsep', 'id' => $job->id], ['class' => 'btn btn-sm btn-default']) ?>
            </nav>
        </div>
    </section>

    <p class="help-block">
        Koreksi terjemahan di kolom kanan, lalu centang <strong>Setujui</strong>. Segmen yang disetujui masuk memori terjemahan dan
        otomatis mengisi teks yang sama di dokumen lain. Peringatan kuning menunjukkan yang perlu diperiksa: angka yang hilang,
        kata yang belum diterjemahkan, atau istilah glosarium.
    </p>

    <?php if ($segments === []): ?>
        <p class="empty"><?= $saring === '' ? 'Belum ada segmen.' : 'Tidak ada segmen yang cocok dengan saringan ini.' ?></p>
    <?php else: ?>
        <?= Html::beginForm(['tinjau', 'id' => $job->id, 'saring' => $saring, 'page' => Yii::$app->request->get('page')], 'post', ['class' => 'tinjau-form']) ?>
            <ol class="tinjau-list">
                <?php foreach ($segments as $s): ?>
                    <?php $warn = $s->daftarPeringatan(); $id = 'seg-' . $s->id; ?>
                    <li class="tinjau-item<?= $s->status === 'ditinjau' ? ' is-ok' : '' ?>">
                        <div class="tinjau-sumber">
                            <span class="doc-meta">Hal. <?= $s->halaman ?> · no. <?= $s->urutan ?></span>
                            <p lang="id"><?= nl2br(Html::encode($s->sumber)) ?></p>
                        </div>
                        <div class="tinjau-hasil">
                            <label class="sr-only" for="<?= $id ?>">Terjemahan segmen <?= $s->urutan ?></label>
                            <textarea id="<?= $id ?>" name="hasil[<?= $s->id ?>]" class="form-control" lang="<?= Html::encode($job->bahasa) ?>" rows="<?= min(12, max(2, (int) ceil(mb_strlen((string) $s->hasil) / 90))) ?>"<?= $warn ? ' aria-describedby="' . $id . '-periksa"' : '' ?> data-autosize><?= Html::encode((string) $s->hasil) ?></textarea>
                            <div class="tinjau-meta">
                                <label class="tinjau-setuju"><?= Html::checkbox('setuju[]', $s->status === 'ditinjau', ['value' => $s->id, 'aria-label' => "Setujui segmen {$s->urutan}"]) ?> Setujui</label>
                                <?php if ($s->dari_memori): ?><span class="label label-info">dari memori</span><?php endif; ?>
                                <?php if ($warn): ?><span id="<?= $id ?>-periksa"><?php foreach ($warn as $w): ?><span class="label label-warning"><?= Html::encode($w) ?></span> <?php endforeach; ?></span><?php endif; ?>
                                <?php if ($s->mesin !== null && $s->mesin !== $s->hasil): ?>
                                    <details><summary>Hasil mesin semula</summary><p lang="<?= Html::encode($job->bahasa) ?>"><?= Html::encode($s->mesin) ?></p></details>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
            <div class="tinjau-bar">
                <button type="button" class="btn btn-default" data-setujui-semua>Setujui semua di halaman ini</button>
                <button type="submit" class="btn btn-primary">Simpan halaman ini</button>
            </div>
        <?= Html::endForm() ?>
        <?= LinkPager::widget(['pagination' => $dataProvider->getPagination()]) ?>
    <?php endif; ?>
</div>
