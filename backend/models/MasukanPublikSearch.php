<?php

namespace backend\models;

use common\models\MasukanPublik;
use yii\base\Model;
use yii\data\ActiveDataProvider;

/** Search on the Masukan Publik page. */
class MasukanPublikSearch extends Model
{
    public const STATUS = ['baru' => 'Belum dibaca', 'dibaca' => 'Sudah dibaca'];

    public $cari;
    public $status;

    public function formName()
    {
        return '';
    }

    public function rules()
    {
        return [['cari', 'string', 'max' => 100], ['status', 'in', 'range' => array_keys(self::STATUS)]];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = MasukanPublik::find()->alias('m')
            ->select(['m.*', 'judul' => 'd.judul'])
            ->innerJoin(DokumenJdih::tableName() . ' d', 'd.id = m.id_dokumen')
            ->asArray();
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => ['defaultOrder' => ['created_at' => SORT_DESC], 'attributes' => ['created_at' => ['asc' => ['m.created_at' => SORT_ASC], 'desc' => ['m.created_at' => SORT_DESC]]]],
            'pagination' => ['pageSize' => 25],
        ]);
        if ($this->load($params) && $this->validate()) {
            $query->andFilterWhere(['or', ['like', 'm.isi', $this->cari], ['like', 'm.nama', $this->cari], ['like', 'd.judul', $this->cari]]);
            if ($this->status !== null && $this->status !== '') {
                $query->andWhere(['m.dibaca' => $this->status === 'dibaca' ? 1 : 0]);
            }
        }

        return $provider;
    }
}
