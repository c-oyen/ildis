<?php

use backend\controllers\ProfilController;
use backend\models\FrontendConfig;
use common\components\SiteProfile;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model backend\models\ProfilInstansi */
/* @var $rows FrontendConfig[] by id */

$this->title = 'Profil Instansi';
$this->params['breadcrumbs'][] = $this->title;

$form = ActiveForm::begin([
    'layout' => 'horizontal',
    'fieldConfig' => ['horizontalCssClasses' => ['label' => '', 'wrapper' => '', 'offset' => '', 'hint' => '']],
]);
?>
<?= $form->errorSummary($model) ?>
<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Identitas dan kontak</h2></div>
    <div class="box-body">
        <?= $form->field($model, 'nama')->textInput(['maxlength' => true, 'placeholder' => 'JDIH Kabupaten Contoh'])->hint('Tampil di beranda, judul tab browser, dan hasil pencarian Google.') ?>
        <?= $form->field($model, 'unit')->textInput(['maxlength' => true, 'placeholder' => 'Bagian Hukum, Sekretariat Daerah'])->hint('Bagian yang mengelola portal ini.') ?>
        <?= $form->field($model, 'alamat')->textarea(['rows' => 2]) ?>
        <?= $form->field($model, 'telepon')->textInput(['placeholder' => '(0718) 440034']) ?>
        <?= $form->field($model, 'faks')->textInput() ?>
        <?= $form->field($model, 'email')->input('email') ?>
    </div>
</section>

<section class="box">
    <div class="box-header with-border"><h2 class="box-title">Media sosial</h2></div>
    <div class="box-body">
        <?php foreach (SiteProfile::socialLinks() as $link): ?>
            <?= $form->field($model, "sosial[$link->id]")->textInput(['placeholder' => 'https://'])->label(Html::encode($link->label)) ?>
        <?php endforeach; ?>
        <p class="text-muted">Yang kosong tidak tampil di portal.</p>
    </div>
</section>

<div class="form-actions"><?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?></div>
<?php ActiveForm::end(); ?>

<section class="box profile-pages">
    <div class="box-header with-border"><h2 class="box-title">Halaman profil dan gambar</h2></div>
    <ul class="doc-rows">
        <?php foreach (ProfilController::PAGES as $id => [$title, $url, $kind]): ?>
            <?php $filled = isset($rows[$id]) && !$rows[$id]->isEmptyOrSample(); ?>
            <li>
                <div>
                    <?= Html::a($title, ['halaman', 'id' => $id]) ?>
                    <span class="doc-meta"><?= $kind === 'image' ? 'Gambar' : 'Teks' ?></span>
                </div>
                <div class="row-actions">
                    <?php if ($filled): ?>
                        <a class="row-action" href="<?= $url ?>" target="_blank" title="Lihat di portal publik" aria-label="Lihat <?= $title ?> di portal publik"><i class="fa fa-external-link" aria-hidden="true"></i></a>
                    <?php else: ?>
                        <span class="label label-warning">Belum diisi</span>
                    <?php endif; ?>
                    <?= Html::a($filled ? 'Ubah' : 'Isi', ['halaman', 'id' => $id], ['class' => 'btn btn-default']) ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
