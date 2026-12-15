<?php

namespace frontend\models;

use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;

/**
 * Public document search. Only published documents are ever returned.
 */
class DokumenSearch extends DokumenDataSubyek
{
    /** Search form fields, also used to count the active filters. */
    public const FILTERS = [
        'judul', 'subyek', 'pemrakarsa', 'tipe_dokumen', 'jenis_peraturan', 'status', 'status_terakhir',
        'bidang_hukum', 'urusan_pemerintahan', 'nomor_peraturan', 'tahun_terbit', 'tahun_dari', 'tahun_sampai',
    ];

    public function rules()
    {
        return [
            [['tipe_dokumen', 'dokumen_type_id'], 'integer'],
            [['tahun_terbit', 'tahun_dari', 'tahun_sampai'], 'integer', 'min' => 1800, 'max' => 2200],
            [
                [
                    'judul', 'subyek', 'pemrakarsa', 'jenis_peraturan', 'bentuk_peraturan', 'singkatan_jenis', 'status',
                    'status_terakhir', 'bidang_hukum', 'urusan_pemerintahan', 'nomor_peraturan',
                ],
                'string',
                'max' => 255,
            ],
        ];
    }

    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    public function attributeLabels()
    {
        return array_merge(parent::attributeLabels(), [
            'pemrakarsa' => Yii::t('app', 'Pemrakarsa / TEU Badan'),
            'tahun_dari' => Yii::t('app', 'Dari tahun'),
            'tahun_sampai' => Yii::t('app', 'Sampai tahun'),
        ]);
    }

    public function search(array $params): ActiveDataProvider
    {
        return $this->filter(DokumenDataSubyek::find(), $params);
    }

    /**
     * @param string[] $names Exact jenis_peraturan values
     */
    public function searchByTypeNames(array $names, array $params): ActiveDataProvider
    {
        // An empty list matches nothing
        return $this->filter(
            DokumenDataSubyek::find()->where([
                'tipe_dokumen' => Dokumen::TYPE_MONOGRAFI,
                'jenis_peraturan' => $names,
            ]),
            $params
        );
    }

    /**
     * Values in use for a filter, so the form never offers a choice without results.
     *
     * @return array<string, string>
     */
    public static function usedValues(string $column): array
    {
        // Filter options change rarely and cost a full table read
        $values = Yii::$app->cache->getOrSet([__METHOD__, $column], static fn () => Dokumen::find()
            ->select($column)
            ->distinct()
            ->where(['is_publish' => 1])
            ->andWhere(['>', $column, ''])
            ->orderBy($column)
            ->column(), 600);

        return array_combine($values, $values);
    }

    /** Filters the visitor chose; the fixed type of a page such as /dokumen/peraturan does not count. */
    public function activeFilterCount(): int
    {
        $chosen = array_intersect_key((array) Yii::$app->request->get($this->formName(), []), array_flip(self::FILTERS));

        return count(array_filter($chosen, static fn ($v) => $v !== ''));
    }

    public function attributes()
    {
        return array_merge(parent::attributes(), ['tahun_dari', 'tahun_sampai']);
    }

    private function filter(ActiveQuery $query, array $params): ActiveDataProvider
    {
        // Set before validation: an invalid filter must not reveal drafts
        $query->andWhere(['is_publish' => 1]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 10],
            'sort' => ['defaultOrder' => ['tahun_terbit' => SORT_DESC, 'dokumen_type_id' => SORT_ASC]],
        ]);

        $this->load(array_filter((array) ($params[$this->formName()] ?? []), 'is_scalar'), '');
        if (!$this->validate()) {
            $query->andWhere('0=1');

            return $dataProvider;
        }

        $query->andFilterWhere([
            'tipe_dokumen' => $this->tipe_dokumen,
            'dokumen_type_id' => $this->dokumen_type_id,
            'nomor_peraturan' => $this->nomor_peraturan,
            'tahun_terbit' => $this->tahun_terbit,
            'jenis_peraturan' => $this->jenis_peraturan,
            'singkatan_jenis' => $this->singkatan_jenis,
            'bentuk_peraturan' => $this->bentuk_peraturan,
            'status' => $this->status,
            'status_terakhir' => $this->status_terakhir,
            'bidang_hukum' => $this->bidang_hukum,
            'urusan_pemerintahan' => $this->urusan_pemerintahan,
        ])
            ->andFilterWhere(['like', 'judul', $this->judul])
            ->andFilterWhere(['like', 'subyek', $this->subyek])
            ->andFilterWhere(['>=', 'tahun_terbit', $this->tahun_dari])
            ->andFilterWhere(['<=', 'tahun_terbit', $this->tahun_sampai])
            ->andFilterWhere(['or',
                ['like', 'pemrakarsa', $this->pemrakarsa],
                ['like', 'teu', $this->pemrakarsa],
                ['like', 'nama_pengarang', $this->pemrakarsa],
            ]);

        return $dataProvider;
    }
}
