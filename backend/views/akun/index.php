<?php

use common\components\Access;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $user common\models\User */
/* @var $roles yii\rbac\Role[] */
/* @var $permissions yii\rbac\Permission[] */
/* @var $activity backend\models\LogPustakawan[] */

$this->title = 'Akun Saya';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="split-page">
    <div>
        <section class="box">
            <div class="box-header with-border"><h2 class="box-title">Yang dapat Anda lakukan</h2></div>
            <div class="box-body">
                <?php foreach ($roles as $role): ?>
                    <p><span class="label label-role"><?= Html::encode(ucfirst($role->name)) ?></span> <?= Html::encode($role->description) ?></p>
                <?php endforeach; ?>
                <ul class="permission-list">
                    <?php foreach (array_intersect_key(Access::PERMISSIONS, $permissions) as [, $label]): ?>
                        <li class="has"><i class="fa fa-check" aria-hidden="true"></i> <?= $label ?></li>
                    <?php endforeach; ?>
                </ul>
                <p class="text-muted">Perlu izin lain? Hubungi superadmin.</p>
            </div>
        </section>
        <?= $this->render('/pengguna/_aktivitas', ['activity' => $activity]) ?>
    </div>
    <aside>
        <section class="box">
            <div class="box-body user-summary">
                <?= $this->render('/pengguna/_avatar', ['user' => $user, 'class' => 'avatar--large']) ?>
                <p><strong><?= Html::encode($user->username) ?></strong><span class="doc-meta"><?= Html::encode($user->email) ?></span></p>
                <?= Html::a('Ganti kata sandi', ['sandi'], ['class' => 'btn btn-primary btn-block']) ?>
            </div>
        </section>
        <section class="box">
            <div class="box-header with-border"><h2 class="box-title">Foto</h2></div>
            <div class="box-body">
                <?= Html::beginForm(['foto'], 'post', ['enctype' => 'multipart/form-data']) ?>
                    <div class="form-group">
                        <label for="foto">Pilih foto JPG atau PNG</label>
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                    <button type="submit" class="btn btn-default">Simpan foto</button>
                <?= Html::endForm() ?>
            </div>
        </section>
    </aside>
</div>
