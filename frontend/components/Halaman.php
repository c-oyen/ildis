<?php

namespace frontend\components;

use Yii;
use yii\helpers\Html;
use yii\widgets\LinkPager;

/** The pager as a named landmark: "Halaman 3" instead of a bare number, and the current page marked for screen readers. */
class Halaman extends LinkPager
{
    protected function renderPageButtons()
    {
        $daftar = parent::renderPageButtons();

        return $daftar === '' ? '' : Html::tag('nav', $daftar, ['aria-label' => Yii::t('app', 'Halaman hasil')]);
    }

    protected function renderPageButton($label, $page, $class, $disabled, $active)
    {
        $semula = $this->linkOptions;
        if ($class === null) { // a number, not "previous" or "next"
            $this->linkOptions += ['aria-label' => Yii::t('app', 'Halaman {n}', ['n' => $label]), 'aria-current' => $active ? 'page' : null];
        }
        $tombol = parent::renderPageButton($label, $page, $class, $disabled, $active);
        $this->linkOptions = $semula;

        return $tombol;
    }
}
