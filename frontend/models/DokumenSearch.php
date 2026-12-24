<?php

namespace frontend\models;

use common\components\TeksDokumen;
use frontend\components\PencarianPintar;
use frontend\components\Taksonomi;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\ActiveQuery;
use yii\db\Expression;
use yii\db\Query;

/**
 * Public document search. Only published documents are ever returned.
 */
class DokumenSearch extends DokumenDataSubyek
{
    /** Search form fields, also used to count the active filters. */
    public const FILTERS = [
        'judul', 'subyek', 'pemrakarsa', 'tipe_dokumen', 'jenis_peraturan', 'status', 'status_terakhir',
        'bidang_hukum', 'urusan_pemerintahan', 'nomor_peraturan', 'tahun_terbit', 'tahun_dari', 'tahun_sampai',
        // Only from links, such as the statistics page
        'singkatan_jenis', 'bentuk_peraturan',
        'isi',
    ];
    /** Filters chosen from a list, shown with the number of documents behind each choice */
    public const DAFTAR = ['tipe_dokumen', 'jenis_peraturan', 'status', 'status_terakhir', 'bidang_hukum', 'urusan_pemerintahan'];

    /** The page is about one type or group (/dokumen/peraturan), so the visitor does not choose the type */
    public bool $tipeTetap = false;
    /** @var array|null what PencarianPintar read in the search box */
    public ?array $pintar = null;
    /** Nothing matched all of it, so the list shows what comes close */
    public bool $mendekati = false;
    /** The list can hold regulations, the only documents whose text is indexed */
    public bool $bisaIsi = true;
    /** @var array[] documents with the words in their text: id => best page (TeksDokumen::temukan) */
    public array $diIsi = [];
    /** What $diIsi was searched for; TeksDokumen::cuplikan() needs the same */
    public string $kueriIsi = '';

    /** @var int[] with 'isi': documents by relevance, title matches first */
    private array $urutanIsi = [];
    /** @var array[]|null documents per combination of the DAFTAR values, under every other filter */
    private ?array $kombinasi = null;
    private ?ActiveQuery $dasar = null;

