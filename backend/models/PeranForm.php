<?php

namespace backend\models;

use common\components\Access;
use Yii;
use yii\base\Model;
use yii\rbac\Role;

/** A role: its name, what it is for, and its permissions. */
class PeranForm extends Model
{
    public $nama;
    public $keterangan;
    public $izin = [];

    private ?Role $role;

    public function __construct(?Role $role = null, $config = [])
    {
        $this->role = $role;
        if ($role !== null) {
            $this->nama = $role->name;
            $this->keterangan = $role->description;
            $this->izin = array_keys(Yii::$app->authManager->getPermissionsByRole($role->name));
        }
        parent::__construct($config);
    }

    public function scenarios()
    {
        return [self::SCENARIO_DEFAULT => $this->role === null ? ['nama', 'keterangan', 'izin'] : ['keterangan', 'izin']];
    }

    public function rules()
    {
        return [
            [['nama', 'keterangan'], 'trim'],
            ['nama', 'required'],
            ['nama', 'match', 'pattern' => '/^[a-z][a-z0-9 -]{2,39}$/', 'message' => 'Pakai 3 sampai 40 huruf kecil, angka, spasi, atau tanda hubung.'],
            ['nama', function (string $attribute) {
                if (Yii::$app->authManager->getRole($this->nama) !== null) {
                    $this->addError($attribute, 'Peran dengan nama ini sudah ada.');
                }
            }],
            ['keterangan', 'string', 'max' => 200],
            ['izin', 'filter', 'filter' => static fn ($value) => is_array($value) ? $value : []],
            ['izin', 'each', 'rule' => ['in', 'range' => array_diff(array_keys(Access::PERMISSIONS), [Access::SYSTEM])]],
            ['izin', 'required', 'message' => 'Pilih paling sedikit satu izin.'],
        ];
    }

    public function attributeLabels()
    {
        return ['nama' => 'Nama peran', 'keterangan' => 'Keterangan', 'izin' => 'Izin'];
    }
}
