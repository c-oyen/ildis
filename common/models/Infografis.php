<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * An infographic shown on the portal. Generated ones (sumber "otomatis") come from InfografisGenerator;
 * staff may replace the picture with their own design (sumber "unggah").
 *
 * @property int $id
 * @property int|null $id_dokumen the regulation it explains, null for a summary of the portal
 * @property string $judul
 * @property string $gambar file name in @common/dokumen
 * @property string|null $gambar_kecil WebP thumbnail for lists
 * @property string $teks text version of the picture
 * @property string $sumber
 * @property int $is_publish
 * @property string $tanggal
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property string|null $_created_by
 */
class Infografis extends ActiveRecord
{
    public const OTOMATIS = 'otomatis';
    public const UNGGAH = 'unggah';

    public static function tableName()
    {
        return '{{%infografis}}';
    }

    public function rules()
    {
        return [
            [['judul', 'teks'], 'trim'],
            [['judul', 'teks', 'tanggal'], 'required'],
            ['judul', 'string', 'max' => 255],
            ['teks', 'string', 'max' => 5000],
            ['tanggal', 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    public function attributeLabels()
    {
        return ['judul' => 'Judul', 'teks' => 'Teks alternatif (dibacakan pembaca layar)', 'tanggal' => 'Tanggal terbit', 'gambar' => 'Gambar'];
    }

    /** The thumbnail for lists, else the picture itself */
    public function kecil(): string
    {
        return $this->gambar_kecil ?: $this->gambar;
    }

    public static function findPublished()
    {
        return static::find()->where(['is_publish' => 1])->orderBy(['tanggal' => SORT_DESC, 'id' => SORT_DESC]);
    }

    public function beforeSave($insert)
    {
        $now = date('Y-m-d H:i:s');
        $this->updated_at = $now;
        if ($insert) {
            $this->created_at = $now;
            $this->_created_by ??= Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest ? Yii::$app->user->identity->username : null;
        }

        return parent::beforeSave($insert);
    }
}
