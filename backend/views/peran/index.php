<?php

use common\components\Access;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $roles array<string, array{role: yii\rbac\Role, users: int, permissions: array}> */

$this->title = 'Peran & Izin';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="page-lead">
    <p>Peran menentukan apa yang boleh dilakukan pengguna. Setiap pengguna memiliki satu peran.</p>
    <?= Html::a('<i class="fa fa-plus" aria-hidden="true"></i> Tambah peran', ['tambah'], ['class' => 'btn btn-primary']) ?>
</div>
<div class="role-grid">
    <?php foreach ($roles as $name => ['role' => $role, 'users' => $users, 'permissions' => $permissions]): ?>
        <section class="box role-card">
            <div class="box-body">
                <h2 class="box-title"><?= Html::encode(ucfirst($name)) ?></h2>
                <p class="text-muted"><?= Html::encode($role->description) ?></p>
                <ul class="permission-list">
                    <?php foreach (Access::PERMISSIONS as $permission => [, $label]): ?>
                        <?php $has = isset($permissions[$permission]); ?>
                        <li class="<?= $has ? 'has' : 'lacks' ?>"><i class="fa <?= $has ? 'fa-check' : 'fa-minus' ?>" aria-hidden="true"></i> <?= $label ?><?php if (!$has): ?><span class="sr-only"> (tidak)</span><?php endif; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="box-footer">
                <?= Html::a("$users pengguna", ['/pengguna/index', 'peran' => $name], ['class' => 'role-users']) ?>
                <?php if ($name === Access::SUPERADMIN): ?>
                    <span class="text-muted"><i class="fa fa-lock" aria-hidden="true"></i> Tidak dapat diubah</span>
                <?php else: ?>
                    <?= Html::a('Ubah izin', ['ubah', 'nama' => $name], ['class' => 'btn btn-default btn-sm', 'aria-label' => "Ubah izin $name"]) ?>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>
