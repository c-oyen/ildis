<?php

namespace backend\models;

use common\components\SiteProfile;
use Yii;
use yii\base\Model;

/** The form "Profil Instansi": name, contact and social media of the portal on one page. */
class ProfilInstansi extends Model
{
    public $nama;
    public $unit;
    public $alamat;
    public $telepon;
    public $faks;
    public $email;
    /** @var array<int, string> addresses by footer_link id */
    public $sosial = [];

    private const ROWS = [
        'nama' => FrontendConfig::NAMA,
        'unit' => FrontendConfig::UNIT,
        'alamat' => FrontendConfig::ALAMAT,
        'telepon' => FrontendConfig::TELEPON,
        'faks' => FrontendConfig::FAKS,
        'email' => FrontendConfig::EMAIL,
    ];

    public function init()
    {
        parent::init();
        foreach (self::ROWS as $attribute => $id) {
            $this->$attribute = FrontendConfig::text($id);
        }
        foreach (SiteProfile::socialLinks() as $link) {
            $this->sosial[$link->id] = $link->url === '#' ? '' : $link->url;
        }
    }

    public function rules()
    {
        return [
            [array_keys(self::ROWS), 'trim'],
            [['nama', 'alamat'], 'required'],
            [['nama', 'unit'], 'string', 'max' => 150],
            [['alamat'], 'string', 'max' => 300],
            [['telepon', 'faks'], 'match', 'pattern' => '/^[0-9+() .\/-]{6,40}$/', 'message' => 'Isi dengan nomor, contoh: (0718) 440034.'],
            [['email'], 'email'],
            [['sosial'], 'each', 'rule' => ['url', 'defaultScheme' => 'https', 'validSchemes' => ['https', 'http']]],
        ];
    }

    public function attributeLabels()
    {
        return [
            'nama' => 'Nama portal', 'unit' => 'Unit pengelola', 'alamat' => 'Alamat',
            'telepon' => 'Telepon', 'faks' => 'Faks', 'email' => 'Email', 'sosial' => 'Media sosial',
        ];
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        Yii::$app->db->transaction(function () {
            foreach (self::ROWS as $attribute => $id) {
                FrontendConfig::updateAll(['isi_konfig' => $this->$attribute], ['id' => $id]);
            }
            foreach (SiteProfile::socialLinks() as $link) {
                $link->updateAttributes(['url' => ($this->sosial[$link->id] ?? '') ?: '#']);
            }
        });
        FrontendConfig::forget();

        return true;
    }
}
