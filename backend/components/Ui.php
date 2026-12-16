<?php

namespace backend\components;

use yii\helpers\Html;

/** Small pieces that every admin list and page draws the same way. */
class Ui
{
    /** Icon button at the end of a table row. */
    public static function action(string $icon, string $label, array|string $url, array $options = []): string
    {
        return Html::a(
            '<i class="fa ' . $icon . '" aria-hidden="true"></i>',
            $url,
            $options + ['class' => 'row-action', 'title' => $label, 'aria-label' => $label]
        );
    }

    /** Delete button of a row; asks first. */
    public static function delete(array $url, string $question): string
    {
        return self::action('fa-trash-o', 'Hapus', $url, ['class' => 'row-action row-action--danger', 'data-method' => 'post', 'data-confirm' => $question]);
    }

    public static function state(bool $on, string $yes, string $no): string
    {
        return Html::tag('span', $on ? $yes : $no, ['class' => 'label ' . ($on ? 'label-success' : 'label-default')]);
    }
}
