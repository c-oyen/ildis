<?php

namespace backend\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * One piece of dissemination of a regulation: an infographic, video, article or post that spreads it.
 * The yearly JDIHN report (indicator "Diseminasi produk hukum") lists them with their links.
 *
 * @property int $id
 * @property int $id_dokumen
 * @property string $bentuk
 * @property string $judul
 * @property string $url
 * @property string $tanggal
 * @property string|null $created_at
 * @property string|null $_created_by
 */
class Diseminasi extends ActiveRecord
{
    /** The forms the guide names, then the usual others */
    public const BENTUK = [
        'Infografis', 'Videografis', 'Video podcast', 'Artikel hukum', 'Berita', 'Siaran pers',
        'Unggahan media sosial', 'Sosialisasi', 'Lainnya',
    ];

    public static function tableName()
    {
        return '{{%diseminasi}}';
    }

    public function rules()
    {
        return [
            [['bentuk', 'judul', 'url', 'tanggal'], 'trim'],
            [['id_dokumen', 'bentuk', 'judul', 'url', 'tanggal'], 'required'],
            ['id_dokumen', 'integer'],
            ['bentuk', 'in', 'range' => self::BENTUK],
            ['judul', 'string', 'max' => 255],
            ['url', 'string', 'max' => 1000],
            ['url', 'url', 'validSchemes' => ['http', 'https'], 'message' => 'Tautan harus diawali http:// atau https://.'],
            ['tanggal', 'date', 'format' => 'php:Y-m-d'],
        ];
    }

    public function attributeLabels()
    {
        return ['bentuk' => 'Bentuk', 'judul' => 'Judul konten', 'url' => 'Tautan (URL)', 'tanggal' => 'Tanggal terbit'];
    }

    public function beforeSave($insert)
    {
        if ($insert) {
            $this->created_at = date('Y-m-d H:i:s');
            $this->_created_by = Yii::$app instanceof \yii\web\Application && !Yii::$app->user->isGuest ? Yii::$app->user->identity->username : null;
        }

        return parent::beforeSave($insert);
    }
}