    public function rules()
    {
        return [
            [['tipe_dokumen', 'dokumen_type_id'], 'integer'],
            ['isi', 'in', 'range' => ['1']],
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
            'isi' => Yii::t('app', 'Cari juga di isi peraturan'),
            'tahun_dari' => Yii::t('app', 'Dari tahun'),
            'tahun_sampai' => Yii::t('app', 'Sampai tahun'),
        ]);
    }

    /**
     * @param int|null $tipe the fixed type of the page; a tipe_dokumen in the address then does nothing
     */
    public function search(array $params, ?int $tipe = null): ActiveDataProvider
    {
        $this->tipeTetap = $tipe !== null;
        $this->bisaIsi = ($tipe === null || $tipe === Dokumen::TYPE_PERATURAN) && TeksDokumen::ada();

        return $this->filter(DokumenDataSubyek::find()->andFilterWhere(['tipe_dokumen' => $tipe]), $params);
    }

    /**
     * @param string[] $names Exact jenis_peraturan values
     */
    public function searchByTypeNames(array $names, array $params): ActiveDataProvider
    {
        $this->tipeTetap = true;
        $this->bisaIsi = false;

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

    /** @return array<string, string> filters the visitor chose, without the fixed type of the page */
    public function filterAktif(): array
    {
        $aktif = array_filter($this->getAttributes(self::FILTERS), static fn ($v) => $v !== null && $v !== '');
        if (!isset($aktif['judul'])) {
            unset($aktif['isi']); // nothing to search for yet
        }

        return array_map('strval', $this->tipeTetap ? array_diff_key($aktif, ['tipe_dokumen' => 0]) : $aktif);
    }

    /**
     * Choices of a DAFTAR filter with the documents each would show next to the other filters in use, most first.
     * The current choice stays in the list, also with 0.
     *
     * @return array<int|string, int> stored value => documents
     */
    public function jumlahPer(string $kolom): array
    {
        $this->kombinasi ??= $this->dasar === null ? [] : (new Query())
            ->select(array_merge(self::DAFTAR, ['n' => 'COUNT(*)']))
            ->from(['d' => (clone $this->dasar)->select(self::DAFTAR)])
            ->groupBy(self::DAFTAR)
            ->all();
        // The kinds belong to a type: choosing another type must stay possible
        $abaikan = $kolom === 'tipe_dokumen' ? ['tipe_dokumen', 'jenis_peraturan'] : [$kolom];
        $lain = array_diff_key($this->getAttributes(self::DAFTAR), array_flip($abaikan));

        $jumlah = [];
        foreach ($this->kombinasi as $baris) {
            foreach ($lain as $nama => $nilai) {
                if ((string) $nilai !== '' && mb_strtolower((string) $baris[$nama]) !== mb_strtolower((string) $nilai)) {
                    continue 2;
                }
            }
            if ((string) $baris[$kolom] !== '') {
                $jumlah[$baris[$kolom]] = ($jumlah[$baris[$kolom]] ?? 0) + (int) $baris['n'];
            }
        }
        arsort($jumlah);

        return $jumlah + ((string) $this->$kolom === '' ? [] : [$this->$kolom => 0]);
    }

    /** The name of a filter value in the visitor's language */
    public function namaPilihan(string $kolom, string $nilai): string
    {
        return match ($kolom) {
            'tipe_dokumen' => [
                Dokumen::TYPE_PERATURAN => Yii::t('app', 'Peraturan'),
                Dokumen::TYPE_MONOGRAFI => Yii::t('app', 'Monografi Hukum'),
                Dokumen::TYPE_ARTIKEL => Yii::t('app', 'Artikel Hukum'),
                Dokumen::TYPE_PUTUSAN => Yii::t('app', 'Putusan Pengadilan'),
            ][$nilai] ?? $nilai,
            'status' => ['Berlaku' => Yii::t('app', 'Berlaku'), 'Tidak Berlaku' => Yii::t('app', 'Tidak Berlaku')][$nilai] ?? $nilai,
            'jenis_peraturan', 'status_terakhir', 'bidang_hukum', 'urusan_pemerintahan', 'singkatan_jenis' => Taksonomi::nama($nilai),
            default => $nilai,
        };
    }

    /** @return array<string, string> value of ?sort= => name */
    public static function urutan(): array
    {
        return [
            'terbaru' => Yii::t('app', 'Terbaru'),
            'terlama' => Yii::t('app', 'Terlama'),
            'dilihat' => Yii::t('app', 'Paling banyak dilihat'),
            'diunduh' => Yii::t('app', 'Paling banyak diunduh'),
            'judul' => Yii::t('app', 'Judul A–Z'),
        ];
    }

    public function attributes()
    {
        return array_merge(parent::attributes(), ['tahun_dari', 'tahun_sampai', 'isi']);
    }

    private function filter(ActiveQuery $query, array $params): ActiveDataProvider
    {
        // Set before validation: an invalid filter must not reveal drafts
        $query->andWhere(['is_publish' => 1]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 10],
            'sort' => [
                'attributes' => self::susunan(),
                'defaultOrder' => ['terbaru' => SORT_ASC],
                'enableMultiSort' => false,
            ],
        ]);

        $input = array_filter((array) ($params[$this->formName()] ?? []), 'is_scalar');
        if ($this->tipeTetap) {
            unset($input['tipe_dokumen']);
        }
        if (!$this->bisaIsi) {
            unset($input['isi']);
        }
        $this->load(array_map(static fn ($v) => trim(mb_scrub((string) $v)), $input), '');
        if (!$this->validate()) {
            $query->andWhere('0=1');

            return $dataProvider;
        }

        $query->andFilterWhere([
            'dokumen_type_id' => $this->dokumen_type_id,
            'nomor_peraturan' => $this->nomor_peraturan,
            'tahun_terbit' => $this->tahun_terbit,
            'singkatan_jenis' => $this->singkatan_jenis,
            'bentuk_peraturan' => $this->bentuk_peraturan,
        ])
            ->andFilterWhere(['like', 'subyek', $this->subyek])
            ->andFilterWhere(['>=', 'tahun_terbit', $this->tahun_dari])
            ->andFilterWhere(['<=', 'tahun_terbit', $this->tahun_sampai])
            ->andFilterWhere(['or',
                ['like', 'pemrakarsa', $this->pemrakarsa],
                ['like', 'teu', $this->pemrakarsa],
                ['like', 'nama_pengarang', $this->pemrakarsa],
            ]);
        if ((string) $this->judul !== '') {
            $query->andWhere($this->syaratJudul(clone $query));
        }
        if ($this->urutanIsi !== []) {
            $relevan = [new Expression('FIELD(id, ' . implode(',', $this->urutanIsi) . ')')];
            $dataProvider->sort->attributes['relevan'] = ['asc' => $relevan, 'desc' => $relevan];
            $dataProvider->sort->defaultOrder = ['relevan' => SORT_ASC];
        }
        $this->dasar = clone $query;
        $query->andFilterWhere($this->getAttributes(self::DAFTAR));

        return $dataProvider;
    }

    /** The title as typed or what PencarianPintar understood; when no document has that, what comes closest */
    private function syaratJudul(ActiveQuery $query): array
    {
        $this->pintar = PencarianPintar::urai($this->judul, self::usedValues('jenis_peraturan'), self::usedValues('bidang_hukum'));
        $persis = ['or', ['like', 'judul', $this->judul], self::syaratPintar($this->pintar)];
        if ((string) $this->isi !== '' && ($isi = $this->syaratIsi($query)) !== null) {
            $judul = array_map('intval', (clone $query)->select('id')->andWhere($persis)->column());
            $teks = array_keys($this->diIsi);
            $this->urutanIsi = array_merge(array_intersect($teks, $judul), array_diff($judul, $teks), array_diff($teks, $judul));

            return ['or', $persis, $isi];
        }
        // The same words in a title, whatever its type; then another year ("perda pajak 2024", when it is from 2023)
        $dekat = [['and', ...array_map(static fn ($kata) => ['like', 'judul', $kata], preg_split('/\s+/u', $this->judul, -1, PREG_SPLIT_NO_EMPTY))]];
        if ($this->pintar['tahun'] !== null && $this->pintar['nomor'] === null && $this->pintar['kata'] !== []) {
            $dekat[] = self::syaratPintar(['tahun' => null] + $this->pintar);
        }
        if (!(clone $query)->andWhere($persis)->exists()) {
            foreach ($dekat as $syarat) {
                if ((clone $query)->andWhere($syarat)->exists()) {
                    $this->mendekati = true;

                    return $syarat;
                }
            }
        }

        return $persis;
    }

    /** Documents with the words in their text, under the filters of $query; null when there are none */
    private function syaratIsi(ActiveQuery $query): ?array
    {
        $coba = [[$this->judul, []]];
        if ($this->pintar['kata'] !== []) {
            // "perbup tpp": the text writes both out, so the type limits the list and only the subject is searched
            $batas = array_filter([$this->pintar['jenis'], $this->pintar['nomor'], $this->pintar['tahun']]) ? self::syaratPintar(['kata' => []] + $this->pintar) : [];
            $kata = [implode(' ', array_map(static fn ($kata) => end($kata['teks']), $this->pintar['kata'])), $batas];
            // As typed first when that says more: a phrase in quotes, a citation ("uu nomor 28 tahun 2009"), no type at all
            $dulu = $this->pintar['jenis'] !== null && $this->pintar['nomor'] === null && !preg_match('/["“”„]/u', $this->judul);
            $coba = $dulu ? [$kata, $coba[0]] : [$coba[0], $kata];
        }
        foreach ($coba as [$kueri, $batas]) {
            $temuan = TeksDokumen::temukan($kueri);
            $syarat = ['and', $batas, ['id' => array_keys($temuan)]];
            if ($temuan !== [] && (clone $query)->andWhere($syarat)->exists()) {
                $this->kueriIsi = $kueri;
                $this->diIsi = $temuan;

                return $syarat;
            }
        }

        return null;
    }

    /** Condition for what PencarianPintar understood */
    private static function syaratPintar(array $pintar): array
    {
        $syarat = ['and'];
        if ($pintar['jenis'] !== null) {
            $syarat[] = ['like', 'jenis_peraturan', $pintar['jenis'] . '%', false];
        }
        if ($pintar['nomor'] !== null) {
            $syarat[] = ['nomor_peraturan' => $pintar['nomor']];
        }
        if ($pintar['tahun'] !== null) {
            $tahun = ['tahun_terbit' => $pintar['tahun']];
            $syarat[] = $pintar['tahunPasti'] ? $tahun : ['or', $tahun, ['like', 'judul', $pintar['tahun']]];
        }
        foreach ($pintar['kata'] as $kata) {
            $syarat[] = ['or', ['or like', 'judul', $kata['teks']], ['or like', 'subyek', $kata['teks']], $kata['bidang'] === null ? '' : ['bidang_hukum' => $kata['bidang']]];
        }

        // Nothing understood, such as "dan": only the text as typed counts
        return count($syarat) > 1 ? $syarat : ['and', '0=1'];
    }

    /** Orders of urutan(); documents without a year or date always come last */
    private static function susunan(): array
    {
        $tanpaTahun = new Expression("COALESCE(tahun_terbit, '') = ''");
        $nomor = 'CAST(nomor_peraturan AS UNSIGNED)';
        $terbaru = [$tanpaTahun, 'tahun_terbit' => SORT_DESC, 'tanggal_penetapan' => SORT_DESC, new Expression($nomor . ' DESC'), 'id' => SORT_DESC];
        $urutan = [
            'terbaru' => $terbaru,
            'terlama' => [$tanpaTahun, 'tahun_terbit' => SORT_ASC, new Expression('tanggal_penetapan IS NULL'), 'tanggal_penetapan' => SORT_ASC, new Expression($nomor), 'id' => SORT_ASC],
            'dilihat' => ['hit_see' => SORT_DESC] + $terbaru,
            'diunduh' => ['hit_download' => SORT_DESC] + $terbaru,
            'judul' => ['judul' => SORT_ASC, 'id' => SORT_ASC],
        ];

        return array_map(static fn ($o) => ['asc' => $o, 'desc' => $o], $urutan);
    }
}
