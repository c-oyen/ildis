<?php

use common\models\User;

/* @var $user User */

$locked = $user->suspended_until && strtotime($user->suspended_until) > time();
?>
<?php if ($user->status != User::STATUS_ACTIVE): ?>
    <span class="label label-default">Nonaktif</span>
<?php elseif ($locked): ?>
    <span class="label label-danger">Terkunci sementara</span>
<?php elseif ($user->temp_password_until !== null): ?>
    <span class="label label-warning">Belum ganti kata sandi</span>
<?php else: ?>
    <span class="label label-success">Aktif</span>
<?php endif; ?>
