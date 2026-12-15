<?php

namespace common\components;

use backend\models\FrontendConfig;
use Yii;
use yii\helpers\Url;

/** Who runs this portal: the name from Profil Instansi, and the logo and icons of the deployment. */
class Agency
{
    /** e.g. "JDIH Kabupaten Contoh"; just "JDIH" while no name is filled in */
    public static function portalName(): string
    {
        $name = self::name();

        return $name === '' ? 'JDIH' : "JDIH $name";
    }

    /** The name without "JDIH", e.g. "Kabupaten Contoh"; '' while no name is filled in */
    public static function name(): string
    {
        return trim((string) preg_replace('/^JDIH[\s\-–—]*/iu', '', FrontendConfig::text(FrontendConfig::NAMA)));
    }

    /**
     * Address of an icon (icon-32.png, icon-48.png, icon-192.png, icon-512.png, icon-maskable-512.png,
     * apple-touch-icon.png, share.jpg). A deployment puts its own in frontend/assets/img/situs/, which git ignores;
     * otherwise the ILDIS icon in frontend/assets/img/ikon/ is used.
     */
    public static function icon(string $name, bool $absolute = false): string
    {
        $folder = is_file(Yii::getAlias('@frontend/assets/img/situs/') . $name) ? 'situs' : 'ikon';

        return Url::to("/frontend/assets/img/$folder/$name", $absolute);
    }

    /** Address of the logo from Profil Instansi, or of the large icon while there is none. */
    public static function logo(): string
    {
        $logo = FrontendConfig::value(FrontendConfig::LOGO);

        return $logo ? Url::to('/common/dokumen/' . rawurlencode($logo)) : self::icon('icon-192.png');
    }
}
