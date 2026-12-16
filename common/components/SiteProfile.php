<?php

namespace common\components;

use backend\models\FrontendConfig;
use common\models\FooterLink;
use common\models\FooterSection;
use Yii;

/**
 * Fills in the details of the institution from a folder outside this repository (data.php plus the files it names),
 * where ILDIS still has its sample text. Anything staff have written is kept, so it is safe to run again.
 * The default JDIHN logo counts as not filled in.
 */
class SiteProfile
{
    /** @return string[] what was filled in */
    public static function fill(string $folder): array
    {
        $folder = rtrim($folder, '/');
        if (!is_file("$folder/data.php")) {
            throw new \InvalidArgumentException("$folder/data.php tidak ditemukan.");
        }
        $data = (require "$folder/data.php") + ['text' => [], 'html' => [], 'image' => [], 'social' => []];
        $done = [];

        $values = $data['text'];
        foreach ($data['html'] as $id => $file) {
            $values[$id] = trim(file_get_contents("$folder/$file"));
        }
        foreach ($values + $data['image'] as $id => $value) {
            $config = FrontendConfig::findOne($id);
            $replaceable = $config !== null && ($config->isEmptyOrSample() || ($id === FrontendConfig::LOGO && $config->isi_konfig === FrontendConfig::DEFAULT_LOGO));
            if (!$replaceable) {
                // The portal still names our picture, but the file is gone
                $target = Yii::getAlias('@common/dokumen/') . $value;
                if (isset($data['image'][$id]) && $config !== null && $config->isi_konfig === $value && !is_file($target) && copy("$folder/$value", $target)) {
                    $done[] = "$config->nama_konfig (berkas dipulihkan)";
                }
                continue;
            }
            if (isset($data['image'][$id])) {
                $target = Yii::getAlias('@common/dokumen/') . $value;
                if (!is_file($target) && !copy("$folder/$value", $target)) {
                    continue;
                }
            }
            $config->updateAttributes(['isi_konfig' => $value]);
            $done[] = $config->nama_konfig;
        }

        // The sample links lead to the accounts of JDIHN; "#" hides a link from the portal
        foreach (self::socialLinks() as $link) {
            if ($link->url === '#' || in_array($link->url, self::SAMPLE_SOCIAL, true)) {
                $url = $data['social'][$link->label] ?? '#';
                if ($url !== $link->url) {
                    $link->updateAttributes(['url' => $url]);
                    $done[] = $link->label;
                }
            }
        }
        FrontendConfig::forget();

        return $done;
    }

    private const SAMPLE_SOCIAL = [
        'https://www.facebook.com/jdihnindonesia/',
        'https://www.instagram.com/jdihnindonesia/?hl=id',
        'https://www.youtube.com/channel/UCCtMZUpkE_1HyJrYwchuprg',
    ];

    /** @return FooterLink[] */
    public static function socialLinks(): array
    {
        return FooterLink::find()
            ->where(['section_id' => FooterSection::find()->select('id')->where(['type' => FooterSection::TYPE_SOCIAL])])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
            ->all();
    }
}
