<?php

namespace backend\models;

use common\models\Infografis;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/** Search on the Infografis page. */
class InfografisSearch extends Model
{
    public const STATUS = ['terbit' => 'Terbit', 'draf' => 'Belum terbit'];
    public const SUMBER = [Infografis::OTOMATIS => 'Dibuat otomatis', Infografis::UNGGAH => 'Diunggah staf'];

    public $cari;
    public $status;
    public $sumber;

    public function formName()
    {
        return '';
    }

    public function rules()
    {
        return [
            ['cari', 'string', 'max' => 100],
            ['status', 'in', 'range' => array_keys(self::STATUS)],
            ['sumber', 'in', 'range' => array_keys(self::SUMBER)],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = Infografis::find();
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['tanggal' => SORT_DESC, 'id' => SORT_DESC], 'attributes' => ['tanggal', 'id', 'judul']],
            'pagination' => ['pageSize' => 24],
        ]);
        if ($this->load($params) && $this->validate()) {
            $query->andFilterWhere(['like', 'judul', $this->cari])->andFilterWhere(['sumber' => $this->sumber]);
            if ((string) $this->status !== '') {
                $query->andWhere(['is_publish' => $this->status === 'terbit' ? 1 : 0]);
            }
        }

        return $provider;
    }
}
