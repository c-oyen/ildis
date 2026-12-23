<?php

namespace frontend\components;

use common\components\HtmlSanitizer;
use common\components\TerjemahanMesin;
use Yii;
use yii\helpers\Html;

/**
 * Shows portal data in the visitor's language: the machine translation (TerjemahanMesin) marked with its
 * language, a "Terjemahan mesin" label that opens the Indonesian original, and the original marked lang="id"
 * where there is no translation. Indonesian pages are unchanged.
 */
class Terjemahan
{
    /** One line of data, HTML-encoded */
    public static function sebaris(?string $asli): string
    {
        $asli = (string) $asli;
        $terjemahan = TerjemahanMesin::cari($asli);
        if ($terjemahan !== null) {
            return Html::tag('span', Html::encode($terjemahan), ['lang' => Yii::$app->language]);
        }

        return Yii::$app->language === 'id' || trim($asli) === '' ? Html::encode($asli) : Html::tag('span', Html::encode($asli), ['lang' => 'id']);
    }

    /** Plain translated text for attributes (title, aria-label), else the original */
    public static function teks(?string $asli): string
    {
        return TerjemahanMesin::cari($asli) ?? (string) $asli;
    }

    /** The label that opens the Indonesian original; '' when the text is not shown translated */
    public static function asli(?string $asli, string $format = 'text'): string
    {
        if (TerjemahanMesin::cari($asli, $format) === null) {
            return '';
        }
        $isi = $format === 'html'
            ? Html::tag('div', HtmlSanitizer::purify($asli), ['lang' => 'id', 'class' => 'prose'])
            : Html::tag('p', Html::encode($asli), ['lang' => 'id']);

        return Html::tag(
            'details',
            Html::tag('summary', '<i class="bi bi-translate" aria-hidden="true"></i> ' . Yii::t('app', 'Terjemahan mesin · lihat teks asli')) . $isi,
            ['class' => 'mt']
        );
    }

    /** HTML written in the admin (news, profile pages), sanitised; translated with its label when there is a translation */
    public static function blok(?string $html): string
    {
        $terjemahan = TerjemahanMesin::cari($html, 'html');
        if ($terjemahan === null) {
            $isi = HtmlSanitizer::purify($html);

            return Yii::$app->language === 'id' ? $isi : Html::tag('div', $isi, ['lang' => 'id', 'class' => 'prose']);
        }

        return self::asli($html, 'html') . Html::tag('div', HtmlSanitizer::purify($terjemahan), ['lang' => Yii::$app->language, 'class' => 'prose']);
    }
}
