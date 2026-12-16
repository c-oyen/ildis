<?php

use common\components\Access;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $form backend\models\PeranForm */
/* @var $role yii\rbac\Role|null */

$this->title = $role === null ? 'Tambah peran' : 'Peran ' . ucfirst($role->name);
$this->params['breadcrumbs'][] = ['label' => 'Peran & Izin', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$groups = [];
foreach (Access::PERMISSIONS as $name => [$group, $label, $help]) {
    if ($name !== Access::SYSTEM) {
        $groups[$group][$name] = [$label, $help];
    }
}
$error = $form->getFirstError('izin');
?>
<?php $active = ActiveForm::begin() ?>
<section class="box form-narrow">
    <div class="box-body">
        <?php if ($role === null): ?>
            <?= $active->field($form, 'nama')->textInput(['maxlength' => 40, 'placeholder' => 'editor berita', 'autofocus' => true])->hint('Huruf kecil. Tidak dapat diubah nanti.') ?>
        <?php endif; ?>
        <?= $active->field($form, 'keterangan')->textInput(['maxlength' => 200, 'placeholder' => 'Pekerjaan pemegang peran ini']) ?>
        <?php if ($error): ?><p class="error-summary"><?= Html::encode($error) ?></p><?php endif; ?>
        <?php foreach ($groups as $group => $permissions): ?>
            <fieldset class="choice-list">
                <legend><?= $group ?></legend>
                <?php foreach ($permissions as $name => [$label, $help]): ?>
                    <label class="choice">
                        <?= Html::checkbox(Html::getInputName($form, 'izin') . '[]', in_array($name, (array) $form->izin, true), ['value' => $name]) ?>
                        <span><strong><?= $label ?></strong><small><?= $help ?></small></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>
        <p class="text-muted"><i class="fa fa-lock" aria-hidden="true"></i> Mengelola pengguna, peran, dan keamanan login hanya untuk superadmin.</p>
    </div>
    <div class="box-footer">
        <?= Html::submitButton('Simpan', ['class' => 'btn btn-primary']) ?>
        <?= Html::a('Batal', ['index'], ['class' => 'btn btn-default']) ?>
    </div>
</section>
<?php ActiveForm::end() ?>
<?php if ($role !== null && !isset(Access::ROLES[$role->name])): ?>
    <?= Html::beginForm(['hapus', 'nama' => $role->name], 'post') ?>
        <?= Html::submitButton('Hapus peran ini', ['class' => 'btn btn-danger', 'data-confirm' => 'Hapus peran ini?']) ?>
    <?= Html::endForm() ?>
<?php endif; ?>
