<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $users common\models\User[] */
/* @var $roles string[] */
/* @var $q string */
/* @var $peran string */
/* @var $status string */

$this->title = 'Pengguna';
$this->params['breadcrumbs'][] = $this->title;
$formatter = Yii::$app->formatter;
?>
<section class="box">
    <?= Html::beginForm(['index'], 'get', ['class' => 'list-filter', 'role' => 'search', 'aria-label' => 'Cari pengguna']) ?>
        <div class="search-field">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" class="form-control" value="<?= Html::encode($q) ?>" placeholder="Cari nama atau email" aria-label="Cari nama atau email">
        </div>
        <?= Html::dropDownList('peran', $peran, array_combine($roles, array_map('ucfirst', $roles)), ['prompt' => 'Semua peran', 'class' => 'form-control', 'aria-label' => 'Peran']) ?>
        <?= Html::dropDownList('status', $status, ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'], ['prompt' => 'Semua status', 'class' => 'form-control', 'aria-label' => 'Status']) ?>
        <button type="submit" class="btn btn-default">Cari</button>
        <?= Html::a('<i class="fa fa-plus" aria-hidden="true"></i> Tambah pengguna', ['tambah'], ['class' => 'btn btn-primary list-add']) ?>
    <?= Html::endForm() ?>
    <div class="table-responsive">
        <table class="table user-table">
            <thead><tr><th scope="col">Pengguna</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Terakhir masuk</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td>
                        <div class="user-cell">
                            <?= $this->render('_avatar', ['user' => $user]) ?>
                            <div>
                                <?= Html::a(Html::encode($user->username), ['view', 'id' => $user->id]) ?>
                                <?php if ($user->id == Yii::$app->user->id): ?><span class="text-muted">(Anda)</span><?php endif; ?>
                                <span class="doc-meta"><?= Html::encode($user->email) ?></span>
                            </div>
                        </div>
                    </td>
                    <td><?= $this->render('_peran', ['user' => $user]) ?></td>
                    <td><?= $this->render('_status', ['user' => $user]) ?></td>
                    <td class="nowrap"><?= $user->last_login_at ? $formatter->asRelativeTime($user->last_login_at . ' Asia/Jakarta') : '<span class="text-muted">-</span>' ?></td>
                    <td class="row-actions"><?= Html::a('Kelola', ['view', 'id' => $user->id], ['class' => 'btn btn-default btn-sm', 'aria-label' => "Kelola $user->username"]) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?><tr><td colspan="5" class="text-muted">Tidak ada pengguna yang cocok.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
