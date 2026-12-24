<?php

use kartik\grid\GridView;
use mdm\admin\components\Helper;
use yii\helpers\Html;

/**
 * The list of every page that is not a document: one search field, filters, one table.
 *
 * @var yii\web\View $this
 * @var string $title
 * @var yii\base\Model $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $columns columns of the GridView
 * @var string|null $search attribute of the search field
 * @var string $placeholder
 * @var string|null $add text of the button that adds a row
 * @var array<string, array{0: string, 1: array}> $filters attribute => [text when not chosen, options]
 * @var string $empty
 * @var array|null $contoh sample rows shown while the table is empty
 */

$this->title = $title;
$this->params['breadcrumbs'][] = $title;
$filters ??= [];
$search ??= null;
$used = array_filter(array_merge([$search], array_keys($filters)), static fn ($name) => $name !== null && (string) $searchModel->$name !== '');
?>
<div class="box doc-list">
    <?php if ($search !== null || $filters || !empty($add)): ?>
        <?= Html::beginForm([''], 'get', ['class' => 'list-filter', 'role' => 'search', 'aria-label' => 'Cari dan saring daftar']) ?>
            <?php if ($search !== null): ?>
                <div class="search-field">
                    <i class="fa fa-search" aria-hidden="true"></i>
                    <?= Html::activeInput('search', $searchModel, $search, ['class' => 'form-control', 'placeholder' => $placeholder, 'aria-label' => $placeholder]) ?>
                </div>
            <?php endif; ?>
            <?php foreach ($filters as $attribute => [$prompt, $options]): ?>
                <?= Html::activeDropDownList($searchModel, $attribute, $options, ['class' => 'form-control', 'prompt' => $prompt, 'aria-label' => $prompt, 'data-autosubmit' => true]) ?>
            <?php endforeach; ?>
            <?php if ($search !== null): ?><button type="submit" class="btn btn-default">Cari</button><?php endif; ?>
            <?php if ($used): ?><?= Html::a('Hapus filter', ['']) ?><?php endif; ?>
            <?php if (!empty($add) && Helper::checkRoute('create')): ?>
                <?= Html::a('<i class="fa fa-plus" aria-hidden="true"></i> ' . Html::encode($add), ['create'], ['class' => 'btn btn-primary list-add']) ?>
            <?php endif; ?>
        <?= Html::endForm() ?>
    <?php endif; ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'bordered' => false,
        'striped' => false,
        'responsiveWrap' => false,
        'layout' => "<div class=\"list-info\">{summary}<div class=\"btn-toolbar\">{toggleData}{export}</div></div>\n{items}\n{pager}",
        'emptyText' => $used ? 'Tidak ada yang cocok. Coba kata atau filter lain.' : ($empty ?? 'Belum ada data.'),
        'columns' => $columns,
    ]) ?>
</div>
<?php if (!empty($contoh) && !$used && $dataProvider->getTotalCount() === 0): ?>
    <?= $this->render('_contoh', ['columns' => $columns, 'rows' => $contoh]) ?>
<?php endif; ?>
