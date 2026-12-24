<?php

/* @var $this \yii\web\View */

use common\components\Agency;
use adminlte\widgets\Menu;
use backend\models\DokumenJdih;
use common\components\DocumentGroup;
use common\models\DocumentType;
use yii\db\Query;
use yii\helpers\Html;
use yii\helpers\Url;

// Only the pages this user may open; a group without pages disappears
$rows = (new Query())->from('{{%menu}}')->orderBy(['order' => SORT_ASC, 'id' => SORT_ASC])->all();
$branch = static function (?int $parent) use (&$branch, $rows): array {
    $items = [];
    foreach ($rows as $row) {
        if (($row['parent'] === null ? null : (int) $row['parent']) !== $parent) {
            continue;
        }
        $children = $branch((int) $row['id']);
        $allowed = $row['route'] !== null && Yii::$app->user->can($row['route']);
        if ($allowed || $children) {
            $items[] = ['label' => $row['name'], 'url' => [$allowed ? $row['route'] : '#'], 'icon' => $row['data'], 'items' => $children];
        }
    }

    return $items;
};
$items2 = $branch(null);

$puuTypes = DocumentType::findByGroup(DocumentGroup::LEGISLATION_FORMATION);
if ($puuTypes && Yii::$app->user->can('dokumen.kelola')) {
    $puuChildren = array_map(static function (DocumentType $t) {
        return [
            'label' => preg_replace_callback('/\b(puu|kemenkum)\b/', static fn ($m) => strtoupper($m[1]), ucfirst(mb_strtolower($t->name))),
            'url' => [
                '/dokumen-pembentukan-puu/index',
                'DokumenPembentukanPuuSearch[documentTypeId]' => $t->id,
            ],
        ];
    }, $puuTypes);

    $puuGroup = [
        'label' => 'Dokumen Penyusunan PUU',
        'url' => ['#'],
        'icon' => 'fa fa-file-text-o',
        'items' => $puuChildren,
    ];

    $found = false;
    foreach ($items2 as $i => $item) {
        if ($item['label'] === 'Dokumen Hukum') {
            $existingPuuGroupIndex = null;
            foreach (($items2[$i]['items'] ?? []) as $childIndex => $child) {
                if (($child['label'] ?? null) === 'Dokumen Penyusunan PUU') {
                    $existingPuuGroupIndex = $childIndex;
                    break;
                }
            }

            if ($existingPuuGroupIndex !== null) {
                $existingItems = $items2[$i]['items'][$existingPuuGroupIndex]['items'] ?? [];
                $existingLabels = array_map(static function (array $menuItem) {
                    return $menuItem['label'] ?? null;
                }, $existingItems);

                foreach ($puuChildren as $childItem) {
                    if (!in_array($childItem['label'], $existingLabels, true)) {
                        $existingItems[] = $childItem;
                    }
                }

                $items2[$i]['items'][$existingPuuGroupIndex]['items'] = $existingItems;
            } else {
                $items2[$i]['items'][] = $puuGroup;
            }

            $found = true;
            break;
        }
    }

    if (!$found) {
        $items2[] = $puuGroup;
    }
}

// How many documents wait for verification, shown where they are handled
$pending = (int) DokumenJdih::find()->where(['is_publish' => 0])->count();
if ($pending) {
    foreach ($items2 as $i => $item) {
        if (($item['url'][0] ?? null) === '/verifikasi/index') {
            $items2[$i]['label'] = Html::encode($item['label']) . " <b class=\"menu-count\" title=\"Menunggu verifikasi\">$pending</b>";
            $items2[$i]['encode'] = false;
        }
    }
}

// Keep the list entry highlighted on its create, update and detail pages
$controller = Yii::$app->controller;
$isRecordPage = in_array($controller->action->id, ['create', 'update', 'view'], true);
$route = $isRecordPage ? $controller->uniqueId . '/index' : $controller->route;
?>
<aside class="app-sidebar" id="sidebar" aria-label="Administrasi JDIH">
    <a class="app-brand" href="<?= Url::to(['/site/index']) ?>">
        <img class="app-brand-mark" src="<?= Agency::icon('icon-192.png') ?>" alt="" width="34" height="34">
        <span>
            <strong>Administrasi JDIH</strong>
            <?php if (Agency::name() !== ''): ?><small><?= Html::encode(Agency::name()) ?></small><?php endif; ?>
        </span>
    </a>
    <nav aria-label="Menu utama">
        <?= Menu::widget([
            'options' => ['class' => 'sidebar-menu'],
            'submenuTemplate' => "\n<ul class='treeview-menu'>\n{items}\n</ul>\n",
            'items' => $items2,
            'route' => $route,
        ]) ?>
    </nav>
</aside>
<button type="button" class="sidebar-backdrop" id="sidebar-backdrop" aria-label="Tutup menu"></button>
