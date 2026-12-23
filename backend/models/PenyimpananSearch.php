<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ArrayDataProvider;

/** Search of the Penyimpanan Berkas page: a name, and whether the file is used. */
class PenyimpananSearch extends Model
{
    public const STATUS = ['dipakai' => 'Dipakai', 'tidak' => 'Tidak dipakai'];

    public $nama;
    public $status;

    public function rules()
    {
        return [
            ['nama', 'string', 'max' => 255],
            ['status', 'in', 'range' => array_keys(self::STATUS)],
        ];
    }

    public function formName()
    {
        return '';
    }

    /** @param array $files from Penyimpanan::daftar() */
    public function search(array $params, array $files): ArrayDataProvider
    {
        if ($this->load($params) && $this->validate()) {
            $nama = trim((string) $this->nama);
            $files = array_filter($files, fn (array $file) => ($nama === '' || mb_stripos($file['name'], $nama) !== false)
                && match ($this->status) {
                    'dipakai' => $file['uses'] !== [],
                    'tidak' => $file['uses'] === [],
                    default => true,
                });
        }

        return new ArrayDataProvider([
            'allModels' => array_values($files),
            'key' => 'name',
            'sort' => ['attributes' => ['name', 'size', 'time'], 'defaultOrder' => ['time' => SORT_DESC]],
            'pagination' => ['pageSize' => 50],
        ]);
    }
}
