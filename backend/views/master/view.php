<?php

use common\models\User;
use mdm\admin\components\Helper;
use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model yii\db\ActiveRecord */

['title' => $title, 'one' => $one, 'name' => $name, 'fields' => $fields] = $this->context->master();
$this->title = (string) $model->$name !== '' ? $model->$name : '(tanpa nama)';
$this->params['breadcrumbs'][] = ['label' => $title, 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$who = static fn ($id) => $id ? (User::findOne(['id' => $id])->username ?? '-') : '-';
$when = static fn ($value) => $value && !str_starts_with($value, '0000') ? Yii::$app->formatter->asDate($value, 'd MMMM y') : '-';
$attributes = [];
foreach ($fields as $attribute) {
    $attributes[] = match ($attribute) {
        'status' => ['attribute' => 'status', 'value' => $model->status === 'Tidak Publish' ? 'Tidak terbit' : 'Terbit'],
        'parent_id' => ['label' => 'Kelompok', 'value' => $model::find()->select('name')->where(['id' => $model->parent_id])->scalar() ?: 'Kelompok utama'],
        'second_id' => ['attribute' => 'second_id', 'label' => 'Kode urut'],
        default => $attribute,
    };
}
foreach (['created' => 'Dibuat', 'updated' => 'Diubah'] as $key => $label) {
    if ($model->hasAttribute("{$key}_at")) {
        $by = $model->hasAttribute("{$key}_by") ? "{$key}_by" : "_{$key}_by";
        $person = $model->hasAttribute($by) ? $who($model->$by) : '-';
        $attributes[] = ['label' => $label, 'value' => $when($model->{"{$key}_at"}) . ($person !== '-' ? " oleh $person" : '')];
    }
}
?>
<section class="box">
    <div class="box-header with-border head-actions">
        <?= Html::a('<i class="fa fa-mail-reply" aria-hidden="true"></i> Kembali', ['index'], ['class' => 'btn btn-default']) ?>
        <?php if (Helper::checkRoute('update')): ?><?= Html::a('Ubah', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?><?php endif; ?>
        <?php if (Helper::checkRoute('delete')): ?>
            <?= Html::a('Hapus', ['delete', 'id' => $model->id], ['class' => 'btn btn-danger', 'data-method' => 'post', 'data-confirm' => "Hapus $one ini? Tindakan ini tidak dapat dibatalkan."]) ?>
        <?php endif; ?>
    </div>
    <?= DetailView::widget(['model' => $model, 'attributes' => $attributes, 'options' => ['class' => 'table detail-view']]) ?>
</section>
