<?php

use backend\components\Ui;
use common\components\TerjemahDokumen;
use kartik\grid\GridView;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $cari string */
/* @var $bahasa string */
/* @var $dataProvider yii\data\ActiveDataProvider */

$this->title = 'Glosarium Terjemahan';
$this->params['breadcrumbs'][] = ['label' => 'Terjemahan Dokumen', 'url' => ['/terjemahan/index']];
$this->params['breadcrumbs'][] = $this->title;
$canDelete = Helper::checkRoute('/glosarium/hapus');
?>
<p class="doc-meta storage-summary">
    Istilah baku dikirim ke mesin terjemahan dan diperiksa saat peninjauan: bila terjemahan tidak memakai istilah ini, peninjau mendapat peringatan.
    Menyimpan istilah yang sudah ada akan mengubahnya.
</p>
<?= Html::beginForm(['simpan'], 'post', ['class' => 'box glosarium-form']) ?>
    <div class="box-body">
        <div class="form-group"><label for="g-istilah">Istilah (Indonesia)</label><input id="g-istilah" name="istilah" class="form-control" maxlength="150" required placeholder="mis. Peraturan Bupati"></div>
        <div class="form-group"><label for="g-bahasa">Bahasa</label><?= Html::dropDownList('bahasa', 'en', TerjemahDokumen::BAHASA, ['id' => 'g-bahasa', 'class' => 'form-control']) ?></div>
        <div class="form-group"><label for="g-terjemahan">Terjemahan baku</label><input id="g-terjemahan" name="terjemahan" class="form-control" maxlength="150" required placeholder="mis. Regent Regulation"></div>
        <div class="form-group"><label for="g-catatan">Catatan (opsional)</label><input id="g-catatan" name="catatan" class="form-control" maxlength="255" placeholder="sumber, mis. terjemahan resmi Ditjen PP"></div>
        <button type="submit" class="btn btn-primary">Simpan istilah</button>
    </div>
<?= Html::endForm() ?>

<?= Html::beginForm(['index'], 'get', ['class' => 'list-filter', 'role' => 'search', 'aria-label' => 'Cari istilah']) ?>
    <div class="search-field"><i class="fa fa-search" aria-hidden="true"></i><input type="search" name="cari" value="<?= Html::encode($cari) ?>" class="form-control" placeholder="Cari istilah" aria-label="Cari istilah"></div>
    <?= Html::dropDownList('bahasa', $bahasa, TerjemahDokumen::BAHASA, ['class' => 'form-control', 'prompt' => 'Semua bahasa', 'aria-label' => 'Bahasa', 'data-autosubmit' => true]) ?>
    <button type="submit" class="btn btn-default">Cari</button>
<?= Html::endForm() ?>

<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'bordered' => false,
    'striped' => false,
    'summary' => 'Ditampilkan {begin} - {end} dari {totalCount} istilah',
    'emptyText' => 'Belum ada istilah.',
    'columns' => [
        ['label' => 'Istilah', 'value' => 'istilah'],
        ['label' => 'Bahasa', 'value' => static fn ($r) => TerjemahDokumen::BAHASA[$r['bahasa']] ?? $r['bahasa']],
        ['label' => 'Terjemahan baku', 'format' => 'raw', 'value' => static fn ($r) => Html::tag('span', Html::encode($r['terjemahan']), ['lang' => $r['bahasa']])],
        ['label' => 'Catatan', 'value' => static fn ($r) => $r['catatan'] ?: '-'],
        ['label' => 'Aksi', 'format' => 'raw', 'contentOptions' => ['class' => 'row-actions'], 'value' => static fn ($r) => $canDelete ? Ui::delete(['hapus', 'id' => $r['id']], "Hapus istilah \"{$r['istilah']}\"?") : ''],
    ],
]) ?>
