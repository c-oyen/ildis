<?php

namespace common\models;

use Yii;
use yii\db\ActiveRecord;

/**
 * Input from the public on a draft regulation or its explanatory text (public participation, UU 12/2011 Pasal 96).
 * The name and e-mail are only for the reply: they are never shown on the portal.
 *
 * @property int $id
 * @property int $id_dokumen
 * @property string $nama
 * @property string|null $email
 * @property string $isi
 * @property int $dibaca
 * @property string $created_at
 */
class MasukanPublik extends ActiveRecord
{
    /** Documents that take input: drafts and the texts that explain why they are needed */
    public const JENIS = [
        'RANCANGAN PERATURAN PERUNDANG-UNDANGAN', 'NASKAH AKADEMIK', 'NASKAH URGENSI', 'NASKAH KETERANGAN', 'NASKAH PENJELASAN',
    ];

    /** Inputs one visitor may send in an hour */
    private const PER_HOUR = 5;

    /** @var string left empty by people; bots fill it */
    public $website;

    public static function tableName()
    {
        return '{{%masukan_publik}}';
    }

    public static function opensFor(?string $jenis): bool
    {
        return in_array($jenis, self::JENIS, true);
    }

    public function rules()
    {
        return [
            [['nama', 'email', 'isi'], 'trim'],
            [['nama', 'isi'], 'required'],
            ['nama', 'string', 'max' => 100],
            ['email', 'email'],
            ['email', 'string', 'max' => 255],
            ['isi', 'string', 'min' => 10, 'max' => 5000],
            ['website', 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'nama' => Yii::t('app', 'Nama'),
            'email' => Yii::t('app', 'E-mail (opsional)'),
            'isi' => Yii::t('app', 'Masukan'),
        ];
    }

    public function beforeSave($insert)
    {
        $this->email = $this->email === '' ? null : $this->email;

        return parent::beforeSave($insert);
    }

    /**
     * Saves input from the portal. A filled hidden field or too many inputs from one address are refused.
     * The address itself is never stored: only a hash of it is kept in the cache for an hour.
     */
    public function submit(int $documentId, string $ip): bool
    {
        if ((string) $this->website !== '') {
            return false;
        }
        $key = ['masukan-publik', hash('sha256', $ip)];
        $count = (int) Yii::$app->cache->get($key);
        if ($count >= self::PER_HOUR) {
            $this->addError('isi', Yii::t('app', 'Terlalu banyak masukan dari perangkat ini. Coba lagi satu jam lagi.'));

            return false;
        }

        $this->id_dokumen = $documentId;
        $this->dibaca = 0;
        $this->created_at = date('Y-m-d H:i:s');
        if (!$this->save()) {
            return false;
        }
        Yii::$app->cache->set($key, $count + 1, 3600);

        return true;
    }
}
