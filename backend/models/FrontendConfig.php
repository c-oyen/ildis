<?php

namespace backend\models;

/**
 * Texts and images of the portal, managed at /administrasi/profil. One row per item; the ids are fixed.
 *
 * @property int $id
 * @property string $nama_konfig
 * @property string|null $isi_konfig
 * @property string|null $default
 * @property string|null $jenis
 */
class FrontendConfig extends \yii\db\ActiveRecord
{
    public const LOGO = 1;
    /** Logo that ILDIS ships with; a profile folder may replace it */
    public const DEFAULT_LOGO = 'logo_jdihn.png';
    public const NAMA = 2;
    public const TIM_PENGELOLA = 3;
    public const ALAMAT = 5;
    public const TELEPON = 6;
    public const EMAIL = 7;
    public const SEJARAH = 8;
    public const DASAR_HUKUM = 9;
    public const VISI = 10;
    public const MISI = 11;
    public const STRUKTUR_JDIH = 12;
    public const STRUKTUR_UNIT = 20;
    public const SOP = 21;
    public const FAKS = 22;
    public const UNIT = 23;
    public const PROFIL = 24;
    public const TUGAS = 25;

    /** Fingerprints of the ILDIS sample content, which names other institutions and must not appear as ours */
    private const SAMPLES = [
        '155c92d7ce273ca20c4c8dbacd4e2054', // JDIH NAMA INSTANSI
        'd32d8e2d52abbe584b295e94189756f9', // team decree with a link to localhost
        '0dc572e7402c46a0673f9eb4cc22b809', // address of BPHN in Jakarta
        'b4cacd8975988bb84621f8d8e63e6502', // (021) -
        '1d855043ee4a2286ee0679c649fc40b3', // nama@instansi.go.id
        '95eb64b3560db5c7b04bcc231bd7f3cb', // Visi JDIH Instansi
        '02d9fe0796dd8aa2840a7c4546b76bda', // Misi JDIH Instansi
        '2c2c4a3f1153058a67dd26c5faa12f10', // sto_pusjdihn.png
        '0093bcc18a93415cd6f1b5a950f586f2', // sto_kemenkumham.png
        'aa48609fd441b00cf48c21d28e4b60fa', // sop.png
    ];

    /** @var array<int, static>|null all rows, read once per request */
    private static ?array $rows = null;
    private const CACHE_KEY = 'frontend_config_values_v1';

    public static function tableName()
    {
        return 'frontend_config';
    }

    public function rules()
    {
        return [
            [['nama_konfig', 'jenis'], 'string', 'max' => 255],
            [['isi_konfig', 'default'], 'string'],
        ];
    }

    public function attributeLabels()
    {
        return ['id' => 'ID', 'nama_konfig' => 'Nama Konfig', 'isi_konfig' => 'Isi Konfig'];
    }

    public function isEmptyOrSample(): bool
    {
        return self::isSampleValue((string) $this->isi_konfig);
    }

    private static function isSampleValue(string $value): bool
    {
        return trim(strip_tags($value, '<img>')) === '' || in_array(md5($value), self::SAMPLES, true);
    }

    /** HTML or file name; null when it is empty or still the sample. */
    public static function value(int $id): ?string
    {
        if (self::$rows === null) {
            $cache = \Yii::$app->has('cache') ? \Yii::$app->cache : null;
            $map = $cache ? $cache->get(self::CACHE_KEY) : false;
            if (!is_array($map)) {
                $map = [];
                foreach (static::find()->select(['id', 'isi_konfig'])->asArray()->all() as $row) {
                    $map[(int) $row['id']] = (string) ($row['isi_konfig'] ?? '');
                }
                if ($cache) {
                    $cache->set(self::CACHE_KEY, $map, 3600);
                }
            }
            self::$rows = $map;
        }
        $val = self::$rows[$id] ?? null;

        return $val === null || self::isSampleValue($val) ? null : $val;
    }

    /** One line of plain text, not HTML-encoded; '' when not filled in. */
    public static function text(int $id): string
    {
        $text = html_entity_decode(strip_tags(str_ireplace(['<br', '</p>'], [' <br', ' </p>'], (string) self::value($id))), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    public static function forget(): void
    {
        self::$rows = null;
        if (\Yii::$app->has('cache')) {
            \Yii::$app->cache->delete(self::CACHE_KEY);
        }
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        self::forget();
    }

    public function afterDelete()
    {
        parent::afterDelete();
        self::forget();
    }
}
