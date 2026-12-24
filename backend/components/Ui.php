<?php

namespace backend\components;

use yii\helpers\Html;
use yii\widgets\ActiveField;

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

    /**
     * Date field: the browser's own, which keyboards, screen readers and phones know, and which refuses a date
     * that does not exist. The former calendar turned unreadable input into today's date.
     */
    public static function tanggal(ActiveField $field, bool $wajib = false): ActiveField
    {
        $value = Html::getAttributeValue($field->model, $field->attribute);

        // data_status.tanggal_perubahan is a datetime; the field wants the date alone
        return $field->input('date', ['value' => substr((string) $value, 0, 10), 'min' => '1800-01-01', 'max' => '9999-12-31', 'required' => $wajib]);
    }

    public static function state(bool $on, string $yes, string $no): string
    {
        return Html::tag('span', $on ? $yes : $no, ['class' => 'label ' . ($on ? 'label-success' : 'label-default')]);
    }
}
